// Bilah pengumuman: tombol tutup, ingatannya disimpan di browser (boleh gagal, mis. mode privat)
(function () {
  var btn = document.getElementById('announce-close');
  if (!btn) return;
  btn.addEventListener('click', function () {
    document.documentElement.classList.add('no-ann');
    try { localStorage.setItem('boc_ann_v1', '1'); } catch (e) {}
  });
})();
