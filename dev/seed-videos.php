<?php
/* Company YouTube videos for the Podcast page. Include after wp-load.php. Newest date = shown first. */
if ( ! defined( 'ABSPATH' ) ) { exit; }
$vids = array( 'https://www.youtube.com/watch?v=7yWL5eTpTF4', 'https://www.youtube.com/watch?v=sIuBsZZcvm0', 'https://www.youtube.com/watch?v=IYgfUvwwt2M' );
$t = time();
foreach ( $vids as $i => $u ) {
	$id = wp_insert_post( array( 'post_type' => 'podcast', 'post_status' => 'publish', 'post_title' => 'auto', 'post_date' => wp_date( 'Y-m-d H:i:s', $t - $i * 60 ) ) );
	update_post_meta( $id, '_agm_video', $u );
	$title = function_exists( 'agm_yt_title' ) ? agm_yt_title( $u ) : '';
	wp_update_post( array( 'ID' => $id, 'post_title' => $title ? $title : 'Video AgriS ' . ( $i + 1 ) ) );
	echo $id . ' ' . get_the_title( $id ) . "\n";
}
