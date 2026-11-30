<?php
/**
 * One article, podcast episode or MOVER profile.
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }
get_header();
while ( have_posts() ) :
	the_post();
	$type = get_post_type();
	$back = array(
		'post'    => array( agm_news_url(), 'Bản tin MOVE' ),
		'podcast' => array( get_post_type_archive_link( 'podcast' ), 'AgriS-thing' ),
		'mover'   => array( agm_top50_url() . '#cac-mover', 'TOP 50 MOVERS' ),
	);
	$crumb = isset( $back[ $type ] ) ? $back[ $type ] : array( home_url( '/' ), 'Trang chủ' );
	?>
<main id="top" class="page-main">
  <article class="band page-band">
    <div class="in entry-wrap">
      <a class="crumb" href="<?php echo esc_url( $crumb[0] ); ?>">‹ <?php echo esc_html( $crumb[1] ); ?></a>
      <header class="entry-head">
        <?php if ( 'post' === $type ) : $cats = get_the_category(); ?>
          <p class="entry-meta"><?php if ( $cats ) : ?><span class="chip-inline"><?php echo esc_html( $cats[0]->name ); ?></span><?php endif; ?><time datetime="<?php echo esc_attr( get_the_date( 'Y-m-d' ) ); ?>"><?php echo esc_html( get_the_date( 'd/m/Y' ) ); ?></time></p>
        <?php endif; ?>
        <h1 class="page-title"><?php the_title(); ?></h1>
        <?php if ( has_excerpt() && 'mover' !== $type ) : ?><p class="lede"><?php echo esc_html( get_the_excerpt() ); ?></p><?php endif; ?>
      </header>
      <?php if ( has_post_thumbnail() && 'podcast' !== $type && 'mover' !== $type ) : ?>
        <figure class="entry-cover"><?php the_post_thumbnail( 'large' ); ?></figure>
      <?php endif; ?>
      <div class="entry"><?php the_content(); ?></div>
    </div>
  </article>
  <?php if ( 'post' === $type && ( $rel = agm_related_posts( get_the_ID() ) ) ) : ?>
  <section class="band rel-band" aria-labelledby="relH">
    <div class="in stack">
      <div class="rel-head"><h2 id="relH">Bài viết liên quan</h2><a class="more" href="<?php echo esc_url( agm_news_url() ); ?>">Tất cả bài viết <?php echo agm_arrow(); // phpcs:ignore ?></a></div>
      <div class="news"><?php foreach ( $rel as $r ) { agm_news_card( $r ); } ?></div>
    </div>
  </section>
  <?php endif; ?>
</main>
	<?php
endwhile;
get_footer();
