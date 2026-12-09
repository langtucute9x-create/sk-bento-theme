<?php
/**
 * Bài viết (bản tiếng Việt và bản dịch /en/{slug}/…)
 */
get_header();
while ( have_posts() ) :
	the_post();
	// Bản nước ngoài chỉ tới được đây khi bài đã có bản dịch đang hiện (da-ngu.php chuyển 302 các bài khác về bản Việt)
	$dich = skb_ngu_ngoai() && function_exists( 'skb_dich_co' ) && skb_dich_co( get_the_ID(), skb_ngu() );
	$tieu = $dich ? skb_dich_get( get_the_ID(), skb_ngu(), 'tieu_de' ) : get_the_title();
	?>
	<div class="page-wrap">
		<article class="page-card">
			<p class="tile-text"><?php echo esc_html( $dich ? get_the_date( 'Y-m-d' ) : get_the_date() ); ?></p>
			<h1><?php echo esc_html( $tieu ); ?></h1>
			<?php if ( has_post_thumbnail() ) : ?><div class="entry" style="margin-bottom:20px"><?php the_post_thumbnail( 'large', $dich ? array( 'alt' => $tieu ) : '' ); ?></div><?php endif; ?>
			<div class="entry"><?php
			if ( $dich ) {
				echo skb_dich_noi_dung( get_the_ID(), skb_ngu() ); // phpcs:ignore -- đã qua the_content và wp_kses_post khi lưu
			} else {
				the_content();
			}
			?></div>
		</article>
	</div>
	<?php
endwhile;
get_footer();
