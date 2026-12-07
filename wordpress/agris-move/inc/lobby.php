<?php
/**
 * Lobby (Gather-style hub) – template "Sảnh AgriS MOVE". Test build: single player + sample bots, no realtime yet.
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

add_action( 'wp_enqueue_scripts', function () {
	if ( ! is_page_template( 'page-lobby.php' ) ) { return; }
	$uri = get_template_directory_uri() . '/assets';
	wp_enqueue_style( 'agm-lobby', $uri . '/css/lobby.css', array( 'agm-site' ), agm_asset_ver( '/assets/css/lobby.css' ) );
	wp_enqueue_script( 'agm-lobby', $uri . '/js/lobby.js', array(), agm_asset_ver( '/assets/js/lobby.js' ), true );
	wp_localize_script( 'agm-lobby', 'AGL', array(
		'map'   => agm_img( 'lobby-map.webp' ),
		'skins' => array(
			array( 'id' => 'agri', 'label' => 'Vùng nguyên liệu', 'img' => agm_img( 'lobby-agri.webp' ) ),
			array( 'id' => 'pro',  'label' => 'Nhà máy',          'img' => agm_img( 'lobby-pro.webp' ) ),
			array( 'id' => 'comm', 'label' => 'Thị trường',       'img' => agm_img( 'lobby-comm.webp' ) ),
		),
		'game'  => agm_page_by_template( 'page-game.php' ),
		'name'  => '',
	) );
}, 20 );
