import 'bootstrap/dist/css/bootstrap.min.css';
import './style.css';
import { Modal } from 'bootstrap';
import { getMenu, pesanError } from './api.js';

const SITE = (import.meta.env.VITE_SITE_URL || 'http://127.0.0.1:8080').replace(/\/$/, '');
const REFRESH_MS = 30000;

const $ = (id) => document.getElementById(id);
const rupiah = (n) => 'Rp ' + Number(n).toLocaleString('id-ID');
const STATUS = {
  tersedia: { label: 'Tersedia', cls: 'text-bg-success' },
  menipis: { label: 'Menipis', cls: 'text-bg-warning' },
  habis: { label: 'Habis', cls: 'text-bg-danger' },
};

let items = [];
let filter = 'semua';
let modal;

// Teks dari server selalu dimasukkan lewat textContent supaya aman dari XSS.
function el(tag, className, text) {
  const e = document.createElement(tag);
  if (className) e.className = className;
  if (text !== undefined) e.textContent = text;
  return e;
}

function photo(it) {
  const box = el('div', 'ph');
  if (it.image) {
    const img = el('img');
    img.src = SITE + '/' + it.image;
    img.alt = 'Roti ' + it.name;
    img.loading = 'lazy';
    img.onerror = () => { img.remove(); box.style.background = it.color || '#D9A25E'; };
    box.appendChild(img);
  } else {
    box.style.background = it.color || '#D9A25E';
  }
  return box;
}

function card(it) {
  const st = STATUS[it.status] || STATUS.tersedia;
  const col = el('div', 'col-12 col-sm-6 col-lg-4');
  const c = el('div', 'card h-100 shadow-sm');
  const body = el('div', 'card-body d-flex flex-column');
  const head = el('div', 'd-flex justify-content-between align-items-start gap-2');
  head.append(el('h2', 'h5 mb-0', 'Roti ' + it.name), el('span', 'badge ' + st.cls, st.label));
  const btn = el('button', 'btn btn-outline-brand btn-sm mt-auto align-self-start', 'Lihat detail');
  btn.type = 'button';
  btn.addEventListener('click', () => openDetail(it));
  body.append(head, el('p', 'text-secondary small my-2', it.tagline || ''), el('p', 'fw-semibold mb-1', rupiah(it.price)),
    el('p', 'small text-secondary', 'Stok: ' + it.stock + ' buah'), btn);
  c.append(photo(it), body);
  col.append(c);
  return col;
}

function render() {
  const q = $('search').value.trim().toLowerCase();
  const list = items.filter((it) => (filter === 'semua' || it.status === filter) && it.name.toLowerCase().includes(q));
  const grid = $('grid');
  grid.replaceChildren(...list.map(card));
  $('empty').classList.toggle('d-none', list.length > 0 || items.length === 0);
}

function openDetail(it) {
  const st = STATUS[it.status] || STATUS.tersedia;
  $('detailTitle').textContent = 'Roti ' + it.name;
  const body = $('detailBody');
  body.replaceChildren(photo(it), el('p', 'mt-3', it.tagline || ''),
    el('p', 'mb-1', 'Harga: ' + rupiah(it.price)), el('p', 'mb-0', 'Stok: ' + it.stock + ' buah (' + st.label + ')'));
  $('detailOrder').href = SITE + '/rasa.php?id=' + encodeURIComponent(it.id);
  (modal ||= new Modal($('detail'))).show();
}

function showError(msg) {
  const a = $('alert');
  a.textContent = msg;
  a.classList.remove('d-none');
}

async function load(manual = false) {
  const btn = $('refresh');
  btn.disabled = true;
  btn.textContent = 'Memuat...';
  try {
    const res = await getMenu();
    items = res.data || [];
    $('alert').classList.add('d-none');
    render();
    $('updated').textContent = 'Terakhir diperbarui: ' + new Date().toLocaleTimeString('id-ID');
  } catch (err) {
    // Saat gagal, data lama tetap tampil bila ada; pengguna diberi tahu penyebabnya.
    showError(pesanError(err) + (items.length ? ' (menampilkan data terakhir)' : ''));
  } finally {
    $('loading').classList.add('d-none');
    btn.disabled = false;
    btn.textContent = 'Muat ulang';
  }
}

$('linkSite').href = SITE + '/';
$('search').addEventListener('input', render);
$('refresh').addEventListener('click', () => load(true));
$('filters').addEventListener('click', (e) => {
  const b = e.target.closest('button[data-filter]');
  if (!b) return;
  filter = b.dataset.filter;
  document.querySelectorAll('#filters button').forEach((x) => x.classList.toggle('active', x === b));
  render();
});

load();
setInterval(load, REFRESH_MS);
