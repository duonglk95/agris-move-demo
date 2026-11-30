<?php
/**
 * Events block (homepage + Sự kiện page): key event banner on the left with title + button under it;
 * on the right a compact "Sắp diễn ra" list (first 4, the rest folded) and the monthly meeting backgrounds.
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }
$evg   = agm_event_groups();
$wd    = array( 'CN', 'T2', 'T3', 'T4', 'T5', 'T6', 'T7' );
$keys  = array_values( array_filter( $evg['live'], function ( $e ) { return $e['key']; } ) );
$list  = array_merge( array_values( array_filter( $evg['live'], function ( $e ) { return ! $e['key']; } ) ), $evg['soon'] );
$bgs   = agm_meeting_bgs();
$row   = function ( $e ) use ( $wd ) {
	$live = $e['start'] <= time();
	$days = (int) ceil( ( $e['start'] - time() ) / DAY_IN_SECONDS );
	$tag  = $e['url'] ? 'a' : 'div';
	printf( '<li><%1$s class="evx-row"%2$s><span class="evx-d"><b>%3$s</b>Th%4$s · %5$s</span><span class="evx-t">%6$s<small>%7$s</small></span></%1$s></li>',
		$tag, $e['url'] ? ' href="' . esc_url( $e['url'] ) . '"' : '', esc_html( wp_date( 'd', $e['start'] ) ), esc_html( wp_date( 'n', $e['start'] ) ),
		esc_html( $wd[ (int) wp_date( 'w', $e['start'] ) ] ), esc_html( $e['place'] ? $e['place'] : $e['title'] ),
		$live ? '<i class="ev-dot"></i>Đang diễn ra' : esc_html( $days <= 1 ? 'Ngày mai' : 'Còn ' . $days . ' ngày' ) );
};
if ( ! $keys && ! $list ) : ?><p class="ev-empty" data-rv>Sự kiện mới sẽ sớm cập nhật.</p><?php endif; ?>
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
        <aside class="evx-side">
          <?php if ( $list ) : ?>
          <div class="evx-box">
            <h3 class="evx-h">Sắp diễn ra</h3>
            <ul class="evx-list"><?php foreach ( array_slice( $list, 0, 4 ) as $e ) { $row( $e ); } ?></ul>
            <?php if ( count( $list ) > 4 ) : ?>
            <details class="evx-more"><summary>Xem thêm <?php echo esc_html( count( $list ) - 4 ); ?> sự kiện</summary><ul class="evx-list"><?php foreach ( array_slice( $list, 4 ) as $e ) { $row( $e ); } ?></ul></details>
            <?php endif; ?>
          </div>
          <?php endif; ?>
          <?php if ( $bgs ) : ?>
          <div class="evx-box evx-bg">
            <h3 class="evx-h"><?php echo esc_html( get_theme_mod( 'agm_bg_title', 'Background họp tháng ' . wp_date( 'n' ) ) ); ?></h3>
            <div class="evx-bgs">
              <?php foreach ( $bgs as $b ) : ?>
              <a href="<?php echo esc_url( $b['url'] ); ?>" download class="evx-bgi"><img src="<?php echo esc_url( $b['thumb'] ); ?>" alt="" loading="lazy"><span><?php echo esc_html( $b['label'] ); ?> <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 4v11M7 10l5 5 5-5M5 20h14"/></svg></span></a>
              <?php endforeach; ?>
            </div>
          </div>
          <?php endif; ?>
        </aside>
      </div>
