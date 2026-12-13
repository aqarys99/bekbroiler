/* Список альбомов: порядок перетаскиванием (сохраняется сразу). */
(function () {
  'use strict';
  var list = document.querySelector('.album-grid--sortable');
  if (!list) { return; }
  var dragged = null;
  function items() { return Array.prototype.slice.call(list.querySelectorAll('li[data-album-id]')); }
  function clear() { items().forEach(function (t) { t.classList.remove('is-over'); }); }
  list.addEventListener('dragstart', function (ev) {
    var li = ev.target.closest ? ev.target.closest('li[data-album-id]') : null;
    if (!li) { return; }
    dragged = li;
    li.classList.add('is-dragging');
    if (ev.dataTransfer) { ev.dataTransfer.effectAllowed = 'move'; ev.dataTransfer.setData('text/plain', li.getAttribute('data-album-id')); }
  });
  list.addEventListener('dragend', function () {
    if (dragged) { dragged.classList.remove('is-dragging'); }
    clear();
    dragged = null;
  });
  list.addEventListener('dragover', function (ev) {
    if (!dragged) { return; }
    ev.preventDefault();
    var li = ev.target.closest('li[data-album-id]');
    items().forEach(function (t) { t.classList.toggle('is-over', t === li && t !== dragged); });
  });
  list.addEventListener('drop', function (ev) {
    if (!dragged) { return; }
    ev.preventDefault();
    var li = ev.target.closest('li[data-album-id]');
    clear();
    if (!li || li === dragged) { return; }
    var all = items();
    if (all.indexOf(dragged) < all.indexOf(li)) { li.after(dragged); } else { li.before(dragged); }
    var fd = new FormData();
    items().forEach(function (t) { fd.append('order[]', t.getAttribute('data-album-id')); });
    fetch(list.getAttribute('data-order-url'), {
      method: 'POST', body: fd, credentials: 'same-origin',
      headers: { 'X-Requested-With': 'fetch', 'Accept': 'application/json', 'X-CSRF-Token': list.getAttribute('data-csrf') }
    }).then(function (r) { return r.json(); }).then(function (j) {
      if (!j || !j.ok) { window.alert(list.getAttribute('data-failed')); }
    }).catch(function () { window.alert(list.getAttribute('data-failed')); });
  });
})();
