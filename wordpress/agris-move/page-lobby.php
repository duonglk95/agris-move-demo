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
        <button type="button" class="lb-fs" id="lb-fs" aria-label="Toàn màn hình" title="Toàn màn hình"><svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 9V4h5M20 9V4h-5M4 15v5h5M20 15v5h-5"/></svg></button>
        <div class="lb-zones" aria-hidden="true"><span>Vùng nguyên liệu</span><span>Nhà máy</span><span>Thị trường</span></div>
        <div class="lb-card" id="lb-card" role="dialog" aria-label="Tương tác với đồng đội" hidden>
          <button type="button" class="lb-x" id="lb-x" aria-label="Đóng">&times;</button>
          <p class="lb-hi" id="lb-hi"></p>
          <p class="lb-sub">Rủ bạn ấy đến khu vực nào để hỗ trợ?</p>
          <div class="lb-go" id="lb-go"></div>
          <button type="button" class="btn ghost" id="lb-msg-open">Nói thông điệp</button>
          <form id="lb-msg" autocomplete="off" hidden><input id="lb-say" maxlength="80" placeholder="Gửi một thông điệp ngắn" aria-label="Thông điệp"><button class="btn" type="submit">Gửi</button></form>
        </div>
        <div class="lb-ov" id="lb-pick">
          <h2>Chọn nhân vật của bạn</h2>
          <form id="lb-who" novalidate>
            <div class="lb-car"><button type="button" class="lb-arr" id="lb-prev" aria-label="Nhân vật trước">&lsaquo;</button><div class="lb-skins" id="lb-skins"></div><button type="button" class="lb-arr" id="lb-next" aria-label="Nhân vật tiếp theo">&rsaquo;</button></div><div class="lb-dots" id="lb-dots" aria-hidden="true"></div>
            <label>Tên hiển thị<input name="name" maxlength="24" autocomplete="nickname" required></label>
            <p class="lb-err" id="lb-err" role="status" hidden></p>
            <button class="btn" type="submit">Vào sảnh</button>
          </form>
        </div>
      </div>
      <p class="lb-help">Di chuyển bằng phím mũi tên / WASD hoặc bấm vào bản đồ. Bấm vào cổng để đi tới và vào chơi luôn. Bấm vào một nhân vật để chào và rủ đi cùng. Bản thử: chưa có người chơi thật, các bạn đi dạo là nhân vật mẫu.</p>
    </div>
  </section>
</main>
<?php endwhile; get_footer();
