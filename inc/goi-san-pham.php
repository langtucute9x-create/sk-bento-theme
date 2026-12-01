<?php
/**
 * Gói / biến thể của mẫu xe (ví dụ: 18 chi tiết, 22 chi tiết, Vành loa).
 * Lưu ở meta _skb_goi: danh sách { ten, gia, goc, anh, mo_ta }. Giá "từ" (_skb_gia) tự lấy gói rẻ nhất.
 */
defined( 'ABSPATH' ) || exit;

/** Danh sách gói đã chuẩn hoá của một mẫu xe. */
function skb_goi( $post_id = 0 ) {
	$raw = get_post_meta( $post_id ? $post_id : get_the_ID(), '_skb_goi', true );
	$raw = is_string( $raw ) ? json_decode( $raw, true ) : $raw;
	$out = array();
	foreach ( is_array( $raw ) ? $raw : array() as $g ) {
		$ten = isset( $g['ten'] ) ? trim( (string) $g['ten'] ) : '';
		if ( '' === $ten ) {
			continue;
		}
		$out[] = array(
			'ten'   => $ten,
			'gia'   => isset( $g['gia'] ) ? max( 0, (int) $g['gia'] ) : 0,
			'goc'   => isset( $g['goc'] ) ? max( 0, (int) $g['goc'] ) : 0,
			'anh'   => isset( $g['anh'] ) ? (int) $g['anh'] : 0,
			'mo_ta' => isset( $g['mo_ta'] ) ? trim( (string) $g['mo_ta'] ) : '',
		);
	}
	return $out;
}

/** 10700000 → "10.700.000đ" */
function skb_tien( $v ) {
	return $v > 0 ? number_format( (float) $v, 0, ',', '.' ) . 'đ' : '';
}

/** Lưu gói và cập nhật giá "từ" của mẫu xe. */
function skb_goi_luu( $post_id, $goi ) {
	$clean = array();
	foreach ( (array) $goi as $g ) {
		$ten = sanitize_text_field( isset( $g['ten'] ) ? $g['ten'] : '' );
		if ( '' === $ten ) {
			continue;
		}
		$clean[] = array(
			'ten'   => $ten,
			'gia'   => (int) preg_replace( '/\D/', '', (string) ( isset( $g['gia'] ) ? $g['gia'] : '' ) ),
			'goc'   => (int) preg_replace( '/\D/', '', (string) ( isset( $g['goc'] ) ? $g['goc'] : '' ) ),
			'anh'   => absint( isset( $g['anh'] ) ? $g['anh'] : 0 ),
			'mo_ta' => sanitize_text_field( isset( $g['mo_ta'] ) ? $g['mo_ta'] : '' ),
		);
	}
	if ( ! $clean ) {
		delete_post_meta( $post_id, '_skb_goi' );
		return $clean;
	}
	update_post_meta( $post_id, '_skb_goi', wp_slash( wp_json_encode( $clean, JSON_UNESCAPED_UNICODE ) ) );
	if ( function_exists( 'skb_cache_xoa' ) ) {
		skb_cache_xoa();
	}
	$min = null;
	foreach ( $clean as $g ) {
		if ( $g['gia'] > 0 && ( null === $min || $g['gia'] < $min['gia'] ) ) {
			$min = $g;
		}
	}
	if ( $min ) {
		update_post_meta( $post_id, '_skb_gia', (string) $min['gia'] );
		update_post_meta( $post_id, '_skb_gia_goc', $min['goc'] ? (string) $min['goc'] : '' );
	}
	return $clean;
}

/* ---------- Trang sửa mẫu xe: khung "Giá và gói sản phẩm" ---------- */
add_action( 'add_meta_boxes_mau_xe', function () {
	add_meta_box( 'skb_goi_box', 'Giá và gói sản phẩm', 'skb_goi_box', 'mau_xe', 'normal', 'high' );
} );

add_action( 'admin_enqueue_scripts', function ( $hook ) {
	if ( in_array( $hook, array( 'post.php', 'post-new.php' ), true ) && 'mau_xe' === get_current_screen()->post_type ) {
		wp_enqueue_media();
	}
} );

function skb_goi_box( $post ) {
	wp_nonce_field( 'skb_goi_save', 'skb_goi_nonce' );
	$goi = skb_goi( $post->ID );
	$gia = get_post_meta( $post->ID, '_skb_gia', true );
	$goc = get_post_meta( $post->ID, '_skb_gia_goc', true );
	?>
	<style>
		.skb-goi-tb{width:100%;border-collapse:collapse}.skb-goi-tb th{text-align:left;font-weight:600;padding:6px 4px}.skb-goi-tb td{padding:6px 4px;vertical-align:top}
		.skb-goi-tb input[type=text]{width:100%}.skb-goi-img{width:56px;height:56px;border:1px dashed #c3c4c7;border-radius:6px;background:#f6f7f7 center/cover no-repeat;cursor:pointer;display:block}
		.skb-goi-act button{margin:0 2px 4px 0}
	</style>
	<p><strong>Mẫu có nhiều gói</strong> (ví dụ 18 chi tiết, 22 chi tiết, vành loa): thêm từng gói bên dưới. Khách chọn gói trên trang, giá và ảnh đổi theo gói. Giá "từ" tự lấy gói rẻ nhất.</p>
	<table class="skb-goi-tb">
		<thead><tr><th style="width:64px">Ảnh</th><th>Tên gói *</th><th style="width:130px">Giá bán (đ)</th><th style="width:130px">Giá gốc (đ)</th><th>Ghi chú ngắn</th><th style="width:96px"></th></tr></thead>
		<tbody id="skb-goi-rows">
		<?php foreach ( array_merge( $goi, array( array( 'ten' => '', 'gia' => '', 'goc' => '', 'anh' => 0, 'mo_ta' => '' ) ) ) as $i => $g ) : $src = $g['anh'] ? wp_get_attachment_image_url( $g['anh'], 'thumbnail' ) : ''; ?>
			<tr class="skb-goi-row">
				<td><a class="skb-goi-img" href="#" title="Chọn ảnh" style="<?php echo $src ? 'background-image:url(' . esc_url( $src ) . ')' : ''; ?>"></a><input type="hidden" data-k="anh" value="<?php echo esc_attr( (string) $g['anh'] ); ?>"></td>
				<td><input type="text" data-k="ten" value="<?php echo esc_attr( $g['ten'] ); ?>" placeholder="Ví dụ: 22 chi tiết"></td>
				<td><input type="text" data-k="gia" inputmode="numeric" value="<?php echo esc_attr( $g['gia'] ? number_format( (float) $g['gia'], 0, ',', '.' ) : '' ); ?>"></td>
				<td><input type="text" data-k="goc" inputmode="numeric" value="<?php echo esc_attr( $g['goc'] ? number_format( (float) $g['goc'], 0, ',', '.' ) : '' ); ?>"></td>
				<td><input type="text" data-k="mo_ta" value="<?php echo esc_attr( $g['mo_ta'] ); ?>" placeholder="Không bắt buộc"></td>
				<td class="skb-goi-act"><button type="button" class="button-link" data-a="up" aria-label="Lên">↑</button><button type="button" class="button-link" data-a="down" aria-label="Xuống">↓</button><button type="button" class="button-link button-link-delete" data-a="del">Xoá</button></td>
			</tr>
		<?php endforeach; ?>
		</tbody>
	</table>
	<p><button type="button" class="button" id="skb-goi-add">+ Thêm gói</button></p>
	<input type="hidden" name="skb_goi_json" id="skb-goi-json" value="">
	<hr>
	<p><strong>Mẫu chỉ có một giá</strong> (không có gói):
		Giá bán <input type="text" name="skb_gia" inputmode="numeric" value="<?php echo esc_attr( $gia ? number_format( (float) $gia, 0, ',', '.' ) : '' ); ?>" style="width:140px">đ
		&nbsp; Giá gốc <input type="text" name="skb_gia_goc" inputmode="numeric" value="<?php echo esc_attr( $goc ? number_format( (float) $goc, 0, ',', '.' ) : '' ); ?>" style="width:140px">đ
		<br><span class="description">Khi có gói, hai ô này tự lấy theo gói rẻ nhất.</span></p>
	<script>
	(function () {
		var body = document.getElementById('skb-goi-rows'), out = document.getElementById('skb-goi-json');
		var tpl = body.lastElementChild.cloneNode(true);
		function collect() {
			var list = [];
			body.querySelectorAll('.skb-goi-row').forEach(function (tr) {
				var g = {}; tr.querySelectorAll('[data-k]').forEach(function (i) { g[i.dataset.k] = i.value; });
				if (g.ten && g.ten.trim()) list.push(g);
			});
			out.value = JSON.stringify(list);
		}
		document.getElementById('skb-goi-add').addEventListener('click', function () { body.appendChild(tpl.cloneNode(true)); });
		body.addEventListener('click', function (e) {
			var b = e.target.closest('[data-a], .skb-goi-img'); if (!b) return;
			e.preventDefault();
			var tr = b.closest('tr');
			if (b.classList.contains('skb-goi-img')) {
				var f = wp.media({ title: 'Ảnh của gói', multiple: false, library: { type: 'image' } });
				f.on('select', function () {
					var a = f.state().get('selection').first().toJSON();
					tr.querySelector('[data-k=anh]').value = a.id;
					b.style.backgroundImage = 'url(' + ((a.sizes && a.sizes.thumbnail) ? a.sizes.thumbnail.url : a.url) + ')';
					collect();
				});
				f.open(); return;
			}
			if (b.dataset.a === 'del') { tr.remove(); if (!body.children.length) body.appendChild(tpl.cloneNode(true)); }
			if (b.dataset.a === 'up' && tr.previousElementSibling) body.insertBefore(tr, tr.previousElementSibling);
			if (b.dataset.a === 'down' && tr.nextElementSibling) body.insertBefore(tr.nextElementSibling, tr);
		});
		// Trình soạn khối đọc thẳng giá trị ô ẩn khi bấm Cập nhật, nên cập nhật ô ẩn sau mỗi thay đổi.
		body.addEventListener('input', collect); body.addEventListener('change', collect);
		new MutationObserver(collect).observe(body, { childList: true, subtree: true, attributes: true, attributeFilter: ['style'] });
		collect();
	})();
	</script>
	<?php
}

add_action( 'save_post_mau_xe', function ( $post_id ) {
	if ( ! isset( $_POST['skb_goi_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['skb_goi_nonce'] ) ), 'skb_goi_save' ) ) {
		return;
	}
	if ( ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) || ! current_user_can( 'edit_post', $post_id ) ) {
		return;
	}
	$list = json_decode( wp_unslash( isset( $_POST['skb_goi_json'] ) ? $_POST['skb_goi_json'] : '[]' ), true ); // phpcs:ignore
	$saved = skb_goi_luu( $post_id, is_array( $list ) ? $list : array() );
	if ( ! $saved ) {
		foreach ( array( 'skb_gia' => '_skb_gia', 'skb_gia_goc' => '_skb_gia_goc' ) as $f => $k ) {
			if ( isset( $_POST[ $f ] ) ) {
				$v = preg_replace( '/\D/', '', sanitize_text_field( wp_unslash( $_POST[ $f ] ) ) );
				update_post_meta( $post_id, $k, $v );
			}
		}
	}
} );

/**
 * Tách mô tả gói thành từng món để hiện dạng danh sách gọn.
 * "' 4 LED cánh cửa ( 1 LED / cánh cửa ) 2 LED taplo 4 đèn gầm ghế" → ["4 LED cánh cửa (1 LED / cánh cửa)", "2 LED taplo", "4 đèn gầm ghế"]
 */
function skb_goi_muc( $mo_ta ) {
	$s = trim( preg_replace( '/\s+/u', ' ', (string) $mo_ta ) );
	$s = trim( preg_replace( '/^[\'"‘’“”`\-–•,;:.\s]+/u', '', $s ) );
	if ( '' === $s ) {
		return array();
	}
	$s     = preg_replace( array( '/\(\s+/u', '/\s+\)/u' ), array( '(', ')' ), $s );
	$parts = preg_split( '/\s*[,;•]\s*(?=\d)|\s+(?=\d+\s*(?:LED|led|Led|đèn|Đèn|bộ|Bộ|cái|chi tiết)\b)(?![^()]*\))/u', $s );
	$out   = array();
	foreach ( (array) $parts as $p ) {
		$p = trim( $p, " \t,;." );
		if ( '' !== $p ) {
			$out[] = function_exists( 'mb_strtoupper' ) ? mb_strtoupper( mb_substr( $p, 0, 1 ) ) . mb_substr( $p, 1 ) : ucfirst( $p );
		}
	}
	return $out;
}


/* ---------- 0.26.1 — REST cho Javis: đọc danh sách gói và gắn ảnh cho từng gói ----------
 * GET  /wp-json/skb/v1/mau-xe/<id>/goi      → các gói của xe (số thứ tự, tên, giá, ảnh) và kiểu lắp của xe.
 * POST /wp-json/skb/v1/mau-xe/<id>/goi-anh  { "goi": 2, "ten": "27 Chi tiết", "anh": 1234 }
 *      → CHỈ đổi ảnh của gói số 2 (anh = ID ảnh trong Thư viện; 0 = bỏ ảnh). Không đụng tên, giá, mô tả.
 *      "ten" phải khớp tên gói đang lưu (chống gắn nhầm khi thứ tự gói đã đổi).
 * Quyền: người sửa được mẫu xe đó (Biên tập viên trở lên). */
add_action( 'rest_api_init', function () {
	$quyen = function ( $req ) {
		$id = (int) $req['id'];
		return 'mau_xe' === get_post_type( $id ) && current_user_can( 'edit_post', $id );
	};
	register_rest_route( 'skb/v1', '/mau-xe/(?P<id>\d+)/goi', array(
		'methods'             => 'GET',
		'permission_callback' => $quyen,
		'callback'            => function ( $req ) {
			$id  = (int) $req['id'];
			$out = array();
			foreach ( skb_goi( $id ) as $i => $g ) {
				$out[] = array(
					'goi'     => $i + 1,
					'ten'     => $g['ten'],
					'gia'     => $g['gia'],
					'goc'     => $g['goc'],
					'mo_ta'   => $g['mo_ta'],
					'anh'     => $g['anh'],
					'anh_url' => $g['anh'] ? (string) wp_get_attachment_image_url( $g['anh'], 'large' ) : '',
				);
			}
			$dc = function_exists( 'skb_dc_cho_xe' ) ? skb_dc_cho_xe( skb_goi( $id ) ) : null;
			return array(
				'id'       => $id,
				'link'     => get_permalink( $id ),
				'kieu_lap' => $dc ? ( 'chung' === $dc['kieu'] ? array( 's2pro', 's3pro' ) : array( 'rieng', 's2pro', 's3pro' ) ) : array(),
				'ghi_chu'  => $dc && 'chung' === $dc['kieu'] ? 'Xe chỉ có dòng dùng chung: ảnh các gói N chi tiết do theme tự lấy, không cần gắn.' : '',
				'goi'      => $out,
			);
		},
	) );
	register_rest_route( 'skb/v1', '/mau-xe/(?P<id>\d+)/goi-anh', array(
		'methods'             => 'POST',
		'permission_callback' => $quyen,
		'callback'            => function ( $req ) {
			$id  = (int) $req['id'];
			$so  = (int) $req->get_param( 'goi' );
			$ten = trim( (string) $req->get_param( 'ten' ) );
			$anh = absint( $req->get_param( 'anh' ) );
			$raw = get_post_meta( $id, '_skb_goi', true );
			$raw = is_string( $raw ) ? json_decode( $raw, true ) : $raw;
			if ( ! is_array( $raw ) || $so < 1 || ! isset( $raw[ $so - 1 ] ) || ! is_array( $raw[ $so - 1 ] ) ) {
				return new WP_Error( 'skb_goi', 'Không có gói số này.', array( 'status' => 404 ) );
			}
			$dang = isset( $raw[ $so - 1 ]['ten'] ) ? trim( (string) $raw[ $so - 1 ]['ten'] ) : '';
			if ( '' === $ten || $ten !== $dang ) {
				return new WP_Error( 'skb_goi_ten', 'Tên gói không khớp gói đang lưu: "' . $dang . '". Đọc lại danh sách gói rồi gửi đúng tên.', array( 'status' => 409 ) );
			}
			if ( $anh && ( 'attachment' !== get_post_type( $anh ) || ! wp_attachment_is_image( $anh ) ) ) {
				return new WP_Error( 'skb_goi_anh', 'ID này không phải ảnh trong Thư viện.', array( 'status' => 400 ) );
			}
			$cu                    = isset( $raw[ $so - 1 ]['anh'] ) ? (int) $raw[ $so - 1 ]['anh'] : 0;
			$raw[ $so - 1 ]['anh'] = $anh;
			update_post_meta( $id, '_skb_goi', wp_slash( wp_json_encode( array_values( $raw ), JSON_UNESCAPED_UNICODE ) ) );
			if ( function_exists( 'skb_cache_xoa' ) ) {
				skb_cache_xoa();
			}
			do_action( 'litespeed_purge_post', $id );
			return array( 'ok' => true, 'id' => $id, 'goi' => $so, 'ten' => $dang, 'anh' => $anh, 'anh_cu' => $cu );
		},
	) );
} );

/* ---------- 0.26.6 — REST cho Javis: gỡ ô "Ốp theo xe" bị xếp nhầm ở xe chỉ dùng chung ----------
 * POST /wp-json/skb/v1/mau-xe/<id>/go-rieng        → ghi
 * POST /wp-json/skb/v1/mau-xe/<id>/go-rieng?thu=1  → chạy thử, chỉ trả kết quả, không ghi
 *
 * Vì sao không xoá _skb_goi: ở xe chỉ dùng chung, _skb_goi chính là danh sách gói S2Pro (N chi tiết);
 * skb_dc_cho_xe() rỗng gói thì trả null và trang mất luôn khối S2Pro/S3Pro.
 * Lỗi thật ở 14 xe (29/11/2026): tên gói gõ chữ "tiết" kiểu dấu tách rời (NFD: ê + dấu sắc riêng),
 * nên mẫu so khớp "N chi tiết" không nhận, xe bị coi là có ô Ốp theo xe dù giá trùng bảng S2Pro.
 * Đường này CHỈ chuẩn hoá chữ của tên gói về dạng dấu liền (NFC). Chữ hiện ra trên trang không đổi;
 * giá, giá gốc, ảnh, mô tả, thứ tự gói và mọi meta khác giữ nguyên.
 * Chỉ ghi khi sau chuẩn hoá xe khớp hẳn bảng S2Pro (kiểu "chung"). Xe có ô Ốp theo xe thật thì từ chối (409).
 * Quyền: người sửa được mẫu xe đó (Biên tập viên trở lên). */

/** Chuẩn hoá chữ về dạng dấu liền (NFC). Không có intl thì ghép tay các chữ hay gặp trong tên gói. */
function skb_goi_nfc( $s ) {
	$s = (string) $s;
	if ( class_exists( 'Normalizer' ) ) {
		$n = Normalizer::normalize( $s, Normalizer::FORM_C );
		return false === $n ? $s : $n;
	}
	return strtr( $s, array(
		"e\u{0302}\u{0301}" => 'ế',
		"E\u{0302}\u{0301}" => 'Ế',
		"\u{00EA}\u{0301}"  => 'ế',
		"\u{00CA}\u{0301}"  => 'Ế',
	) );
}

add_action( 'rest_api_init', function () {
	register_rest_route( 'skb/v1', '/mau-xe/(?P<id>\d+)/go-rieng', array(
		'methods'             => 'POST',
		'permission_callback' => function ( $req ) {
			return current_user_can( 'edit_post', (int) $req['id'] );
		},
		'callback'            => function ( $req ) {
			$id  = (int) $req['id'];
			$thu = (bool) $req->get_param( 'thu' );
			if ( 'mau_xe' !== get_post_type( $id ) ) {
				return new WP_Error( 'skb_go_rieng', 'Không phải mẫu xe.', array( 'status' => 404 ) );
			}
			if ( ! function_exists( 'skb_dc_cho_xe' ) ) {
				return new WP_Error( 'skb_go_rieng', 'Theme thiếu phần dùng chung (inc/dung-chung.php).', array( 'status' => 500 ) );
			}
			$truoc = skb_goi( $id );
			$dc    = skb_dc_cho_xe( $truoc );
			if ( ! $truoc || ! $dc || 'chung' === $dc['kieu'] ) {
				return new WP_Error( 'skb_go_rieng', 'Xe này không có ô Ốp theo xe để gỡ.', array( 'status' => 400, 'goi' => $truoc ) );
			}
			$raw = get_post_meta( $id, '_skb_goi', true );
			$raw = is_string( $raw ) ? json_decode( $raw, true ) : $raw;
			if ( ! is_array( $raw ) ) {
				return new WP_Error( 'skb_go_rieng', 'Không đọc được dữ liệu gói.', array( 'status' => 500 ) );
			}
			$moi  = $raw;
			$doi  = array();
			foreach ( $moi as $i => $g ) {
				if ( is_array( $g ) && isset( $g['ten'] ) ) {
					$n = skb_goi_nfc( $g['ten'] );
					if ( $n !== (string) $g['ten'] ) {
						$doi[]            = $i + 1;
						$moi[ $i ]['ten'] = $n;
					}
				}
			}
			// Đọc lại theo đúng cách theme đọc, rồi xếp kiểu lắp.
			$sau = array();
			foreach ( $moi as $g ) {
				$ten = is_array( $g ) && isset( $g['ten'] ) ? trim( (string) $g['ten'] ) : '';
				if ( '' !== $ten ) {
					$sau[] = array(
						'ten'   => $ten,
						'gia'   => isset( $g['gia'] ) ? max( 0, (int) $g['gia'] ) : 0,
						'goc'   => isset( $g['goc'] ) ? max( 0, (int) $g['goc'] ) : 0,
						'anh'   => isset( $g['anh'] ) ? (int) $g['anh'] : 0,
						'mo_ta' => isset( $g['mo_ta'] ) ? trim( (string) $g['mo_ta'] ) : '',
					);
				}
			}
			$dc_sau = skb_dc_cho_xe( $sau );
			$kq     = array(
				'id'            => $id,
				'thu'           => $thu,
				'intl'          => class_exists( 'Normalizer' ),
				'kieu_truoc'    => array( 'rieng', 's2pro', 's3pro' ),
				'kieu_sau'      => $dc_sau && 'chung' === $dc_sau['kieu'] ? array( 's2pro', 's3pro' ) : array( 'rieng', 's2pro', 's3pro' ),
				'goi_doi_chu'   => $doi,
				'o_rieng_truoc' => $truoc,
			);
			if ( ! $dc_sau || 'chung' !== $dc_sau['kieu'] ) {
				return new WP_Error( 'skb_go_rieng_that', 'Gói của xe không trùng bảng S2Pro (tên, giá bán, giá niêm yết), tức là ô Ốp theo xe thật. Không gỡ; cần người có quyền WP Admin xem lại.', array( 'status' => 409, 'kq' => $kq ) );
			}
			if ( $thu ) {
				return $kq;
			}
			update_post_meta( $id, '_skb_goi', wp_slash( wp_json_encode( array_values( $moi ), JSON_UNESCAPED_UNICODE ) ) );
			if ( function_exists( 'skb_cache_xoa' ) ) {
				skb_cache_xoa();
			}
			do_action( 'litespeed_purge_post', $id );
			clean_post_cache( $id );
			$kq['ok']       = true;
			$kq['goi_sau']  = skb_goi( $id );
			$kq['kieu_doc'] = 'chung' === ( skb_dc_cho_xe( $kq['goi_sau'] )['kieu'] ?? '' ) ? array( 's2pro', 's3pro' ) : array( 'rieng', 's2pro', 's3pro' );
			return $kq;
		},
	) );
} );

/* ---------- 0.26.9 — REST cho Javis: đọc và gắn bộ ảnh theo kiểu lắp ----------
 * GET  /wp-json/skb/v1/mau-xe/<id>/album
 *      → { rieng: [ID...], s2pro: [...], s3pro: [...] } (rieng = bộ ảnh chính _skb_gallery, tức thẻ "Ốp theo xe").
 * POST /wp-json/skb/v1/mau-xe/<id>/album  { "kieu": "s2pro", "anh": [1204, 226, 1202] }
 *      → thay TOÀN BỘ bộ ảnh của một kiểu lắp, giữ đúng thứ tự gửi lên. "anh": [] = bỏ hết ảnh của kiểu đó.
 *      Thêm "thu": 1 để chạy thử (chỉ trả kết quả, không ghi).
 *      Trả "anh_cu" (danh sách cũ) để quay lại được: gửi lại đúng danh sách đó.
 * Ghi đúng các meta mà hộp "Bộ ảnh" và hộp "Dòng dùng chung" trong trang sửa xe đang dùng, nên người sửa tay vẫn thấy và sửa được như cũ.
 * Không đụng gói, giá, ảnh gói, nội dung hay meta khác.
 * Quyền: người sửa được mẫu xe đó (Biên tập viên trở lên). */
function skb_album_meta_key( $kieu ) {
	$map = array(
		'rieng' => '_skb_gallery',
		's2pro' => '_skb_dc_anh_s2pro',
		's3pro' => '_skb_dc_anh_s3pro',
	);
	return $map[ $kieu ] ?? '';
}

function skb_album_doc( $id, $kieu ) {
	$ids = array_map( 'absint', explode( ',', (string) get_post_meta( $id, skb_album_meta_key( $kieu ), true ) ) );
	return array_values( array_filter( $ids ) );
}

add_action( 'rest_api_init', function () {
	$quyen = function ( $req ) {
		$id = (int) $req['id'];
		return 'mau_xe' === get_post_type( $id ) && current_user_can( 'edit_post', $id );
	};
	register_rest_route( 'skb/v1', '/mau-xe/(?P<id>\d+)/album', array(
		array(
			'methods'             => 'GET',
			'permission_callback' => $quyen,
			'callback'            => function ( $req ) {
				$id  = (int) $req['id'];
				$out = array( 'id' => $id, 'link' => get_permalink( $id ) );
				foreach ( array( 'rieng', 's2pro', 's3pro' ) as $k ) {
					$out[ $k ] = skb_album_doc( $id, $k );
				}
				return $out;
			},
		),
		array(
			'methods'             => 'POST',
			'permission_callback' => $quyen,
			'callback'            => function ( $req ) {
				$id   = (int) $req['id'];
				$kieu = (string) $req->get_param( 'kieu' );
				$key  = skb_album_meta_key( $kieu );
				if ( '' === $key ) {
					return new WP_Error( 'skb_album_kieu', 'Kiểu lắp phải là "rieng", "s2pro" hoặc "s3pro".', array( 'status' => 400 ) );
				}
				$anh = $req->get_param( 'anh' );
				if ( is_string( $anh ) ) {
					$anh = '' === trim( $anh ) ? array() : explode( ',', $anh );
				}
				if ( ! is_array( $anh ) ) {
					return new WP_Error( 'skb_album_anh', 'Thiếu danh sách ảnh ("anh": [ID, ...]).', array( 'status' => 400 ) );
				}
				$ids = array_values( array_unique( array_filter( array_map( 'absint', $anh ) ) ) );
				if ( count( $ids ) > 30 ) {
					return new WP_Error( 'skb_album_nhieu', 'Tối đa 30 ảnh cho một kiểu lắp.', array( 'status' => 400 ) );
				}
				foreach ( $ids as $aid ) {
					if ( 'attachment' !== get_post_type( $aid ) || ! wp_attachment_is_image( $aid ) ) {
						return new WP_Error( 'skb_album_sai', 'ID ' . $aid . ' không phải ảnh trong Thư viện.', array( 'status' => 400 ) );
					}
				}
				$cu = skb_album_doc( $id, $kieu );
				$kq = array( 'ok' => true, 'id' => $id, 'kieu' => $kieu, 'anh' => $ids, 'anh_cu' => $cu, 'thu' => (bool) $req->get_param( 'thu' ) );
				if ( $kq['thu'] ) {
					return $kq;
				}
				if ( $ids ) {
					update_post_meta( $id, $key, implode( ',', $ids ) );
				} else {
					delete_post_meta( $id, $key );
				}
				if ( function_exists( 'skb_cache_xoa' ) ) {
					skb_cache_xoa();
				}
				do_action( 'litespeed_purge_post', $id );
				return $kq;
			},
		),
	) );
} );

/* ---------- 0.27.0 — REST cho Javis: đổi giá bán gói, gắn video thực tế, gắn tấm ốp 3D ----------
 * POST /wp-json/skb/v1/mau-xe/<id>/goi-gia
 *      { "cap": [ { "goi": 3, "ten": "22 chi tiết", "gia_cu": 5900000, "gia_moi": 5400000 }, ... ], "thu": 1 }
 *      → đổi CHỈ giá bán (gia) của từng gói. Mỗi dòng phải khớp số thứ tự, tên và giá cũ đang lưu, sai một thứ thì cả lệnh bị từ chối (409), không ghi gì.
 *      Giá niêm yết (goc), tên, mô tả, ảnh giữ nguyên. Cập nhật luôn giá "từ" của xe như khi lưu ở trang sửa.
 *      "thu": 1 = chạy thử. Trả "cu" (số gói => giá cũ) để quay lại.
 * GET/POST /wp-json/skb/v1/mau-xe/<id>/video  { "links": ["https://youtu.be/...", "https://www.tiktok.com/..."], "thu": 1 }
 *      → ô "Video thực tế" (_skb_video). Chỉ link http(s), bỏ trùng, tối đa 20. Trả "links_cu".
 * GET/POST /wp-json/skb/v1/mau-xe/<id>/tam-op { "anh": [ID, ...], "thu": 1 }
 *      → danh sách ảnh tấm ốp đã tách nền (_skb_tam_op); phải có ít nhất 2 ảnh, hoặc [] để bỏ. Trả "anh_cu".
 * Quyền: người sửa được mẫu xe đó (Biên tập viên trở lên). */
add_action( 'rest_api_init', function () {
	$quyen = function ( $req ) {
		$id = (int) $req['id'];
		return 'mau_xe' === get_post_type( $id ) && current_user_can( 'edit_post', $id );
	};
	$xong  = function ( $id ) {
		if ( function_exists( 'skb_cache_xoa' ) ) {
			skb_cache_xoa();
		}
		delete_transient( 'skb_video_trang_chu' );
		do_action( 'litespeed_purge_post', $id );
	};

	register_rest_route( 'skb/v1', '/mau-xe/(?P<id>\d+)/goi-gia', array(
		'methods'             => 'POST',
		'permission_callback' => $quyen,
		'callback'            => function ( $req ) use ( $xong ) {
			$id  = (int) $req['id'];
			$cap = $req->get_param( 'cap' );
			$raw = get_post_meta( $id, '_skb_goi', true );
			$raw = is_string( $raw ) ? json_decode( $raw, true ) : $raw;
			if ( ! is_array( $cap ) || ! $cap || ! is_array( $raw ) ) {
				return new WP_Error( 'skb_gia_cap', 'Thiếu danh sách "cap" hoặc xe chưa có gói.', array( 'status' => 400 ) );
			}
			$cu    = array();
			$moi   = $raw;
			$daLam = array();
			foreach ( $cap as $c ) {
				$so  = isset( $c['goi'] ) ? (int) $c['goi'] : 0;
				$ten = isset( $c['ten'] ) ? trim( (string) $c['ten'] ) : '';
				$gc  = isset( $c['gia_cu'] ) ? (int) $c['gia_cu'] : -1;
				$gm  = isset( $c['gia_moi'] ) ? (int) $c['gia_moi'] : 0;
				if ( $so < 1 || ! isset( $raw[ $so - 1 ] ) || ! is_array( $raw[ $so - 1 ] ) || isset( $daLam[ $so ] ) ) {
					return new WP_Error( 'skb_gia_goi', 'Không có gói số ' . $so . ' (hoặc gửi trùng).', array( 'status' => 404 ) );
				}
				$dang = isset( $raw[ $so - 1 ]['ten'] ) ? trim( (string) $raw[ $so - 1 ]['ten'] ) : '';
				if ( '' === $ten || $ten !== $dang ) {
					return new WP_Error( 'skb_gia_ten', 'Gói ' . $so . ': tên không khớp "' . $dang . '".', array( 'status' => 409 ) );
				}
				$gia_dang = isset( $raw[ $so - 1 ]['gia'] ) ? (int) preg_replace( '/\D/', '', (string) $raw[ $so - 1 ]['gia'] ) : 0;
				if ( $gc !== $gia_dang ) {
					return new WP_Error( 'skb_gia_cu', 'Gói ' . $so . ': giá cũ không khớp (đang lưu ' . $gia_dang . ').', array( 'status' => 409 ) );
				}
				if ( $gm < 1000000 || $gm > 100000000 ) {
					return new WP_Error( 'skb_gia_moi', 'Gói ' . $so . ': giá mới ngoài khoảng 1-100 triệu.', array( 'status' => 400 ) );
				}
				$daLam[ $so ]          = 1;
				$cu[ $so ]             = $gia_dang;
				$moi[ $so - 1 ]['gia'] = $gm;
			}
			$kq = array( 'ok' => true, 'id' => $id, 'cu' => $cu, 'thu' => (bool) $req->get_param( 'thu' ) );
			if ( $kq['thu'] ) {
				return $kq;
			}
			update_post_meta( $id, '_skb_goi', wp_slash( wp_json_encode( array_values( $moi ), JSON_UNESCAPED_UNICODE ) ) );
			$min = null;
			foreach ( $moi as $g ) {
				$gg = isset( $g['gia'] ) ? (int) preg_replace( '/\D/', '', (string) $g['gia'] ) : 0;
				if ( $gg > 0 && ( null === $min || $gg < $min['gia'] ) ) {
					$min = array(
						'gia' => $gg,
						'goc' => isset( $g['goc'] ) ? (int) preg_replace( '/\D/', '', (string) $g['goc'] ) : 0,
					);
				}
			}
			if ( $min ) {
				update_post_meta( $id, '_skb_gia', (string) $min['gia'] );
				update_post_meta( $id, '_skb_gia_goc', $min['goc'] ? (string) $min['goc'] : '' );
			}
			$xong( $id );
			return $kq;
		},
	) );

	register_rest_route( 'skb/v1', '/mau-xe/(?P<id>\d+)/video', array(
		array(
			'methods'             => 'GET',
			'permission_callback' => $quyen,
			'callback'            => function ( $req ) {
				$id = (int) $req['id'];
				return array( 'id' => $id, 'links' => array_values( array_filter( preg_split( '/\s+/', trim( (string) get_post_meta( $id, '_skb_video', true ) ) ) ) ) );
			},
		),
		array(
			'methods'             => 'POST',
			'permission_callback' => $quyen,
			'callback'            => function ( $req ) use ( $xong ) {
				$id    = (int) $req['id'];
				$links = $req->get_param( 'links' );
				if ( is_string( $links ) ) {
					$links = preg_split( '/\s+/', trim( $links ) );
				}
				if ( ! is_array( $links ) ) {
					return new WP_Error( 'skb_video', 'Thiếu danh sách "links".', array( 'status' => 400 ) );
				}
				$keep = array();
				foreach ( $links as $l ) {
					$l = esc_url_raw( trim( (string) $l ) );
					if ( $l && preg_match( '~^https?://~', $l ) ) {
						$keep[] = $l;
					}
				}
				$keep = array_slice( array_values( array_unique( $keep ) ), 0, 20 );
				$cu   = array_values( array_filter( preg_split( '/\s+/', trim( (string) get_post_meta( $id, '_skb_video', true ) ) ) ) );
				$kq   = array( 'ok' => true, 'id' => $id, 'links' => $keep, 'links_cu' => $cu, 'thu' => (bool) $req->get_param( 'thu' ) );
				if ( $kq['thu'] ) {
					return $kq;
				}
				update_post_meta( $id, '_skb_video', implode( "\n", $keep ) );
				$xong( $id );
				return $kq;
			},
		),
	) );

	register_rest_route( 'skb/v1', '/mau-xe/(?P<id>\d+)/tam-op', array(
		array(
			'methods'             => 'GET',
			'permission_callback' => $quyen,
			'callback'            => function ( $req ) {
				$id = (int) $req['id'];
				return array( 'id' => $id, 'anh' => array_values( array_filter( array_map( 'absint', explode( ',', (string) get_post_meta( $id, '_skb_tam_op', true ) ) ) ) ) );
			},
		),
		array(
			'methods'             => 'POST',
			'permission_callback' => $quyen,
			'callback'            => function ( $req ) use ( $xong ) {
				$id  = (int) $req['id'];
				$anh = $req->get_param( 'anh' );
				if ( is_string( $anh ) ) {
					$anh = '' === trim( $anh ) ? array() : explode( ',', $anh );
				}
				if ( ! is_array( $anh ) ) {
					return new WP_Error( 'skb_tam_op', 'Thiếu danh sách "anh".', array( 'status' => 400 ) );
				}
				$ids = array_values( array_unique( array_filter( array_map( 'absint', $anh ) ) ) );
				if ( $ids && count( $ids ) < 2 ) {
					return new WP_Error( 'skb_tam_op_it', 'Cần ít nhất 2 ảnh tấm ốp (hoặc [] để bỏ).', array( 'status' => 400 ) );
				}
				if ( count( $ids ) > 12 ) {
					return new WP_Error( 'skb_tam_op_nhieu', 'Tối đa 12 ảnh.', array( 'status' => 400 ) );
				}
				foreach ( $ids as $aid ) {
					if ( 'attachment' !== get_post_type( $aid ) || ! wp_attachment_is_image( $aid ) ) {
						return new WP_Error( 'skb_tam_op_sai', 'ID ' . $aid . ' không phải ảnh trong Thư viện.', array( 'status' => 400 ) );
					}
				}
				$cu = array_values( array_filter( array_map( 'absint', explode( ',', (string) get_post_meta( $id, '_skb_tam_op', true ) ) ) ) );
				$kq = array( 'ok' => true, 'id' => $id, 'anh' => $ids, 'anh_cu' => $cu, 'thu' => (bool) $req->get_param( 'thu' ) );
				if ( $kq['thu'] ) {
					return $kq;
				}
				if ( $ids ) {
					update_post_meta( $id, '_skb_tam_op', implode( ',', $ids ) );
				} else {
					delete_post_meta( $id, '_skb_tam_op' );
				}
				$xong( $id );
				return $kq;
			},
		),
	) );
} );
