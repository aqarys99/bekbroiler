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
    li.addEventListener('mouseenter', function () {
      if (!desktop.matches) { return; }
      subs.forEach(function (o) { if (o !== li) { setSub(o, false); } });
      if (!li.classList.contains('is-open')) { li.setAttribute('data-hover', '1'); setSub(li, true); li.setAttribute('data-hover', '1'); }
    });
    li.addEventListener('mouseleave', function () {
      if (!desktop.matches) { return; }
      li.removeAttribute('data-hover');
      if (!li.hasAttribute('data-pinned')) { setSub(li, false); }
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
