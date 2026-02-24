// show-password.js
// يفعّل زر إظهار/إخفاء كلمة المرور داخل الحقول (.password-wrapper)

document.addEventListener('DOMContentLoaded', function () {
  var wrappers = document.querySelectorAll('.password-wrapper');
  for (var i = 0; i < wrappers.length; i++) {
    (function (wrap) {
      var input = wrap.querySelector('.password-input');
      var btn = wrap.querySelector('.toggle-password');
      if (!input || !btn) return;

      // أيقونات بسيطة (SVG) — عين وإغلاق العين
      var eye = '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true"><path d="M2 12s4-7 10-7 10 7 10 7-4 7-10 7S2 12 2 12z" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"></path><circle cx="12" cy="12" r="3" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"></circle></svg>';
      var eyeOff = '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true"><path d="M3 3l18 18" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"/><path d="M10.58 10.58A3 3 0 0 0 13.42 13.42" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"/><path d="M2 12s4-7 10-7c2.2 0 4.25.56 6 1.5" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"/><path d="M14 16.5c-1.06.53-2.28.83-3.5.83-6 0-10-7-10-7 1.78-2.83 5.04-4.8 8.5-5.5" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"/></svg>';

      // اضبط الأيقونة الابتدائية
      btn.innerHTML = eye;
      btn.setAttribute('aria-pressed', 'false');
      btn.setAttribute('aria-label', 'إظهار كلمة المرور');

      btn.addEventListener('click', function (e) {
        e.preventDefault();
        if (input.type === 'password') {
          input.type = 'text';
          btn.innerHTML = eyeOff;
          btn.setAttribute('aria-pressed', 'true');
          btn.setAttribute('aria-label', 'إخفاء كلمة المرور');
        } else {
          input.type = 'password';
          btn.innerHTML = eye;
          btn.setAttribute('aria-pressed', 'false');
          btn.setAttribute('aria-label', 'إظهار كلمة المرور');
        }
      }, false);

      // دعم لوحة المفاتيح على الزر
      btn.addEventListener('keydown', function (e) {
        if (e.key === 'Enter' || e.key === ' ') {
          e.preventDefault();
          btn.click();
        }
      });
    })(wrappers[i]);
  }
});