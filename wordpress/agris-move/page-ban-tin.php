<?php
/**
 * Template Name: Bản tin (lưu trữ)
 * All news posts, newest first, filter by category, 12 per page. Intro = page content.
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }
get_header();
$cat   = isset( $_GET['chuyen-muc'] ) ? sanitize_title( wp_unslash( $_GET['chuyen-muc'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
$paged = max( 1, (int) get_query_var( 'paged' ), (int) get_query_var( 'page' ) );
$q     = new WP_Query( array( 'post_type' => 'post', 'post_status' => 'publish', 'posts_per_page' => 12, 'paged' => $paged, 'category_name' => $cat, 'ignore_sticky_posts' => true ) );
$cats  = get_categories( array( 'hide_empty' => true, 'exclude' => array( (int) get_option( 'default_category' ) ) ) );
$base  = get_permalink();
?>
<main id="top" class="page-main">
  <section class="band page-band">
    <div class="in stack">
      <div class="stack" style="gap:12px">
        <h1 class="page-title"><?php the_title(); ?></h1>
        <?php while ( have_posts() ) : the_post(); if ( get_the_content() ) : ?><div class="lede"><?php the_content(); ?></div><?php endif; endwhile; ?>
      </div>
      <?php if ( $cats ) : ?>
      <nav class="nw-filter" aria-label="Chuyên mục">
        <a href="<?php echo esc_url( $base ); ?>"<?php echo $cat ? '' : ' aria-current="page"'; ?>>Tất cả</a>
        <?php foreach ( $cats as $c ) : ?><a href="<?php echo esc_url( add_query_arg( 'chuyen-muc', $c->slug, $base ) ); ?>"<?php echo $cat === $c->slug ? ' aria-current="page"' : ''; ?>><?php echo esc_html( $c->name ); ?></a><?php endforeach; ?>
      </nav>
      <?php endif; ?>
      <?php if ( $q->have_posts() ) : ?>
      <div class="news nw-grid"><?php foreach ( $q->posts as $p ) { agm_news_card( $p ); } ?></div>
      <?php
      $links = paginate_links( array( 'total' => $q->max_num_pages, 'current' => $paged, 'prev_text' => 'Trước', 'next_text' => 'Sau', 'add_args' => $cat ? array( 'chuyen-muc' => $cat ) : false ) );
      if ( $links ) { echo '<nav class="nav-links nw-pages">' . wp_kses_post( $links ) . '</nav>'; } ?>
      <?php else : ?>

      <p class="tk-empty">Chưa có bài viết trong chuyên mục này.</p>
      <?php endif; wp_reset_postdata(); ?>
    </div>
  </section>
</main>
<?php
get_footer();
