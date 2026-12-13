/* Главная страница: порядок блоков перетаскиванием и редактируемые строки (цифры, быстрые ссылки). Без библиотек. */
(function () {
  'use strict';

  // ---- порядок блоков: перетаскивание строки, затем отправка формы с новым порядком
  var list = document.querySelector('[data-home-blocks]');
  if (list) {
    var form = document.querySelector('[data-home-order-form]');
    var dragged = null;
    list.addEventListener('dragstart', function (e) {
      var row = e.target.closest && e.target.closest('[data-key]');
      if (!row) { return; }
      dragged = row;
      row.classList.add('is-dragging');
      if (e.dataTransfer) { e.dataTransfer.effectAllowed = 'move'; e.dataTransfer.setData('text/plain', row.getAttribute('data-key')); }
    });
    list.addEventListener('dragover', function (e) {
      if (!dragged) { return; }
      e.preventDefault();
      var over = e.target.closest && e.target.closest('[data-key]');
      if (!over || over === dragged) { return; }
      var r = over.getBoundingClientRect();
      var after = e.clientY > r.top + r.height / 2;
      list.insertBefore(dragged, after ? over.nextSibling : over);
    });
    list.addEventListener('drop', function (e) { if (dragged) { e.preventDefault(); } });
    list.addEventListener('dragend', function () {
      if (!dragged) { return; }
      dragged.classList.remove('is-dragging');
      dragged = null;
      var keys = Array.prototype.map.call(list.querySelectorAll('[data-key]'), function (r) { return r.getAttribute('data-key'); });
      if (form) {
        form.querySelector('input[name="order"]').value = keys.join(',');
        form.submit();
      }
    });
  }

  // ---- строки с добавлением, удалением и порядком
  document.querySelectorAll('[data-rows]').forEach(function (root) {
    var rows = root.querySelector('[data-role="rows"]');
    var addBtn = root.querySelector('[data-role="add"]');
    var prefix = root.getAttribute('data-prefix') || 'rows';
    var max = parseInt(root.getAttribute('data-max') || '99', 10);
    var tr = {};
    try { tr = JSON.parse(root.getAttribute('data-i18n') || '{}'); } catch (e) { tr = {}; }

    function btn(label, testid, text, fn) {
      var b = document.createElement('button');
      b.type = 'button';
      b.className = 'icon-btn';
      b.setAttribute('aria-label', label);
      b.title = label;
      b.setAttribute('data-testid', testid);
      b.textContent = text;
      b.addEventListener('click', fn);
      return b;
    }
    function decorate(row) {
      var box = row.querySelector('[data-role="btns"]');
      box.textContent = '';
      box.appendChild(btn(tr.up || '', prefix + '-up', '↑', function () {
        var p = row.previousElementSibling; if (p) { rows.insertBefore(row, p); refresh(); }
      }));
      box.appendChild(btn(tr.down || '', prefix + '-down', '↓', function () {
        var n = row.nextElementSibling; if (n) { rows.insertBefore(n, row); refresh(); }
      }));
      var d = btn(tr.del || '', prefix + '-delete', '✕', function () { row.remove(); refresh(); });
      d.className += ' icon-btn--danger';
      box.appendChild(d);
    }
    function refresh() {
      var all = rows.querySelectorAll('[data-role="row"]');
      all.forEach(function (r, i) {
        r.querySelector('[data-testid="' + prefix + '-up"]').disabled = i === 0;
        r.querySelector('[data-testid="' + prefix + '-down"]').disabled = i === all.length - 1;
      });
      if (addBtn) { addBtn.disabled = all.length >= max; }
    }
    if (addBtn) {
      addBtn.addEventListener('click', function () {
        if (rows.querySelectorAll('[data-role="row"]').length >= max) { return; }
        var tpl = root.querySelector('[data-role="tpl"]');
        var row = tpl.content.firstElementChild.cloneNode(true);
        rows.appendChild(row);
        decorate(row);
        refresh();
        row.querySelector('input').focus();
      });
    }
    rows.querySelectorAll('[data-role="row"]').forEach(decorate);
    refresh();
  });
})();
