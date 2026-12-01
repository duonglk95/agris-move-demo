<?php
/**
 * Hidden gem on the Townhall page: click ABI 3 times -> Christmas mode + a card to Santa (one wish per email).
 * Wishes are stored privately (post type th_wish) with the email, for the offline prize draw at the Townhall.
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

add_action( 'init', function () {
	register_post_type( 'th_wish', array(
		'label' => 'Điều ước Noel', 'public' => false, 'show_ui' => true, 'menu_icon' => 'dashicons-star-filled', 'menu_position' => 26,
		'supports' => array( 'title', 'editor' ), 'map_meta_cap' => true, 'capabilities' => array( 'create_posts' => 'do_not_allow' ),
		'labels' => array( 'name' => 'Điều ước Noel', 'menu_name' => 'Điều ước Noel', 'edit_item' => 'Xem điều ước' ),
	) );
} );

function agm_wish_submit() {
	check_ajax_referer( 'agm_wish', 'nonce' );
	if ( ! empty( $_POST['website'] ) ) { wp_send_json_success( array( 'code' => 'NOEL-0000' ) ); } // honeypot
	$name  = sanitize_text_field( wp_unslash( $_POST['name'] ?? '' ) );
	$email = strtolower( sanitize_email( wp_unslash( $_POST['email'] ?? '' ) ) );
	$wish  = sanitize_textarea_field( wp_unslash( $_POST['wish'] ?? '' ) );
	if ( mb_strlen( $name ) < 2 ) { wp_send_json_error( array( 'message' => 'Bạn cho ông già Noel biết tên nhé.' ), 400 ); }
	if ( ! is_email( $email ) ) { wp_send_json_error( array( 'message' => 'Email chưa đúng, bạn kiểm tra lại giúp nhé.' ), 400 ); }
	if ( mb_strlen( $wish ) < 5 ) { wp_send_json_error( array( 'message' => 'Hãy viết điều ước của bạn (ít nhất vài chữ) nhé.' ), 400 ); }
	$dup = get_posts( array( 'post_type' => 'th_wish', 'post_status' => 'private', 'numberposts' => 1, 'fields' => 'ids', 'meta_key' => '_w_email', 'meta_value' => $email ) );
	if ( $dup ) {
		wp_send_json_error( array( 'message' => 'Email này đã gửi điều ước rồi. Mỗi người chỉ gửi một lá thư thôi nhé!', 'dup' => true ), 409 );
	}
	agm_throttle( 'wish', 15 );
	$no   = (int) get_option( 'agm_wish_seq', 0 ) + 1;
	update_option( 'agm_wish_seq', $no, false );
	$code = 'NOEL-' . str_pad( (string) $no, 4, '0', STR_PAD_LEFT );
	$id   = wp_insert_post( array( 'post_type' => 'th_wish', 'post_status' => 'private', 'post_title' => $code . ' – ' . $name, 'post_content' => mb_substr( $wish, 0, 400 ) ) );
	foreach ( array( '_w_name' => $name, '_w_email' => $email, '_w_code' => $code ) as $k => $v ) { update_post_meta( $id, $k, $v ); }
	wp_send_json_success( array( 'code' => $code ) );
}
add_action( 'wp_ajax_agm_wish', 'agm_wish_submit' ); add_action( 'wp_ajax_nopriv_agm_wish', 'agm_wish_submit' );

add_action( 'wp_enqueue_scripts', function () {
	if ( ! is_page_template( 'page-townhall.php' ) ) { return; }
	$uri = get_template_directory_uri() . '/assets';
	wp_enqueue_style( 'agm-xmas', $uri . '/css/xmas.css', array( 'agm-site' ), agm_asset_ver( '/assets/css/xmas.css' ) );
	wp_enqueue_script( 'agm-xmas', $uri . '/js/xmas.js', array(), agm_asset_ver( '/assets/js/xmas.js' ), true );
	wp_localize_script( 'agm-xmas', 'AGX', array( 'ajax' => admin_url( 'admin-ajax.php' ), 'nonce' => wp_create_nonce( 'agm_wish' ) ) );
}, 20 );

/* admin list + CSV for the offline draw */
add_filter( 'manage_th_wish_posts_columns', function () {
	return array( 'cb' => '<input type="checkbox">', 'w_code' => 'Mã', 'w_name' => 'Họ tên', 'w_email' => 'Email', 'w_msg' => 'Điều ước', 'date' => 'Ngày gửi' );
} );
add_action( 'manage_th_wish_posts_custom_column', function ( $col, $id ) {
	if ( 'w_code' === $col ) { echo esc_html( get_post_meta( $id, '_w_code', true ) ); }
	if ( 'w_name' === $col ) { echo esc_html( get_post_meta( $id, '_w_name', true ) ); }
	if ( 'w_email' === $col ) { echo esc_html( get_post_meta( $id, '_w_email', true ) ); }
	if ( 'w_msg' === $col ) { echo esc_html( wp_trim_words( get_post_field( 'post_content', $id ), 30 ) ); }
}, 10, 2 );
add_action( 'restrict_manage_posts', function ( $type ) {
	if ( 'th_wish' === $type ) { printf( '<a class="button" href="%s">Xuất danh sách quay thưởng (CSV)</a>', esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=agm_wish_csv' ), 'agm_wish_csv' ) ) ); }
} );
add_action( 'admin_post_agm_wish_csv', function () {
	if ( ! current_user_can( 'edit_posts' ) ) { wp_die( 'Không có quyền.' ); }
	check_admin_referer( 'agm_wish_csv' );
	nocache_headers();
	header( 'Content-Type: text/csv; charset=utf-8' );
	header( 'Content-Disposition: attachment; filename="dieu-uoc-noel-' . wp_date( 'Ymd' ) . '.csv"' );
	$out = fopen( 'php://output', 'w' );
	fwrite( $out, "\xEF\xBB\xBF" );
	fputcsv( $out, array( 'Mã', 'Họ tên', 'Email', 'Điều ước', 'Ngày gửi' ) );
	foreach ( get_posts( array( 'post_type' => 'th_wish', 'post_status' => 'private', 'numberposts' => -1, 'order' => 'ASC' ) ) as $p ) {
		$m = function ( $k ) use ( $p ) { return get_post_meta( $p->ID, $k, true ); };
		$safe = function ( $v ) { return preg_match( '/^[=+\-@\t\r]/', (string) $v ) ? "'" . $v : $v; }; // stop spreadsheet formulas
		fputcsv( $out, array( $m( '_w_code' ), $safe( $m( '_w_name' ) ), $m( '_w_email' ), $safe( $p->post_content ), get_the_date( 'Y-m-d H:i', $p ) ) );
	}
	fclose( $out );
	exit;
} );
