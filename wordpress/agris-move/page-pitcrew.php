<?php
/**
 * Template Name: Đăng ký Trạm sạc năng lượng
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }
get_header();
while ( have_posts() ) : the_post();
	$tours = agm_pit_tours(); $open = agm_pit_open();
	?>
<main id="top" class="tk">
  <?php get_template_part( 'parts/mini-hero' ); ?>
  <section class="band pit-sec">
    <div class="in pit pit-wrap">
      <div class="pit-art"><img src="<?php echo esc_url( agm_img( 'abi-pitcrew-tractor.webp' ) ); ?>" alt="" aria-hidden="true"></div>
      <div class="pit-main">
      <?php if ( ! $open ) : ?><div class="tk-form"><?php if ( agm_pit_paused() ) : ?><h2>Tạm dừng mở đăng ký</h2><p class="tk-note">Ban tổ chức sẽ thông báo khi mở lại. Cảm ơn bạn đã quan tâm.</p><?php else : ?><h2>Đã đóng đăng ký</h2><p class="tk-note">Cảm ơn bạn đã quan tâm. Ban tổ chức sẽ báo kết quả tới những bạn đã đăng ký.</p><?php endif; ?></div><?php endif; ?>
      <form class="tk-form st-form" data-pit<?php echo $open ? '' : ' hidden'; ?>>
        <label>Họ và tên<input name="name" required autocomplete="name"></label>
        <label>Email công ty<input name="email" type="email" required autocomplete="email" inputmode="email"><small class="pit-hint" data-email-hint hidden></small></label>
        <fieldset><legend>Đơn vị</legend><div class="chips"><?php foreach ( AGM_CENTERS as $c ) { printf( '<label><input type="radio" name="center" value="%1$s"><span>%1$s</span></label>', esc_html( $c ) ); } ?></div></fieldset>
        <fieldset><legend>Chọn tuyến <small>(Tuyến 2 và 3 trùng ngày, chọn một)</small></legend>
          <?php foreach ( $tours as $k => $t ) : ?>
          <label class="pit-tour"><input type="checkbox" name="tours[]" value="<?php echo esc_attr( $k ); ?>"><span><b><?php echo esc_html( $t[0] ); ?></b><?php echo esc_html( $t[1] . ' – ' . $t[2] ); ?></span></label>
          <?php endforeach; ?>
        </fieldset>
        <fieldset><legend>Bạn muốn góp sức ở khâu nào <small>(chọn nhiều)</small></legend><div class="chips"><?php foreach ( AGM_ROLES as $r ) { printf( '<label><input type="checkbox" name="roles[]" value="%1$s"><span>%1$s</span></label>', esc_html( $r ) ); } ?><label><input type="checkbox" name="role_other_on" value="1" data-other><span>Khác</span></label></div>
          <input name="role_other" maxlength="80" placeholder="Bạn muốn góp sức ở khâu nào khác?" hidden></fieldset>
        <p class="tk-msg" role="status" hidden></p>
        <button class="btn" type="submit">Gửi đăng ký</button>
      </form>
      <div class="pit-side">
        <div class="pit-done" hidden>
          <p class="pit-ok">Đăng ký thành công</p>
          <h2 class="pit-num"></h2>
          <ul class="pit-st"></ul>
          <p class="tk-note">Ban tổ chức sẽ xét chọn và báo kết quả tới bạn.</p>
          <canvas id="pitCard" width="1080" height="1350"></canvas>
          <div class="pit-act"><button type="button" class="btn" id="pitDown">Tải thẻ Trạm sạc</button><button type="button" class="btn ghost" id="pitCopy">Sao chép để share Engage</button></div>
          <p class="cf-msg" id="pitCopied" hidden>Đã sao chép</p>
        </div>
      </div>
      </div>
    </div>
  </section>
  <div class="seam" data-next="#e9f6fb" data-h="90" data-tones="#d3eadb,#9bd8b1d0" data-line="lime"></div>
  <section class="band ct-rules" id="faq">
    <div class="in ct-faq">
      <div><h2 class="gt">Câu hỏi<br>thường gặp</h2><img src="<?php echo esc_url( agm_img( 'abi-flag.webp' ) ); ?>" alt="" aria-hidden="true"></div>
      <div class="ct-acc">
        <details open><summary>Trạm sạc năng lượng là gì?</summary><div><p>Trạm sạc năng lượng là điểm dừng chân của đoàn HO tại các nhà máy và vùng nguyên liệu trong mùa Vào vụ. Tại mỗi trạm, đoàn trao nước tiếp năng lượng, gửi thư cảm ơn từ HO và chụp hình cùng anh chị em CBNV, nông dân. Bạn đăng ký để cùng đoàn đi tiếp sức đồng đội ở tuyến đầu.</p></div></details>
        <details><summary>Có những tuyến nào?</summary><div><p><b>Tuyến 1</b> (25 – 27/12): Kasekam (Campuchia) → TTCS → AgriS Tây Ninh → Trạm Nông vụ.<br><b>Tuyến 2</b> (28 – 30/12): Phan Rang → Ninh Hòa, về TP.HCM ngày 30/12.<br><b>Tuyến 3</b> (28 – 31/12): AgriS Gia Lai, về TP.HCM ngày 31/12.<br>Lịch trình chi tiết là dự kiến, ban tổ chức sẽ gửi bản chính thức cho những bạn được chọn.</p></div></details>
        <details><summary>Ai được đăng ký?</summary><div><p>Toàn thể CBNV AgriS thuộc HO, ComC, ProC và AgriC. Bạn nhập họ tên và email công ty để hệ thống xác nhận.</p></div></details>
        <details><summary>Tôi có thể đăng ký nhiều tuyến không?</summary><div><p>Có. Bạn có thể chọn Tuyến 1 cùng với Tuyến 2 hoặc Tuyến 3. Tuyến 2 và Tuyến 3 đi cùng thời gian nên chỉ chọn được một. Ban tổ chức xét chọn riêng cho từng tuyến.</p></div></details>
        <details><summary>Ban tổ chức xét chọn thế nào?</summary><div><p>Không giới hạn số lượng đăng ký. Nếu số người vượt khả năng sắp xếp của chuyến đi, những bạn đăng ký sớm hơn được ưu tiên. Số thứ tự bạn nhận sau khi đăng ký chính là thứ tự này.</p></div></details>
        <details><summary>Khi nào tôi biết kết quả?</summary><div><p>Sau khi đóng đăng ký (23:59 ngày <?php echo esc_html( wp_date( 'd/m/Y', strtotime( agm_pit_deadline() ) ) ); ?>), ban tổ chức sẽ thông báo kết quả trực tiếp đến bạn qua email hoặc Teams.</p></div></details>
        <details><summary>Tham gia có cần xin phép quản lý không?</summary><div><p>Bạn nên trao đổi trước với quản lý trực tiếp để sắp xếp công việc trong những ngày đi cùng đoàn. Ban tổ chức sẽ phối hợp với đơn vị khi xác nhận danh sách.</p></div></details>
        <details><summary>Chi phí đi lại, ăn ở thế nào?</summary><div><p>Ban tổ chức bố trí phương tiện di chuyển cho đoàn. Chi phí ăn ở trong chuyến đi được thanh toán từ công tác phí của người tham gia.</p></div></details>
        <details><summary>Tôi muốn sửa thông tin đã đăng ký?</summary><div><p>Bạn bấm nút Góp ý ở đầu trang, ghi email cùng nội dung cần sửa, ban tổ chức sẽ cập nhật giúp bạn.</p></div></details>
      </div>
    </div>
  </section>
</main>
<?php endwhile; get_footer();
