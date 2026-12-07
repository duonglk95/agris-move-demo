/* "Đưa mía về nhà máy": endless runner. One revive per run, via a knowledge question. */
(function () {
  var G = window.AGG, cv = document.getElementById('gm-canvas');
  if (!G || !cv) return;
  var $ = function (id) { return document.getElementById(id); };
  var ctx = cv.getContext('2d'), W = 900, H = 360, GY = 300, k = 1;
  var stage = $('gm-stage'), elScore = $('gm-score'), elBest = $('gm-best');
  var ov = { start: $('gm-start'), quiz: $('gm-quiz'), over: $('gm-over') };
  var LS = 'agm_game', me = { name: '', center: '' }, best = 0, token = '';
  try { var s = JSON.parse(localStorage.getItem(LS) || '{}'); me.name = s.name || ''; me.center = s.center || ''; best = s.best || 0; } catch (e) {}
  elBest.textContent = best;

  var abi = new Image(); abi.src = G.abi;
  var state = 'idle', t = 0, dist = 0, speed = 330, tons = 0, revived = false, inv = 0, obs = [], nextGap = 500, fac = null, toast = null, shake = 0, ended = false;
  var P = { x: 150, y: GY, vy: 0, g: true, sq: 0 };
  var clouds = [], i;
  for (i = 0; i < 5; i++) clouds.push({ x: Math.random() * W, y: 30 + Math.random() * 80, s: 0.6 + Math.random() * 0.8 });

  /* ---------- sizing ---------- */
  function fit() { var r = cv.getBoundingClientRect(), d = Math.min(2, window.devicePixelRatio || 1); cv.width = Math.round(r.width * d); cv.height = Math.round(r.width * d * H / W); k = cv.width / W; }
  fit(); addEventListener('resize', fit);

  /* ---------- pre-rendered cane field tile ---------- */
  var tile = document.createElement('canvas'); tile.width = 450; tile.height = 150;
  (function () {
    var c = tile.getContext('2d'); c.lineCap = 'round';
    for (var n = 0; n < 70; n++) {
      var x = Math.random() * 450, h = 70 + Math.random() * 70, lean = (Math.random() - .5) * 10;
      c.strokeStyle = n % 3 ? '#4f9d4a' : '#6dbb54'; c.lineWidth = 3 + Math.random() * 2;
      c.beginPath(); c.moveTo(x, 150); c.lineTo(x + lean, 150 - h); c.stroke();
      c.strokeStyle = '#8fd06a'; c.lineWidth = 2;
      for (var l = 0; l < 3; l++) { var ly = 150 - h + l * 14; c.beginPath(); c.moveTo(x + lean, ly); c.lineTo(x + lean + (l % 2 ? 16 : -16), ly - 12); c.stroke(); }
    }
  })();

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
  function jump() { if (state === 'run' && P.g) { P.vy = -780; P.g = false; P.sq = 0; } }
  addEventListener('keydown', function (e) {
    if ((e.code === 'Space' || e.code === 'ArrowUp' || e.code === 'KeyW') && state === 'run') { e.preventDefault(); if (!held) jump(); held = true; }
  });
  addEventListener('keyup', function (e) { if (e.code === 'Space' || e.code === 'ArrowUp' || e.code === 'KeyW') held = false; });
  stage.addEventListener('pointerdown', function (e) { if (state === 'run' && !e.target.closest('.gm-ov') && !e.target.closest('.gm-fs')) { jump(); held = true; } });
  addEventListener('pointerup', function () { held = false; });
  stage.style.touchAction = 'none';

  /* ---------- obstacles ---------- */
  var KINDS = [
    { n: 'rock', w: 36, h: 30 }, { n: 'rock', w: 36, h: 30 }, { n: 'log', w: 64, h: 24 },
    { n: 'barrel', w: 30, h: 48 }, { n: 'mud', w: 84, h: 12 }
  ];
  function spawn() {
    var kd = KINDS[Math.floor(Math.random() * KINDS.length)];
    obs.push({ n: kd.n, w: kd.w, h: kd.h, x: W + 40 });
    if (kd.n === 'rock' && Math.random() < 0.3) obs.push({ n: 'rock', w: 36, h: 30, x: W + 40 + 52 });
    nextGap = speed * (0.78 + Math.random() * 0.75) + 110;
  }

  /* ---------- run control ---------- */
  function reset() {
    t = 0; dist = 0; speed = 330; tons = 0; revived = false; inv = 0; obs = []; nextGap = 520; fac = null; toast = null; held = false; ended = false;
    P.y = GY; P.vy = 0; P.g = true; elScore.textContent = '0';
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
    var gr = held && P.vy < 0 ? 1500 : 2500;
    if (!P.g) { P.vy += gr * dt; P.y += P.vy * dt; if (P.y >= GY) { P.y = GY; P.vy = 0; P.g = true; P.sq = 1; } }
    P.sq = Math.max(0, P.sq - dt * 6); if (inv > 0) inv -= dt;
    // obstacles
    for (var n = obs.length - 1; n >= 0; n--) { obs[n].x -= speed * dt; if (obs[n].x < -120) obs.splice(n, 1); }
    nextGap -= speed * dt; if (nextGap <= 0) spawn();
    if (fac) { fac.x -= speed * 0.5 * dt; if (fac.x < -260) fac = null; }
    if (toast) { toast.t -= dt; if (toast.t <= 0) toast = null; }
    clouds.forEach(function (c) { c.x -= speed * 0.05 * c.s * dt; if (c.x < -80) c.x = W + 40; });
    // collision (forgiving box)
    if (inv <= 0) {
      var hx = P.x + 12, hw = 32, hy = P.y - 62, hh = 58;
      for (var m = 0; m < obs.length; m++) {
        var o = obs[m], ox = o.x + 4, ow = o.w - 8, oy = GY - o.h + 3;
        if (hx < ox + ow && hx + hw > ox && hy < GY && P.y > oy) { die(); return; }
      }
    }
  }

  var off = 0;
  function draw() {
    ctx.setTransform(k, 0, 0, k, 0, 0); ctx.clearRect(0, 0, W, H);
    var g = ctx.createLinearGradient(0, 0, 0, GY); g.addColorStop(0, '#8fd7b0'); g.addColorStop(1, '#f1f8d8'); ctx.fillStyle = g; ctx.fillRect(0, 0, W, H);
    ctx.fillStyle = '#fff6c9'; ctx.beginPath(); ctx.arc(760, 78, 34, 0, 6.3); ctx.fill();
    ctx.fillStyle = 'rgba(255,255,255,.85)';
    clouds.forEach(function (c) { var w = 70 * c.s; ctx.beginPath(); ctx.ellipse(c.x, c.y, w * .5, 14 * c.s, 0, 0, 6.3); ctx.ellipse(c.x + w * .3, c.y - 8 * c.s, w * .3, 13 * c.s, 0, 0, 6.3); ctx.fill(); });
    var sp = state === 'run' ? speed : 0; off += sp * 1 / 60;
    // far hills
    ctx.fillStyle = '#9ad4a6'; ctx.beginPath(); ctx.moveTo(0, GY);
    for (var x = 0; x <= W; x += 30) ctx.lineTo(x, GY - 70 - 26 * Math.sin((x + off * 0.08) / 90) - 14 * Math.sin((x + off * 0.08) / 37));
    ctx.lineTo(W, GY); ctx.fill();
    // factory
    if (fac) drawFactory(fac.x);
    // cane field (parallax)
    var tx = -((off * 0.45) % 450);
    for (var q = tx; q < W; q += 450) ctx.drawImage(tile, q, GY - 148);
    // ground
    var gg = ctx.createLinearGradient(0, GY, 0, H); gg.addColorStop(0, '#b98350'); gg.addColorStop(1, '#8a5d36'); ctx.fillStyle = gg; ctx.fillRect(0, GY, W, H - GY);
    ctx.fillStyle = '#a4723f'; ctx.fillRect(0, GY, W, 4);
    ctx.fillStyle = 'rgba(255,235,190,.35)';
    for (var d = -((off) % 120); d < W; d += 120) ctx.fillRect(d, GY + 26, 46, 4);
    // obstacles
    obs.forEach(drawObs);
    // player + cart
    drawPlayer();
    if (toast) { ctx.font = '800 22px Montserrat, sans-serif'; ctx.textAlign = 'center'; var tw = ctx.measureText(toast.s).width + 36; ctx.fillStyle = 'rgba(11,93,52,.88)'; rr(W / 2 - tw / 2, 60, tw, 40, 20); ctx.fill(); ctx.fillStyle = '#fff'; ctx.fillText(toast.s, W / 2, 88); ctx.textAlign = 'left'; }
  }
  function rr(x, y, w, h, r) { ctx.beginPath(); ctx.moveTo(x + r, y); ctx.arcTo(x + w, y, x + w, y + h, r); ctx.arcTo(x + w, y + h, x, y + h, r); ctx.arcTo(x, y + h, x, y, r); ctx.arcTo(x, y, x + w, y, r); ctx.closePath(); }
  function drawFactory(x) {
    var y = GY - 150; ctx.fillStyle = '#6f8f86'; ctx.fillRect(x, y + 50, 190, 100);
    ctx.beginPath(); ctx.moveTo(x, y + 50); for (var s = 0; s < 4; s++) { ctx.lineTo(x + s * 47.5, y + 28); ctx.lineTo(x + (s + 1) * 47.5, y + 50); } ctx.lineTo(x + 190, y + 50); ctx.fill();
    ctx.fillStyle = '#58766d'; ctx.fillRect(x + 150, y - 20, 22, 90);
    ctx.fillStyle = '#e8f3ef'; for (var w = 0; w < 4; w++) ctx.fillRect(x + 16 + w * 40, y + 78, 24, 22);
    ctx.fillStyle = '#007a3d'; ctx.fillRect(x + 20, y + 116, 150, 22); ctx.fillStyle = '#fff'; ctx.font = '800 13px Montserrat, sans-serif'; ctx.fillText('NHÀ MÁY AgriS', x + 34, y + 132);
    ctx.fillStyle = 'rgba(255,255,255,.75)'; var tt = performance.now() / 600;
    for (var p = 0; p < 4; p++) { var ph = (tt + p * .25) % 1; ctx.beginPath(); ctx.arc(x + 161 + ph * 16, y - 26 - ph * 54, 8 + ph * 12, 0, 6.3); ctx.globalAlpha = 1 - ph; ctx.fill(); }
    ctx.globalAlpha = 1;
  }
  function drawObs(o) {
    var x = o.x, y = GY;
    if (o.n === 'rock') { ctx.fillStyle = '#7d8a86'; ctx.beginPath(); ctx.moveTo(x, y); ctx.quadraticCurveTo(x + 2, y - o.h, x + o.w * .45, y - o.h); ctx.quadraticCurveTo(x + o.w, y - o.h + 4, x + o.w, y); ctx.fill(); ctx.fillStyle = 'rgba(255,255,255,.25)'; ctx.beginPath(); ctx.ellipse(x + o.w * .4, y - o.h * .62, 7, 4, -.4, 0, 6.3); ctx.fill(); }
    else if (o.n === 'log') { ctx.fillStyle = '#8a5a2f'; rr(x, y - o.h, o.w, o.h, 8); ctx.fill(); ctx.fillStyle = '#c9985f'; ctx.beginPath(); ctx.ellipse(x + 6, y - o.h / 2, 6, o.h / 2 - 1, 0, 0, 6.3); ctx.fill(); ctx.strokeStyle = '#6b4322'; ctx.lineWidth = 2; ctx.beginPath(); ctx.moveTo(x + 18, y - o.h + 6); ctx.lineTo(x + o.w - 8, y - o.h + 6); ctx.stroke(); }
    else if (o.n === 'barrel') { ctx.fillStyle = '#d9822b'; rr(x, y - o.h, o.w, o.h, 6); ctx.fill(); ctx.fillStyle = '#7a4a14'; ctx.fillRect(x, y - o.h + 9, o.w, 5); ctx.fillRect(x, y - 15, o.w, 5); }
    else { ctx.fillStyle = '#6e4a2a'; ctx.beginPath(); ctx.ellipse(x + o.w / 2, y - 2, o.w / 2, 11, 0, 0, 6.3); ctx.fill(); ctx.fillStyle = 'rgba(255,255,255,.18)'; ctx.beginPath(); ctx.ellipse(x + o.w / 2 - 10, y - 6, 14, 3, 0, 0, 6.3); ctx.fill(); }
  }
  function drawPlayer() {
    if (inv > 0 && Math.floor(inv * 12) % 2) ctx.globalAlpha = .35;
    var bob = state === 'run' && P.g ? Math.abs(Math.sin(t * 15)) * 3 : 0, sx = 1 + P.sq * .12, sy = 1 - P.sq * .12, cartX = P.x - 78, cy = GY - bob * .5;
    // cart
    ctx.fillStyle = '#7a4a22'; rr(cartX, cy - 34, 70, 22, 4); ctx.fill();
    ctx.strokeStyle = '#4f9d4a'; ctx.lineWidth = 4; ctx.lineCap = 'round';
    for (var n = 0; n < 8; n++) { var bx = cartX + 8 + n * 7.5; ctx.strokeStyle = n % 2 ? '#5fae4b' : '#4f9d4a'; ctx.beginPath(); ctx.moveTo(bx, cy - 32); ctx.lineTo(bx - 14 + n * 3, cy - 74 - (n % 3) * 6); ctx.stroke(); }
    ctx.strokeStyle = '#8fd06a'; ctx.lineWidth = 2; for (n = 0; n < 4; n++) { ctx.beginPath(); ctx.moveTo(cartX + 14 + n * 14, cy - 66); ctx.lineTo(cartX + 22 + n * 14, cy - 76); ctx.stroke(); }
    ctx.strokeStyle = '#4a4a4a'; ctx.lineWidth = 3; ctx.beginPath(); ctx.moveTo(cartX + 66, cy - 22); ctx.lineTo(P.x + 18, P.y - 24 - bob); ctx.stroke();
    ctx.fillStyle = '#333'; var wr = t * 9; [14, 56].forEach(function (wx) { ctx.beginPath(); ctx.arc(cartX + wx, cy - 8, 9, 0, 6.3); ctx.fill(); ctx.strokeStyle = '#bbb'; ctx.lineWidth = 2; ctx.beginPath(); ctx.moveTo(cartX + wx + Math.cos(wr) * 7, cy - 8 + Math.sin(wr) * 7); ctx.lineTo(cartX + wx - Math.cos(wr) * 7, cy - 8 - Math.sin(wr) * 7); ctx.stroke(); });
    // ABI
    var w = 54 * sx, h = 73 * sy, y = P.y - h - bob;
    if (abi.complete && abi.naturalWidth) ctx.drawImage(abi, P.x + 27 - w / 2, y, w, h);
    else { ctx.fillStyle = '#f6c544'; ctx.beginPath(); ctx.arc(P.x + 27, y + 36, 30, 0, 6.3); ctx.fill(); }
    ctx.globalAlpha = 1;
  }

  function loop(now) {
    var dt = Math.min(0.05, (now - last) / 1000); last = now;
    if (state === 'run') update(dt);
    draw(); requestAnimationFrame(loop);
  }
  requestAnimationFrame(function (n) { last = n; loop(n); });
})();
