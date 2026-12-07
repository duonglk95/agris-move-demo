/* AgriS MOVE lobby (test build): walk around the Vùng nguyên liệu → Nhà máy → Thị trường map. Single player + sample bots. */
(function () {
  var L = window.AGL, cv = document.getElementById('lb-canvas');
  if (!L || !cv) return;
  var $ = function (id) { return document.getElementById(id); };
  var ctx = cv.getContext('2d'), stage = $('lb-stage');
  var MW = 1916, MH = 821, X0 = 40, X1 = 1460, Y0 = 450, Y1 = 740, SPEED = 270, SPR = 150;
  var LS = 'agm_lobby', me = { name: '', skin: 'agri' };
  try { var s = JSON.parse(localStorage.getItem(LS) || '{}'); me.name = s.name || ''; me.skin = s.skin || 'agri'; } catch (e) {}
  if (!me.name) { try { me.name = (JSON.parse(localStorage.getItem('agm_game') || '{}').name) || ''; } catch (e) {} }

  var imgs = {}, mapImg = new Image(), loaded = 0, need = 1 + L.skins.length;
  function ready() { if (++loaded === need) requestAnimationFrame(function (t) { last = t; loop(t); }); }
  mapImg.onload = ready; mapImg.src = L.map;
  L.skins.forEach(function (k) { var im = new Image(); im.onload = ready; im.onerror = ready; im.src = k.img; imgs[k.id] = im; });

  var PORTALS = [
    { id: 'agri', x: 270, y: 650, r: 110, label: 'Game mía', btn: 'Vào chơi: Đưa mía về nhà máy', url: L.game },
    { id: 'pro',  x: 1000, y: 585, r: 110, label: 'Nhà máy', btn: 'Khu nhà máy: sắp mở', url: '' },
    { id: 'comm', x: 1400, y: 665, r: 110, label: 'Thị trường', btn: 'Khu thị trường: sắp mở', url: '' }
  ];

  /* ---------- people ---------- */
  /* Lowest point (map y) the feet may reach at each x, so characters never walk into the foreground foliage or the market stalls. */
  var EDGE = [[0, 610], [200, 610], [260, 690], [500, 695], [650, 725], [1000, 740], [1100, 720], [1250, 690], [1400, 700], [1460, 715]];
  function maxY(x) { for (var i = 1; i < EDGE.length; i++) { if (x <= EDGE[i][0]) { var a = EDGE[i - 1], b = EDGE[i]; return a[1] + (b[1] - a[1]) * (x - a[0]) / (b[0] - a[0]); } } return EDGE[EDGE.length - 1][1]; }
  var P = null, bots = [], ents = [];
  function mk(name, skin, x, y, bot) { return { name: name, skin: skin, x: x, y: y, tx: null, ty: null, say: '', st: 0, face: 1, walk: 0, bot: !!bot, nx: 0 }; }
  var HI = ['Chào cả nhà!', 'Mía năm nay ngọt lắm', 'Ai chơi game mía không?', 'Vào vụ thôi!', 'Hello AgriS-er'];
  function addBots() {
    bots = [mk('Bạn Mía (mẫu)', 'agri', 420, 640, 1), mk('Kỹ sư Hex (mẫu)', 'pro', 1050, 640, 1), mk('Cô Chợ (mẫu)', 'comm', 1380, 600, 1)];
  }

  /* ---------- pick screen ---------- */
  var box = $('lb-skins');
  L.skins.forEach(function (k) {
    var l = document.createElement('label'), i = document.createElement('input'), sp = document.createElement('span'), im = document.createElement('img'), t = document.createElement('b');
    i.type = 'radio'; i.name = 'skin'; i.value = k.id; if (k.id === me.skin) i.checked = true;
    im.src = k.img; im.alt = ''; t.textContent = k.label; sp.appendChild(im); sp.appendChild(t); l.appendChild(i); l.appendChild(sp); box.appendChild(l);
  });
  var dots = $('lb-dots'), radios = box.querySelectorAll('input');
  L.skins.forEach(function () { dots.appendChild(document.createElement('i')); });
  function cur() { return Math.max(0, Math.min(L.skins.length - 1, Math.round(box.scrollLeft / box.clientWidth))); }
  function sync() { var i = cur(); radios[i].checked = true; [].forEach.call(dots.children, function (d, n) { d.className = n === i ? 'on' : ''; }); }
  function go(i) { box.scrollTo({ left: i * box.clientWidth, behavior: 'smooth' }); }
  box.addEventListener('scroll', sync);
  $('lb-prev').addEventListener('click', function () { go(Math.max(0, cur() - 1)); });
  $('lb-next').addEventListener('click', function () { go(Math.min(L.skins.length - 1, cur() + 1)); });
  box.addEventListener('click', function (e) { var l = e.target.closest('label'); if (l) { var i = [].indexOf.call(box.children, l); if (i >= 0) go(i); } });
  setTimeout(function () { var i = Math.max(0, L.skins.map(function (k) { return k.id; }).indexOf(me.skin)); box.scrollLeft = i * box.clientWidth; sync(); }, 0);
  var who = $('lb-who'); who.name.value = me.name;
  who.addEventListener('submit', function (e) {
    e.preventDefault();
    var n = who.name.value.trim(), sk = (who.querySelector('input[name=skin]:checked') || {}).value, er = $('lb-err');
    if (n.length < 2) { er.textContent = 'Bạn nhập tên hiển thị (ít nhất 2 ký tự) nhé.'; er.hidden = false; return; }
    me.name = n; me.skin = sk || 'agri'; try { localStorage.setItem(LS, JSON.stringify(me)); } catch (x) {}
    P = mk(me.name, me.skin, 180, 590); addBots(); $('lb-pick').hidden = true; stage.focus && stage.focus();
  });

  /* ---------- input ---------- */
  var keys = {};
  addEventListener('keydown', function (e) {
    var tag = (document.activeElement || {}).tagName;
    if (tag === 'INPUT') return;
    var k = e.key.toLowerCase();
    if (['arrowup', 'arrowdown', 'arrowleft', 'arrowright', 'w', 'a', 's', 'd'].indexOf(k) >= 0) { keys[k] = true; goal = null; if (P) { P.tx = null; } if (k.indexOf('arrow') === 0) e.preventDefault(); }
    if (k === 'e' && near && near.url) location.href = near.url;
  });
  addEventListener('keyup', function (e) { delete keys[e.key.toLowerCase()]; });
  var goal = null, tgt = null;   // goal: portal to enter once reached; tgt: person whose card is open
  function dims(en) { var im = imgs[en.skin], spr = Math.max(SPR, 105 / sc), k = .82 + .3 * (en.y - Y0) / (Y1 - Y0), h = spr * k; return { h: h, w: h * (im && im.naturalWidth ? im.naturalWidth / im.naturalHeight : .68) }; }
  cv.addEventListener('pointerdown', function (e) {
    if (!P) return; var r = cv.getBoundingClientRect(), w = toWorld(e.clientX - r.left, e.clientY - r.top);
    var hit = null, i, b, d;
    for (i = 0; i < bots.length; i++) { b = bots[i]; d = dims(b); if (w.x > b.x - d.w / 2 && w.x < b.x + d.w / 2 && w.y > b.y - d.h && w.y < b.y + 8) { if (!hit || b.y > hit.y) hit = b; } }
    if (hit) { openCard(hit); return; }
    closeCard(); goal = null;
    for (i = 0; i < PORTALS.length; i++) { var p = PORTALS[i]; if (Math.hypot(w.x - p.x, (w.y - p.y) * 1.8) < 95) { goal = p; P.tx = p.x; P.ty = p.y; return; } }
    P.tx = clamp(w.x, X0, X1); P.ty = clamp(w.y, Y0, maxY(P.tx));
  });

  /* ---------- meeting a teammate ---------- */
  var card = $('lb-card'), ZONES = [{ id: 'agri', t: 'Vùng nguyên liệu' }, { id: 'pro', t: 'Nhà máy' }, { id: 'comm', t: 'Thị trường' }];
  function portal(id) { return PORTALS.filter(function (p) { return p.id === id; })[0]; }
  function openCard(b) {
    tgt = b; goal = null; b.say = 'Chào ' + me.name + '!'; b.st = 4; P.face = b.x >= P.x ? 1 : -1; b.face = P.x >= b.x ? 1 : -1; b.tx = null; b.hold = 6;
    $('lb-hi').textContent = b.name.replace(' (mẫu)', '') + ' chào bạn!';
    var go = $('lb-go'); go.innerHTML = '';
    ZONES.forEach(function (z) { var x = document.createElement('button'); x.type = 'button'; x.textContent = z.t; x.addEventListener('click', function () { invite(z); }); go.appendChild(x); });
    $('lb-msg').hidden = true; $('lb-msg-open').hidden = false; card.hidden = false;
  }
  function closeCard() { card.hidden = true; tgt = null; }
  function invite(z) {
    var b = tgt, p = portal(z.id); if (!b || !p) return;
    P.say = 'Qua ' + z.t + ' hỗ trợ mình nhé!'; P.st = 5; P.tx = p.x - 60; P.ty = p.y + 10; goal = null;
    setTimeout(function () { b.say = 'Ok, đi thôi!'; b.st = 3; b.tx = p.x + 60; b.ty = p.y + 10; b.hold = 14; }, 900);
    closeCard();
  }
  $('lb-x').addEventListener('click', closeCard);
  $('lb-msg-open').addEventListener('click', function () { $('lb-msg').hidden = false; this.hidden = true; $('lb-say').focus(); });
  $('lb-msg').addEventListener('submit', function (e) {
    e.preventDefault(); var i = $('lb-say'), t = i.value.trim(), b = tgt; if (!t || !P) return;
    P.say = t; P.st = 6; i.value = ''; closeCard();
    if (b) setTimeout(function () { b.say = 'Cảm ơn bạn nhé!'; b.st = 3; b.hold = 4; }, 1200);
  });

  /* ---------- camera ---------- */
  var W = 0, H = 0, sc = 1, cx = 0, cy = 0, dpr = 1;
  function fit() { var r = cv.getBoundingClientRect(); dpr = Math.min(2, window.devicePixelRatio || 1); W = r.width; H = r.height; cv.width = Math.round(W * dpr); cv.height = Math.round(H * dpr); sc = Math.max(W / MW, H / MH); }
  fit(); addEventListener('resize', fit);
  var root = document.documentElement;
  function pseudo(on) { stage.classList.toggle('lb-full', on); root.classList.toggle('lb-lock', on); setTimeout(fit, 60); }
  $('lb-fs').addEventListener('click', function () {
    if (document.fullscreenElement === stage || stage.classList.contains('lb-full')) { if (document.fullscreenElement) document.exitFullscreen(); pseudo(false); return; }
    var go = stage.requestFullscreen ? stage.requestFullscreen() : null;
    if (go && go.then) { go.then(function () { root.classList.add('lb-lock'); try { screen.orientation.lock('landscape').catch(function () {}); } catch (x) {} setTimeout(fit, 60); }).catch(function () { pseudo(true); }); } else { pseudo(true); }
  });
  document.addEventListener('fullscreenchange', function () { if (!document.fullscreenElement) { root.classList.remove('lb-lock'); try { screen.orientation.unlock(); } catch (x) {} } setTimeout(fit, 60); });
  addEventListener('keydown', function (e) { if (e.key === 'Escape' && stage.classList.contains('lb-full')) pseudo(false); });
  function toWorld(px, py) { return { x: px / sc + cx, y: py / sc + cy }; }
  function clamp(v, a, b) { return Math.max(a, Math.min(b, v)); }

  /* ---------- sim ---------- */
  var near = null, last = 0, tm = 0;
  function step(en, dt, ctl) {
    var dx = 0, dy = 0;
    if (ctl) { dx = (keys.arrowright || keys.d ? 1 : 0) - (keys.arrowleft || keys.a ? 1 : 0); dy = (keys.arrowdown || keys.s ? 1 : 0) - (keys.arrowup || keys.w ? 1 : 0); }
    if (!dx && !dy && en.tx != null) { var ax = en.tx - en.x, ay = en.ty - en.y, d = Math.hypot(ax, ay); if (d < 6) { en.tx = null; } else { dx = ax / d; dy = ay / d; } }
    var m = Math.hypot(dx, dy);
    if (m) { dx /= m; dy /= m; en.x = clamp(en.x + dx * SPEED * dt, X0, X1); en.y = clamp(en.y + dy * SPEED * dt, Y0, maxY(en.x)); if (dx) en.face = dx > 0 ? 1 : -1; en.walk += dt * 10; } else { en.walk = 0; }
    if (en.st > 0) { en.st -= dt; if (en.st <= 0) en.say = ''; }
  }
  function update(dt) {
    tm += dt;
    if (!P) return;
    step(P, dt, true);
    bots.forEach(function (b) {
      b.nx -= dt; if (b.hold > 0) b.hold -= dt;
      if (b.nx <= 0 && !(b.hold > 0)) { b.nx = 2 + Math.random() * 4; if (Math.random() < .7) { b.tx = clamp(b.x + (Math.random() - .5) * 420, X0, X1); b.ty = clamp(b.y + (Math.random() - .5) * 200, Y0, maxY(b.tx)); } if (Math.random() < .25) { b.say = HI[Math.floor(Math.random() * HI.length)]; b.st = 4; } }
      step(b, dt * .55, false);
    });
    near = null; PORTALS.forEach(function (p) { if (Math.hypot(P.x - p.x, (P.y - p.y) * 1.6) < p.r) near = p; });
    if (goal && Math.hypot(P.x - goal.x, P.y - goal.y) < 26) { if (goal.url) { location.href = goal.url; goal = null; P.tx = null; } else { P.say = goal.btn; P.st = 3; goal = null; } }
    cx = clamp(P.x - W / sc / 2, 0, Math.max(0, MW - W / sc)); cy = clamp(P.y - H / sc / 2, 0, Math.max(0, MH - H / sc));
  }

  /* ---------- draw ---------- */
  function drawEnt(en, mine) {
    var im = imgs[en.skin]; if (!im || !im.naturalWidth) return;
    var spr = Math.max(SPR, 105 / sc), u = Math.min(2.6, Math.max(1, 1 / sc)), k = .82 + .3 * (en.y - Y0) / (Y1 - Y0), h = spr * k, w = h * im.naturalWidth / im.naturalHeight, bob = en.walk ? Math.abs(Math.sin(en.walk)) * 5 : Math.sin(tm * 2.4 + en.x) * 1.2;
    ctx.fillStyle = 'rgba(20,50,20,.25)'; ctx.beginPath(); ctx.ellipse(en.x, en.y, w * .32, h * .07, 0, 0, 6.3); ctx.fill();
    ctx.save(); ctx.translate(en.x, en.y - bob); ctx.scale(en.face, 1); ctx.drawImage(im, -w / 2, -h, w, h); ctx.restore();
    ctx.font = '700 ' + 13 * u + 'px Montserrat, sans-serif'; ctx.textAlign = 'center';
    var tw = ctx.measureText(en.name).width + 14 * u, ty = en.y - h - bob - 6 * u;
    ctx.fillStyle = mine ? 'rgba(11,93,52,.92)' : 'rgba(0,0,0,.55)'; rr(en.x - tw / 2, ty - 16 * u, tw, 20 * u, 10 * u); ctx.fill(); ctx.fillStyle = '#fff'; ctx.fillText(en.name, en.x, ty - 2 * u);
    if (en.say) { ctx.font = '600 ' + 13 * u + 'px Montserrat, sans-serif'; var bw = Math.min(220 * u, ctx.measureText(en.say).width + 20 * u), by = ty - 52 * u; ctx.fillStyle = '#fff'; rr(en.x - bw / 2, by, bw, 30 * u, 12 * u); ctx.fill(); ctx.beginPath(); ctx.moveTo(en.x - 6 * u, by + 30 * u); ctx.lineTo(en.x, by + 38 * u); ctx.lineTo(en.x + 6 * u, by + 30 * u); ctx.fill(); ctx.fillStyle = '#123'; ctx.fillText(en.say.length > 28 ? en.say.slice(0, 27) + '…' : en.say, en.x, by + 20 * u); }
  }
  function rr(x, y, w, h, r) { ctx.beginPath(); ctx.moveTo(x + r, y); ctx.arcTo(x + w, y, x + w, y + h, r); ctx.arcTo(x + w, y + h, x, y + h, r); ctx.arcTo(x, y + h, x, y, r); ctx.arcTo(x, y, x + w, y, r); ctx.closePath(); }
  function draw() {
    ctx.setTransform(dpr * sc, 0, 0, dpr * sc, -cx * sc * dpr, -cy * sc * dpr);
    ctx.clearRect(cx, cy, W / sc + 2, H / sc + 2); ctx.drawImage(mapImg, 0, 0, MW, MH);
    PORTALS.forEach(function (p) {
      var pul = 1 + Math.sin(tm * 3) * .06, on = !!p.url;
      ctx.strokeStyle = on ? 'rgba(255,214,64,.95)' : 'rgba(255,255,255,.7)'; ctx.fillStyle = on ? 'rgba(255,214,64,.28)' : 'rgba(255,255,255,.16)'; ctx.lineWidth = 4;
      ctx.beginPath(); ctx.ellipse(p.x, p.y, 70 * pul, 28 * pul, 0, 0, 6.3); ctx.fill(); ctx.stroke();
      var u = Math.min(2.6, Math.max(1, 1 / sc)); ctx.font = '800 ' + 15 * u + 'px Montserrat, sans-serif'; ctx.textAlign = 'center'; var tw = ctx.measureText(p.label).width + 20 * u;
      ctx.fillStyle = on ? '#0b5d34' : 'rgba(0,0,0,.55)'; rr(p.x - tw / 2, p.y - 36 * u - 26 * u, tw, 26 * u, 13 * u); ctx.fill(); ctx.fillStyle = '#fff'; ctx.fillText(p.label, p.x, p.y - 36 * u - 8 * u);
    });
    if (near && near.url && P) { var uu = Math.min(2.6, Math.max(1, 1 / sc)); ctx.font = '700 ' + 13 * uu + 'px Montserrat, sans-serif'; ctx.textAlign = 'center'; ctx.fillStyle = 'rgba(255,255,255,.95)'; var hw = ctx.measureText('Nhấn E để vào chơi').width + 18 * uu; rr(near.x - hw / 2, near.y + 40 * uu, hw, 24 * uu, 12 * uu); ctx.fill(); ctx.fillStyle = '#0b5d34'; ctx.fillText('Nhấn E để vào chơi', near.x, near.y + 40 * uu + 17 * uu); }
    if (P) { ents = bots.concat([P]).sort(function (a, b) { return a.y - b.y; }); ents.forEach(function (e) { drawEnt(e, e === P); }); }
  }
  function loop(t) {
    var dt = Math.min(.05, (t - last) / 1000); last = t; update(dt); draw(); requestAnimationFrame(loop);
  }
})();
