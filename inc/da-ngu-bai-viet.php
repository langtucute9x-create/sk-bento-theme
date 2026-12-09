<?php
/**
 * Bài viết có bản dịch /en/{slug}/ (rồi zh, ko, th, de, hi) (0.28.0).
 * Nạp bằng require_once sau inc/da-ngu.php (functions.php).
 *
 * Bản dịch nằm trong meta của chính bài tiếng Việt: _skb_dich_{lang}_{tieu_de|noi_dung|tom_tat|seo_title|seo_desc|trang_thai}.
 * trang_thai = 'dang' (cho hiện) | khác (nháp).
 * "Có bản dịch" = bài đã publish, không noindex, trang_thai 'dang', có tiêu đề và nội dung.
 * Chỉ bản dịch như vậy mới có địa chỉ /{lang}/{slug}/, hreflang, ô chọn ngôn ngữ, sitemap và Article / FAQPage.
 * Bài chưa dịch hoặc còn nháp: /{lang}/{slug}/ chuyển 302 về bản tiếng Việt (skb_ngu_dich_duoc() trong da-ngu.php).
 * Giai đoạn 1: slug giữ nguyên tiếng Việt dưới tiền tố ngôn ngữ.
 * Ghi bản dịch: REST (Javis) hoặc update_post_meta. Chữ nhãn của khung bài viết nằm trong inc/da-ngu-tu-dien.php.
 */
defined( 'ABSPATH' ) || exit;

function skb_dich_truong() {
	return array( 'tieu_de', 'noi_dung', 'tom_tat', 'seo_title', 'seo_desc', 'trang_thai' );
}

/* 1. Lưu trữ: meta trên bài, ghi được qua REST (cần quyền sửa bài) */
add_action( 'init', function () {
	foreach ( skb_ngu_ma_ngoai() as $l ) {
		foreach ( skb_dich_truong() as $t ) {
			register_post_meta( 'post', "_skb_dich_{$l}_{$t}", array(
				'type'              => 'string',
				'single'            => true,
				'default'           => '',
				'show_in_rest'      => true,
				'sanitize_callback' => 'noi_dung' === $t ? 'wp_kses_post' : 'sanitize_text_field',
				'auth_callback'     => function ( $allowed, $key, $post_id ) {
					return current_user_can( 'edit_post', $post_id );
				},
			) );
		}
	}
}, 20 );

function skb_dich_get( $id, $l, $t ) {
	return (string) get_post_meta( $id, "_skb_dich_{$l}_{$t}", true );
}

/** Bài $id có bản dịch đang hiện bằng ngôn ngữ $l không */
function skb_dich_co( $id, $l ) {
	if ( ! $id || 'vi' === $l || 'publish' !== get_post_status( $id ) || 'post' !== get_post_type( $id ) || get_post_meta( $id, '_skb_seo_noindex', true ) ) {
		return false;
	}
	return 'dang' === skb_dich_get( $id, $l, 'trang_thai' )
		&& '' !== trim( skb_dich_get( $id, $l, 'tieu_de' ) )
		&& '' !== trim( wp_strip_all_tags( skb_dich_get( $id, $l, 'noi_dung' ) ) );
}

/** Các ngôn ngữ nước ngoài mà bài $id đã có bản dịch đang hiện */
function skb_dich_ds( $id ) {
	return array_values( array_filter( skb_ngu_ma_ngoai(), function ( $l ) use ( $id ) {
		return skb_dich_co( $id, $l );
	} ) );
}

/** Các bài đã dịch sang $l, cho sitemap: mảng ID */
function skb_dich_bai_ids( $l ) {
	$ids = get_posts( array(
		'post_type'      => 'post',
		'post_status'    => 'publish',
		'posts_per_page' => -1,
		'fields'         => 'ids',
		'orderby'        => 'ID',
		'order'          => 'ASC',
		'meta_key'       => "_skb_dich_{$l}_trang_thai", // phpcs:ignore
		'meta_value'     => 'dang', // phpcs:ignore
	) );
	return array_values( array_filter( $ids, function ( $id ) use ( $l ) {
		return skb_dich_co( $id, $l );
	} ) );
}

/* 2. Đường dẫn: /en/{slug-tiếng-Việt}/ . da-ngu.php đã bỏ tiền tố /en trước khi WordPress đọc đường dẫn nên không cần luật rewrite.
 * Chỉ thêm tiền tố cho bài ĐÃ có bản dịch ở ngôn ngữ đang xem; bài chưa dịch giữ link tiếng Việt. */
add_filter( 'post_link', function ( $url, $post ) {
	return ( skb_ngu_dang_them() && skb_dich_co( $post->ID, skb_ngu() ) ) ? skb_ngu_url( $url ) : $url;
}, 20, 2 );

/** Bài đơn đang xem có bản dịch không: bản nước ngoài thì xét đúng ngôn ngữ đang xem, bản Việt thì xét có ngôn ngữ nào không */
function skb_dich_bai_dich_duoc() {
	$id = get_queried_object_id();
	return skb_ngu_ngoai() ? skb_dich_co( $id, skb_ngu() ) : (bool) skb_dich_ds( $id );
}

/** Các ngôn ngữ in hreflang và hiện trong ô chọn ngôn ngữ.
 * Bài đã có bản dịch: chỉ vi + ngôn ngữ có bản dịch đang hiện.
 * Bài chưa dịch: giữ như cũ (đủ 7 ngôn ngữ trong ô chọn, trỏ về trang chủ từng ngôn ngữ); hreflang không in vì da-ngu.php coi trang này không có bản dịch. */
function skb_dich_ngu_hien() {
	if ( is_singular( 'post' ) ) {
		$ds = skb_dich_ds( get_queried_object_id() );
		if ( $ds ) {
			return array_merge( array( 'vi' ), $ds );
		}
	}
	return array_keys( skb_ngu_ds() );
}

/* 3. SEO: tiêu đề và mô tả bản dịch (gọi từ skb_ngu_title() và skb_ngu_mo_ta() trong da-ngu.php) */
function skb_dich_title() {
	$id = get_queried_object_id();
	$l  = skb_ngu();
	$t  = trim( skb_dich_get( $id, $l, 'seo_title' ) );
	if ( '' === $t ) {
		$h = trim( skb_dich_get( $id, $l, 'tieu_de' ) );
		$t = mb_strlen( $h . ' | SK Ambient Light' ) <= 60 ? $h . ' | SK Ambient Light' : $h;
	}
	return $t;
}

function skb_dich_mo_ta() {
	$id = get_queried_object_id();
	$l  = skb_ngu();
	$d  = trim( skb_dich_get( $id, $l, 'seo_desc' ) );
	if ( '' === $d ) {
		$d = trim( skb_dich_get( $id, $l, 'tom_tat' ) );
	}
	if ( '' === $d ) {
		$d = wp_trim_words( wp_strip_all_tags( skb_dich_get( $id, $l, 'noi_dung' ) ), 28, '…' );
	}
	return trim( preg_replace( '/\s+/u', ' ', $d ) );
}

/* 4. Nội dung bản dịch: qua bộ lọc the_content; liên kết nội bộ tới trang chủ / mẫu xe / hãng xe / bài đã dịch thì thêm tiền tố ngôn ngữ */
function skb_dich_noi_dung( $id, $l ) {
	$html = apply_filters( 'the_content', skb_dich_get( $id, $l, 'noi_dung' ) );
	$goc  = skb_ngu_goc();
	return preg_replace_callback( '#href="(' . preg_quote( $goc, '#' ) . '[^"]*)"#', function ( $m ) use ( $l ) {
		$url = html_entity_decode( $m[1] );
		$p   = (string) wp_parse_url( $url, PHP_URL_PATH );
		if ( '' === $p || '/' === $p || 0 === strpos( $p, '/mau-xe/' ) || 0 === strpos( $p, '/hang-xe/' ) ) {
			return 'href="' . esc_url( skb_ngu_url( $url, $l ) ) . '"';
		}
		$pid = url_to_postid( $url );
		if ( $pid && skb_dich_co( $pid, $l ) ) {
			return 'href="' . esc_url( skb_ngu_url( $url, $l ) ) . '"';
		}
		return $m[0];
	}, $html );
}

/* 5. Dữ liệu cấu trúc: Article + BreadcrumbList (+ FAQPage khi nội dung có mục hỏi đáp).
 * Chỉ in cho bản dịch (bản tiếng Việt của bài chưa in, chờ quyết định riêng). Không có aggregateRating, review. */
function skb_ld_faq_tach( $html ) {
	if ( '' === trim( $html ) || ! class_exists( 'DOMDocument' ) ) {
		return array();
	}
	$d = new DOMDocument();
	libxml_use_internal_errors( true );
	$d->loadHTML( '<?xml encoding="utf-8" ?><body>' . $html . '</body>' );
	libxml_clear_errors();
	$body = $d->getElementsByTagName( 'body' )->item( 0 );
	$out  = array();
	$in   = false;
	foreach ( $body ? $body->childNodes : array() as $n ) {
		if ( ! ( $n instanceof DOMElement ) ) {
			continue;
		}
		$tag = strtolower( $n->nodeName );
		if ( 'h2' === $tag || 'h3' === $tag ) {
			$in = (bool) preg_match( '/(faq|frequently asked|câu hỏi thường gặp|häufig gestellte|常见问题|자주 묻는|คำถามที่พบบ่อย|अक्सर पूछे)/iu', $n->textContent );
			continue;
		}
		if ( $in && 'p' === $tag ) {
			$s = $n->getElementsByTagName( 'strong' )->item( 0 );
			if ( $s && $n->getElementsByTagName( 'br' )->item( 0 ) ) {
				$q = trim( $s->textContent );
				$a = trim( preg_replace( '/^\s*' . preg_quote( $q, '/' ) . '\s*/u', '', $n->textContent ) );
				if ( '' !== $q && '' !== $a ) {
					$out[] = array( $q, $a );
				}
			}
		}
	}
	return $out;
}

function skb_ld_bai_viet( $id, $l ) {
	$ds   = skb_ngu_ds();
	$tieu = skb_dich_get( $id, $l, 'tieu_de' );
	$html = skb_dich_get( $id, $l, 'noi_dung' );
	$url  = skb_ngu_url( skb_ngu_tat( function () use ( $id ) { return get_permalink( $id ); } ), $l );
	$goc  = trailingslashit( skb_ngu_goc() );
	$mota = skb_dich_mo_ta();
	$art  = array(
		'@context'         => 'https://schema.org',
		'@type'            => 'Article',
		'@id'              => $url . '#article',
		'headline'         => mb_substr( wp_strip_all_tags( $tieu ), 0, 110 ),
		'inLanguage'       => $ds[ $l ]['hl'],
		'mainEntityOfPage' => $url,
		'datePublished'    => get_post_time( 'c', false, $id ),
		'dateModified'     => get_post_modified_time( 'c', false, $id ),
		'author'           => array( '@type' => 'Organization', '@id' => $goc . '#organization', 'name' => 'SK Ambient Light' ),
		'publisher'        => array( '@type' => 'Organization', '@id' => $goc . '#organization', 'name' => 'SK Ambient Light' ),
	);
	if ( '' !== $mota ) {
		$art['description'] = $mota;
	}
	if ( has_post_thumbnail( $id ) ) {
		$s = wp_get_attachment_image_src( get_post_thumbnail_id( $id ), 'large' );
		if ( $s ) {
			$art['image'] = array( $s[0] );
		}
	}
	$out = array( $art );
	$bc  = array( array( skb__( 'Trang chủ', $l ), $goc . $l . '/' ), array( $tieu, $url ) );
	$li  = array();
	foreach ( $bc as $i => $b ) {
		$li[] = array( '@type' => 'ListItem', 'position' => $i + 1, 'name' => wp_strip_all_tags( $b[0] ), 'item' => $b[1] );
	}
	$out[] = array( '@context' => 'https://schema.org', '@type' => 'BreadcrumbList', 'itemListElement' => $li );
	$faq   = skb_ld_faq_tach( apply_filters( 'the_content', $html ) );
	if ( $faq ) {
		$me = array();
		foreach ( $faq as $f ) {
			$me[] = array( '@type' => 'Question', 'name' => $f[0], 'acceptedAnswer' => array( '@type' => 'Answer', 'text' => $f[1] ) );
		}
		$out[] = array( '@context' => 'https://schema.org', '@type' => 'FAQPage', 'mainEntity' => $me );
	}
	return $out;
}

add_action( 'wp_head', function () {
	if ( ! skb_ngu_ngoai() || ! is_singular( 'post' ) || ! skb_dich_co( get_queried_object_id(), skb_ngu() ) ) {
		return;
	}
	foreach ( skb_ld_bai_viet( get_queried_object_id(), skb_ngu() ) as $ld ) {
		skb_ld_in( $ld );
	}
}, 3 );
