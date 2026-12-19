// ---------- Tombol +/- jumlah pada elemen .qty ----------
document.querySelectorAll('.qty').forEach(function (box) {
  var input = box.querySelector('input');
  box.querySelectorAll('button').forEach(function (b) {
    b.addEventListener('click', function () {
      var v = parseInt(input.value || '0', 10) + parseInt(b.dataset.step, 10);
      var max = parseInt(input.max || '999', 10);
      input.value = Math.max(parseInt(input.min || '0', 10), Math.min(max, v));
    });
  });
});

// ---------- Konfirmasi sebelum aksi berbahaya ----------
document.querySelectorAll('[data-confirm]').forEach(function (el) {
  el.addEventListener('submit', function (ev) { if (!confirm(el.dataset.confirm)) ev.preventDefault(); });
});

// ---------- Tanda "sedang diproses" saat form dikirim ----------
document.querySelectorAll('form').forEach(function (f) {
  if ((f.getAttribute('method') || 'get').toLowerCase() !== 'post') return;
  f.addEventListener('submit', function (ev) {
    if (ev.defaultPrevented) return;
    var b = ev.submitter || f.querySelector('button:not([type=button])');
    if (!b) return;
    setTimeout(function () {
      b.dataset.label = b.textContent;
      b.textContent = 'Memproses…';
      b.classList.add('loading');
      b.disabled = true;
    }, 0);
  });
});
window.addEventListener('pageshow', function (e) {
  if (!e.persisted) return;
  document.querySelectorAll('button.loading').forEach(function (b) {
    b.disabled = false; b.classList.remove('loading');
    if (b.dataset.label) b.textContent = b.dataset.label;
  });
});

// ---------- Total otomatis di form Catat Penjualan ----------
document.querySelectorAll('[data-sale]').forEach(function (form) {
  var out = form.querySelector('[data-sale-total]');
  function calc() {
    var t = 0;
    form.querySelectorAll('input[data-price]').forEach(function (i) {
      t += (parseInt(i.value || '0', 10) || 0) * parseInt(i.dataset.price, 10);
    });
    out.textContent = 'Rp ' + t.toLocaleString('id-ID');
  }
  form.addEventListener('input', calc); calc();
});

// ---------- Animasi ----------
(function () {
  var reduce = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;

  // 1) Elemen muncul perlahan saat di-scroll, bergiliran per baris
  var sel = '.sec h1,.sec h2,.card,.tile,.frow,.hero > div,.stat,.cta,.crumb,.adm-main > h1,.adm-main > p,.adm-main .head-row';
  var els = document.querySelectorAll(sel);
  els.forEach(function (el) {
    var sibs = [].filter.call(el.parentNode.children, function (c) { return c.matches(sel); });
    el.style.setProperty('--d', (Math.min(sibs.indexOf(el), 6) * 0.08) + 's');
    el.classList.add('reveal');
  });
  if (reduce || !('IntersectionObserver' in window)) {
    els.forEach(function (el) { el.classList.add('in'); });
  } else {
    var io = new IntersectionObserver(function (entries) {
      entries.forEach(function (en) {
        if (en.isIntersecting) { en.target.classList.add('in'); io.unobserve(en.target); }
      });
    }, { threshold: 0.1 });
    els.forEach(function (el) { io.observe(el); });
  }

  // 2) Angka statistik di dasbor menghitung naik dari 0
  if (!reduce) {
    document.querySelectorAll('.stat b').forEach(function (b) {
      var m = b.textContent.trim().match(/^(Rp\s)?([\d.]+)$/);
      if (!m) return;
      var target = parseInt(m[2].replace(/\./g, ''), 10), prefix = m[1] || '', start = null;
      if (!target) return;
      function step(ts) {
        if (!start) start = ts;
        var p = Math.min((ts - start) / 900, 1);
        b.textContent = prefix + Math.round(target * (1 - Math.pow(1 - p, 3))).toLocaleString('id-ID');
        if (p < 1) requestAnimationFrame(step);
      }
      requestAnimationFrame(step);
    });
  }

  // 3) Baris tabel muncul bergiliran
  document.querySelectorAll('tbody').forEach(function (tb) {
    [].forEach.call(tb.children, function (tr, i) { tr.style.setProperty('--d', Math.min(i, 10) * 0.04 + 's'); });
  });

  // 4) Langkah pelacakan pesanan menyala bergiliran
  document.querySelectorAll('.track').forEach(function (t) {
    [].forEach.call(t.children, function (c, i) { c.style.setProperty('--i', i); });
  });

  // 5) Notifikasi: tombol keranjang "membal" saat roti ditambahkan, lalu notifikasi hilang sendiri
  var fl = document.querySelector('.flash');
  if (fl) {
    if (/ditambahkan/i.test(fl.textContent)) {
      var cart = document.querySelector('.top nav .btn:last-child');
      if (cart) cart.classList.add('bump');
    }
    setTimeout(function () { fl.classList.add('hide'); }, 5000);
    setTimeout(function () { fl.style.display = 'none'; }, 5600);
  }
})();