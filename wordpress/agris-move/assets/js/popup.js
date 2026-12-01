/* Homepage nudge: show once the visitor has been here ~60s AND scrolled past the hero. */
(function () {
  var d = document.getElementById('agm-pop'), hero = document.querySelector('.hero');
  if (!d || !hero || typeof d.showModal !== 'function') return;
  var KEY = 'agm_pop', WAIT = 60000, QUIET = 3 * 864e5, sig = d.getAttribute('data-sig');
  try { var s = JSON.parse(localStorage.getItem(KEY) || 'null'); if (s && s.sig === sig && Date.now() - s.t < QUIET) return; } catch (e) {}
  if (/[?&]nopop\b/.test(location.search)) return;
  var timeUp = false, passed = false, done = false;
  function busy() { return document.querySelector('dialog[open]') || /^(INPUT|TEXTAREA|SELECT)$/.test((document.activeElement || {}).tagName || ''); }
  function show() {
    if (done || !timeUp || !passed) return;
    if (busy()) { setTimeout(show, 5000); return; }
    done = true; d.showModal();
    try { localStorage.setItem(KEY, JSON.stringify({ sig: sig, t: Date.now() })); } catch (e) {}
  }
  setTimeout(function () { timeUp = true; show(); }, WAIT);
  function check() { if (hero.getBoundingClientRect().bottom <= 0) { passed = true; window.removeEventListener('scroll', check); show(); } }
  window.addEventListener('scroll', check, { passive: true }); check();
  d.addEventListener('click', function (e) {
    if (e.target === d || e.target.closest('[data-pop-close]')) d.close();
  });
})();
