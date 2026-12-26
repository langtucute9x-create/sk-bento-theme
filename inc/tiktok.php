<?php
/**
 * Bộ sưu tập video trên TikTok @sk.ambient.light.luxury (0.28.0):
 *  - trang mẫu xe: nút dẫn tới bộ sưu tập của đúng dòng xe đó, dưới nút Đặt lịch và Gọi;
 *  - trang chủ: khối chọn dòng xe / sản phẩm để mở bộ sưu tập.
 * Thêm bộ sưu tập mới: thêm một dòng ở skb_tt_bo() (số là dãy cuối của link TikTok),
 * rồi thêm đường dẫn mẫu xe ở skb_tt_theo_xe().
 */
defined( 'ABSPATH' ) || exit;

/** Mã => [ tên hiện trên web, số của bộ sưu tập, nhóm ] */
function skb_tt_bo() {
	return array(
		'camry'          => array( 'Toyota Camry', '7270897124605332230', 'Toyota' ),
		'camry-2025'     => array( 'Toyota Camry 2025', '7469853924535585543', 'Toyota' ),
		'altis'          => array( 'Toyota Corolla Altis', '7270892813343099653', 'Toyota' ),
		'corolla-cross'  => array( 'Toyota Corolla Cross', '7278131136981715730', 'Toyota' ),
		'vios'           => array( 'Toyota Vios', '7270890679084681989', 'Toyota' ),
		'fortuner'       => array( 'Toyota Fortuner', '7417890555168148242', 'Toyota' ),
		'innova'         => array( 'Toyota Innova', '7624871128507648786', 'Toyota' ),
		'innova-cross'   => array( 'Toyota Innova Cross', '7624869468031699730', 'Toyota' ),
		'civic-11'       => array( 'Honda Civic Gen 11', '7270892092845837062', 'Honda' ),
		'civic-10'       => array( 'Honda Civic Gen 10', '7305633013197589250', 'Honda' ),
		'crv-2024'       => array( 'Honda CR-V 2024', '7311626720770149122', 'Honda' ),
		'crv'            => array( 'Honda CR-V', '7270889632538069765', 'Honda' ),
		'accord'         => array( 'Honda Accord', '7272949207776889618', 'Honda' ),
		'accord-11'      => array( 'Honda Accord Gen 11', '7333084700623375111', 'Honda' ),
		'hrv'            => array( 'Honda HR-V', '7479837053608233736', 'Honda' ),
		'city'           => array( 'Honda City', '7667809061295508245', 'Honda' ),
		'mazda3-2020'    => array( 'Mazda3 2020-2023', '7270896127152311045', 'Mazda' ),
		'mazda3-2014'    => array( 'Mazda3 2014-2019', '7271827339536648966', 'Mazda' ),
		'cx5-cx8'        => array( 'Mazda CX-5, CX-8', '7270895278136003334', 'Mazda' ),
		'vf3'            => array( 'VinFast VF3', '7523614070402337554', 'VinFast' ),
		'vf5'            => array( 'VinFast VF5', '7523614048040012562', 'VinFast' ),
		'vf6'            => array( 'VinFast VF6', '7597048192802966280', 'VinFast' ),
		'vf7'            => array( 'VinFast VF7', '7523614630578932487', 'VinFast' ),
		'vf8'            => array( 'VinFast VF8', '7523614673789389586', 'VinFast' ),
		'limo-green'     => array( 'VinFast Limo Green, MPV7', '7646370803722373895', 'VinFast' ),
		'elantra-2020'   => array( 'Hyundai Elantra 2020-2024', '7531381756082637576', 'Hyundai' ),
		'elantra'        => array( 'Hyundai Elantra', '7517386415500512008', 'Hyundai' ),
		'creta'          => array( 'Hyundai Creta', '7624899190178466567', 'Hyundai' ),
		'k5'             => array( 'Kia K5', '7517387833452055304', 'Kia' ),
		'ford-next-gen'  => array( 'Ford Ranger, Everest', '7479838412566219528', 'Ford' ),
		'territory'      => array( 'Ford Territory', '7646370590277815048', 'Ford' ),
		'xpander'        => array( 'Mitsubishi Xpander 2022-2024', '7397092463993408274', 'Mitsubishi' ),
		'mg5'            => array( 'MG5', '7403396279086418706', 'MG' ),
		'lexus-es'       => array( 'Lexus ES', '7282737169578429191', 'Lexus' ),
		'lexus-rx'       => array( 'Lexus RX', '7343490350189595410', 'Lexus' ),
		'mercedes-c'     => array( 'Mercedes C-Class', '7282721881877138183', 'Mercedes' ),
		'mercedes-c-2023' => array( 'Mercedes C-Class 2023', '7325660809613937415', 'Mercedes' ),
		'bmw'            => array( 'BMW', '7307073492237765378', 'BMW' ),
		'porsche'        => array( 'Porsche', '7303185995669801730', 'Porsche' ),
		's2pro'          => array( 'LED S2Pro', '7289015358965435144', 'san-pham' ),
		's3pro'          => array( 'LED S3Pro', '7541412555861641991', 'san-pham' ),
		'tran-sao'       => array( 'Trần sao', '7337342774313880338', 'san-pham' ),
		'film'           => array( 'Film SKY Light', '7624899886909623048', 'san-pham' ),
		'loa-trung-tam'  => array( 'Loa trung tâm Burmester', '7635934405802871572', 'san-pham' ),
		'loa-xoay'       => array( 'Loa xoay Burmester 6D', '7681281518547061525', 'san-pham' ),
		'logo-cua'       => array( 'Đèn logo cánh cửa', '7506062556319288082', 'san-pham' ),
		'chan-kinh'      => array( 'LED chân kính', '7474648620897782535', 'san-pham' ),
	);
}

/** Đường dẫn mẫu xe => các bộ sưu tập của xe đó. Chỉ ghi khi chắc đúng đời xe. */
function skb_tt_theo_xe() {
	return array(
		'toyota-camry-2018-2024'                                 => array( 'camry' ),
		'toyota-camry-2025'                                      => array( 'camry-2025' ),
		'toyota-corolla-altis-2022-2025'                         => array( 'altis' ),
		'toyota-corolla-cross-2019-2025'                         => array( 'corolla-cross' ),
		'toyota-vios-2018-2024'                                  => array( 'vios' ),
		'toyota-fortuner-2017-2024'                              => array( 'fortuner' ),
		'led-noi-that-toyota-innova-2016-2023'                   => array( 'innova' ),
		'led-noi-that-toyota-innova-cross-2023-2026'             => array( 'innova-cross' ),
		'honda-civic-gen-11-2021-2025'                           => array( 'civic-11' ),
		'led-vien-noi-that-honda-civic-gen-10-2016-2021'         => array( 'civic-10' ),
		'led-vien-noi-that-honda-crv-2023-2027'                  => array( 'crv-2024' ),
		'led-vien-noi-that-honda-crv-2017-2022'                  => array( 'crv' ),
		'honda-accord-2018-2024'                                 => array( 'accord', 'accord-11' ),
		'led-noi-that-honda-hr-v-2022-2026'                      => array( 'hrv' ),
		'honda-city-2021-2024'                                   => array( 'city' ),
		'mazda3-2019-2025'                                       => array( 'mazda3-2020' ),
		'mazda3-2014-2018'                                       => array( 'mazda3-2014' ),
		'mazda-cx-5-cx-8-2017-2025'                              => array( 'cx5-cx8' ),
		'led-noi-that-vinfast-vf3'                               => array( 'vf3' ),
		'led-noi-that-vinfast-vf5'                               => array( 'vf5' ),
		'led-noi-that-vinfast-vf6'                               => array( 'vf6' ),
		'led-noi-that-vinfast-vf7'                               => array( 'vf7' ),
		'led-noi-that-vinfast-vf8'                               => array( 'vf8' ),
		'led-noi-that-vinfast-limo-green'                        => array( 'limo-green' ),
		'led-vien-noi-that-hyundai-elantra-2021-2025'            => array( 'elantra-2020', 'elantra' ),
		'led-vien-noi-that-dang-cap-cho-hyundai-creta-2021-2025' => array( 'creta' ),
		'led-vien-noi-that-ford-ranger'                          => array( 'ford-next-gen' ),
		'led-vien-noi-that-ford-everest'                         => array( 'ford-next-gen' ),
		'led-vien-noi-that-ford'                                 => array( 'ford-next-gen', 'territory' ),
		'led-noi-that-xpander-2022-2025'                         => array( 'xpander' ),
		'led-vien-noi-that-mg5'                                  => array( 'mg5' ),
		'led-vien-noi-that-lexus-es-gen-6-2018-2022'             => array( 'lexus-es' ),
		'led-vien-noi-that-lexus-rx-2016-2022'                   => array( 'lexus-rx' ),
		'led-noi-that-mercedes-c-w205-glc-x253'                  => array( 'mercedes-c' ),
		'led-noi-that-bmw'                                       => array( 'bmw' ),
	);
}

/** Link bộ sưu tập. TikTok nhận theo số ở cuối, phần chữ phía trước đặt gì cũng được. */
function skb_tt_url( $ma ) {
	$bo = skb_tt_bo();
	return isset( $bo[ $ma ] ) ? 'https://www.tiktok.com/@sk.ambient.light.luxury/collection/' . $ma . '-' . $bo[ $ma ][1] : '';
}

/** Biểu tượng nốt nhạc TikTok */
function skb_tt_icon( $co = 22 ) {
	return '<svg width="' . (int) $co . '" height="' . (int) $co . '" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M16.6 2h-3.5v13.6a2.9 2.9 0 1 1-2.9-2.9c.3 0 .6 0 .9.1V9.2a6.5 6.5 0 1 0 5.5 6.4V8.7a7.8 7.8 0 0 0 4.4 1.4V6.6A4.5 4.5 0 0 1 16.6 2z"/></svg>';
}

/** Trang mẫu xe: nút tới bộ sưu tập của xe; xe chưa có bộ riêng thì dẫn tới các xe đã lắp S2Pro và nói rõ như vậy */
function skb_tt_nut_xe( $post_id ) {
	$xe  = skb_tt_theo_xe();
	$bo  = skb_tt_bo();
	$ma  = (string) get_post_field( 'post_name', $post_id );
	$ds  = isset( $xe[ $ma ] ) ? $xe[ $ma ] : array();
	$phu = array();
	foreach ( $ds as $m ) {
		$phu[ $m ] = $bo[ $m ][0];
	}
	if ( ! $phu ) {
		$phu['s2pro'] = skb__( 'Các dòng xe đã lắp LED S2Pro' );
	}
	echo '<div class="tt-xe">';
	foreach ( $phu as $m => $chu ) {
		printf(
			'<a class="tt-nut" href="%1$s" target="_blank" rel="noopener"><span class="tt-i">%2$s</span><span class="tt-c"><b>%3$s</b><span>%4$s</span></span><span class="tt-m" aria-hidden="true">↗</span><span class="sr-only"> %5$s</span></a>',
			esc_url( skb_tt_url( $m ) ),
			skb_tt_icon(), // phpcs:ignore
			esc_html( skb__( 'Xem video xe thật trên TikTok' ) ),
			esc_html( $chu ),
			esc_html( skb__( '(mở tab mới)' ) )
		);
	}
	echo '</div>';
}

/** Một ô bấm ở trang chủ */
function skb_tt_o( $ma, $ten ) {
	return sprintf(
		'<li><a class="tt-o" href="%1$s" target="_blank" rel="noopener">%2$s<span class="sr-only"> %3$s</span></a></li>',
		esc_url( skb_tt_url( $ma ) ),
		esc_html( $ten ),
		esc_html( skb__( '(mở tab mới)' ) )
	);
}

/** Trang chủ: chọn dòng xe hoặc sản phẩm để xem video lắp thật */
function skb_tt_khoi_trang_chu() {
	$bo   = skb_tt_bo();
	$chon = array( 'civic-11', 'camry', 'mazda3-2020', 'crv-2024', 'cx5-cx8', 'lexus-es', 'xpander', 'vf3', 'ford-next-gen', 'mercedes-c' );
	$hang = array();
	$sp   = '';
	foreach ( $bo as $ma => $b ) {
		if ( 'san-pham' === $b[2] ) {
			$sp .= skb_tt_o( $ma, skb__( $b[0] ) );
		} else {
			$hang[ $b[2] ] = ( isset( $hang[ $b[2] ] ) ? $hang[ $b[2] ] : '' ) . skb_tt_o( $ma, $b[0] );
		}
	}
	?>
<section class="sec tt" aria-labelledby="tt-title">
	<div class="sec-head">
		<h2 id="tt-title"><?php skb_e( 'Xem mẫu lắp thực tế' ); ?></h2>
		<p><?php skb_e( 'Chọn dòng xe hoặc sản phẩm, video mở trên TikTok' ); ?></p>
	</div>
	<div class="tt-hop">
		<h3 class="tt-h"><?php skb_e( 'Theo dòng xe' ); ?></h3>
		<ul class="tt-ds">
			<?php foreach ( $chon as $ma ) { echo skb_tt_o( $ma, $bo[ $ma ][0] ); } // phpcs:ignore ?>
		</ul>
		<details class="tt-them">
			<summary><?php skb_e( 'Xem tất cả dòng xe' ); ?></summary>
			<div class="tt-hang">
				<?php foreach ( $hang as $ten => $o ) : ?>
				<div><h4><?php echo esc_html( $ten ); ?></h4><ul class="tt-ds"><?php echo $o; // phpcs:ignore ?></ul></div>
				<?php endforeach; ?>
			</div>
		</details>
		<h3 class="tt-h"><?php skb_e( 'Theo sản phẩm' ); ?></h3>
		<ul class="tt-ds"><?php echo $sp; // phpcs:ignore ?></ul>
	</div>
</section>
	<?php
}
