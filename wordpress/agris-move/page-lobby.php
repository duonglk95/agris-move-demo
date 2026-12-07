<?php
/**
 * Template Name: Sảnh AgriS MOVE (game hub)
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }
get_header();
while ( have_posts() ) : the_post();
?>
<main id="top" class="page-main lobby-page">
  <section class="band page-band">
    <div class="in stack" style="gap:14px">
      <h1 class="page-title"><?php the_title(); ?></h1>
      <div class="lede"><?php the_content(); ?></div>
      <div class="lb-stage" id="lb-stage">
        <canvas id="lb-canvas" aria-label="Sảnh AgriS MOVE: bản đồ từ vùng nguyên liệu qua nhà máy đến thị trường" role="img"></canvas>
        <div class="lb-zones" aria-hidden="true"><span>Vùng nguyên liệu</span><span>Nhà máy</span><span>Thị trường</span></div>
        <button type="button" class="btn lb-enter" id="lb-enter" hidden></button>
        <form class="lb-chat" id="lb-chat" autocomplete="off" hidden>
          <input id="lb-say" maxlength="80" placeholder="Nhập lời chào rồi nhấn Enter" aria-label="Chat">
          <button class="btn" type="submit">Gửi</button>
        </form>
        <div class="lb-ov" id="lb-pick">
          <h2>Chọn nhân vật của bạn</h2>
          <form id="lb-who" novalidate>
            <div class="lb-skins" id="lb-skins"></div>
            <label>Tên hiển thị<input name="name" maxlength="24" autocomplete="nickname" required></label>
            <p class="lb-err" id="lb-err" role="status" hidden></p>
            <button class="btn" type="submit">Vào sảnh</button>
          </form>
        </div>
      </div>
      <p class="lb-help">Di chuyển bằng phím mũi tên / WASD hoặc bấm vào bản đồ. Đến gần cổng để vào chơi. Bản thử: chưa có người chơi thật, các bạn đi dạo là nhân vật mẫu.</p>
    </div>
  </section>
</main>
<?php endwhile; get_footer();
