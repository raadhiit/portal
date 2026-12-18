/* Portal Karyawan Gandasari: public site JS. Hand-written, no build step. */
document.documentElement.classList.add('js');
document.addEventListener('DOMContentLoaded', function () {
  var reduced = matchMedia('(prefers-reduced-motion:reduce)').matches;

  /* menu HP */
  var burger = document.querySelector('.burger'), nav = document.getElementById('nav');
  if (burger && nav) burger.addEventListener('click', function () {
    var open = nav.classList.toggle('open');
    burger.setAttribute('aria-expanded', open);
    burger.setAttribute('aria-label', open ? 'Tutup menu' : 'Buka menu');
  });

  /* penjelasan bagian yang bisa dilipat. Default dari <html data-hint="closed|open">, pilihan pengguna diingat per perangkat */
  function store(k, v) { try { localStorage.setItem(k, v); } catch (e) {} }
  function load(k) { try { return localStorage.getItem(k); } catch (e) { return null; } }
  var def = document.documentElement.dataset.hint === 'open' ? 'open' : 'closed';
  document.querySelectorAll('.sec[data-sec]').forEach(function (sec) {
    var btn = sec.querySelector('.info'), key = 'gdsr:hint:' + sec.dataset.sec;
    if (!btn) return;
    function set(state) {
      sec.classList.toggle('open', state === 'open');
      sec.classList.toggle('closed', state === 'closed');
      btn.setAttribute('aria-expanded', state === 'open');
    }
    var saved = load(key);
    if (saved !== 'open' && saved !== 'closed') saved = def;
    if (saved !== def) { // beda dari default CSS: pasang tanpa animasi
      sec.classList.add('nt');
      requestAnimationFrame(function () { requestAnimationFrame(function () { sec.classList.remove('nt'); }); });
    }
    set(saved);
    btn.addEventListener('click', function () {
      var next = sec.classList.contains('open') ? 'closed' : 'open';
      set(next); store(key, next);
    });
  });

  /* filter kategori HR Policy di Home (hanya nama kategori; Enter membuka hasil dari server) */
  var q = document.getElementById('q'), cats = [].slice.call(document.querySelectorAll('.cat')), empty = document.getElementById('empty'), eq = document.getElementById('eq');
  if (q && cats.length && empty) q.addEventListener('input', function () {
    var v = q.value.trim().toLowerCase(), n = 0;
    cats.forEach(function (c) {
      var ok = !v || c.textContent.toLowerCase().indexOf(v) > -1;
      c.hidden = !ok; if (ok) n++;
    });
    eq.textContent = q.value.trim();
    empty.hidden = n !== 0;
  });

  /* carousel */
  var car = document.querySelector('[data-car]');
  if (!car) return;
  var T = car.querySelector('.car-t'), sl = [].slice.call(T.children), n = sl.length;
  if (n < 2) return; // satu slide: tanpa autoplay dan tanpa kontrol
  car.classList.add('multi');
  var nav2 = car.querySelector('.car-nav'), ft = car.querySelector('.car-ft'), dots = car.querySelector('.dots'),
      lab = car.querySelector('.car-lab'), prev = car.querySelector('.car-prev'), next = car.querySelector('.car-next'),
      pp = car.querySelector('.car-pp'), cur = 0, timer = null, userPaused = false, held = false;
  nav2.hidden = false; ft.hidden = false;
  if (reduced) pp.hidden = true; // tidak ada autoplay, tombol jeda tidak perlu

  sl.forEach(function (_, i) {
    var b = document.createElement('button');
    b.type = 'button'; b.setAttribute('aria-label', 'Ke slide ' + (i + 1));
    b.addEventListener('click', function () { go(i); });
    dots.appendChild(b);
  });
  function go(i) {
    cur = Math.max(0, Math.min(n - 1, i));
    T.scrollTo({ left: sl[cur].offsetLeft - T.offsetLeft, behavior: reduced ? 'auto' : 'smooth' });
    sync(); schedule();
  }
  function sync() {
    var i = Math.round(T.scrollLeft / (sl[0].offsetWidth + 12));
    cur = Math.max(0, Math.min(n - 1, i));
    [].forEach.call(dots.children, function (d, k) { d.setAttribute('aria-current', k === cur); });
    lab.textContent = (cur + 1) + ' dari ' + n;
    prev.disabled = cur === 0; next.disabled = cur === n - 1;
  }
  function playing() { return !reduced && !userPaused && !held && !document.hidden; }
  function schedule() {
    clearTimeout(timer);
    T.setAttribute('aria-live', playing() ? 'off' : 'polite');
    if (playing()) timer = setTimeout(function () { go(cur === n - 1 ? 0 : cur + 1); }, 6000);
  }
  function hold(v) { held = v; schedule(); }

  prev.addEventListener('click', function () { go(cur - 1); });
  next.addEventListener('click', function () { go(cur + 1); });
  pp.addEventListener('click', function () {
    userPaused = !userPaused;
    pp.querySelector('use').setAttribute('href', userPaused ? '#i-play' : '#i-pause');
    pp.querySelector('span').textContent = userPaused ? 'Putar' : 'Jeda';
    pp.setAttribute('aria-label', userPaused ? 'Putar carousel otomatis' : 'Jeda carousel otomatis');
    schedule();
  });
  var st; T.addEventListener('scroll', function () { clearTimeout(st); st = setTimeout(sync, 60); });
  T.addEventListener('keydown', function (e) {
    if (e.key === 'ArrowRight') { go(cur + 1); e.preventDefault(); }
    if (e.key === 'ArrowLeft') { go(cur - 1); e.preventDefault(); }
  });
  car.addEventListener('mouseenter', function () { hold(true); });
  car.addEventListener('mouseleave', function () { if (!car.querySelector(':focus-visible')) hold(false); });
  // hanya fokus keyboard yang menjeda; klik mouse pada tombol tidak mengunci jeda
  car.addEventListener('focusin', function (e) { if (e.target.matches(':focus-visible')) hold(true); });
  car.addEventListener('keydown', function () { hold(true); });
  car.addEventListener('focusout', function (e) { if (!car.contains(e.relatedTarget)) hold(false); });
  car.addEventListener('touchstart', function () { hold(true); }, { passive: true });
  car.addEventListener('touchend', function () { hold(false); }, { passive: true });
  car.addEventListener('touchcancel', function () { hold(false); }, { passive: true });
  document.addEventListener('visibilitychange', schedule);
  sync(); schedule();
});
