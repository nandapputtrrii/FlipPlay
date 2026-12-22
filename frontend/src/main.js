import './style.css';
import { api, token } from './api.js';

const app = document.querySelector('#app');
const nav = document.querySelector('#nav');
let user = null;
let flash = '';

const esc = (s) => String(s ?? '').replace(/[&<>"']/g, (c) => `&#${c.charCodeAt(0)};`);
const show = (text, error = false) => {
  const el = document.querySelector('#msg');
  el.className = error ? 'msg err' : 'msg';
  el.textContent = text;
};
const go = (hash) => (location.hash === hash ? render() : (location.hash = hash));

function fail(e) {
  // Token kedaluwarsa/dicabut: hapus sesi dan minta login lagi
  if (e.status === 401 && token.get()) {
    token.clear(); user = null; flash = e.message;
    return go('#/login');
  }
  show(e.message, true);
}

// Loading state untuk semua aksi kirim data
async function busy(button, task) {
  const label = button.textContent;
  button.disabled = true; button.textContent = 'Memproses…'; show('');
  try { await task(); } catch (e) { fail(e); }
  button.disabled = false; button.textContent = label;
}

function drawNav() {
  nav.innerHTML = '<a href="#/">Beranda</a>' + (user
    ? `<a href="#/koleksi">Koleksiku</a>${user.role === 'creator' ? '<a href="#/studio">Creator Studio</a>' : ''}<span>${esc(user.name)} (${esc(user.role)})</span><button id="out">Keluar</button>`
    : '<a href="#/login">Masuk</a><a href="#/register">Daftar</a>');
  nav.querySelector(`a[href="${location.hash || '#/'}"]`)?.classList.add('active');
  const out = document.querySelector('#out');
  if (out) out.onclick = () => busy(out, async () => {
    try { await api('/logout', { method: 'POST' }); } finally { token.clear(); user = null; drawNav(); }
    flash = 'Kamu sudah keluar.';
    go('#/login');
  });
}

const cover = (m) => m.poster_url
  ? `<img class="cover" src="${esc(m.poster_url)}" alt="Cover ${esc(m.title)}">`
  : `<div class="cover">${esc(m.title)}</div>`;

const card = (m, mode) => `<article>
  <a href="#/media/${m.id}">${cover(m)}</a>
  <h3>${esc(m.title)}</h3>
  <p>${esc(m.type)}, ${esc(m.genre)}, ${esc(m.release_year)}</p>
  ${mode === 'studio'
    ? `<input type="file" accept="image/jpeg,image/png,image/webp" data-poster="${m.id}" aria-label="Ganti cover"> <button data-del="${m.id}">Hapus</button>`
    : mode === 'koleksi'
      ? `<button data-remove="${m.id}">Keluarkan</button>`
      : `<button data-save="${m.id}">Simpan ke koleksi</button>`}
</article>`;

const save = (b) => busy(b, async () => {
  // Tanpa login, request ini ditolak API (401)
  await api(`/users/${user?.id ?? 1}/collection`, { method: 'POST', body: { media_id: Number(b.dataset.save) } });
  show('Tersimpan ke koleksi.');
});

async function loadList(path, mode) {
  const list = document.querySelector('#list');
  list.textContent = 'Memuat…';
  try {
    const { data } = await api(path);
    list.innerHTML = data.map((m) => card(m, mode)).join('') || 'Belum ada konten.';
  } catch (e) { list.textContent = ''; fail(e); }
}

function authPage(register) {
  app.innerHTML = `<h1>${register ? 'Daftar' : 'Masuk'}</h1><p id="msg" class="msg"></p><form novalidate>
    ${register ? '<input name="name" placeholder="Nama">' : ''}
    <input name="email" type="email" placeholder="Email">
    <input name="password" type="password" placeholder="Password">
    ${register ? '<input name="password_confirmation" type="password" placeholder="Ulangi password">' : ''}
    <button>${register ? 'Daftar' : 'Masuk'}</button></form>`;
  app.querySelector('form').onsubmit = (ev) => {
    ev.preventDefault();
    busy(ev.submitter, async () => {
      const res = await api(register ? '/register' : '/login', { method: 'POST', body: Object.fromEntries(new FormData(ev.target)) });
      token.set(res.access_token); user = res.user;
      go('#/');
    });
  };
}

function homePage() {
  app.innerHTML = `<section id="banner" class="hero">
      <h1>Satu tempat untuk anime dan manga favoritmu</h1>
    </section>
    <div class="filters">
      <input id="q" type="search" placeholder="Cari judul" maxlength="100">
      <select id="type" aria-label="Jenis"><option value="">Semua</option><option value="anime">Anime</option><option value="manga">Manga</option></select>
    </div>
    <p id="msg" class="msg"></p><div id="list" class="grid"></div>`;
  const list = app.querySelector('#list');
  const banner = app.querySelector('#banner');
  const q = app.querySelector('#q');
  const type = app.querySelector('#type');
  let latest = 0;
  let timer;

  async function search() {
    const id = ++latest;
    list.textContent = 'Memuat…';
    show('');
    try {
      const { data } = await api(`/media?${new URLSearchParams({ per_page: 100, search: q.value, type: type.value })}`);
      if (id !== latest) return; // abaikan hasil pencarian yang sudah usang
      list.innerHTML = data.map((m) => card(m)).join('') || 'Tidak ada judul yang cocok.';
      return data;
    } catch (e) { list.textContent = ''; fail(e); }
  }

  q.oninput = () => { clearTimeout(timer); timer = setTimeout(search, 300); };
  type.onchange = search;
  list.onclick = (ev) => {
    const b = ev.target.closest('[data-save]');
    if (b) save(b);
  };

  // Banner unggulan: judul terbaru yang punya cover
  search().then((data) => {
    if (!data?.length) return;
    const top = [...data].sort((a, b) => Number(Boolean(b.poster_url)) - Number(Boolean(a.poster_url)) || b.id - a.id)[0];
    const meta = [
      top.type === 'anime' ? 'Anime' : 'Manga',
      top.genre ? esc(top.genre) : '',
      top.release_year ? `Rilis ${esc(top.release_year)}` : '',
    ].filter(Boolean).join(', ');

    banner.innerHTML = `<div>
        <h1>${esc(top.title)}</h1>
        <p>${meta}</p>
        <a class="cta" href="#/media/${top.id}">Lihat detail</a>
      </div>${cover(top)}`;
  });
}

async function detailPage(id) {
  app.innerHTML = '<p id="msg" class="msg"></p><div id="detail">Memuat…</div>';
  const box = app.querySelector('#detail');
  try {
    const { data: m } = await api(`/media/${id}`);
    box.innerHTML = `<section class="hero"><div>
        <h1>${esc(m.title)}</h1>
        <p>${esc(m.type)}, ${esc(m.genre)}, ${esc(m.release_year)}</p>
        <p>${m.type === 'Anime' ? `${esc(m.episodes)} episode` : `${esc(m.chapters)} chapter`}, disimpan ${esc(m.users_count ?? 0)} pengguna</p>
        <p>${m.creator ? `Diunggah oleh ${esc(m.creator.name)}` : ''}</p>
        <button data-save="${m.id}">Simpan ke koleksi</button>
      </div>${cover(m)}</section>`;
    box.querySelector('[data-save]').onclick = (ev) => save(ev.target);
  } catch (e) { box.textContent = ''; fail(e); }
}

async function collectionPage() {
  app.innerHTML = '<h1>Koleksiku</h1><p id="msg" class="msg"></p><div id="list" class="grid">Memuat…</div>';
  const list = app.querySelector('#list');
  list.onclick = (ev) => {
    const b = ev.target.closest('[data-remove]');
    if (b) busy(b, async () => {
      await api(`/users/${user.id}/collection/${b.dataset.remove}`, { method: 'DELETE' });
      await collectionPage();
    });
  };
  try {
    // API membagi koleksi per 10 item, jadi ambil semua halaman
    const items = [];
    let page = 1;
    let last = 1;
    do {
      const res = await api(`/users/${user.id}/collection?page=${page}`);
      items.push(...res.data);
      last = res.meta.last_page;
    } while (++page <= last);
    list.innerHTML = items.map((m) => card(m, 'koleksi')).join('') || 'Koleksimu masih kosong.';
  } catch (e) { list.textContent = ''; fail(e); }
}

function studioPage() {
  app.innerHTML = `<h1>Creator Studio</h1><p id="msg" class="msg"></p><form novalidate>
    <input name="title" placeholder="Judul">
    <select name="type"><option value="anime">Anime</option><option value="manga">Manga</option></select>
    <input name="genre" placeholder="Genre">
    <input name="release_year" type="number" placeholder="Tahun rilis">
    <input name="total" type="number" placeholder="Jumlah episode / chapter">
    <label>Cover (JPG/PNG/WEBP, maks 2 MB) <input name="poster" type="file" accept="image/jpeg,image/png,image/webp"></label>
    <button>Tambah konten</button></form><h2>Kontenku</h2><div id="list" class="grid"></div>`;
  const reload = () => loadList('/creator/media?per_page=100', 'studio');
  app.querySelector('form').onsubmit = (ev) => {
    ev.preventDefault();
    busy(ev.submitter, async () => {
      const fd = new FormData(ev.target);
      fd.set(fd.get('type') === 'anime' ? 'episodes' : 'chapters', fd.get('total'));
      fd.delete('total');
      if (!fd.get('poster').size) fd.delete('poster');
      await api('/creator/media', { method: 'POST', body: fd });
      go('#/'); // konten baru langsung terlihat di beranda
    });
  };
  const list = app.querySelector('#list');
  list.onchange = async (ev) => {
    const input = ev.target;
    if (!input.dataset.poster || !input.files[0]) return;
    const fd = new FormData();
    fd.append('poster', input.files[0]);
    input.disabled = true; show('Mengunggah…');
    try {
      await api(`/creator/media/${input.dataset.poster}/poster`, { method: 'POST', body: fd });
      show('Cover diperbarui.'); await reload();
    } catch (e) { input.disabled = false; fail(e); }
  };
  list.onclick = (ev) => {
    const b = ev.target.closest('[data-del]');
    if (b) busy(b, async () => { await api(`/creator/media/${b.dataset.del}`, { method: 'DELETE' }); await reload(); });
  };
  reload();
}

function render() {
  const route = location.hash || '#/';
  // Guard: Creator Studio hanya untuk creator yang login
  if (route === '#/studio' && user?.role !== 'creator') {
    flash = user ? 'Creator Studio hanya untuk creator.' : 'Masuk sebagai creator dulu.';
    return go(user ? '#/' : '#/login');
  }
  if (route === '#/koleksi' && !user) {
    flash = 'Masuk dulu untuk melihat koleksi.';
    return go('#/login');
  }
  drawNav();
  if (route.startsWith('#/media/')) detailPage(encodeURIComponent(route.split('/')[2]));
  else if (route === '#/koleksi') collectionPage();
  else if (route === '#/login') authPage(false);
  else if (route === '#/register') authPage(true);
  else if (route === '#/studio') studioPage();
  else homePage();
  if (flash) { show(flash); flash = ''; }
}

// Role selalu diambil dari server, bukan dari penyimpanan browser
(async () => {
  if (token.get()) {
    try { user = (await api('/me')).data; } catch (e) { if (e.status === 401) token.clear(); }
  }
  window.onhashchange = render;
  render();
})();
