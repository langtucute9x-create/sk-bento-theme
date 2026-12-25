<?php
/**
 * 0.27.0: cho tài khoản biên tập (Javis) gắn ảnh và gói giá cho mẫu xe qua REST API, và tệp /llms.txt tự sinh.
 *
 * Trước đây bộ ảnh, ảnh tấm ốp, ảnh dòng dùng chung, link catalog và gói giá chỉ lưu được qua các khung trong
 * trang sửa mẫu xe (có mã nonce), nên công cụ bên ngoài không gắn được. Tệp này mở thêm các trường đó trong
 * /wp-json/wp/v2/mau_xe, chỉ cho người có quyền sửa đúng bài đó (edit_post). Không đổi cách lưu ở trang sửa.
 *
 * - _skb_gallery, _skb_tam_op, _skb_dc_anh_s2pro, _skb_dc_anh_s3pro: chuỗi ID ảnh cách nhau dấu phẩy; ID không phải
 *   tệp trong Thư viện thì bị bỏ.
 * - _skb_catalog: đường dẫn trong catalog.sklight.vn (ví dụ /c/toyota-camry) hoặc URL đầy đủ của catalog.
 * - skb_goi (trường REST, không phải meta thô): danh sách gói { ten, gia, goc, anh, mo_ta }. Ghi qua skb_goi_luu()
 *   nên giá "từ" (_skb_gia, _skb_gia_goc) tự cập nhật như khi lưu bằng tay.
 * - /llms.txt: tóm tắt cho các nền tảng AI theo nội dung chủ duyệt 11/11/2026 (docs/yeu-cau-theme-du-lieu-cau-truc-va-llms-txt.md),
 *   kèm danh sách mẫu xe đang đăng lấy từ dữ liệu, nên thêm xe mới không phải sửa tệp. Không ghi giá trong tệp.
 */

defined( 'ABSPATH' ) || exit;

/** Giữ lại các ID là tệp đính kèm, không trùng, đúng thứ tự. */
function skb_rest_ds_anh( $v ) {
	$ids = array_filter( array_map( 'absint', explode( ',', (string) $v ) ) );
	$ids = array_values( array_unique( array_filter( $ids, function ( $id ) {
		return 'attachment' === get_post_type( $id );
	} ) ) );
	return implode( ',', $ids );
}

add_action( 'init', function () {
	$quyen = function ( $a, $k, $id ) {
		return current_user_can( 'edit_post', $id );
	};
	foreach ( array( '_skb_gallery', '_skb_tam_op', '_skb_dc_anh_s2pro', '_skb_dc_anh_s3pro' ) as $k ) {
		register_post_meta( 'mau_xe', $k, array(
			'type'              => 'string',
			'single'            => true,
			'show_in_rest'      => true,
			'sanitize_callback' => 'skb_rest_ds_anh',
			'auth_callback'     => $quyen,
		) );
	}
	register_post_meta( 'mau_xe', '_skb_catalog', array(
		'type'              => 'string',
		'single'            => true,
		'show_in_rest'      => true,
		'sanitize_callback' => function ( $v ) {
			$v = trim( (string) $v );
			if ( '' === $v ) {
				return '';
			}
			if ( 0 === strpos( $v, '/' ) ) {
				return '/' . ltrim( preg_replace( '#[^a-z0-9/_\-]#i', '', $v ), '/' );
			}
			$v = esc_url_raw( $v );
			return 0 === strpos( $v, 'https://catalog.sklight.vn/' ) ? $v : '';
		},
		'auth_callback'     => $quyen,
	) );
}, 20 );

/* Gói giá: đọc và ghi qua skb_goi()/skb_goi_luu() để giá "từ" luôn khớp bảng gói. */
add_action( 'rest_api_init', function () {
	register_rest_field( 'mau_xe', 'skb_goi', array(
		'get_callback'    => function ( $obj ) {
			return function_exists( 'skb_goi' ) ? skb_goi( (int) $obj['id'] ) : array();
		},
		'update_callback' => function ( $goi, $post ) {
			if ( ! current_user_can( 'edit_post', $post->ID ) ) {
				return new WP_Error( 'skb_goi_quyen', 'Không có quyền sửa gói của mẫu xe này.', array( 'status' => 403 ) );
			}
			if ( ! is_array( $goi ) || ! function_exists( 'skb_goi_luu' ) ) {
				return new WP_Error( 'skb_goi_sai', 'skb_goi phải là danh sách gói.', array( 'status' => 400 ) );
			}
			skb_goi_luu( $post->ID, $goi );
			return true;
		},
		'schema'          => array(
			'type'  => 'array',
			'items' => array(
				'type'       => 'object',
				'properties' => array(
					'ten'   => array( 'type' => 'string' ),
					'gia'   => array( 'type' => array( 'integer', 'string' ) ),
					'goc'   => array( 'type' => array( 'integer', 'string' ) ),
					'anh'   => array( 'type' => array( 'integer', 'string' ) ),
					'mo_ta' => array( 'type' => 'string' ),
				),
			),
		),
	) );
} );

/* ---------- /llms.txt ---------- */

/** Nội dung llms.txt (chuỗi Markdown). */
function skb_llms_txt() {
	$xe = get_posts( array(
		'post_type'      => 'mau_xe',
		'post_status'    => 'publish',
		'posts_per_page' => 500,
		'orderby'        => 'title',
		'order'          => 'ASC',
		'no_found_rows'  => true,
	) );
	$nhom = array();
	foreach ( $xe as $p ) {
		$terms = get_the_terms( $p->ID, 'hang_xe' );
		$hang  = 'Khác';
		if ( $terms && ! is_wp_error( $terms ) ) {
			$t = $terms[0];
			while ( $t->parent ) {
				$cha = get_term( $t->parent, 'hang_xe' );
				if ( ! $cha || is_wp_error( $cha ) ) {
					break;
				}
				$t = $cha;
			}
			$hang = $t->name;
		}
		$nhom[ $hang ][] = $p;
	}
	ksort( $nhom );
	$so_xe = count( $xe );

	$o   = array();
	$o[] = '# SK Ambient Light';
	$o[] = '';
	$o[] = '> SK Ambient Light là LED nội thất ô tô ốp thay zin theo từng dòng xe: không cắt chích dây, đổi màu qua app và nút bấm, lắp đặt tại hệ thống đại lý SK toàn quốc. Bảo hành 24 tháng tính từ ngày kích hoạt. Hotline và Zalo: 0868 055 555.';
	$o[] = '';
	$o[] = 'Website này có ' . $so_xe . ' mẫu xe của các hãng ' . implode( ', ', array_keys( $nhom ) ) . '. Mỗi mẫu xe có một trang riêng với các kiểu lắp (ốp theo xe, dòng dùng chung S2Pro và S3Pro), các gói và giá. Giá hiển thị trên từng trang mẫu xe là giá đã gồm lắp đặt tại đại lý. Đèn điều khiển bằng nút bấm và ứng dụng SK Light qua Bluetooth.';
	$o[] = '';
	$o[] = '## Sản phẩm và đại lý';
	$o[] = '- [Mẫu xe](' . home_url( '/mau-xe/' ) . '): danh sách mẫu xe được hỗ trợ, theo hãng và dòng xe';
	$o[] = '- [Đại lý](' . home_url( '/dai-ly/' ) . '): địa chỉ, số điện thoại, giờ mở cửa các đại lý lắp đặt, lọc theo tỉnh/thành';
	$o[] = '- [Catalog phụ kiện](https://catalog.sklight.vn/): phụ kiện và trải nghiệm 3D chi tiết sản phẩm';
	$o[] = '';
	$o[] = '## Dịch vụ cho khách';
	$o[] = '- [Đặt lịch lắp đặt](' . home_url( '/dat-lich/' ) . '): hẹn lịch lắp tại đại lý';
	$o[] = '- [Kích hoạt bảo hành](' . home_url( '/kich-hoat-bao-hanh/' ) . '): nhập mã trên hộp để kích hoạt bảo hành 24 tháng và nhận mã kích hoạt app';
	$o[] = '- [Hướng dẫn sử dụng](' . home_url( '/huong-dan-su-dung/' ) . '): cách dùng app và nút bấm đổi màu đèn';
	$o[] = '';
	foreach ( $nhom as $hang => $ds ) {
		$o[] = '## Mẫu xe ' . $hang;
		foreach ( $ds as $p ) {
			$o[] = '- [' . wp_strip_all_tags( get_the_title( $p ) ) . '](' . get_permalink( $p ) . ')';
		}
		$o[] = '';
	}
	$o[] = '## Thông tin khác';
	$o[] = '- [Tin tức](' . home_url( '/tin-tuc/' ) . '): bài viết, kinh nghiệm';
	$o[] = '- [Liên hệ](' . home_url( '/lien-he/' ) . ')';
	$o[] = '- [Chính sách bảo mật](' . home_url( '/chinh-sach-bao-mat/' ) . ')';
	$o[] = '- [Điều khoản sử dụng](' . home_url( '/dieu-khoan-su-dung/' ) . ')';
	$o[] = '';
	$o[] = '## Optional';
	$o[] = '- [Sơ đồ trang web](' . home_url( '/wp-sitemap.xml' ) . ')';
	return implode( "\n", $o ) . "\n";
}

add_action( 'parse_request', function () {
	$duong = wp_parse_url( isset( $_SERVER['REQUEST_URI'] ) ? wp_unslash( $_SERVER['REQUEST_URI'] ) : '', PHP_URL_PATH ); // phpcs:ignore
	if ( '/llms.txt' !== $duong ) {
		return;
	}
	$txt = get_transient( 'skb_llms_txt' );
	if ( false === $txt ) {
		$txt = skb_llms_txt();
		set_transient( 'skb_llms_txt', $txt, DAY_IN_SECONDS );
	}
	status_header( 200 );
	header( 'Content-Type: text/plain; charset=utf-8' );
	header( 'X-Robots-Tag: noindex' );
	header( 'Cache-Control: public, max-age=3600' );
	echo $txt; // phpcs:ignore WordPress.Security.EscapeOutput -- văn bản thuần, tự sinh từ tiêu đề và đường dẫn.
	exit;
}, 0 );

/* Đăng, sửa hay gỡ mẫu xe thì sinh lại llms.txt. */
add_action( 'save_post_mau_xe', function () {
	delete_transient( 'skb_llms_txt' );
} );
