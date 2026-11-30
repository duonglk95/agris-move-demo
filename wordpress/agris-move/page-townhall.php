<?php
/**
 * Template Name: Townhall – Câu hỏi & góp ý
 * Intro text = page content (editable in admin).
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }
get_header();
while ( have_posts() ) : the_post();
?>
<main id="top" class="page-main th-page">
  <section class="band page-band">
    <div class="in th-wrap">
      <div class="th-intro stack" style="gap:14px">
        <h1 class="page-title"><?php the_title(); ?></h1>
        <div class="lede"><?php the_content(); ?></div>
        <img class="th-abi" src="<?php echo esc_url( agm_img( 'abi-clipboard.webp' ) ); ?>" alt="" aria-hidden="true" width="520" height="600">
      </div>
      <form class="tk-form st-form th-form" data-th novalidate>
        <fieldset><legend>Bạn muốn gửi</legend><div class="chips"><?php foreach ( AGM_TH_KIND as $i => $k ) { printf( '<label><input type="radio" name="kind" value="%1$s"%2$s><span>%1$s</span></label>', esc_html( $k ), 0 === $i ? ' checked' : '' ); } ?></div></fieldset>
        <label>Nội dung <small data-count>0/1500</small><textarea name="message" maxlength="1500" required placeholder="Câu hỏi hoặc ý kiến của bạn…"></textarea></label>
        <label>Gửi đến <small>(không bắt buộc) lãnh đạo, phòng ban hoặc chủ đề</small><input name="to" maxlength="80" placeholder="VD: Ban Tổng Giám đốc, Chủ đề chính sách phúc lợi nhân viên..."></label>
        <fieldset><legend>Đơn vị <small>(không bắt buộc)</small></legend><div class="chips"><?php foreach ( AGM_CENTERS as $c ) { printf( '<label><input type="radio" name="center" value="%1$s"><span>%1$s</span></label>', esc_html( $c ) ); } ?></div></fieldset>
        <label class="th-anon"><input type="checkbox" name="anon" value="1" checked> Gửi ẩn danh</label>
        <label data-th-name hidden>Họ và tên<input name="name" maxlength="60" autocomplete="name"></label>
        <p class="tk-msg" role="status" hidden></p>
        <button class="btn" type="submit">Gửi ý kiến</button>
      </form>
    </div>
  </section>
</main>
<?php endwhile; get_footer();
