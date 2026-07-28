/* اینوتیکا — تعامل سبک (وانیلا، لوکال، بدون وابستگی) */
(function () {
  'use strict';

  // برچسب زندهٔ اسلایدرها
  function bindRange(id, valId, fmt) {
    var el = document.getElementById(id), out = document.getElementById(valId);
    if (!el || !out) return;
    el.addEventListener('input', function () { out.textContent = fmt(el.value); });
  }
  var faDigits = function (s) {
    var m = { '0': '۰','1': '۱','2': '۲','3': '۳','4': '۴','5': '۵','6': '۶','7': '۷','8': '۸','9': '۹' };
    return String(s).replace(/[0-9]/g, function (d) { return m[d]; });
  };
  bindRange('mp', 'mpv', function (v) {
    var m = Math.round((v / 1000000) * 10) / 10;
    return faDigits(m % 1 === 0 ? m : m.toFixed(1)) + ' میلیون تومان';
  });
  bindRange('mr', 'mrv', function (v) { return faDigits(parseFloat(v).toFixed(1)); });
  bindRange('mb', 'mbv', function (v) { return faDigits(v) + ' میلیون'; });

  // گالری محصول
  var gMain = document.getElementById('galleryMain');
  if (gMain) {
    document.querySelectorAll('.gallery-thumb').forEach(function (th) {
      th.addEventListener('click', function () {
        document.querySelectorAll('.gallery-thumb').forEach(function (x) { x.classList.remove('is-active'); });
        th.classList.add('is-active');
        gMain.textContent = th.textContent;
      });
    });
  }

  // فرم دومرحله‌ای ثبت نیاز
  var needForm = document.getElementById('needForm');
  if (needForm) {
    var s1 = needForm.querySelector('[data-step="1"]');
    var s2 = needForm.querySelector('[data-step="2"]');
    var next = needForm.querySelector('[data-next]');
    var prev = needForm.querySelector('[data-prev]');
    if (next) next.addEventListener('click', function () {
      var title = needForm.querySelector('[name="title"]');
      if (title && !title.value.trim()) { title.focus(); return; }
      s1.hidden = true; s2.hidden = false;
    });
    if (prev) prev.addEventListener('click', function () { s2.hidden = true; s1.hidden = false; });
  }
})();
