<?php
/**
 * Minigame "Đưa mía về nhà máy": endless runner, one revive per run via a knowledge question, public top list.
 * Page template "Game – Đưa mía về nhà máy". Best score per player (name + center) is stored privately as post type game_score.
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

const AGM_GAME_QUESTIONS = "Mục tiêu ép mía mỗi ngày của AgriS Gia Lai trong niên độ 2627 là bao nhiêu? | 9.000 tấn | 5.000 tấn | 7.500 tấn | 12.000 tấn
Mục tiêu sản lượng mía của AgriS Gia Lai trong niên độ 2627 là bao nhiêu? | 1,25 triệu tấn | 0,5 triệu tấn | 2 triệu tấn | 3 triệu tấn
Thông điệp đi cùng thương hiệu AgriS MOVE là gì? | Create Forward | Think Bigger | Grow Together | Move Fast
Tại Trạm sạc năng lượng, đoàn HO làm gì cùng anh chị em ở nhà máy và vùng nguyên liệu? | Trao nước tiếp năng lượng, gửi thư cảm ơn và chụp hình | Tổ chức hội chợ bán hàng | Kiểm tra sổ sách | Đào tạo kỹ thuật ép mía
Tuyến 1 của Trạm sạc năng lượng đi qua khu vực nào? | Campuchia – Tây Ninh | Phan Rang – Ninh Hòa | Gia Lai | Đà Nẵng
Townhall Meeting Q2/FY26-27 diễn ra vào ngày nào? | 24/12 | 8/12 | 25/12 | 28/12
AgriS Move Action thể hiện qua sự phối hợp chủ động giữa những ai? | Đội ngũ vùng nguyên liệu và nhà máy | Chỉ khối văn phòng | Chỉ ban lãnh đạo | Các đối tác bên ngoài
Mùa vụ AgriS đang vào là niên độ nào? | 2026–2027 | 2024–2025 | 2025–2026 | 2027–2028";

/** [ [ question, correct, [wrong...] ], ... ] from the Customizer text (one line per question: Câu hỏi | Đúng | Sai | Sai | Sai). */
function agm_game_questions() {
	$out = array();
	foreach ( array_filter( array_map( 'trim', explode( "\n", (string) get_theme_mod( 'agm_game_questions', AGM_GAME_QUESTIONS ) ) ) ) as $line ) {
		$p = array_values( array_filter( array_map( 'trim', explode( '|', $line ) ), 'strlen' ) );
		if ( count( $p ) >= 3 ) { $out[] = array( $p[0], $p[1], array_slice( $p, 2, 3 ) ); }
	}
	return $out;
}

add_action( 'customize_register', function ( $wp ) {
	$wp->add_setting( 'agm_game_questions', array( 'default' => AGM_GAME_QUESTIONS, 'sanitize_callback' => 'sanitize_textarea_field' ) );
	$wp->add_control( 'agm_game_questions', array( 'section' => 'agm', 'type' => 'textarea', 'label' => 'Game đưa mía: câu hỏi hồi sinh (mỗi dòng: Câu hỏi | Đáp án đúng | Sai | Sai | Sai)' ) );
} );

add_action( 'init', function () {
	register_post_type( 'game_score', array(
		'label' => 'Điểm game', 'public' => false, 'show_ui' => true, 'menu_icon' => 'dashicons-games', 'menu_position' => 27,
		'supports' => array( 'title' ), 'map_meta_cap' => true, 'capabilities' => array( 'create_posts' => 'do_not_allow' ),
		'labels' => array( 'name' => 'Điểm game', 'menu_name' => 'Điểm game', 'edit_item' => 'Xem điểm' ),
	) );
} );

function agm_game_token_make() {
	$t = time() . '.' . wp_generate_password( 10, false );
	return $t . '.' . substr( wp_hash( 'agm_game|' . $t ), 0, 20 );
}
/** Returns the start timestamp of a valid, unused token, else 0. */
function agm_game_token_check( $tok ) {
	$p = explode( '.', (string) $tok );
	if ( 3 !== count( $p ) ) { return 0; }
	$base = $p[0] . '.' . $p[1];
	if ( ! hash_equals( substr( wp_hash( 'agm_game|' . $base ), 0, 20 ), $p[2] ) ) { return 0; }
	$t = (int) $p[0];
	if ( $t > time() || time() - $t > 2 * HOUR_IN_SECONDS ) { return 0; }
	if ( get_transient( 'agm_gt_' . md5( $tok ) ) ) { return 0; }
	return $t;
}

function agm_game_top( $n = 10 ) {
	$rows = array();
	foreach ( get_posts( array( 'post_type' => 'game_score', 'post_status' => 'private', 'numberposts' => $n, 'meta_key' => '_g_best', 'orderby' => 'meta_value_num', 'order' => 'DESC' ) ) as $i => $p ) {
		$rows[] = array( 'rank' => $i + 1, 'name' => get_post_meta( $p->ID, '_g_name', true ), 'center' => get_post_meta( $p->ID, '_g_center', true ), 'score' => (int) get_post_meta( $p->ID, '_g_best', true ) );
	}
	return $rows;
}

add_action( 'wp_ajax_agm_game_start', 'agm_game_start' ); add_action( 'wp_ajax_nopriv_agm_game_start', 'agm_game_start' );
function agm_game_start() {
	check_ajax_referer( 'agm_game', 'nonce' );
	wp_send_json_success( array( 'token' => agm_game_token_make() ) );
}
add_action( 'wp_ajax_agm_game_top', 'agm_game_top_ajax' ); add_action( 'wp_ajax_nopriv_agm_game_top', 'agm_game_top_ajax' );
function agm_game_top_ajax() { wp_send_json_success( array( 'top' => agm_game_top() ) ); }

add_action( 'wp_ajax_agm_game_submit', 'agm_game_submit' ); add_action( 'wp_ajax_nopriv_agm_game_submit', 'agm_game_submit' );
function agm_game_submit() {
	check_ajax_referer( 'agm_game', 'nonce' );
	$name   = sanitize_text_field( wp_unslash( $_POST['name'] ?? '' ) );
	$center = sanitize_text_field( wp_unslash( $_POST['center'] ?? '' ) );
	$score  = (int) ( $_POST['score'] ?? 0 );
	$t0     = agm_game_token_check( wp_unslash( $_POST['token'] ?? '' ) );
	if ( mb_strlen( $name ) < 2 || ! in_array( $center, AGM_CENTERS, true ) ) { wp_send_json_error( array( 'message' => 'Bạn nhập tên và chọn đơn vị nhé.' ), 400 ); }
	if ( ! $t0 || $score < 1 ) { wp_send_json_error( array( 'message' => 'Lượt chơi này không hợp lệ.' ), 400 ); }
	// the fastest possible run earns ~60 tons/s; allow a margin. Anything above is not a real run.
	if ( $score > ( time() - $t0 ) * 75 + 30 || $score > 20000 ) { wp_send_json_error( array( 'message' => 'Điểm chưa hợp lệ nên chưa được ghi nhận.' ), 400 ); }
	set_transient( 'agm_gt_' . md5( wp_unslash( $_POST['token'] ) ), 1, 3 * HOUR_IN_SECONDS );
	agm_throttle( 'game', 3 );
	$key = md5( mb_strtolower( $name ) . '|' . $center );
	$ex  = get_posts( array( 'post_type' => 'game_score', 'post_status' => 'private', 'numberposts' => 1, 'meta_key' => '_g_key', 'meta_value' => $key ) );
	if ( $ex ) {
		$id = $ex[0]->ID;
		update_post_meta( $id, '_g_plays', (int) get_post_meta( $id, '_g_plays', true ) + 1 );
		if ( $score > (int) get_post_meta( $id, '_g_best', true ) ) { update_post_meta( $id, '_g_best', $score ); }
	} else {
		$id = wp_insert_post( array( 'post_type' => 'game_score', 'post_status' => 'private', 'post_title' => $name . ' – ' . $center ) );
		foreach ( array( '_g_key' => $key, '_g_name' => $name, '_g_center' => $center, '_g_best' => $score, '_g_plays' => 1 ) as $k => $v ) { update_post_meta( $id, $k, $v ); }
	}
	$best = (int) get_post_meta( $id, '_g_best', true );
	global $wpdb;
	$rank = 1 + (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$wpdb->postmeta} m JOIN {$wpdb->posts} p ON p.ID = m.post_id WHERE m.meta_key = '_g_best' AND CAST(m.meta_value AS UNSIGNED) > %d AND p.post_type = 'game_score' AND p.post_status = 'private'", $best ) );
	wp_send_json_success( array( 'best' => $best, 'rank' => $rank, 'top' => agm_game_top() ) );
}

add_action( 'wp_enqueue_scripts', function () {
	if ( ! is_page_template( 'page-game.php' ) ) { return; }
	$uri = get_template_directory_uri() . '/assets';
	wp_enqueue_style( 'agm-game', $uri . '/css/game.css', array( 'agm-site' ), agm_asset_ver( '/assets/css/game.css' ) );
	wp_enqueue_script( 'agm-game', $uri . '/js/game.js', array(), agm_asset_ver( '/assets/js/game.js' ), true );
	wp_localize_script( 'agm-game', 'AGG', array(
		'ajax' => admin_url( 'admin-ajax.php' ), 'nonce' => wp_create_nonce( 'agm_game' ), 'centers' => AGM_CENTERS,
		'questions' => agm_game_questions(), 'top' => agm_game_top(), 'abi' => agm_img( 'abi.png' ),
		'art' => agm_img( 'game/' ), 'v' => agm_asset_ver( '/assets/img/game/abi-run.webp' ) . agm_asset_ver( '/assets/img/game/obstacles.webp' ),
	) );
}, 20 );

/* admin list: delete suspicious rows by moving them to the trash */
add_filter( 'manage_game_score_posts_columns', function () {
	return array( 'cb' => '<input type="checkbox">', 'title' => 'Người chơi', 'g_best' => 'Điểm cao nhất (tấn)', 'g_plays' => 'Số lượt', 'date' => 'Lần đầu chơi' );
} );
add_action( 'manage_game_score_posts_custom_column', function ( $col, $id ) {
	if ( 'g_best' === $col ) { echo (int) get_post_meta( $id, '_g_best', true ); }
	if ( 'g_plays' === $col ) { echo (int) get_post_meta( $id, '_g_plays', true ); }
}, 10, 2 );
add_filter( 'manage_edit-game_score_sortable_columns', function ( $c ) { $c['g_best'] = 'g_best'; return $c; } );
add_action( 'pre_get_posts', function ( $q ) {
	if ( is_admin() && $q->is_main_query() && 'game_score' === $q->get( 'post_type' ) && ! $q->get( 'orderby' ) ) { $q->set( 'meta_key', '_g_best' ); $q->set( 'orderby', 'meta_value_num' ); $q->set( 'order', 'DESC' ); }
} );
