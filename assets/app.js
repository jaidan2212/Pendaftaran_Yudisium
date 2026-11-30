/* Minimal progressive enhancement only */
(function () {
  document.querySelectorAll('[data-dismiss-flash]').forEach(function (btn) {
    btn.hidden = false;
    btn.addEventListener('click', function () {
      var box = btn.closest('.fl');
      if (box) box.remove();
    });
  });

  document.querySelectorAll('[data-toggle-pw]').forEach(function (btn) {
    btn.hidden = false;
    btn.addEventListener('click', function () {
      var input = document.getElementById(btn.getAttribute('data-toggle-pw'));
      if (!input) return;
      var show = input.type === 'password';
      input.type = show ? 'text' : 'password';
      btn.setAttribute('aria-label', show ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi');
      btn.setAttribute('aria-pressed', show ? 'true' : 'false');
      var eye = btn.querySelector('[data-ic="eye"]');
      var eyeOff = btn.querySelector('[data-ic="eye-off"]');
      if (eye && eyeOff) {
        eye.style.display = show ? 'none' : 'inline-flex';
        eyeOff.style.display = show ? 'inline-flex' : 'none';
      }
    });
  });

  document.querySelectorAll('[data-demo-user]').forEach(function (chip) {
    chip.addEventListener('click', function () {
      var u = document.getElementById('login-username');
      var p = document.getElementById('login-password');
      if (u) {
        u.value = chip.getAttribute('data-demo-user') || '';
        u.focus();
      }
      if (p && !p.value) p.value = 'yudisium123';
    });
  });

  document.querySelectorAll('[data-confirm]').forEach(function (el) {
    el.addEventListener('click', function (e) {
      if (!window.confirm(el.getAttribute('data-confirm') || 'Lanjutkan tindakan ini?')) {
        e.preventDefault();
      }
    });
  });

  document.querySelectorAll('[data-preview-btn]').forEach(function (btn) {
    btn.hidden = false;
    btn.addEventListener('click', function () {
      var container = document.getElementById(btn.getAttribute('data-target'));
      if (!container) return;
      var open = !container.hidden;
      if (open) {
        container.hidden = true;
        btn.setAttribute('aria-expanded', 'false');
        return;
      }
      if (!container.dataset.loaded) {
        var src = btn.getAttribute('data-src');
        var type = btn.getAttribute('data-type');
        var title = btn.getAttribute('data-title') || 'Pratinjau';
        container.innerHTML = '';
        if (type === 'pdf') {
          var iframe = document.createElement('iframe');
          iframe.src = src;
          iframe.title = title;
          container.appendChild(iframe);
        } else {
          var img = document.createElement('img');
          img.src = src;
          img.alt = title;
          container.appendChild(img);
        }
        container.dataset.loaded = '1';
      }
      container.hidden = false;
      btn.setAttribute('aria-expanded', 'true');
    });
  });
})();
