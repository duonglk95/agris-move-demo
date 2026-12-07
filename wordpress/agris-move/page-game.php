<?php
/**
 * Template Name: Game – Đưa mía về nhà máy
 * Intro text = page content (editable in admin).
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }
get_header();
while ( have_posts() ) : the_post();
?>
<main id="top" class="page-main game-page">
  <section class="band page-band">
    <div class="in stack" style="gap:18px">
      <h1 class="page-title"><?php the_title(); ?></h1>
      <div class="lede"><?php the_content(); ?></div>
      <div class="gm-wrap">
        <div class="gm-stage" id="gm-stage">
          <canvas id="gm-canvas" width="900" height="360" aria-label="Màn chơi: ABI chở mía vượt chướng ngại về nhà máy" role="img"></canvas>
          <div class="gm-hud" aria-live="off"><span id="gm-score">0</span><small>tấn mía · <span id="gm-best">0</span> cao nhất</small></div>
          <button type="button" class="gm-fs" id="gm-fs" aria-label="Toàn màn hình" title="Toàn màn hình"><svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 9V4h5M20 9V4h-5M4 15v5h5M20 15v5h-5"/></svg></button>
          <div class="gm-ov" id="gm-start">
            <h2>Đưa mía về nhà máy</h2>
            <p>Bấm, chạm màn hình hoặc nhấn phím cách để ABI nhảy qua chướng ngại. Càng xa, càng nhiều tấn mía về nhà máy.</p>
            <form id="gm-who" novalidate>
              <label>Tên của bạn<input name="name" maxlength="40" autocomplete="nickname" required></label>
              <fieldset><legend>Đơn vị</legend><div class="chips" id="gm-centers"></div></fieldset>
              <p class="gm-err" id="gm-who-err" role="status" hidden></p>
              <button class="btn" type="submit">Bắt đầu chơi</button>
            </form>
          </div>
          <div class="gm-ov" id="gm-quiz" hidden>
            <p class="gm-kick">Va chạm rồi! Trả lời đúng để được hồi sinh một lần</p>
            <h2 id="gm-q"></h2>
            <div class="gm-opts" id="gm-opts"></div>
            <div class="gm-timer"><i id="gm-bar"></i></div>
          </div>
          <div class="gm-ov" id="gm-over" hidden>
            <p class="gm-kick" id="gm-msg"></p>
            <p class="gm-big"><span id="gm-final">0</span> tấn mía</p>
            <p class="gm-rank" id="gm-rank"></p>
            <button class="btn" type="button" id="gm-again">Chơi lại</button>
          </div>
        </div>
        <aside class="gm-top">
          <h2>Bảng xếp hạng</h2>
          <ol id="gm-list"></ol>
          <p class="gm-note">Điểm cao nhất của mỗi người được giữ lại.</p>
        </aside>
      </div>
    </div>
  </section>
</main>
<?php endwhile; get_footer();
