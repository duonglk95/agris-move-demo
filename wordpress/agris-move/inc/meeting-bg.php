<?php
/**
 * wp-admin page to swap the Meeting Background files (same settings the Customizer uses).
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

add_action( 'admin_menu', function () {
	add_menu_page( 'Meeting Background', 'Meeting Background', 'edit_theme_options', 'agm-meeting-bg', 'agm_meeting_bg_page', 'dashicons-format-image', 21 );
} );

add_action( 'admin_enqueue_scripts', function ( $hook ) {
	if ( 'toplevel_page_agm-meeting-bg' === $hook ) { wp_enqueue_media(); }
} );

add_action( 'admin_post_agm_meeting_bg', function () {
	if ( ! current_user_can( 'edit_theme_options' ) ) { wp_die( 'Không đủ quyền.' ); }
	check_admin_referer( 'agm_meeting_bg' );
	set_theme_mod( 'agm_bg_title', sanitize_text_field( wp_unslash( $_POST['agm_bg_title'] ?? '' ) ) );
	foreach ( array( 'internal', 'external' ) as $k ) { set_theme_mod( 'agm_bg_' . $k, absint( $_POST[ 'agm_bg_' . $k ] ?? 0 ) ); }
	wp_safe_redirect( admin_url( 'admin.php?page=agm-meeting-bg&saved=1' ) );
	exit;
} );

function agm_meeting_bg_page() {
	$items = array( 'internal' => 'Internal (họp nội bộ)', 'external' => 'External (họp với đối tác)' );
	?>
	<div class="wrap">
		<h1>Meeting Background</h1>
		<?php if ( ! empty( $_GET['saved'] ) ) : ?><div class="notice notice-success is-dismissible"><p>Đã lưu. Trang chủ đã dùng hình mới.</p></div><?php endif; ?>
		<p>Chọn hình nền họp để mọi người tải ở khối Sự kiện trên trang chủ. File được giữ nguyên, không bị nén. Để trống thì dùng hình mặc định.</p>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
			<input type="hidden" name="action" value="agm_meeting_bg">
			<?php wp_nonce_field( 'agm_meeting_bg' ); ?>
			<table class="form-table" role="presentation">
				<tr><th scope="row"><label for="agm_bg_title">Tiêu đề khối</label></th>
					<td><input type="text" class="regular-text" id="agm_bg_title" name="agm_bg_title" value="<?php echo esc_attr( get_theme_mod( 'agm_bg_title', '' ) ); ?>" placeholder="Meeting Background"></td></tr>
				<?php foreach ( $items as $k => $label ) : $id = (int) get_theme_mod( 'agm_bg_' . $k ); $cur = $id ? wp_get_attachment_image_url( $id, 'medium' ) : agm_img( 'meeting-bg-' . $k . '-thumb.jpg' ); ?>
				<tr><th scope="row"><?php echo esc_html( $label ); ?></th>
					<td class="agm-bg-field">
						<img src="<?php echo esc_url( $cur ); ?>" alt="" style="max-width:320px;height:auto;display:block;border:1px solid #dcdcde;border-radius:4px;margin-bottom:8px">
						<input type="hidden" name="agm_bg_<?php echo esc_attr( $k ); ?>" value="<?php echo esc_attr( $id ); ?>">
						<button type="button" class="button agm-pick">Chọn hình</button>
						<button type="button" class="button-link agm-reset" style="margin-left:8px" data-def="<?php echo esc_url( agm_img( 'meeting-bg-' . $k . '-thumb.jpg' ) ); ?>">Dùng hình mặc định</button>
						<p class="description"><?php echo $id ? esc_html( basename( (string) get_attached_file( $id ) ) ) : 'Đang dùng hình mặc định'; ?></p>
					</td></tr>
				<?php endforeach; ?>
			</table>
			<?php submit_button( 'Lưu thay đổi' ); ?>
		</form>
	</div>
	<script>
	document.querySelectorAll('.agm-bg-field').forEach(function (td) {
		var input = td.querySelector('input'), img = td.querySelector('img'), note = td.querySelector('.description');
		td.querySelector('.agm-pick').addEventListener('click', function () {
			var f = wp.media({ title: 'Chọn Meeting Background', library: { type: 'image' }, button: { text: 'Dùng hình này' }, multiple: false });
			f.on('select', function () { var a = f.state().get('selection').first().toJSON(); input.value = a.id; img.src = (a.sizes && a.sizes.medium ? a.sizes.medium.url : a.url); note.textContent = a.filename + ' (bấm Lưu thay đổi)'; });
			f.open();
		});
		td.querySelector('.agm-reset').addEventListener('click', function () { input.value = 0; img.src = this.dataset.def; note.textContent = 'Hình mặc định (bấm Lưu thay đổi)'; });
	});
	</script>
	<?php
}
