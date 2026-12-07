/* "Đưa mía về nhà máy": endless runner. One revive per run, via a knowledge question. */
(function () {
  var G = window.AGG, cv = document.getElementById('gm-canvas');
  if (!G || !cv) return;
  var $ = function (id) { return document.getElementById(id); };
  var ctx = cv.getContext('2d'), W = 900, H = 360, GY = 317, k = 1;
  var stage = $('gm-stage'), elScore = $('gm-score'), elBest = $('gm-best');
  var ov = { start: $('gm-start'), quiz: $('gm-quiz'), over: $('gm-over') };
  var LS = 'agm_game', me = { name: '', center: '' }, best = 0, token = '';
  try { var s = JSON.parse(localStorage.getItem(LS) || '{}'); me.name = s.name || ''; me.center = s.center || ''; best = s.best || 0; } catch (e) {}
  elBest.textContent = best;

  /* sprites (art by the AgriS team; every size below is in game units, atlas pixels are 2x) */
  var IMG = {}, FILES = { abi: 'abi-run.webp', obs: 'obstacles.webp', road: 'road.webp', cane: 'cane.webp', fac: 'factory.webp' };
  Object.keys(FILES).forEach(function (n) { var im = new Image(); im.src = G.art + FILES[n] + '?v=' + G.v; IMG[n] = im; });
  function ok(im) { return im && im.complete && im.naturalWidth > 0; }
  var OA = { pothole: [0, 94, 164, 48], rock: [170, 64, 114, 78], pile: [290, 60, 127, 82], log: [423, 43, 145, 99], cowA: [574, 0, 160, 142], cowB: [740, 1, 176, 141], barrel: [922, 24, 105, 118], hay: [1033, 37, 151, 105] };
  var FR = { w: 144, h: 121.5, cx: 93 };  /* one ABI frame in game units; cx = where ABI's body sits inside it */
  var state = 'idle', t = 0, dist = 0, speed = 330, tons = 0, revived = false, inv = 0, obs = [], nextGap = 500, fac = null, toast = null, shake = 0, ended = false;
  var P = { x: 220, y: GY, vy: 0, g: true, sq: 0, ap: 0 }, dust = [];
  var clouds = [], i;
  for (i = 0; i < 5; i++) clouds.push({ x: Math.random() * W, y: 30 + Math.random() * 80, s: 0.6 + Math.random() * 0.8 });

  /* ---------- sizing ---------- */
  function fit() { var r = cv.getBoundingClientRect(), d = Math.min(2, window.devicePixelRatio || 1); cv.width = Math.round(r.width * d); cv.height = Math.round(r.width * d * H / W); k = cv.width / W; }
  fit(); addEventListener('resize', fit);

  /* ---------- full screen (real API, or a fixed overlay where the browser has none, e.g. iPhone) ---------- */
  var fsb = $('gm-fs'), root = document.documentElement;
  function pseudo(on) { stage.classList.toggle('gm-full', on); root.classList.toggle('gm-lock', on); setTimeout(fit, 60); }
  function inFull() { return document.fullscreenElement === stage || stage.classList.contains('gm-full'); }
  fsb.addEventListener('click', function (e) {
    e.stopPropagation();
    if (inFull()) { if (document.fullscreenElement) document.exitFullscreen(); pseudo(false); return; }
    var go = stage.requestFullscreen ? stage.requestFullscreen() : null;
    if (go && go.then) { go.then(function () { root.classList.add('gm-lock'); try { screen.orientation.lock('landscape').catch(function () {}); } catch (x) {} setTimeout(fit, 60); }).catch(function () { pseudo(true); }); } else { pseudo(true); }
  });
  document.addEventListener('fullscreenchange', function () { if (!document.fullscreenElement) { root.classList.remove('gm-lock'); try { screen.orientation.unlock(); } catch (x) {} } setTimeout(fit, 60); });
  addEventListener('keydown', function (e) { if (e.key === 'Escape' && stage.classList.contains('gm-full')) pseudo(false); });

  /* ---------- input ---------- */
  var held = false;
  function jump() { if (state === 'run' && P.g) { P.vy = -800; P.g = false; P.sq = 0; puff(P.x - 14, 4); } }
  addEventListener('keydown', function (e) {
    if ((e.code === 'Space' || e.code === 'ArrowUp' || e.code === 'KeyW') && state === 'run') { e.preventDefault(); if (!held) jump(); held = true; }
  });
  addEventListener('keyup', function (e) { if (e.code === 'Space' || e.code === 'ArrowUp' || e.code === 'KeyW') held = false; });
  stage.addEventListener('pointerdown', function (e) { if (state === 'run' && !e.target.closest('.gm-ov') && !e.target.closest('.gm-fs')) { jump(); held = true; } });
  addEventListener('pointerup', function () { held = false; });
  stage.style.touchAction = 'none';

  /* ---------- obstacles ---------- */
  /* a = atlas sprite, w/h = drawn size, y = sink into the road, hl/hr = hit-box insets, hh = hit-box height (a hop must lift the wheels above hh) */
  var KINDS = [
    { n: 'pothole', a: 'pothole', w: 82, h: 24, y: 8, hl: 10, hr: 10, hh: 10, wt: 3 },
    { n: 'rock', a: 'rock', w: 57, h: 39, y: 2, hl: 9, hr: 9, hh: 28, wt: 2 },
    { n: 'pile', a: 'pile', w: 63, h: 41, y: 2, hl: 9, hr: 9, hh: 32, wt: 2 },
    { n: 'log', a: 'log', w: 72, h: 50, y: 2, hl: 8, hr: 8, hh: 34, wt: 2 },
    { n: 'cow', a: 'cowA', w: 80, h: 71, y: 1, hl: 12, hr: 14, hh: 56, wt: 1.5 },
    { n: 'cow', a: 'cowA', w: 80, h: 71, y: 1, hl: 12, hr: 14, hh: 56, wt: 2, walk: true },
    { n: 'barrel', a: 'barrel', w: 52, h: 59, y: 2, hl: 9, hr: 9, hh: 50, wt: 1.5 },
    { n: 'hay', a: 'hay', w: 75, h: 52, y: 2, hl: 9, hr: 9, hh: 40, wt: 1.5 }
  ];
  var KSUM = KINDS.reduce(function (s, q) { return s + q.wt; }, 0);
  function pick() { var r = Math.random() * KSUM; for (var q = 0; q < KINDS.length; q++) { r -= KINDS[q].wt; if (r <= 0) return KINDS[q]; } return KINDS[0]; }
  function spawn() {
    var kd = pick();
    obs.push({ kd: kd, x: W + 60, ex: kd.walk ? 70 : 0, ph: Math.random() * 6 });
    if (kd.n === 'rock' && Math.random() < 0.3) obs.push({ kd: kd, x: W + 60 + 64, ex: 0, ph: 0 });
    nextGap = speed * (0.8 + Math.random() * 0.72) + 130;
  }
  function puff(x, n) { for (var q = 0; q < n; q++) dust.push({ x: x + Math.random() * 20, y: GY - 2, vx: -40 - Math.random() * 70, vy: -20 - Math.random() * 40, l: 0.45 }); }

  /* ---------- run control ---------- */
  function reset() {
    t = 0; dist = 0; speed = 330; tons = 0; revived = false; inv = 0; obs = []; dust = []; nextGap = 560; fac = null; toast = null; held = false; ended = false;
    P.y = GY; P.ap = 0; P.vy = 0; P.g = true; elScore.textContent = '0';
  }
  function begin() {
    hideAll(); reset(); state = 'run'; last = performance.now();
    token = '';
    post({ action: 'agm_game_start' }).then(function (j) { if (j && j.success) token = j.data.token; }).catch(function () {});
  }
  function hideAll() { for (var n in ov) ov[n].hidden = true; }

  function die() {
    if (!revived) { ask(); return; }
    finish();
  }

  /* ---------- revive question ---------- */
  var qTimer = 0, qLeft = 0, qOpen = false, used = [];
  function ask() {
    var qs = G.questions || [];
    if (!qs.length) { finish(); return; }
    state = 'ask'; shake = 0;
    var pool = qs.map(function (_, n) { return n; }).filter(function (n) { return used.indexOf(n) < 0; });
    if (!pool.length) { used = []; pool = qs.map(function (_, n) { return n; }); }
    var qi = pool[Math.floor(Math.random() * pool.length)]; used.push(qi);
    var q = qs[qi], opts = [{ t: q[1], ok: true }].concat(q[2].map(function (x) { return { t: x, ok: false }; }));
    opts.sort(function () { return Math.random() - .5; });
    $('gm-q').textContent = q[0];
    var box = $('gm-opts'); box.innerHTML = '';
    opts.forEach(function (o) {
      var b = document.createElement('button'); b.type = 'button'; b.textContent = o.t; if (o.ok) b.dataset.ok = '1';
      b.addEventListener('click', function () { answer(o, b, box); });
      box.appendChild(b);
    });
    hideAll(); ov.quiz.hidden = false; qOpen = true; qLeft = 14; $('gm-bar').style.width = '100%';
    clearInterval(qTimer);
    qTimer = setInterval(function () {
      qLeft -= 0.1; $('gm-bar').style.width = Math.max(0, qLeft / 14 * 100) + '%';
      if (qLeft <= 0) { clearInterval(qTimer); if (qOpen) { qOpen = false; finish('Hết giờ rồi'); } }
    }, 100);
  }
  function answer(o, btn, box) {
    if (!qOpen) return; qOpen = false; clearInterval(qTimer);
    [].forEach.call(box.children, function (b) { b.disabled = true; });
    btn.classList.add(o.ok ? 'ok' : 'bad');
    if (!o.ok) { [].forEach.call(box.children, function (b) { if (b.dataset.ok) b.classList.add('ok'); }); }
    setTimeout(function () {
      if (o.ok) { revive(); } else { finish('Chưa đúng rồi'); }
    }, 750);
  }
  function revive() {
    revived = true; inv = 1.8; hideAll();
    obs = obs.filter(function (o) { return o.x > P.x + 520; });
    P.y = GY; P.vy = 0; P.g = true; state = 'run'; last = performance.now();
    toast = { t: 1.6, s: 'Hồi sinh! Chạy tiếp nào' };
  }

  /* ---------- finish + leaderboard ---------- */
  function post(data) {
    var fd = new FormData(); for (var key in data) fd.append(key, data[key]); fd.append('nonce', G.nonce);
    return fetch(G.ajax, { method: 'POST', body: fd, credentials: 'same-origin' }).then(function (r) { return r.json(); });
  }
  function finish(why) {
    if (ended) return; ended = true; state = 'over'; hideAll();
    $('gm-msg').textContent = why || 'Hết đường rồi';
    $('gm-final').textContent = tons; $('gm-rank').textContent = tons > 0 ? 'Đang ghi điểm…' : '';
    ov.over.hidden = false;
    if (tons > best) { best = tons; elBest.textContent = best; }
    saveLS();
    if (tons > 0 && token) {
      post({ action: 'agm_game_submit', token: token, score: tons, name: me.name, center: me.center }).then(function (j) {
        if (j && j.success) { $('gm-rank').textContent = 'Hạng ' + j.data.rank + ' · cao nhất của bạn ' + j.data.best + ' tấn'; renderTop(j.data.top); }
        else { $('gm-rank').textContent = (j && j.data && j.data.message) || 'Chưa ghi được điểm lần này.'; }
      }).catch(function () { $('gm-rank').textContent = 'Mạng chập chờn nên chưa ghi được điểm.'; });
    } else if (tons > 0) { $('gm-rank').textContent = 'Chưa ghi được điểm (lỗi kết nối).'; }
  }
  function saveLS() { try { localStorage.setItem(LS, JSON.stringify({ name: me.name, center: me.center, best: best })); } catch (e) {} }
  function renderTop(rows) {
    var ol = $('gm-list'); ol.innerHTML = '';
    if (!rows || !rows.length) { var li = document.createElement('li'); li.className = 'empty'; li.textContent = 'Chưa có ai. Bạn có thể là người đầu tiên!'; ol.appendChild(li); return; }
    rows.forEach(function (r) {
      var li = document.createElement('li'), a = document.createElement('b'), n = document.createElement('span'), c = document.createElement('em'), sc = document.createElement('strong');
      a.textContent = r.rank; n.textContent = r.name; c.textContent = r.center; sc.textContent = r.score;
      if (r.name === me.name && r.center === me.center) li.className = 'me';
      li.appendChild(a); li.appendChild(n); li.appendChild(c); li.appendChild(sc); ol.appendChild(li);
    });
  }
  renderTop(G.top);

  /* ---------- start form ---------- */
  var chips = $('gm-centers');
  G.centers.forEach(function (c) {
    var l = document.createElement('label'), i = document.createElement('input'), sp = document.createElement('span');
    i.type = 'radio'; i.name = 'center'; i.value = c; if (c === me.center) i.checked = true; sp.textContent = c; l.appendChild(i); l.appendChild(sp); chips.appendChild(l);
  });
  var who = $('gm-who'); who.name.value = me.name;
  who.addEventListener('submit', function (e) {
    e.preventDefault();
    var n = who.name.value.trim(), c = (who.querySelector('input[name=center]:checked') || {}).value, er = $('gm-who-err');
    if (n.length < 2 || !c) { er.textContent = 'Bạn nhập tên và chọn đơn vị nhé.'; er.hidden = false; return; }
    er.hidden = true; me.name = n; me.center = c; saveLS(); begin();
  });
  $('gm-again').addEventListener('click', begin);

  /* ---------- update + draw ---------- */
  var last = 0;
  function update(dt) {
    t += dt; speed = Math.min(720, 330 + t * 7); dist += speed * dt;
    var nt = Math.floor(dist / 12);
    if (nt !== tons) { tons = nt; elScore.textContent = tons; if (tons > 0 && tons % 150 === 0) { fac = { x: W + 60 }; toast = { t: 2, s: 'Đã giao ' + tons + ' tấn về nhà máy!' }; } }
    // player
    var gr = held && P.vy < 0 ? 1800 : 2400;
    if (!P.g) { P.vy += gr * dt; P.y += P.vy * dt; if (P.y >= GY) { P.y = GY; P.vy = 0; P.g = true; P.sq = 1; puff(P.x - 20, 5); } } else { P.ap += dt * (8 + speed / 60); }
    P.sq = Math.max(0, P.sq - dt * 6); if (inv > 0) inv -= dt;
    // obstacles
    for (var n = obs.length - 1; n >= 0; n--) { obs[n].x -= (speed + obs[n].ex) * dt; if (obs[n].x < -160) obs.splice(n, 1); }
    for (n = dust.length - 1; n >= 0; n--) { var d = dust[n]; d.l -= dt; d.x += d.vx * dt; d.y += d.vy * dt; if (d.l <= 0) dust.splice(n, 1); }
    nextGap -= speed * dt; if (nextGap <= 0) spawn();
    if (fac) { fac.x -= speed * 0.45 * dt; if (fac.x < -380) fac = null; }
    if (toast) { toast.t -= dt; if (toast.t <= 0) toast = null; }
    clouds.forEach(function (c) { c.x -= speed * 0.05 * c.s * dt; if (c.x < -80) c.x = W + 40; });
    // collision: ABI and the cart are two boxes; the cart is lifted a little less than ABI (see drawPlayer)
    if (inv <= 0) {
      var e = Math.max(0, GY - P.y), L = P.x - FR.cx;
      var parts = [{ x1: L + 8, x2: L + 56, lift: e * lf(32) }, { x1: L + 74, x2: L + 116, lift: e * lf(94) }];
      for (var m = 0; m < obs.length; m++) {
        var o = obs[m], kd = o.kd, ox1 = o.x + kd.hl, ox2 = o.x + kd.w - kd.hr;
        for (var q = 0; q < 2; q++) { if (parts[q].x1 < ox2 && parts[q].x2 > ox1 && parts[q].lift < kd.hh - 4) { die(); return; } }
      }
    }
  }
  /* how much of ABI's own lift the cart gets at x (game units from the frame's left edge): the cart hops a bit less than ABI */
  function lf(x) { return 0.7 + 0.3 * Math.min(1, x / FR.cx); }

  var off = 0;
  function hill(base, amp, f1, f2, par, col) {
    ctx.fillStyle = col; ctx.beginPath(); ctx.moveTo(0, GY);
    for (var x = 0; x <= W; x += 20) ctx.lineTo(x, base - amp * Math.sin((x + off * par) / f1) - amp * .45 * Math.sin((x + off * par) / f2));
    ctx.lineTo(W, GY); ctx.fill();
  }
  function strip(im, w, h, y, par) {
    var x = -((off * par) % w);
    for (; x < W; x += w) ctx.drawImage(im, x, y, w + 1, h);
  }
  function draw() {
    ctx.setTransform(k, 0, 0, k, 0, 0); ctx.clearRect(0, 0, W, H);
    ctx.imageSmoothingEnabled = true; ctx.imageSmoothingQuality = 'high';
    var g = ctx.createLinearGradient(0, 0, 0, GY); g.addColorStop(0, '#8ed8f2'); g.addColorStop(1, '#f3fbe0'); ctx.fillStyle = g; ctx.fillRect(0, 0, W, H);
    ctx.fillStyle = '#fff6c9'; ctx.beginPath(); ctx.arc(780, 70, 32, 0, 6.3); ctx.fill();
    ctx.fillStyle = 'rgba(255,255,255,.9)';
    clouds.forEach(function (c) { var w = 70 * c.s; ctx.beginPath(); ctx.ellipse(c.x, c.y, w * .5, 14 * c.s, 0, 0, 6.3); ctx.ellipse(c.x + w * .3, c.y - 8 * c.s, w * .3, 13 * c.s, 0, 0, 6.3); ctx.fill(); });
    // far hills, then the cane field and the factory, then the road
    hill(150, 16, 130, 47, 0.03, '#bfe3b4'); hill(185, 14, 95, 33, 0.07, '#9fd68f');
    if (ok(IMG.cane)) strip(IMG.cane, 521.5, 102.5, GY - 22 - 102.5, 0.45);
    else { ctx.fillStyle = '#5faa4b'; ctx.fillRect(0, GY - 90, W, 90); }
    if (fac && ok(IMG.fac)) ctx.drawImage(IMG.fac, fac.x, GY - 20 - 161.5, 348, 161.5);
    if (ok(IMG.road)) { strip(IMG.road, 760, 80, GY - 37, 1); }
    else { ctx.fillStyle = '#b98350'; ctx.fillRect(0, GY - 20, W, H - GY + 20); }
    // soft shadow under ABI and the cart
    var e = Math.max(0, GY - P.y), sh = 1 / (1 + e / 120);
    ctx.fillStyle = 'rgba(70,40,10,' + (.22 * sh) + ')'; ctx.beginPath(); ctx.ellipse(P.x - 30, GY + 4, 66 * sh, 6 * sh, 0, 0, 6.3); ctx.fill();
    obs.forEach(drawObs);
    drawPlayer();
    dust.forEach(function (d) { ctx.globalAlpha = Math.max(0, d.l / .45) * .55; ctx.fillStyle = '#e6c99a'; ctx.beginPath(); ctx.arc(d.x, d.y, 3 + (0.45 - d.l) * 12, 0, 6.3); ctx.fill(); });
    ctx.globalAlpha = 1;
    if (toast) { ctx.font = '800 22px Montserrat, sans-serif'; ctx.textAlign = 'center'; var tw = ctx.measureText(toast.s).width + 36; ctx.fillStyle = 'rgba(11,93,52,.88)'; rr(W / 2 - tw / 2, 60, tw, 40, 20); ctx.fill(); ctx.fillStyle = '#fff'; ctx.fillText(toast.s, W / 2, 88); ctx.textAlign = 'left'; }
  }
  function rr(x, y, w, h, r) { ctx.beginPath(); ctx.moveTo(x + r, y); ctx.arcTo(x + w, y, x + w, y + h, r); ctx.arcTo(x + w, y + h, x, y + h, r); ctx.arcTo(x, y + h, x, y, r); ctx.arcTo(x, y, x + w, y, r); ctx.closePath(); }
  function drawObs(o) {
    if (!ok(IMG.obs)) return;
    var kd = o.kd, key = kd.walk ? (Math.floor(t * 5 + o.ph) % 2 ? 'cowB' : 'cowA') : kd.a, a = OA[key], dw = a[2] / 2, dh = a[3] / 2;
    var bob = kd.walk && state === 'run' ? Math.abs(Math.sin(t * 10 + o.ph)) * 2 : 0;
    ctx.drawImage(IMG.obs, a[0], a[1], a[2], a[3], o.x - (dw - kd.w) / 2, GY + kd.y - dh - bob, dw, dh);
  }
  function drawPlayer() {
    var e = Math.max(0, GY - P.y), L = P.x - FR.cx, fi = !P.g ? 4 : (state === 'run' ? Math.floor(P.ap) % 4 : 0);
    ctx.save();
    if (inv > 0 && Math.floor(inv * 12) % 2) ctx.globalAlpha = .35;
    if (ok(IMG.abi)) {
      // the whole frame is lifted by ABI's hop, sheared so the cart end rises a bit less than ABI's end (the pole stays joined)
      ctx.translate(L, GY + 1.3 - FR.h - e * lf(0));
      ctx.transform(1, -0.3 * e / FR.cx, 0, 1, 0, 0);
      var sq = P.sq; if (sq > 0) { ctx.translate(FR.cx, FR.h); ctx.scale(1 + sq * .07, 1 - sq * .09); ctx.translate(-FR.cx, -FR.h); }
      ctx.drawImage(IMG.abi, fi * 288, 0, 288, 243, 0, 0, FR.w, FR.h);
    } else { ctx.fillStyle = '#f6c544'; ctx.beginPath(); ctx.arc(P.x, P.y - 40, 30, 0, 6.3); ctx.fill(); }
    ctx.restore();
  }

  function loop(now) {
    var dt = Math.min(0.05, (now - last) / 1000); last = now;
    if (state === 'run') update(dt);
    off += (state === 'run' ? speed : state === 'idle' ? 50 : 0) * dt;
    draw(); requestAnimationFrame(loop);
  }
  requestAnimationFrame(function (n) { last = n; loop(n); });
})();
