/* Тема «Атамекен»: выпадающее меню на компьютере (наведение, клик, клавиатура) и полноэкранное меню на телефоне. Без библиотек. */
(function () {
  'use strict';

  var drawer = document.getElementById('at-drawer');
  var burger = document.querySelector('.at-burger');
  var closeBtn = drawer ? drawer.querySelector('.at-drawer__close') : null;
  var desktop = window.matchMedia('(min-width: 901px)');

  function setSub(li, open) {
    li.classList.toggle('is-open', open);
    li.querySelectorAll('.at-sub-toggle').forEach(function (b) { b.setAttribute('aria-expanded', open ? 'true' : 'false'); });
    if (!open) { li.removeAttribute('data-pinned'); li.removeAttribute('data-hover'); }
  }

  // группы меню: на компьютере — наведение и клик, на телефоне — раскрытие по нажатию
  var subs = Array.prototype.slice.call(document.querySelectorAll('.at-has-sub'));
  subs.forEach(function (li) {
    var b = li.querySelector('.at-sub-toggle');
    if (!b) { return; }
    b.addEventListener('click', function (e) {
      e.stopPropagation();
      if (desktop.matches && li.getAttribute('data-hover') === '1') { // уже раскрыто наведением: клик закрепляет
        li.removeAttribute('data-hover');
        li.setAttribute('data-pinned', '1');
        return;
      }
      var open = !li.classList.contains('is-open');
      if (open && desktop.matches) { subs.forEach(function (o) { if (o !== li) { setSub(o, false); } }); }
      setSub(li, open);
      if (open) { li.setAttribute('data-pinned', '1'); }
    });
    var closeTimer = null;
    li.addEventListener('mouseenter', function () {
      if (!desktop.matches) { return; }
      if (closeTimer) { clearTimeout(closeTimer); closeTimer = null; }
      subs.forEach(function (o) { if (o !== li) { setSub(o, false); } });
      if (!li.classList.contains('is-open')) { li.setAttribute('data-hover', '1'); setSub(li, true); li.setAttribute('data-hover', '1'); }
    });
    li.addEventListener('mouseleave', function () {
      if (!desktop.matches) { return; }
      // небольшая задержка: мышь успевает перейти с пункта на подменю и не закрывает его
      closeTimer = setTimeout(function () {
        closeTimer = null;
        li.removeAttribute('data-hover');
        if (!li.hasAttribute('data-pinned')) { setSub(li, false); }
      }, 300);
    });
    li.addEventListener('keydown', function (e) {
      if (e.key === 'Escape' && li.classList.contains('is-open')) { setSub(li, false); b.focus(); }
    });
    li.addEventListener('focusout', function (e) {
      if (desktop.matches && e.relatedTarget && !li.contains(e.relatedTarget)) { setSub(li, false); }
    });
  });
  document.addEventListener('click', function (e) {
    if (!desktop.matches) { return; }
    subs.forEach(function (li) { if (!li.contains(e.target)) { setSub(li, false); } });
  });

  // полноэкранное меню на телефоне
  function openDrawer() {
    drawer.hidden = false;
    document.body.classList.add('at-lock');
    burger.setAttribute('aria-expanded', 'true');
    if (closeBtn) { closeBtn.focus(); }
  }
  function closeDrawer() {
    drawer.hidden = true;
    document.body.classList.remove('at-lock');
    burger.setAttribute('aria-expanded', 'false');
    burger.focus();
  }
  if (drawer && burger) {
    burger.addEventListener('click', openDrawer);
    if (closeBtn) { closeBtn.addEventListener('click', closeDrawer); }
    drawer.addEventListener('keydown', function (e) {
      if (e.key === 'Escape') { closeDrawer(); return; }
      if (e.key === 'Tab') { // фокус не уходит из открытого меню
        var f = Array.prototype.slice.call(drawer.querySelectorAll('a[href], button')).filter(function (x) { return x.offsetParent !== null; });
        if (!f.length) { return; }
        var first = f[0], last = f[f.length - 1];
        if (e.shiftKey && document.activeElement === first) { e.preventDefault(); last.focus(); }
        else if (!e.shiftKey && document.activeElement === last) { e.preventDefault(); first.focus(); }
      }
    });
    desktop.addEventListener('change', function (m) {
      if (m.matches && !drawer.hidden) { drawer.hidden = true; document.body.classList.remove('at-lock'); burger.setAttribute('aria-expanded', 'false'); }
    });
  }
})();

/* Слайдер главной: автопрокрутка, стрелки, точки, свайп, пауза. Без библиотек. */
(function () {
  'use strict';
  var root = document.querySelector('[data-at-slider]');
  if (!root) { return; }
  var slides = Array.prototype.slice.call(root.querySelectorAll('.at-slide'));
  if (slides.length < 2) { return; }
  var dots = Array.prototype.slice.call(root.querySelectorAll('[data-dot]'));
  var pauseBtn = root.querySelector('[data-slider="pause"]');
  var interval = parseInt(root.getAttribute('data-interval') || '6000', 10);
  var reduce = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  var a11y = document.documentElement.classList.contains('a11y');
  var cur = 0;
  var timer = null;
  var userPaused = reduce || a11y; // при «уменьшить движение» и в версии для слабовидящих автопрокрутка выключена
  var hold = false;                // наведение/фокус временно останавливают

  function show(i) {
    cur = (i + slides.length) % slides.length;
    slides.forEach(function (s, n) {
      var on = n === cur;
      s.classList.toggle('is-active', on);
      if (on) { s.removeAttribute('aria-hidden'); } else { s.setAttribute('aria-hidden', 'true'); }
    });
    dots.forEach(function (d, n) {
      d.classList.toggle('is-active', n === cur);
      if (n === cur) { d.setAttribute('aria-current', 'true'); } else { d.removeAttribute('aria-current'); }
    });
  }
  function stop() { if (timer) { clearInterval(timer); timer = null; } }
  function start() {
    stop();
    if (!userPaused && !hold) { timer = setInterval(function () { show(cur + 1); }, interval); }
  }
  function syncPause() {
    if (!pauseBtn) { return; }
    var label = userPaused ? pauseBtn.getAttribute('data-label-play') : pauseBtn.getAttribute('data-label-pause');
    pauseBtn.setAttribute('aria-label', label);
    pauseBtn.setAttribute('aria-pressed', userPaused ? 'true' : 'false');
    pauseBtn.querySelector('[data-icon="pause"]').hidden = userPaused;
    pauseBtn.querySelector('[data-icon="play"]').hidden = !userPaused;
    root.querySelector('.at-slider__track').setAttribute('aria-live', userPaused ? 'polite' : 'off');
  }
  function go(i) { show(i); start(); }

  root.querySelector('[data-slider="prev"]').addEventListener('click', function () { go(cur - 1); });
  root.querySelector('[data-slider="next"]').addEventListener('click', function () { go(cur + 1); });
  dots.forEach(function (d) { d.addEventListener('click', function () { go(parseInt(d.getAttribute('data-dot'), 10)); }); });
  if (pauseBtn) {
    pauseBtn.addEventListener('click', function () { userPaused = !userPaused; syncPause(); start(); });
  }
  root.addEventListener('mouseenter', function () { hold = true; stop(); });
  root.addEventListener('mouseleave', function () { hold = false; start(); });
  root.addEventListener('focusin', function () { hold = true; stop(); });
  root.addEventListener('focusout', function () { hold = false; start(); });
  root.addEventListener('keydown', function (e) {
    if (e.key === 'ArrowLeft') { go(cur - 1); } else if (e.key === 'ArrowRight') { go(cur + 1); }
  });

  // свайп на телефоне
  var x0 = null, y0 = null;
  root.addEventListener('touchstart', function (e) { x0 = e.touches[0].clientX; y0 = e.touches[0].clientY; hold = true; stop(); }, { passive: true });
  root.addEventListener('touchend', function (e) {
    if (x0 !== null) {
      var dx = e.changedTouches[0].clientX - x0, dy = e.changedTouches[0].clientY - y0;
      if (Math.abs(dx) > 40 && Math.abs(dx) > Math.abs(dy)) { show(cur + (dx < 0 ? 1 : -1)); }
    }
    x0 = null; hold = false; start();
  }, { passive: true });

  syncPause();
  start();
})();
