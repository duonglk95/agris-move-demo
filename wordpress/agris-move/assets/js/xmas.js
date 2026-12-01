/* Hidden gem: click ABI 3 times -> Christmas mode (snow, lights) + a wish card to Santa. */
(function () {
  var abi = document.querySelector('.th-abi');
  if (!abi || !window.AGX) return;
  var KEY = 'agm_xmas', reduce = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  var clicks = 0, timer, started = false, dlg, fab, snowOn = false;

  abi.style.cursor = 'default';
  abi.addEventListener('click', function () {
    abi.classList.remove('xm-wig'); void abi.offsetWidth; abi.classList.add('xm-wig');
    clicks++; clearTimeout(timer); timer = setTimeout(function () { clicks = 0; }, 1800);
    if (clicks >= 3) { clicks = 0; start(true); }
  });
  try { if (sessionStorage.getItem(KEY)) start(false); } catch (e) {}

  function el(tag, cls, html) { var n = document.createElement(tag); if (cls) n.className = cls; if (html != null) n.innerHTML = html; return n; }

  function start(open) {
    if (!started) {
      started = true;
      document.documentElement.classList.add('xmas');
      try { sessionStorage.setItem(KEY, '1'); } catch (e) {}
      lights(); snow();
      fab = el('button', 'xm-fab', '<span aria-hidden="true">✉</span> Gửi điều ước cho ông già Noel');
      fab.type = 'button'; fab.addEventListener('click', openCard); document.body.appendChild(fab);
    }
    if (open) openCard();
  }

  function lights() {
    var w = el('div', 'xm-lights'); w.setAttribute('aria-hidden', 'true');
    var n = Math.max(14, Math.round(window.innerWidth / 46)), cols = ['#ff4d5a', '#ffd35c', '#7fe3a6', '#fff4d6'];
    for (var i = 0; i < n; i++) { var b = el('i'); b.style.setProperty('--c', cols[i % 4]); b.style.animationDelay = (i * 0.19) + 's'; w.appendChild(b); }
    document.body.appendChild(w);
  }

  function snow() {
    if (reduce) return;
    var c = el('canvas', 'xm-snow'), x = c.getContext('2d'), W, H, dpr = Math.min(2, window.devicePixelRatio || 1), f = [];
    c.setAttribute('aria-hidden', 'true'); document.body.appendChild(c);
    function size() { W = c.width = innerWidth * dpr; H = c.height = innerHeight * dpr; }
    size(); addEventListener('resize', size);
    var N = innerWidth < 700 ? 55 : 110;
    for (var i = 0; i < N; i++) f.push({ x: Math.random() * W, y: Math.random() * H, r: (0.8 + Math.random() * 2.6) * dpr, v: (0.4 + Math.random() * 1.1) * dpr, s: Math.random() * 6.28, a: 0.45 + Math.random() * 0.5 });
    snowOn = true;
    (function tick() {
      if (!snowOn) return;
      x.clearRect(0, 0, W, H);
      for (var i = 0; i < f.length; i++) {
        var p = f[i]; p.y += p.v; p.s += 0.015; p.x += Math.sin(p.s) * 0.6 * dpr;
        if (p.y > H + 6) { p.y = -6; p.x = Math.random() * W; }
        x.globalAlpha = p.a; x.fillStyle = '#fff'; x.beginPath(); x.arc(p.x, p.y, p.r, 0, 6.283); x.fill();
      }
      requestAnimationFrame(tick);
    })();
  }

  function build() {
    dlg = el('dialog', 'xm-card'); dlg.setAttribute('aria-labelledby', 'xm-h');
    dlg.innerHTML =
      '<button class="xm-x" type="button" aria-label="Đóng"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round"><path d="M6 6l12 12M18 6L6 18"/></svg></button>' +
      '<div class="xm-sparks" aria-hidden="true"></div>' +
      '<div class="xm-pane xm-write">' +
        '<p class="xm-kicker">Bạn đã mở khóa quà Giáng sinh</p>' +
        '<h2 id="xm-h">Gửi điều ước đến ông già Noel</h2>' +
        '<p class="xm-sub">Viết điều ước của bạn cho AgriS năm 2027. Mỗi email gửi một lá thư và được vào danh sách quay thưởng tại buổi Townhall.</p>' +
        '<form novalidate>' +
          '<label>Họ và tên<input name="name" maxlength="60" autocomplete="name" required></label>' +
          '<label>Email công ty<input name="email" type="email" maxlength="100" autocomplete="email" inputmode="email" required></label>' +
          '<label><span>Điều ước của bạn <small data-n>0/280</small></span><textarea name="wish" maxlength="280" rows="4" required placeholder="Năm 2027, mình ước…"></textarea></label>' +
          '<input class="xm-hp" name="website" tabindex="-1" autocomplete="off" aria-hidden="true">' +
          '<p class="xm-msg" role="status" hidden></p>' +
          '<button class="xm-send" type="submit"><span>Gửi tới Bắc Cực</span></button>' +
          '<p class="xm-note">Email chỉ dùng để quay thưởng tại Townhall.</p>' +
        '</form>' +
      '</div>' +
      '<div class="xm-pane xm-fly" hidden>' +
        '<div class="xm-env"><div class="xm-letter"></div><div class="xm-body"></div><div class="xm-flap"></div></div>' +
      '</div>' +
      '<div class="xm-pane xm-done" hidden>' +
        '<p class="xm-kicker">Thư đã bay tới Bắc Cực</p>' +
        '<h2>Cảm ơn bạn!</h2>' +
        '<p class="xm-sub">Điều ước của bạn đã được ghi lại. Mã dự thưởng của bạn:</p>' +
        '<p class="xm-code" data-code></p>' +
        '<p class="xm-sub">Hẹn gặp bạn tại buổi Townhall, nơi ông già Noel quay thưởng.</p>' +
        '<button class="xm-send" type="button" data-close><span>Đóng</span></button>' +
      '</div>';
    document.body.appendChild(dlg);
    var sp = dlg.querySelector('.xm-sparks');
    for (var i = 0; i < 18; i++) { var s = el('b'); s.style.left = (Math.random() * 100) + '%'; s.style.top = (Math.random() * 100) + '%'; s.style.setProperty('--s', (6 + Math.random() * 10) + 'px'); s.style.animationDelay = (Math.random() * 3) + 's'; sp.appendChild(s); }
    dlg.addEventListener('click', function (e) { if (e.target === dlg || e.target.closest('.xm-x,[data-close]')) dlg.close(); });
    var ta = dlg.querySelector('textarea'), cnt = dlg.querySelector('[data-n]');
    ta.addEventListener('input', function () { cnt.textContent = ta.value.length + '/280'; });
    dlg.querySelector('form').addEventListener('submit', submit);
  }

  function openCard() { if (!dlg) build(); if (!dlg.open) dlg.showModal(); }

  function submit(e) {
    e.preventDefault();
    var f = e.target, msg = f.querySelector('.xm-msg'), btn = f.querySelector('.xm-send');
    function say(t) { msg.textContent = t; msg.hidden = false; }
    if (!f.name.value.trim() || !f.email.validity.valid || !f.email.value || f.wish.value.trim().length < 5) { say('Bạn điền đủ họ tên, email và điều ước nhé.'); return; }
    msg.hidden = true; btn.disabled = true;
    var fd = new FormData(f); fd.append('action', 'agm_wish'); fd.append('nonce', AGX.nonce);
    fetch(AGX.ajax, { method: 'POST', body: fd, credentials: 'same-origin' }).then(function (r) { return r.json(); }).then(function (j) {
      btn.disabled = false;
      if (!j || !j.success) { say((j && j.data && j.data.message) || 'Chưa gửi được, bạn thử lại nhé.'); return; }
      fly(j.data.code);
    }).catch(function () { btn.disabled = false; say('Mạng đang chập chờn, bạn thử lại nhé.'); });
  }

  function fly(code) {
    var write = dlg.querySelector('.xm-write'), pane = dlg.querySelector('.xm-fly'), done = dlg.querySelector('.xm-done'), env = dlg.querySelector('.xm-env');
    dlg.querySelector('[data-code]').textContent = code; dlg.classList.add('is-flying');
    write.hidden = true; pane.hidden = false;
    var wait = reduce ? 200 : 1;
    function at(ms, cls) { setTimeout(function () { env.classList.add(cls); }, reduce ? 0 : ms); }
    at(50, 'in'); at(650, 'drop'); at(1350, 'shut'); at(1950, 'go');
    setTimeout(function () { pane.hidden = true; done.hidden = false; dlg.classList.remove('is-flying'); }, reduce ? 400 : 3300);
    if (fab) fab.hidden = true;
  }
})();
