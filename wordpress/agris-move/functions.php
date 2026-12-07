<?php
/**
 * AgriS MOVE theme setup.
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'AGM_VER', '1.0.' . filemtime( __DIR__ . '/assets/css/site.css' ) );
/** Cache-busting version per file: changes whenever that file changes (Safari keeps old JS otherwise). */
function agm_asset_ver( $rel ) { $f = get_template_directory() . $rel; return file_exists( $f ) ? (string) filemtime( $f ) : AGM_VER; }

require get_template_directory() . '/inc/content-types.php';
require get_template_directory() . '/inc/customizer.php';
require get_template_directory() . '/inc/helpers.php';
require get_template_directory() . '/inc/contact.php';
require get_template_directory() . '/inc/thanks.php';
require get_template_directory() . '/inc/minisite.php';
require get_template_directory() . '/inc/pitcrew.php';
require get_template_directory() . '/inc/apply.php';
require get_template_directory() . '/inc/townhall.php';
require get_template_directory() . '/inc/export.php';
require get_template_directory() . '/inc/meeting-bg.php';
require get_template_directory() . '/inc/editor.php';
require get_template_directory() . '/inc/patterns.php';
require get_template_directory() . '/inc/popup.php';
require get_template_directory() . '/inc/xmas.php';
require get_template_directory() . '/inc/game.php';
require get_template_directory() . '/inc/lobby.php';

add_action( 'after_setup_theme', function () {
	add_theme_support( 'title-tag' );
	add_theme_support( 'post-thumbnails' );
	add_theme_support( 'responsive-embeds' );
	add_theme_support( 'html5', array( 'search-form', 'gallery', 'caption', 'style', 'script' ) );
	add_image_size( 'agm-card', 900, 560, true );
	register_nav_menus( array(
		'primary' => 'Menu chính',
		'footer'  => 'Menu chân trang',
	) );
} );

add_action( 'wp_enqueue_scripts', function () {
	$uri = get_template_directory_uri() . '/assets';
	wp_enqueue_style( 'agm-fonts', 'https://fonts.googleapis.com/css2?family=Montserrat:wght@600;700;800&family=Plus+Jakarta+Sans:wght@700;800&family=Be+Vietnam+Pro:wght@400;500;600;700&display=swap', array(), null );
	wp_enqueue_style( 'agm-site', $uri . '/css/site.css', array( 'agm-fonts' ), agm_asset_ver( '/assets/css/site.css' ) );
	wp_enqueue_style( 'agm-content', $uri . '/css/content.css', array( 'agm-site' ), agm_asset_ver( '/assets/css/content.css' ) );

	// ribbons, wave seams, scroll reveals and the event countdown
	wp_enqueue_script( 'agm-site', $uri . '/js/site.js', array(), agm_asset_ver( '/assets/js/site.js' ), true );
	wp_localize_script( 'agm-site', 'AGM', array( 'events' => agm_upcoming_events(), 'ajax' => admin_url( 'admin-ajax.php' ), 'cfNonce' => wp_create_nonce( 'agm_contact' ), 'tkNonce' => wp_create_nonce( 'agm_thanks' ) ) );

	if ( is_front_page() ) {
		wp_enqueue_script( 'agm-hero', $uri . '/js/hero.js', array(), agm_asset_ver( '/assets/js/hero.js' ), true );
		wp_add_inline_script( 'agm-hero', 'window.HERO_THEME = "B";', 'before' );
	}
	if ( is_page_template( array( 'page-top50.php', 'page-top50-guide.php' ) ) ) {
		wp_enqueue_style( 'agm-top50', $uri . '/css/top50.css', array( 'agm-site' ), agm_asset_ver( '/assets/css/top50.css' ) );
		wp_enqueue_script( 'agm-top50', $uri . '/js/top50.js', array(), agm_asset_ver( '/assets/js/top50.js' ), true );
	}
} );

/* Tab icon + tab title: "AgriS Move | Create Forward" on the home page, "Trang | AgriS Move" elsewhere. */
function agm_favicon_links() {
	if ( has_site_icon() ) { return; }
	$u = function ( $f ) { return esc_url( add_query_arg( 'v', agm_asset_ver( '/assets/img/' . $f ), agm_img( $f ) ) ); }; // versioned so browsers drop an old cached icon
	printf( '<link rel="icon" type="image/png" sizes="32x32" href="%1$s"><link rel="shortcut icon" type="image/png" href="%1$s"><link rel="icon" type="image/png" sizes="512x512" href="%2$s"><link rel="apple-touch-icon" href="%3$s">' . "\n",
		$u( 'favicon-32.png' ), $u( 'favicon-512.png' ), $u( 'favicon-180.png' ) );
}
add_action( 'wp_head', 'agm_favicon_links', 2 );
add_action( 'admin_head', 'agm_favicon_links' );
add_action( 'login_head', 'agm_favicon_links' );
add_filter( 'document_title_separator', function () { return '|'; } );
add_filter( 'document_title_parts', function ( $p ) {
	if ( is_front_page() ) { return array( 'title' => 'AgriS Move', 'tagline' => 'Create Forward' ); }
	$p['site'] = 'AgriS Move';
	unset( $p['tagline'] );
	return $p;
} );
