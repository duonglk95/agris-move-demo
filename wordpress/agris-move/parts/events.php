<?php
/**
 * Events block (homepage + Sự kiện page): key event banner on the left with title + button under it;
 * on the right a compact "Sắp diễn ra" list (first 4, the rest folded) and the monthly meeting backgrounds.
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }
$evg   = agm_event_groups();
$bigk  = function ( $e ) { return $e['key'] && $e['img']; };
$keys  = array_values( array_filter( $evg['live'], $bigk ) );
$live  = array_values( array_filter( $evg['live'], function ( $e ) use ( $bigk ) { return ! $bigk( $e ); } ) );
$list  = $evg['soon'];
$bgs   = agm_meeting_bgs();
$row   = function ( $e, $on = false ) {
	$days = (int) ceil( ( $e['start'] - time() ) / DAY_IN_SECONDS );
	$tag  = $e['url'] ? 'a' : 'div';
	if ( $on ) {
		$left = (int) ceil( ( $e['end'] - time() ) / DAY_IN_SECONDS );
		$sub  = '<i class="ev-dot"></i>Đang diễn ra' . ( $left > 1 && $left < 60 ? ' · còn ' . $left . ' ngày' : '' );
	} else {
		$sub = esc_html( $days <= 1 ? 'Ngày mai' : 'Còn ' . $days . ' ngày' );
	}
	printf( '<li><%1$s class="evx-row%2$s"%3$s><span class="evx-d"><b>%4$s</b></span><span class="evx-t">%5$s<small>%6$s</small></span>%7$s</%1$s></li>',
		$tag, $on ? ' is-live' : '', $e['url'] ? ' href="' . esc_url( $e['url'] ) . '"' : '', esc_html( wp_date( 'd/m', $e['start'] ) ),
		esc_html( $e['place'] ? $e['place'] : $e['title'] ), $sub,
		$on && $e['url'] ? '<span class="evx-go" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="M9 6l6 6-6 6"/></svg></span>' : '' );
};
if ( ! $keys && ! $live && ! $list ) : ?><p class="ev-empty" data-rv>Sự kiện mới sẽ sớm cập nhật.</p><?php endif; ?>
      <div class="evx<?php echo $keys ? '' : ' no-key'; ?>" data-rv=".08">
        <?php if ( $keys ) : ?>
        <div class="evx-main">
          <?php foreach ( $keys as $e ) : ?>
          <article class="evx-key">
            <?php if ( $e['img'] ) : ?><a class="evx-ban"<?php echo $e['url'] ? ' href="' . esc_url( $e['url'] ) . '"' : ''; ?> tabindex="-1" aria-hidden="true"><img src="<?php echo esc_url( $e['img'] ); ?>" alt=""></a><?php endif; ?>
            <div class="evx-cap">
              <div><h3><?php echo esc_html( $e['title'] ); ?></h3></div>
              <?php if ( $e['url'] ) : ?><a class="btn" href="<?php echo esc_url( $e['url'] ); ?>">Tham gia <?php echo agm_arrow( 'chev' ); // phpcs:ignore ?></a><?php endif; ?>
            </div>
          </article>
          <?php endforeach; ?>
        </div>
        <?php endif; ?>
        <aside class="evx-side"><div class="evx-sidein">
          <?php if ( $live || $list || $bgs ) : ?>
          <div class="evx-box evx-one">
          <?php if ( $live || $list ) : ?>
          <div class="evx-up">
            <div class="evx-scroll" tabindex="0" aria-label="Danh sách sự kiện">
              <?php if ( $live ) : ?>
              <h3 class="evx-h">Đang diễn ra</h3>
              <ul class="evx-list evx-now"><?php foreach ( $live as $e ) { $row( $e, true ); } ?></ul>
              <?php endif; ?>
              <?php if ( $list ) : ?>
              <h3 class="evx-h"<?php echo $live ? ' style="margin-top:14px"' : ''; ?>>Sắp diễn ra</h3>
              <ul class="evx-list"><?php foreach ( $list as $e ) { $row( $e ); } ?></ul>
              <?php endif; ?>
            </div>
          </div>
          <?php endif; ?>
          <?php if ( $bgs ) : ?>
          <div class="evx-bg">
            <h3 class="evx-h"><?php echo esc_html( get_theme_mod( 'agm_bg_title', '' ) ?: 'Meeting Background' ); ?></h3>
            <div class="evx-bgs">
              <?php foreach ( $bgs as $b ) : ?>
              <a href="<?php echo esc_url( $b['url'] ); ?>" download class="evx-bgi"><img src="<?php echo esc_url( $b['thumb'] ); ?>" alt="" loading="lazy"><span><?php echo esc_html( $b['label'] ); ?> <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 4v11M7 10l5 5 5-5M5 20h14"/></svg></span></a>
              <?php endforeach; ?>
            </div>
          </div>
          <?php endif; ?>
          </div>
          <?php endif; ?>
        </div></aside>
      </div>
