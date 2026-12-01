<?php
/**
 * Fuller post editor: brand colours and sizes in the block editor, editor preview that looks like the site,
 * and a per-post "thumbnail position" so a card can show the lower or upper part of the cover photo.
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

add_action( 'after_setup_theme', function () {
	add_theme_support( 'wp-block-styles' );
	add_theme_support( 'align-wide' );
	add_theme_support( 'editor-styles' );
	add_theme_support( 'custom-line-height' );
	add_theme_support( 'custom-spacing' );
	add_theme_support( 'custom-units' );
	add_theme_support( 'link-color' );
	add_theme_support( 'border' );
	add_theme_support( 'appearance-tools' );
	add_editor_style( array( 'https://fonts.googleapis.com/css2?family=Montserrat:wght@600;700;800&family=Be+Vietnam+Pro:wght@400;500;600;700&display=swap', 'assets/css/editor.css' ) );
	add_theme_support( 'editor-color-palette', array(
		array( 'name' => 'Xanh AgriS', 'slug' => 'agris-green', 'color' => '#007a3d' ),
		array( 'name' => 'Xanh đậm', 'slug' => 'agris-deep', 'color' => '#0b5d34' ),
		array( 'name' => 'Xanh lá mạ', 'slug' => 'agris-lime', 'color' => '#7cc242' ),
		array( 'name' => 'Navy', 'slug' => 'agris-navy', 'color' => '#0f2b4c' ),
		array( 'name' => 'Vàng', 'slug' => 'agris-gold', 'color' => '#f6c544' ),
		array( 'name' => 'Mint', 'slug' => 'agris-mint', 'color' => '#eaf5ee' ),
		array( 'name' => 'Chữ', 'slug' => 'agris-ink', 'color' => '#23423a' ),
		array( 'name' => 'Trắng', 'slug' => 'white', 'color' => '#ffffff' ),
	) );
	add_theme_support( 'editor-gradient-presets', array(
		array( 'name' => 'Xanh AgriS', 'slug' => 'agris', 'gradient' => 'linear-gradient(135deg,#0b5d34 0%,#007a3d 55%,#7cc242 100%)' ),
		array( 'name' => 'Mint nhạt', 'slug' => 'agris-soft', 'gradient' => 'linear-gradient(180deg,#f3faf5 0%,#e3f2e8 100%)' ),
	) );
	add_theme_support( 'editor-font-sizes', array(
		array( 'name' => 'Nhỏ', 'slug' => 'small', 'size' => 14 ),
		array( 'name' => 'Thường', 'slug' => 'normal', 'size' => 17 ),
		array( 'name' => 'Lớn', 'slug' => 'large', 'size' => 21 ),
		array( 'name' => 'Rất lớn', 'slug' => 'huge', 'size' => 30 ),
	) );
}, 20 );

/* Thumbnail position on cards (0 = top of the photo, 100 = bottom). */
add_action( 'add_meta_boxes', function () {
	add_meta_box( 'agm_focus', 'Vị trí ảnh trên thẻ tin', 'agm_focus_box', 'post', 'side', 'low' );
} );
function agm_focus_box( $post ) {
	$v   = get_post_meta( $post->ID, '_agm_focus_y', true );
	$v   = '' === $v ? 50 : (int) $v;
	$img = get_the_post_thumbnail_url( $post, 'large' );
	wp_nonce_field( 'agm_focus', 'agm_focus_nonce' );
	?>
	<p style="margin-top:0">Kéo để chọn phần ảnh đại diện hiện trên thẻ tin (trang chủ, Bản tin).</p>
	<div id="agmFocusPrev" style="aspect-ratio:900/560;border-radius:10px;background:#eef3ef center/cover no-repeat;<?php echo $img ? 'background-image:url(' . esc_url( $img ) . ');' : ''; ?>background-position:50% <?php echo (int) $v; ?>%"></div>
	<p style="display:flex;gap:8px;align-items:center;margin:10px 0 0"><span>Trên</span><input type="range" min="0" max="100" step="1" name="agm_focus_y" id="agmFocusY" value="<?php echo (int) $v; ?>" style="flex:1"><span>Dưới</span></p>
	<?php if ( ! $img ) : ?><p class="description">Chọn ảnh đại diện, lưu bài, rồi chỉnh ở đây.</p><?php endif; ?>
	<script>document.getElementById('agmFocusY').addEventListener('input',function(){document.getElementById('agmFocusPrev').style.backgroundPosition='50% '+this.value+'%';});</script>
	<?php
}
add_action( 'save_post_post', function ( $id ) {
	if ( ! isset( $_POST['agm_focus_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['agm_focus_nonce'] ) ), 'agm_focus' ) || ! current_user_can( 'edit_post', $id ) ) { return; }
	update_post_meta( $id, '_agm_focus_y', max( 0, min( 100, (int) ( $_POST['agm_focus_y'] ?? 50 ) ) ) );
} );
add_action( 'init', function () {
	register_post_meta( 'post', '_agm_focus_y', array( 'type' => 'integer', 'single' => true, 'show_in_rest' => true, 'auth_callback' => function () { return current_user_can( 'edit_posts' ); } ) );
} );
function agm_focus_y( $id ) {
	$v = get_post_meta( $id, '_agm_focus_y', true );
	return '' === $v ? 50 : max( 0, min( 100, (int) $v ) );
}
