<?php
/**
 * Townhall: questions and feedback from AgriS-ers (page template "Townhall – Câu hỏi & góp ý").
 * Stored privately (post type th_y_kien), reviewed in admin, exportable to CSV. Anonymous allowed.
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

const AGM_TH_KIND = array( 'Câu hỏi cho Townhall', 'Góp ý', 'Đề xuất ý tưởng' );
const AGM_TH_STAT = array( 'new' => 'Mới', 'pick' => 'Chọn trả lời tại Townhall', 'done' => 'Đã phản hồi', 'skip' => 'Không sử dụng' );

add_action( 'init', function () {
	register_post_type( 'th_y_kien', array(
		'label' => 'Ý kiến Townhall', 'public' => false, 'show_ui' => true, 'menu_icon' => 'dashicons-format-chat', 'menu_position' => 24,
		'supports' => array( 'title', 'editor' ), 'map_meta_cap' => true, 'capabilities' => array( 'create_posts' => 'do_not_allow' ),
		'labels' => array( 'name' => 'Ý kiến Townhall', 'menu_name' => 'Ý kiến Townhall', 'edit_item' => 'Xem ý kiến' ),
	) );
} );

function agm_th_submit() {
	check_ajax_referer( 'agm_th', 'nonce' );
	$kind = sanitize_text_field( wp_unslash( $_POST['kind'] ?? '' ) );
	$msg  = sanitize_textarea_field( wp_unslash( $_POST['message'] ?? '' ) );
	$anon = ! empty( $_POST['anon'] );
	$name = $anon ? '' : sanitize_text_field( wp_unslash( $_POST['name'] ?? '' ) );
	$unit = sanitize_text_field( wp_unslash( $_POST['center'] ?? '' ) );
	$to   = sanitize_text_field( wp_unslash( $_POST['to'] ?? '' ) );
	if ( ! in_array( $kind, AGM_TH_KIND, true ) || mb_strlen( $msg ) < 5 ) {
		wp_send_json_error( array( 'message' => 'Bạn chọn loại ý kiến và viết nội dung nhé.' ), 400 );
	}
	if ( '' !== $unit && ! in_array( $unit, AGM_CENTERS, true ) ) { $unit = ''; }
	agm_throttle( 'th', 30 );
	$id = wp_insert_post( array( 'post_type' => 'th_y_kien', 'post_status' => 'private', 'post_title' => $kind . ' – ' . ( $name ? $name : 'Ẩn danh' ), 'post_content' => mb_substr( $msg, 0, 1500 ) ) );
	foreach ( array( '_th_kind' => $kind, '_th_name' => $name, '_th_unit' => $unit, '_th_to' => mb_substr( $to, 0, 80 ), '_th_stat' => 'new' ) as $k => $v ) { update_post_meta( $id, $k, $v ); }
	wp_send_json_success( array( 'message' => 'Đã gửi. Cảm ơn bạn! Ban tổ chức sẽ tổng hợp và phản hồi tại Townhall.' ) );
}
add_action( 'wp_ajax_agm_th', 'agm_th_submit' ); add_action( 'wp_ajax_nopriv_agm_th', 'agm_th_submit' );

add_action( 'wp_enqueue_scripts', function () {
	if ( is_page_template( 'page-townhall.php' ) ) {
		wp_localize_script( 'agm-site', 'AGT', array( 'ajax' => admin_url( 'admin-ajax.php' ), 'nonce' => wp_create_nonce( 'agm_th' ) ) );
	}
}, 20 );

/* admin list */
add_filter( 'manage_th_y_kien_posts_columns', function ( $c ) {
	return array( 'cb' => $c['cb'], 'title' => 'Ý kiến', 'th_msg' => 'Nội dung', 'th_info' => 'Đơn vị · gửi đến', 'th_stat' => 'Trạng thái', 'date' => 'Ngày gửi' );
} );
add_action( 'manage_th_y_kien_posts_custom_column', function ( $col, $id ) {
	if ( 'th_msg' === $col ) { echo esc_html( wp_trim_words( get_post_field( 'post_content', $id ), 30 ) ); }
	if ( 'th_info' === $col ) { echo esc_html( implode( ' · ', array_filter( array( get_post_meta( $id, '_th_unit', true ), get_post_meta( $id, '_th_to', true ) ) ) ) ); }
	if ( 'th_stat' === $col ) { echo esc_html( AGM_TH_STAT[ get_post_meta( $id, '_th_stat', true ) ] ?? 'Mới' ); }
}, 10, 2 );
add_filter( 'bulk_actions-edit-th_y_kien', function ( $a ) {
	unset( $a['edit'] );
	foreach ( AGM_TH_STAT as $k => $l ) { $a[ 'th_' . $k ] = 'Đánh dấu: ' . $l; }
	return $a;
} );
add_filter( 'handle_bulk_actions-edit-th_y_kien', function ( $url, $action, $ids ) {
	$k = substr( $action, 3 );
	if ( 0 === strpos( $action, 'th_' ) && isset( AGM_TH_STAT[ $k ] ) ) {
		foreach ( $ids as $id ) { if ( current_user_can( 'edit_post', $id ) ) { update_post_meta( $id, '_th_stat', $k ); } }
	}
	return $url;
}, 10, 3 );
add_action( 'restrict_manage_posts', function ( $type ) {
	if ( 'th_y_kien' === $type ) { printf( '<a class="button" href="%s">Xuất Excel (CSV)</a>', esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=agm_th_csv' ), 'agm_th_csv' ) ) ); }
} );
add_action( 'admin_post_agm_th_csv', function () {
	if ( ! current_user_can( 'edit_posts' ) ) { wp_die( 'Không có quyền.' ); }
	check_admin_referer( 'agm_th_csv' );
	nocache_headers();
	header( 'Content-Type: text/csv; charset=utf-8' );
	header( 'Content-Disposition: attachment; filename="y-kien-townhall-' . wp_date( 'Ymd' ) . '.csv"' );
	$out = fopen( 'php://output', 'w' );
	fwrite( $out, "\xEF\xBB\xBF" );
	fputcsv( $out, array( '#', 'Loại', 'Nội dung', 'Người gửi', 'Đơn vị', 'Gửi đến', 'Trạng thái', 'Ngày gửi' ) );
	foreach ( get_posts( array( 'post_type' => 'th_y_kien', 'post_status' => 'private', 'numberposts' => -1, 'order' => 'ASC' ) ) as $i => $p ) {
		$m = function ( $k ) use ( $p ) { return get_post_meta( $p->ID, $k, true ); };
		fputcsv( $out, array( $i + 1, $m( '_th_kind' ), $p->post_content, $m( '_th_name' ) ? $m( '_th_name' ) : 'Ẩn danh', $m( '_th_unit' ), $m( '_th_to' ), AGM_TH_STAT[ $m( '_th_stat' ) ] ?? 'Mới', get_the_date( 'Y-m-d H:i', $p ) ) );
	}
	fclose( $out );
	exit;
} );
