<?php
/**
 * Content the team edits from wp-admin:
 *  - Sự kiện  (su_kien): date, all-day flag, place, countdown wording → the event card on the homepage
 *  - AgriS-thing (podcast): one entry per episode, with a video link and duration
 * Bản tin MOVE uses ordinary Posts.
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_action( 'init', function () {
	register_post_type( 'su_kien', array(
		'labels'       => array(
			'name'          => 'Sự kiện',
			'singular_name' => 'Sự kiện',
			'add_new'       => 'Thêm sự kiện',
			'add_new_item'  => 'Thêm sự kiện mới',
			'edit_item'     => 'Sửa sự kiện',
			'all_items'     => 'Tất cả sự kiện',
			'menu_name'     => 'Sự kiện',
		),
		'public'       => false,
		'show_ui'      => true,
		'show_in_rest' => true,
		'menu_icon'    => 'dashicons-calendar-alt',
		'menu_position'=> 21,
		'supports'     => array( 'title', 'thumbnail' ),
	) );

	register_post_type( 'podcast', array(
		'labels'       => array(
			'name'          => 'AgriS-thing',
			'singular_name' => 'Tập podcast',
			'add_new'       => 'Thêm tập',
			'add_new_item'  => 'Thêm tập podcast mới',
			'edit_item'     => 'Sửa tập podcast',
			'all_items'     => 'Tất cả các tập',
			'menu_name'     => 'AgriS-thing',
		),
		'public'       => true,
		'has_archive'  => 'agris-thing',
		'rewrite'      => array( 'slug' => 'agris-thing' ),
		'show_in_rest' => true,
		'menu_icon'    => 'dashicons-microphone',
		'menu_position'=> 22,
		'supports'     => array( 'title', 'editor', 'thumbnail', 'excerpt' ),
	) );
} );

/* ---------- meta boxes ---------- */

add_action( 'add_meta_boxes', function () {
	add_meta_box( 'agm_event', 'Thời gian và địa điểm', 'agm_event_box', 'su_kien', 'normal', 'high' );
	add_meta_box( 'agm_podcast', 'Video và thời lượng', 'agm_podcast_box', 'podcast', 'normal', 'high' );
} );

function agm_event_box( $post ) {
	wp_nonce_field( 'agm_meta', 'agm_meta_nonce' );
	$at     = get_post_meta( $post->ID, '_agm_at', true );
	$allday = get_post_meta( $post->ID, '_agm_allday', true );
	$place  = get_post_meta( $post->ID, '_agm_place', true );
	$cd     = get_post_meta( $post->ID, '_agm_cd', true );
	?>
	<p><label for="agm_at"><strong>Ngày giờ bắt đầu</strong> (giờ Việt Nam)</label><br>
		<input type="datetime-local" id="agm_at" name="agm_at" value="<?php echo esc_attr( $at ); ?>" required></p>
	<p><label for="agm_end"><strong>Ngày giờ kết thúc</strong> (bỏ trống nếu chỉ diễn ra một lúc)</label><br>
		<input type="datetime-local" id="agm_end" name="agm_end" value="<?php echo esc_attr( get_post_meta( $post->ID, '_agm_end', true ) ); ?>"></p>
	<p><label for="agm_page"><strong>Trang con của sự kiện</strong> (để thẻ sự kiện bấm được)</label><br>
		<?php wp_dropdown_pages( array( 'name' => 'agm_page', 'id' => 'agm_page', 'selected' => (int) get_post_meta( $post->ID, '_agm_page', true ), 'show_option_none' => '— Không có —', 'option_none_value' => '0' ) ); ?>
		<span class="description">Ví dụ trang dùng mẫu "Lời cảm ơn" cho Vào vụ.</span></p>
	<p><label><input type="checkbox" name="agm_key" value="1" <?php checked( get_post_meta( $post->ID, '_agm_key', true ), '1' ); ?>> <strong>Sự kiện key</strong> (hiện thẻ lớn có ảnh đại diện; bỏ chọn = sự kiện thường, hiện thẻ nhỏ)</label></p>
	<p><label><input type="checkbox" name="agm_allday" value="1" <?php checked( $allday, '1' ); ?>> Sự kiện cả ngày (giữ trên trang chủ đến hết ngày)</label></p>
	<p><label for="agm_place"><strong>Địa điểm hoặc ghi chú</strong></label><br>
		<input type="text" id="agm_place" name="agm_place" class="widefat" value="<?php echo esc_attr( $place ); ?>" placeholder="Ví dụ: Khai vụ tại TTCA"></p>
	<p><label for="agm_cd"><strong>Chữ trong dòng đếm ngược</strong></label><br>
		Còn lại đến <input type="text" id="agm_cd" name="agm_cd" value="<?php echo esc_attr( $cd ); ?>" placeholder="sự kiện"> <span class="description">ví dụ: ngày khai vụ, ngày vào vụ</span></p>
	<p class="description">Trang chủ tự xếp sự kiện vào Sắp diễn ra hoặc Đang diễn ra theo thời gian, và ẩn sự kiện khi đã kết thúc. Ảnh đại diện dùng làm ảnh thẻ khi sự kiện đang diễn ra.</p>
	<?php
}

function agm_podcast_box( $post ) {
	wp_nonce_field( 'agm_meta', 'agm_meta_nonce' );
	$video = get_post_meta( $post->ID, '_agm_video', true );
	$dur   = get_post_meta( $post->ID, '_agm_duration', true );
	?>
	<p><label for="agm_video"><strong>Link video</strong> (dán link YouTube public; ảnh bìa tự lấy từ YouTube nếu không đặt ảnh đại diện)</label><br>
		<input type="url" id="agm_video" name="agm_video" class="widefat" value="<?php echo esc_attr( $video ); ?>" placeholder="https://"></p>
	<p><label for="agm_duration"><strong>Thời lượng</strong></label><br>
		<input type="text" id="agm_duration" name="agm_duration" value="<?php echo esc_attr( $dur ); ?>" placeholder="24:16"></p>
	<p class="description">Ảnh đại diện của tập dùng làm ảnh bìa trên trang chủ.</p>
	<?php
}

add_action( 'save_post', function ( $post_id ) {
	if ( ! isset( $_POST['agm_meta_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['agm_meta_nonce'] ) ), 'agm_meta' ) ) {
		return;
	}
	if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
		return;
	}
	if ( ! current_user_can( 'edit_post', $post_id ) ) {
		return;
	}
	$type = get_post_type( $post_id );
	if ( 'su_kien' === $type ) {
		$at = isset( $_POST['agm_at'] ) ? sanitize_text_field( wp_unslash( $_POST['agm_at'] ) ) : '';
		update_post_meta( $post_id, '_agm_at', preg_match( '/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}$/', $at ) ? $at : '' );
		$end = isset( $_POST['agm_end'] ) ? sanitize_text_field( wp_unslash( $_POST['agm_end'] ) ) : '';
		update_post_meta( $post_id, '_agm_end', preg_match( '/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}$/', $end ) ? $end : '' );
		update_post_meta( $post_id, '_agm_page', isset( $_POST['agm_page'] ) ? absint( $_POST['agm_page'] ) : 0 );
		update_post_meta( $post_id, '_agm_key', empty( $_POST['agm_key'] ) ? '' : '1' );
		update_post_meta( $post_id, '_agm_allday', empty( $_POST['agm_allday'] ) ? '' : '1' );
		update_post_meta( $post_id, '_agm_place', isset( $_POST['agm_place'] ) ? sanitize_text_field( wp_unslash( $_POST['agm_place'] ) ) : '' );
		update_post_meta( $post_id, '_agm_cd', isset( $_POST['agm_cd'] ) ? sanitize_text_field( wp_unslash( $_POST['agm_cd'] ) ) : '' );
	} elseif ( 'podcast' === $type ) {
		update_post_meta( $post_id, '_agm_video', isset( $_POST['agm_video'] ) ? esc_url_raw( wp_unslash( $_POST['agm_video'] ) ) : '' );
		update_post_meta( $post_id, '_agm_duration', isset( $_POST['agm_duration'] ) ? sanitize_text_field( wp_unslash( $_POST['agm_duration'] ) ) : '' );
	}
} );

/* ---------- admin list columns for events ---------- */

add_filter( 'manage_su_kien_posts_columns', function ( $cols ) {
	$cols['agm_at'] = 'Thời gian';
	$cols['agm_place'] = 'Địa điểm';
	unset( $cols['date'] );
	return $cols;
} );
add_action( 'manage_su_kien_posts_custom_column', function ( $col, $id ) {
	if ( 'agm_at' === $col ) {
		$at = get_post_meta( $id, '_agm_at', true );
		echo $at ? esc_html( date_i18n( 'd/m/Y H:i', strtotime( $at ) ) ) : '—';
		if ( get_post_meta( $id, '_agm_allday', true ) ) {
			echo ' <em>(cả ngày)</em>';
		}
	} elseif ( 'agm_place' === $col ) {
		echo esc_html( get_post_meta( $id, '_agm_place', true ) );
	}
}, 10, 2 );

/* show the video above the text on a podcast page */
add_filter( 'the_content', function ( $content ) {
	if ( is_singular( 'podcast' ) && in_the_loop() && is_main_query() ) {
		$video = get_post_meta( get_the_ID(), '_agm_video', true );
		if ( $video ) {
			$embed = wp_oembed_get( $video );
			$content = ( $embed ? '<div class="agm-video">' . $embed . '</div>' : '<p><a class="btn" href="' . esc_url( $video ) . '" target="_blank" rel="noopener">Xem video</a></p>' ) . $content;
		}
	}
	return $content;
} );

/* Podcast archive: 12 videos per page */
add_action( 'pre_get_posts', function ( $q ) {
	if ( ! is_admin() && $q->is_main_query() && $q->is_post_type_archive( 'podcast' ) ) { $q->set( 'posts_per_page', -1 ); }
} );

/* Podcast: if a video entry is saved without a title (or "auto"), take the title from YouTube. */
function agm_yt_title( $url ) {
	$o = function_exists( '_wp_oembed_get_object' ) ? _wp_oembed_get_object()->get_data( $url ) : false;
	return ( $o && ! empty( $o->title ) ) ? sanitize_text_field( $o->title ) : '';
}
add_action( 'save_post_podcast', function ( $id, $post ) {
	if ( wp_is_post_revision( $id ) || ( '' !== trim( $post->post_title ) && 'auto' !== strtolower( trim( $post->post_title ) ) ) ) { return; }
	$t = agm_yt_title( get_post_meta( $id, '_agm_video', true ) );
	if ( $t ) {
		remove_action( 'save_post_podcast', __FUNCTION__ );
		wp_update_post( array( 'ID' => $id, 'post_title' => $t ) );
	}
}, 30, 2 );

/* ---------- Podcast: import a YouTube playlist (admin) ----------
 * AgriS-thing → "Nhập playlist YouTube": reads the playlist RSS (latest 15 videos), adds the ones not yet
 * on the site, newest first. Titles come from YouTube. */
function agm_yt_import_playlist( $list ) {
	$list = preg_replace( '/[^A-Za-z0-9_-]/', '', (string) $list );
	if ( ! $list ) { return new WP_Error( 'list', 'Thiếu mã playlist.' ); }
	$r = wp_remote_get( 'https://www.youtube.com/feeds/videos.xml?playlist_id=' . $list, array( 'timeout' => 20 ) );
	if ( is_wp_error( $r ) || 200 !== wp_remote_retrieve_response_code( $r ) ) { return new WP_Error( 'fetch', 'Không đọc được playlist (playlist phải ở chế độ công khai).' ); }
	if ( ! preg_match_all( '~<entry>.*?<yt:videoId>([A-Za-z0-9_-]{11})</yt:videoId>.*?<title>(.*?)</title>.*?<published>(.*?)</published>~s', wp_remote_retrieve_body( $r ), $m, PREG_SET_ORDER ) ) {
		return new WP_Error( 'empty', 'Playlist không có video.' );
	}
	$added = 0;
	foreach ( $m as $v ) {
		$url = 'https://www.youtube.com/watch?v=' . $v[1];
		$dup = get_posts( array( 'post_type' => 'podcast', 'post_status' => 'any', 'numberposts' => 1, 'fields' => 'ids', 'meta_query' => array( array( 'key' => '_agm_video', 'value' => $v[1], 'compare' => 'LIKE' ) ) ) );
		if ( $dup ) { continue; }
		$id = wp_insert_post( array( 'post_type' => 'podcast', 'post_status' => 'publish', 'post_title' => sanitize_text_field( html_entity_decode( $v[2], ENT_QUOTES, 'UTF-8' ) ), 'post_date' => get_date_from_gmt( gmdate( 'Y-m-d H:i:s', strtotime( $v[3] ) ) ) ) );
		if ( $id ) { update_post_meta( $id, '_agm_video', $url ); $added++; }
	}
	return $added;
}
/** Add one YouTube video (title from YouTube). Returns 1 if added, 0 if it was already there. */
function agm_yt_add_video( $url ) {
	$vid = agm_yt_id( $url );
	if ( ! $vid ) { return new WP_Error( 'url', 'Link YouTube không hợp lệ.' ); }
	$dup = get_posts( array( 'post_type' => 'podcast', 'post_status' => 'any', 'numberposts' => 1, 'fields' => 'ids', 'meta_query' => array( array( 'key' => '_agm_video', 'value' => $vid, 'compare' => 'LIKE' ) ) ) );
	if ( $dup ) { return 0; }
	$url = 'https://www.youtube.com/watch?v=' . $vid;
	$t   = agm_yt_title( $url );
	$id  = wp_insert_post( array( 'post_type' => 'podcast', 'post_status' => 'publish', 'post_title' => $t ? $t : $vid ) );
	if ( ! $id || is_wp_error( $id ) ) { return new WP_Error( 'insert', 'Không tạo được video.' ); }
	update_post_meta( $id, '_agm_video', $url );
	return 1;
}
add_action( 'admin_menu', function () {
	add_submenu_page( 'edit.php?post_type=podcast', 'Nhập playlist YouTube', 'Nhập playlist YouTube', 'edit_posts', 'agm-yt-import', function () {
		$msg = isset( $_GET['agm_msg'] ) ? sanitize_text_field( wp_unslash( $_GET['agm_msg'] ) ) : '';
		?>
		<div class="wrap"><h1>Nhập playlist YouTube</h1>
		<?php if ( $msg ) : ?><div class="notice notice-info"><p><?php echo esc_html( $msg ); ?></p></div><?php endif; ?>
		<p>Dán link playlist công khai, hoặc link một video. Hệ thống thêm các video chưa có (playlist: tối đa 15 video mới nhất), tiêu đề lấy từ YouTube.</p>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
			<?php wp_nonce_field( 'agm_yt_import' ); ?><input type="hidden" name="action" value="agm_yt_import">
			<input type="url" name="url" class="regular-text" required placeholder="Link playlist hoặc link video YouTube"> <button class="button button-primary">Nhập</button>
		</form>
		<?php if ( current_user_can( 'manage_options' ) ) : ?><p><a id="agm-setup-1130" class="button" href="<?php echo esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=agm_setup_1130' ), 'agm_setup_1130' ) ); ?>">Cập nhật lịch vào vụ 30/11</a></p><p style="margin-top:2em"><a id="agm-setup-1129" class="button" href="<?php echo esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=agm_setup_1129' ), 'agm_setup_1129' ) ); ?>">Chạy thiết lập nội dung 29/11</a></p><?php endif; ?>
		</div>
		<?php
	} );
} );
add_action( 'admin_post_agm_yt_import', function () {
	if ( ! current_user_can( 'edit_posts' ) ) { wp_die( 'Không có quyền.' ); }
	check_admin_referer( 'agm_yt_import' );
	$url = esc_url_raw( wp_unslash( $_POST['url'] ?? '' ) );
	parse_str( (string) wp_parse_url( $url, PHP_URL_QUERY ), $q );
	$n   = empty( $q['list'] ) && agm_yt_id( $url ) ? agm_yt_add_video( $url ) : agm_yt_import_playlist( $q['list'] ?? '' );
	$msg = is_wp_error( $n ) ? $n->get_error_message() : sprintf( 'Đã thêm %d video.', $n );
	wp_safe_redirect( add_query_arg( 'agm_msg', rawurlencode( $msg ), admin_url( 'edit.php?post_type=podcast&page=agm-yt-import' ) ) );
	exit;
} );

/* One-off content setup for 29/11 (events, videos, Trạm sạc page). Admin only; safe to run twice. */
add_action( 'admin_post_agm_setup_1129', function () {
	if ( ! current_user_can( 'manage_options' ) ) { wp_die( 'Không có quyền.' ); }
	check_admin_referer( 'agm_setup_1129' );
	$out = array();
	$pit = get_posts( array( 'post_type' => 'page', 'post_status' => 'any', 'meta_key' => '_wp_page_template', 'meta_value' => 'page-pitcrew.php', 'numberposts' => 1 ) );
	if ( $pit ) {
		wp_update_post( array( 'ID' => $pit[0]->ID, 'post_title' => 'Đăng ký Trạm sạc năng lượng', 'post_content' => '<p>Cùng đoàn HO ghé các Trạm sạc năng lượng tại nhà máy và vùng nguyên liệu, tiếp sức cho đồng đội trong mùa Vào vụ. Chọn tuyến bạn muốn đi và gửi đăng ký, ban tổ chức sẽ xét chọn và báo kết quả tới bạn.</p>' ) );
		$out[] = 'page';
	}
	set_theme_mod( 'agm_pit_deadline', '2026-12-08' );
	$ev = array(
		array( 'Mở đăng ký Trạm sạc năng lượng', '2026-12-01T08:00', '2026-12-08T23:59', '', '1', $pit ? $pit[0]->ID : 0 ),
		array( 'CocoNext', '2026-12-12T00:00', '', '1', '1', 0 ),
		array( 'Christmas Holiday', '2026-12-25T00:00', '', '1', '', 0 ),
		array( 'Year-end Appreciation – Ngày làm việc cuối năm', '2026-12-31T00:00', '', '1', '', 0 ),
	);
	foreach ( $ev as $e ) {
		$have = get_posts( array( 'post_type' => 'su_kien', 'post_status' => 'any', 'title' => $e[0], 'numberposts' => 1, 'fields' => 'ids' ) );
		$id   = $have ? $have[0] : wp_insert_post( array( 'post_type' => 'su_kien', 'post_status' => 'publish', 'post_title' => $e[0] ) );
		foreach ( array( '_agm_at' => $e[1], '_agm_end' => $e[2], '_agm_allday' => $e[3], '_agm_key' => $e[4], '_agm_page' => $e[5], '_agm_place' => '' ) as $k => $v ) { update_post_meta( $id, $k, $v ); }
		$out[] = 'ev' . $id;
	}
	$n = agm_yt_import_playlist( 'PLRKL3o1Gy5EdvhU19aLGAgtKYX1r_csaT' );
	$out[] = 'playlist:' . ( is_wp_error( $n ) ? $n->get_error_message() : $n );
	$t = time() + 120;   // the two featured videos go on top
	foreach ( array( '7yWL5eTpTF4', 'sIuBsZZcvm0' ) as $i => $vid ) {
		$have = get_posts( array( 'post_type' => 'podcast', 'post_status' => 'any', 'numberposts' => 1, 'fields' => 'ids', 'meta_query' => array( array( 'key' => '_agm_video', 'value' => $vid, 'compare' => 'LIKE' ) ) ) );
		$url  = 'https://www.youtube.com/watch?v=' . $vid;
		$id   = $have ? $have[0] : wp_insert_post( array( 'post_type' => 'podcast', 'post_status' => 'publish', 'post_title' => 'Video AgriS' ) );
		update_post_meta( $id, '_agm_video', $url );
		$title = agm_yt_title( $url );
		wp_update_post( array( 'ID' => $id, 'post_date' => wp_date( 'Y-m-d H:i:s', $t - $i * 60 ), 'post_title' => $title ? $title : get_the_title( $id ) ) );
		$out[] = 'v' . $id;
	}
	wp_die( esc_html( implode( ' | ', $out ) ) );
} );

/* AgriS-thing page: group videos into series, episodes in order.
 * "Modern Farmer SS2 #3" → season 2, episode 3; "Modern Farmer #4" → season 1, ep 4; teaser → ep 0.
 * Other videos form the "Nổi bật" group (newest first). */
function agm_pod_key( $title ) {
	$t = wp_strip_all_tags( html_entity_decode( $title, ENT_QUOTES, 'UTF-8' ) );
	if ( ! preg_match( '/modern\s*farmer/i', $t ) ) { return array( 'Nổi bật', 0, 0 ); }
	$ss = preg_match( '/SS\s*(\d+)/i', $t, $m ) ? (int) $m[1] : 1;
	$ep = preg_match( '/#\s*(\d+)/', $t, $m ) ? (int) $m[1] : 0;
	return array( 'Modern Farmer – Mùa ' . $ss, $ss, $ep );
}
function agm_pod_groups( $posts ) {
	$g = array();
	foreach ( $posts as $p ) { $k = agm_pod_key( $p->post_title ); $g[ $k[0] ]['ss'] = $k[1]; $g[ $k[0] ]['items'][] = array( $k[2], $p ); }
	uksort( $g, function ( $a, $b ) use ( $g ) { return ( 0 === $g[ $a ]['ss'] ? -1 : 0 ) - ( 0 === $g[ $b ]['ss'] ? -1 : 0 ) ?: $g[ $b ]['ss'] - $g[ $a ]['ss']; } );
	foreach ( $g as $name => &$grp ) {
		if ( $grp['ss'] ) { usort( $grp['items'], function ( $a, $b ) { return $a[0] - $b[0]; } ); }
		$grp = array_map( function ( $i ) { return $i[1]; }, $grp['items'] );
	}
	return $g;
}

/* One-off 30/11: factory start dates as small events; teaser v11 on the Vào vụ hub (?video=attachment URL). */
add_action( 'admin_post_agm_setup_1130', function () {
	if ( ! current_user_can( 'manage_options' ) ) { wp_die( 'Không có quyền.' ); }
	check_admin_referer( 'agm_setup_1130' );
	$out = array();
	foreach ( get_posts( array( 'post_type' => 'su_kien', 'post_status' => 'any', 'numberposts' => -1 ) ) as $e ) {
		if ( '' !== get_post_meta( $e->ID, '_agm_place', true ) && false !== stripos( get_post_meta( $e->ID, '_agm_place', true ), 'Vào vụ tại' ) ) { wp_delete_post( $e->ID, true ); $out[] = 'del' . $e->ID; }
	}
	$hub = get_posts( array( 'post_type' => 'page', 'meta_key' => '_wp_page_template', 'meta_value' => 'page-event-hub.php', 'numberposts' => 1 ) );
	foreach ( array( 'TTC Attapeu' => '2026-11-24', 'AgriS Gia Lai' => '2026-11-28', 'TTCS' => '2026-11-29', 'AgriS Kasekam' => '2026-11-29', 'AgriS Ninh Hòa' => '2026-11-29', 'AgriS Phan Rang' => '2026-11-30', 'AgriS Tây Ninh' => '2026-12-08' ) as $f => $d ) {
		$id = wp_insert_post( array( 'post_type' => 'su_kien', 'post_status' => 'publish', 'post_title' => 'Vào vụ 2026–2027' ) );
		foreach ( array( '_agm_at' => $d . 'T07:00', '_agm_end' => '', '_agm_allday' => '1', '_agm_key' => '', '_agm_place' => 'Vào vụ tại ' . $f, '_agm_page' => $hub ? $hub[0]->ID : 0 ) as $k => $v ) { update_post_meta( $id, $k, $v ); }
		$out[] = 'ev' . $id;
	}
	$v = isset( $_GET['video'] ) ? esc_url_raw( wp_unslash( $_GET['video'] ) ) : '';
	if ( $v && $hub ) { update_post_meta( $hub[0]->ID, 'hero_video', $v ); $out[] = 'video'; }
	wp_die( esc_html( implode( ' | ', $out ) ) );
} );
