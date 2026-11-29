<?php
/* Seed December 2026 events (from "Key action – December"). Run once: php seed-events-dec.php /path/to/wp-load.php */
if ( ! defined( "ABSPATH" ) ) { exit( "Include this from a script that loaded wp-load.php first.\n" ); }
$pit = get_posts( array( 'post_type' => 'page', 'meta_key' => '_wp_page_template', 'meta_value' => 'page-pitcrew.php', 'fields' => 'ids', 'numberposts' => 1 ) );
$ev = array(
	array( 'Mở đăng ký Trạm sạc năng lượng', '2026-12-01T08:00', '2026-12-08T23:59', '', '', '1', $pit ? $pit[0] : 0 ),
	array( 'CocoNext', '2026-12-12T00:00', '', '1', '', '1', 0 ),
	array( 'Christmas Holiday', '2026-12-25T00:00', '', '1', '', '', 0 ),
	array( 'Year-end Appreciation – Ngày làm việc cuối năm', '2026-12-31T00:00', '', '1', '', '', 0 ),
);
foreach ( $ev as $e ) {
	if ( get_page_by_title( $e[0], OBJECT, 'su_kien' ) ) { echo "skip {$e[0]}\n"; continue; }
	$id = wp_insert_post( array( 'post_type' => 'su_kien', 'post_status' => 'publish', 'post_title' => $e[0] ) );
	foreach ( array( '_agm_at' => $e[1], '_agm_end' => $e[2], '_agm_allday' => $e[3], '_agm_place' => $e[4], '_agm_key' => $e[5], '_agm_page' => $e[6] ) as $k => $v ) { update_post_meta( $id, $k, $v ); }
	echo "$id {$e[0]}\n";
}
