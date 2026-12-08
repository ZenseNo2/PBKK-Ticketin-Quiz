/* TIKETIN – perilaku antarmuka bersama */
(() => {
  const $ = (s, r = document) => r.querySelector(s);
  const $$ = (s, r = document) => [...r.querySelectorAll(s)];

  // ---------- Tema: terang / gelap / otomatis ----------
  const mq = matchMedia('(prefers-color-scheme: dark)');
  const getTheme = () => { try { return localStorage.getItem('theme') || 'auto'; } catch { return 'auto'; } };
  const apply = () => {
    const t = getTheme();
    document.documentElement.dataset.bsTheme = t === 'auto' ? (mq.matches ? 'dark' : 'light') : t;
    $$('[data-theme-set]').forEach(b => {
      const on = b.dataset.themeSet === t;
      b.classList.toggle('on', on); b.classList.toggle('active', on && !b.classList.contains('dropdown-item')); b.setAttribute('aria-pressed', on);
    });
    const icon = { light: 'sun-fill', dark: 'moon-fill', auto: 'circle-half' }[t];
    $$('[data-theme-icon]').forEach(i => { i.className = 'bi bi-' + icon; });
    document.dispatchEvent(new Event('themechange'));
  };
  mq.addEventListener('change', apply);
  document.addEventListener('click', e => {
    const b = e.target.closest('[data-theme-set]');
    if (b) { try { localStorage.setItem('theme', b.dataset.themeSet); } catch {} apply(); }
  });
  apply();

  // ---------- Judul besar yang mengecil ke bilah ----------
  const bar = $('.navbar-ios'), big = $('.large-title h1');
  addEventListener('scroll', () => bar?.classList.toggle('scrolled', scrollY > 6), { passive: true });
  if (bar && big) new IntersectionObserver(([e]) => bar.classList.toggle('show-title', !e.isIntersecting), { rootMargin: '-56px 0px 0px' }).observe(big);

  // ---------- Alert konfirmasi: <form data-confirm="Judul|Pesan|Tombol|danger"> ----------
  document.addEventListener('submit', e => {
    const f = e.target;
    if (f.dataset.confirm && !f.dataset.ok) {
      e.preventDefault();
      const [title, msg, act = 'Lanjut', kind] = f.dataset.confirm.split('|');
      const d = document.createElement('dialog');
      d.className = 'alert-ios';
      d.innerHTML = '<div class="tx"><b></b><p></p></div><div class="ac"><button value="no">Batal</button><button value="yes"></button></div>';
      $('b', d).textContent = title; $('p', d).textContent = msg;
      const yes = $('[value=yes]', d); yes.textContent = act; if (kind === 'danger') yes.className = 'del';
      $('[value=no]', d).onclick = () => d.close();
      yes.onclick = () => { f.dataset.ok = 1; d.close(); f.requestSubmit(); };
      d.onclose = () => d.remove();
      document.body.append(d); d.showModal();
      return;
    }
    // Cegah kirim ganda.
    const btn = $('button[type=submit], button:not([type])', f);
    if (btn && f.method === 'post' && !f.hasAttribute('data-ajax')) setTimeout(() => { btn.disabled = true; }, 0);
  });
  addEventListener('pageshow', () => $$('form button:disabled:not([data-keep])').forEach(b => { b.disabled = false; }));

  // ---------- Toast ----------
  window.toast = (msg, type = 'ok') => {
    const t = document.createElement('div');
    t.className = 'toast-ios ' + type; t.setAttribute('role', 'status');
    t.innerHTML = `<i class="bi bi-${type === 'ok' ? 'check-circle-fill' : 'exclamation-circle-fill'}"></i><span></span>`;
    t.lastChild.textContent = msg; $('.toasts').append(t); setTimeout(() => t.remove(), 4200);
  };
  $$('[data-flash]').forEach(f => toast(f.dataset.msg, f.dataset.flash));

  // ---------- Hitung mundur ----------
  $$('[data-countdown]').forEach(el => {
    const end = Date.now() + Number(el.dataset.countdown) * 1000;
    const tick = () => {
      const s = Math.max(0, Math.round((end - Date.now()) / 1000));
      const h = Math.floor(s / 3600), m = Math.floor(s % 3600 / 60), x = s % 60;
      el.textContent = (h ? h + ':' : '') + String(m).padStart(2, '0') + ':' + String(x).padStart(2, '0');
      if (s <= 0) { clearInterval(i); if (!el.dataset.done) { el.dataset.done = 1; setTimeout(() => location.reload(), 1500); } }
    };
    const i = setInterval(tick, 1000); tick();
  });

  // ---------- Salin, tampilkan sandi, kirim otomatis ----------
  document.addEventListener('click', async e => {
    const c = e.target.closest('[data-copy]');
    if (c) { try { await navigator.clipboard.writeText(c.dataset.copy); toast('Disalin'); } catch { toast('Tidak bisa menyalin', 'err'); } }
    const eye = e.target.closest('.eye');
    if (eye) { const i = $('input', eye.parentElement); i.type = i.type === 'password' ? 'text' : 'password'; $('i', eye).className = 'bi bi-eye' + (i.type === 'text' ? '-slash' : ''); }
  });
  $$('[data-autosubmit]').forEach(x => x.addEventListener('change', () => x.form.submit()));

  // ---------- Tabel ----------
  if (window.DataTable) $$('table[data-dt]').forEach(t => new DataTable(t, {
    order: [], pageLength: 10, columnDefs: [{ targets: 'nosort', orderable: false }],
    language: { search: '', searchPlaceholder: 'Cari', lengthMenu: '_MENU_ baris', info: '_START_–_END_ dari _TOTAL_', infoEmpty: 'Tidak ada data', infoFiltered: '(disaring dari _MAX_)', zeroRecords: 'Tidak ada yang cocok', emptyTable: 'Belum ada data', paginate: { previous: '‹', next: '›', first: '«', last: '»' } },
  }));

  window.csrf = () => ({ name: $('meta[name=csrf-name]').content, hash: $('meta[name=csrf-hash]').content });
  window.postForm = (url, data) => {
    const b = new URLSearchParams(data), c = csrf(); b.set(c.name, c.hash);
    return fetch(url, { method: 'POST', body: b, headers: { 'X-Requested-With': 'XMLHttpRequest' } });
  };
})();
