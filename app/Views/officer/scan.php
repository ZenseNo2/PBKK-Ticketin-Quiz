<?= $this->extend('layouts/admin') ?><?= $this->section('content') ?>
<header class="large-title"><div><h1>Pindai tiket</h1><p>Arahkan kamera ke QR pada e-ticket.</p></div></header>
<?php if (! $current): ?><div class="card-ios empty"><i class="bi bi-calendar-x"></i><h3>Belum ada acara</h3><span>Tidak ada acara terbit yang ditugaskan kepada Anda.</span></div><?php else: ?>
<div class="scan-grid">
  <div class="stack">
    <form class="group"><div class="field"><label for="event">Acara</label><select id="event" name="event" data-autosubmit><?php foreach ($events as $e): ?><option value="<?= $e['id'] ?>" <?= $e['id'] === $current['id'] ? 'selected' : '' ?>><?= esc($e['event_name']) ?> (<?= tgl($e['event_date'], 'day') ?>)</option><?php endforeach ?></select></div></form>
    <div class="viewfinder" id="vf"><video id="cam" playsinline muted hidden></video><div class="frame"></div><div class="idle" id="idle"><i class="bi bi-camera-video big"></i><span id="camMsg">Kamera belum aktif</span><button class="btn-ios" id="start"><i class="bi bi-camera-fill"></i>Aktifkan kamera</button></div></div>
    <div id="result" aria-live="assertive"></div>
    <form id="manual" class="group" data-ajax><div class="field"><label for="code">Kode tiket</label><input id="code" name="code" autocomplete="off" autocapitalize="characters" placeholder="ETK-XXXX-XXXXXX" required><button class="btn-ios btn-sm" type="submit">Periksa</button></div></form>
    <p class="group-note" style="padding-top:0">Pakai kode di bawah QR bila kamera bermasalah.</p>
  </div>
  <div class="stack">
    <div class="card-ios flex" style="gap:18px"><div class="ring" id="ring" style="--p:<?= $att['total'] ? round($att['used'] / $att['total'] * 100) : 0 ?>"><b id="pct"><?= $att['total'] ? round($att['used'] / $att['total'] * 100) : 0 ?>%</b></div><div><div class="muted">Sudah hadir</div><div style="font-size:1.6rem;font-weight:750"><span id="used"><?= $att['used'] ?></span> <span class="muted" style="font-size:1rem;font-weight:500">dari <span id="tot"><?= $att['total'] ?></span></span></div><div class="muted small"><?= esc($current['venue']) ?></div></div></div>
    <div><p class="group-title">Pemindaian terakhir</p><div class="group" id="recent"><?php foreach ($recent as $r): ?><div class="li"><span class="ico ico-<?= $r['status'] === 'Accepted' ? 'green' : 'red' ?>"><i class="bi bi-<?= $r['status'] === 'Accepted' ? 'check-lg' : 'x-lg' ?>"></i></span><span class="grow"><span class="t d-block clip"><?= esc($r['attendee_name']) ?></span><span class="s clip d-block"><?= esc($r['status'] === 'Accepted' ? $r['ticket_name'] : $r['note']) ?></span></span><span class="val small num"><?= date('H.i', strtotime($r['checkin_time'])) ?></span></div><?php endforeach ?></div></div>
  </div>
</div>
<?php endif ?>
<?= $this->endSection() ?>
<?= $this->section('scripts') ?><?php if ($current): ?><script src="<?= asset('vendor/jsQR.js') ?>"></script><script>
(() => {
  const $ = id => document.getElementById(id), vf = $('vf'), cam = $('cam'), url = <?= json_encode(site_url('officer/scan')) ?>, eid = <?= (int) $current['id'] ?>;
  let busy = false, last = '', lastAt = 0;
  const el = (tag, cls, txt) => { const x = document.createElement(tag); if (cls) x.className = cls; if (txt != null) x.textContent = txt; return x; };
  async function check(code) {
    if (busy) return; busy = true;
    try {
      const r = await postForm(url, { event_id: eid, code }), d = await r.json();
      const ok = !!d.ok, box = el('div', 'result ' + (ok ? 'ok' : 'no')), h = el('div', 'h'); h.append(el('i', 'bi bi-' + (ok ? 'check-circle-fill' : 'x-circle-fill')), document.createTextNode(ok ? 'Tiket valid' : 'Ditolak')); box.append(h);
      if (d.ticket) { box.append(el('div', 'nm', d.ticket.name), el('div', '', d.ticket.type + ' · ' + d.ticket.code)); } box.append(el('div', '', d.message || 'Terjadi kesalahan.')); $('result').replaceChildren(box);
      if (navigator.vibrate) navigator.vibrate(ok ? 80 : [60, 60, 60]);
      if (d.attendance) { const p = d.attendance.total ? Math.round(d.attendance.used / d.attendance.total * 100) : 0; $('used').textContent = d.attendance.used; $('tot').textContent = d.attendance.total; $('pct').textContent = p + '%'; $('ring').style.setProperty('--p', p); }
      const li = el('div', 'li'), ic = el('span', 'ico ico-' + (ok ? 'green' : 'red')), g = el('span', 'grow'); ic.append(el('i', 'bi bi-' + (ok ? 'check-lg' : 'x-lg'))); g.append(el('span', 't d-block clip', d.ticket ? d.ticket.name : 'Tidak dikenal'), el('span', 's clip d-block', ok ? d.ticket.type : d.message)); li.append(ic, g, el('span', 'val small num', new Date().toTimeString().slice(0, 5).replace(':', '.'))); $('recent').prepend(li);
    } catch { toast('Koneksi bermasalah, coba lagi', 'err'); }
    setTimeout(() => { busy = false; }, 1200);
  }
  $('manual').onsubmit = e => { e.preventDefault(); check($('code').value); $('code').value = ''; };
  $('start').onclick = async () => {
    try {
      cam.srcObject = await navigator.mediaDevices.getUserMedia({ video: { facingMode: 'environment' } }); await cam.play();
      cam.hidden = false; $('idle').hidden = true; $('idle').style.display = 'none'; vf.classList.add('on');
      const c = document.createElement('canvas'), x = c.getContext('2d', { willReadFrequently: true });
      (function loop() {
        if (cam.readyState === 4 && !busy) { c.width = cam.videoWidth; c.height = cam.videoHeight; x.drawImage(cam, 0, 0); const q = jsQR(x.getImageData(0, 0, c.width, c.height).data, c.width, c.height);
          if (q && q.data && (q.data !== last || Date.now() - lastAt > 5000)) { last = q.data; check(q.data); } if (q && q.data) lastAt = Date.now(); }
        setTimeout(() => requestAnimationFrame(loop), 120);
      })();
    } catch { $('camMsg').textContent = 'Kamera tidak bisa dibuka. Izinkan akses kamera, atau ketik kode tiket di bawah.'; }
  };
})();
</script><?php endif ?><?= $this->endSection() ?>
