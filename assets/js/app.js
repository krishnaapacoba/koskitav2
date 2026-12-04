(function () {
  // Toggle panel QRIS / Tunai
  document.querySelectorAll('[data-pay-form]').forEach(function (form) {
    function sync() {
      var m = form.querySelector('input[name=method]:checked');
      var v = m ? m.value : 'QRIS';
      form.querySelectorAll('[data-panel]').forEach(function (p) {
        var on = p.getAttribute('data-panel') === v;
        p.hidden = !on;
        p.querySelectorAll('input[type=file]').forEach(function (i) { i.disabled = !on; });
      });
      var btn = form.querySelector('button[type=submit]');
      if (btn) btn.textContent = v === 'CASH' ? 'Ajukan pembayaran tunai' : 'Kirim bukti pembayaran';
    }
    form.querySelectorAll('input[name=method]').forEach(function (r) { r.addEventListener('change', sync); });
    sync();
  });
  // Tutup popup (tombol OK)
  document.querySelectorAll('.modal [data-close]').forEach(function (b) {
    b.addEventListener('click', function () { b.closest('.modal').remove(); });
  });
  // Konfirmasi aksi berbahaya
  document.querySelectorAll('form[data-confirm]').forEach(function (f) {
    f.addEventListener('submit', function (e) { if (!confirm(f.getAttribute('data-confirm'))) e.preventDefault(); });
  });
  // Pratinjau tombol cetak nota
  document.querySelectorAll('[data-print]').forEach(function (b) { b.addEventListener('click', function () { window.print(); }); });

  // Navigasi mobile (hamburger): navbar publik & sidebar dashboard
  var navToggles = document.querySelectorAll('[data-nav-toggle]');
  if (navToggles.length) {
    var backdrops = document.querySelectorAll('[data-nav-backdrop]');
    function closeNav() {
      navToggles.forEach(function (btn) {
        var target = document.getElementById(btn.getAttribute('data-nav-toggle'));
        if (target) target.classList.remove('is-open');
        btn.setAttribute('aria-expanded', 'false');
      });
      backdrops.forEach(function (bd) { bd.hidden = true; });
      document.body.classList.remove('nav-open');
    }
    navToggles.forEach(function (btn) {
      btn.addEventListener('click', function (e) {
        e.stopPropagation();
        var target = document.getElementById(btn.getAttribute('data-nav-toggle'));
        if (!target) return;
        var willOpen = !target.classList.contains('is-open');
        closeNav();
        if (!willOpen) return;
        target.classList.add('is-open');
        btn.setAttribute('aria-expanded', 'true');
        if (target.id === 'primaryNav') {
          backdrops.forEach(function (bd) { bd.hidden = false; });
          document.body.classList.add('nav-open');
        }
      });
    });
    backdrops.forEach(function (bd) { bd.addEventListener('click', closeNav); });
    document.querySelectorAll('[data-nav-close]').forEach(function (b) { b.addEventListener('click', closeNav); });
    document.querySelectorAll('#primaryNav a, #appNav a').forEach(function (a) { a.addEventListener('click', closeNav); });
    document.addEventListener('keydown', function (e) { if (e.key === 'Escape') closeNav(); });
  }
})();
