<?php
/**
 * Homepage nudge: after ~1 minute and once the visitor has scrolled past the hero, ABI pops up
 * with what is on right now (live events first, then the next one coming up).
 * Switch off in Tùy biến → AgriS MOVE.
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

add_action( 'customize_register', function ( $wp ) {
	$wp->add_setting( 'agm_popup_on', array( 'default' => true, 'sanitize_callback' => 'wp_validate_boolean' ) );
	$wp->add_control( 'agm_popup_on', array( 'section' => 'agm', 'label' => 'Trang chủ: popup nhắc hoạt động đang diễn ra (sau ~1 phút và khi đã lướt qua banner)', 'type' => 'checkbox' ) );
} );

/** Items for the popup: up to 3 live events + the next upcoming one. */
function agm_popup_items() {
	$g     = agm_event_groups();
	$items = array();
	foreach ( array_slice( $g['live'], 0, 3 ) as $e ) { $e['live'] = true; $items[] = $e; }
	if ( $g['soon'] ) { $e = $g['soon'][0]; $e['live'] = false; $items[] = $e; }
	return $items;
}

add_action( 'wp_enqueue_scripts', function () {
	if ( ! is_front_page() || ! get_theme_mod( 'agm_popup_on', true ) ) { return; }
	$uri = get_template_directory_uri() . '/assets';
	wp_enqueue_script( 'agm-popup', $uri . '/js/popup.js', array(), agm_asset_ver( '/assets/js/popup.js' ), true );
}, 20 );

add_action( 'wp_footer', function () {
	if ( ! is_front_page() || ! get_theme_mod( 'agm_popup_on', true ) ) { return; }
	$items = agm_popup_items();
	if ( ! $items ) { return; }
	// the popup renews itself whenever the set of events changes
	$sig = substr( md5( wp_json_encode( wp_list_pluck( $items, 'title' ) ) ), 0, 8 );
	?>
<dialog class="pop" id="agm-pop" data-sig="<?php echo esc_attr( $sig ); ?>" aria-labelledby="agm-pop-h">
  <button class="pop-x" type="button" data-pop-close aria-label="Đóng">
    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" aria-hidden="true"><path d="M6 6l12 12M18 6L6 18"/></svg>
  </button>
  <img class="pop-abi" src="<?php echo esc_url( get_template_directory_uri() . '/assets/img/abi-hello.webp' ); ?>" alt="" width="260" height="260" loading="lazy">
  <div class="pop-body">
    <h2 id="agm-pop-h">Đội mình ơi, đang có hoạt động!</h2>
    <ul class="pop-list">
      <?php foreach ( $items as $e ) :
		$tag = $e['url'] ? 'a' : 'div';
		$sub = $e['live'] ? 'Đang diễn ra' : 'Sắp diễn ra · ' . wp_date( 'd/m', $e['start'] );
		printf( '<li><%1$s class="pop-row%2$s"%3$s><span class="pop-t">%4$s<small>%5$s</small></span>%6$s</%1$s></li>',
			$tag, $e['live'] ? ' is-live' : '', $e['url'] ? ' href="' . esc_url( $e['url'] ) . '"' : '',
			esc_html( $e['place'] ? $e['place'] : $e['title'] ), ( $e['live'] ? '<i class="ev-dot"></i>' : '' ) . esc_html( $sub ),
			$e['url'] ? '<span class="pop-go" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="M9 6l6 6-6 6"/></svg></span>' : '' ); // phpcs:ignore WordPress.Security.EscapeOutput
	  endforeach; ?>
    </ul>
    <div class="pop-act"><a class="btn" href="#su-kien" data-pop-close>Xem tất cả sự kiện</a><button class="pop-later" type="button" data-pop-close>Để sau</button></div>
  </div>
</dialog>
<?php } );
