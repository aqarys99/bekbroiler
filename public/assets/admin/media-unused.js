(function () {
  var btn = document.querySelector('[data-unused-all]');
  if (!btn) { return; }
  btn.addEventListener('click', function () {
    var boxes = document.querySelectorAll('input[name="ids[]"]');
    var all = Array.prototype.every.call(boxes, function (b) { return b.checked; });
    boxes.forEach(function (b) { b.checked = !all; });
  });
})();
