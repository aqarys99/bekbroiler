(function () {
  // Блок файла: способ показа и переключатель скачивания зависят от наличия PDF (оригинал PDF или PDF-версия Word/Excel)
  document.querySelectorAll('[data-mode-scope]').forEach(function (scope) {
    var mode = scope.querySelector('[data-role="mode"]');
    var allow = scope.querySelector('[data-role="allow"]');
    var hint = scope.querySelector('[data-role="mode-hint"]');
    var pdfField = scope.querySelector('[data-role="pdf-field"]');
    var pdfInput = scope.querySelector('[data-role="pdf-input"]');
    var form = scope.closest('form');
    var main = form ? form.querySelector('input[name="file"]') : null;
    function ext() {
      var f = main && main.files && main.files[0];
      return f ? f.name.split('.').pop().toLowerCase() : (scope.getAttribute('data-ext') || '');
    }
    function sync() {
      var e = ext();
      var isPdf = e === '' || e === 'pdf';
      var hasPdf = isPdf || (pdfInput ? !!(pdfInput.files && pdfInput.files.length) : false) || scope.getAttribute('data-has-pdf') === '1' && !main;
      if (main && main.files && main.files[0] && !isPdf && pdfInput && !(pdfInput.files && pdfInput.files.length)) { hasPdf = false; }
      if (pdfField) { pdfField.hidden = isPdf; }
      Array.prototype.forEach.call(mode.options, function (o) { o.disabled = !hasPdf && o.value !== 'download'; });
      if (!hasPdf) { mode.value = 'download'; }
      if (hint) { hint.hidden = hasPdf; }
      if (mode.value === 'download') { allow.checked = true; }
      allow.disabled = mode.value === 'download';
    }
    mode.addEventListener('change', sync);
    if (main) { main.addEventListener('change', sync); }
    if (pdfInput) { pdfInput.addEventListener('change', sync); }
    sync();
  });
  var file = document.getElementById('documents-file');
  var name = document.querySelector('[data-file-name]');
  var title = document.getElementById('documents-title');
  if (file && name) {
    file.addEventListener('change', function () {
      var f = file.files && file.files[0];
      name.textContent = f ? f.name : '';
      if (f && title && title.value.trim() === '') {
        title.value = f.name.replace(/\.[^.]+$/, '');
      }
    });
  }
  document.querySelectorAll('[data-replace-form]').forEach(function (form) {
    var input = form.querySelector('[data-replace-input]');
    var open = form.querySelector('[data-replace-open]');
    if (!input || !open) { return; }
    open.addEventListener('click', function () { input.click(); });
    input.addEventListener('change', function () { if (input.files && input.files.length) { form.submit(); } });
  });
})();
