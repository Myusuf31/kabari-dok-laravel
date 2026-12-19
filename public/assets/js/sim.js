/* KABARI-DOK — simulator WhatsApp: dua layar HP (dokter & pasien) yang membaca/membalas lewat webhook */
(function () {
  'use strict';
  var BASE = document.body.getAttribute('data-base') || '';
  function esc(s) { return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]; }); }
  function linkify(t) { return esc(t).replace(/\*([^*\n]+)\*/g, '<b>$1</b>').replace(/\n/g, '<br>').replace(/(https?:\/\/[^\s<]+)/g, '<a href="$1" target="_blank" rel="noopener">$1</a>'); }
  function api(path, body) {
    var o = { cache: 'no-store' };
    if (body) { o.method = 'POST'; o.headers = { 'Content-Type': 'application/json' }; o.body = JSON.stringify(body); }
    return fetch(BASE + '/api/wa?r=' + path, o).then(function (r) { return r.json().then(function (j) { if (!r.ok) throw new Error(j.error || r.status); return j; }); });
  }
  var TICK = { TERKIRIM: '<i class="bi bi-check2"></i>', DITERIMA: '<i class="bi bi-check2-all"></i>', DIBACA: '<i class="bi bi-check2-all read"></i>' };

  function Phone(root) {
    var self = this, sel = root.querySelector('select'), box = root.querySelector('.kb-wa-msgs');
    var jenis = root.getAttribute('data-jenis'), phone = '', sig = '', contacts = null, extra = '';
    var buka = root.querySelector('.kb-sim-buka');
    function label(c) { return jenis === 'dokter' ? c.nama + ' — ' + c.poli : (c.nama || 'Nomor baru') + ' · ' + c.no_wa; }
    function daftar() {
      return api('contacts').then(function (d) {
        contacts = d;
        var list = jenis === 'dokter' ? d.dokter : d.pasien.slice();
        if (jenis === 'pasien' && extra && !list.some(function (c) { return c.no_wa === extra; })) list.unshift({ no_wa: extra, nama: 'Nomor ' + extra, belum: 0 });
        var cur = sel.value;
        sel.innerHTML = (jenis === 'pasien' && !list.length ? '<option value="">(belum ada pesan — daftar/ubah jadwal dulu)</option>' : '') +
          list.map(function (c) { return '<option value="' + esc(c.no_wa) + '">' + (c.belum ? '● ' : '') + esc(label(c)) + '</option>'; }).join('');
        if (cur && list.some(function (c) { return c.no_wa === cur; })) sel.value = cur; else if (list.length) sel.value = (list.filter(function (c) { return c.utama; })[0] || list[0]).no_wa;
        if (sel.value !== phone) { phone = sel.value; sig = ''; }
      });
    }
    function render(msgs) {
      var s = msgs.map(function (m) { return m.id + m.status + m.dijawab; }).join('|');
      if (s === sig) return; sig = s;
      var dekat = box.scrollHeight - box.scrollTop - box.clientHeight < 80, lastDay = '';
      box.innerHTML = msgs.length ? msgs.map(function (m) {
        var day = m.tanggal !== lastDay ? '<div class="kb-wa-day">' + esc(m.tanggal) + '</div>' : ''; lastDay = m.tanggal;
        if (m.arah === 'IN') return day + '<div class="kb-wa-m me"><div class="b">' + esc(m.teks) + '<span class="t">' + esc(m.jam) + ' ' + TICK.DIBACA + '</span></div></div>';
        var btns = (m.tombol || []).map(function (t) {
          return '<button type="button" class="kb-wa-btn" data-wa="' + esc(m.wa_id) + '" data-id="' + esc(t.id) + '"' + (m.dijawab ? ' disabled' : '') + '>' + esc(t.label) + '</button>';
        }).join('');
        return day + '<div class="kb-wa-m"><div class="b">' + linkify(m.teks) + '<span class="t">' + esc(m.jam) + '</span></div>' + (btns ? '<div class="kb-wa-btns">' + btns + '</div>' : '') + '</div>';
      }).join('') : '<div class="kb-wa-kosong">Belum ada pesan untuk nomor ini.</div>';
      if (dekat || !box.dataset.sudah) box.scrollTop = box.scrollHeight; box.dataset.sudah = 1;
    }
    function muat() {
      if (!phone) { box.innerHTML = '<div class="kb-wa-kosong">Belum ada pesan.</div>'; return Promise.resolve(); }
      return api('chat&phone=' + encodeURIComponent(phone)).then(function (d) {
        render(d.msgs);
        if (d.msgs.some(function (m) { return m.arah === 'OUT' && m.status !== 'DIBACA'; }) && !document.hidden && root.offsetParent) setTimeout(function () { api('read', { phone: phone }); }, 900);
      });
    }
    this.tick = function () { return daftar().then(muat).catch(function () { }); };
    sel.addEventListener('change', function () { phone = sel.value; sig = ''; box.dataset.sudah = ''; muat(); });
    if (buka) buka.addEventListener('submit', function (e) {
      e.preventDefault(); var v = buka.querySelector('input').value.replace(/\D/g, ''); if (v.length < 9) return;
      if (v[0] === '0') v = '62' + v.slice(1); extra = v; buka.querySelector('input').value = ''; daftar().then(function () { sel.value = v; phone = v; sig = ''; muat(); });
    });
    var ketik = root.querySelector('.kb-wa-ketik');
    if (ketik) ketik.addEventListener('submit', function (e) {
      e.preventDefault();
      var inp = ketik.querySelector('input'), teks = inp.value.trim(), b = ketik.querySelector('button');
      if (!teks || !phone) return;
      b.disabled = true;
      api('webhook', { type: 'text', fromNoWa: phone, text: teks })
        .then(function () { inp.value = ''; sig = ''; muat(); window.dispatchEvent(new Event('sim-update')); })
        .catch(function (er) { alert(er.message); })
        .then(function () { b.disabled = false; inp.focus(); });
    });
    box.addEventListener('click', function (e) {
      var b = e.target.closest('.kb-wa-btn'); if (!b || b.disabled) return;
      b.disabled = true;
      var id = b.getAttribute('data-id');
      api('webhook', { type: 'button_reply', fromNoWa: phone, replyToMessageId: b.getAttribute('data-wa'), buttonId: id })
        .then(function () {
          sig = ''; muat(); window.dispatchEvent(new Event('sim-update'));
          var inp = ketik && ketik.querySelector('input');
          if (id === 'DELAY_LAIN' && inp) { inp.placeholder = 'Tulis angka menit, contoh: 40'; inp.setAttribute('inputmode', 'numeric'); inp.focus(); }
          else if (inp) { inp.placeholder = 'Ketik pesan, mis. telat 40 menit'; inp.removeAttribute('inputmode'); }
        })
        .catch(function (er) { alert(er.message); b.disabled = false; });
    });
  }

  var phones = [new Phone(document.getElementById('phoneDokter')), new Phone(document.getElementById('phonePasien'))];
  function putar() { phones.forEach(function (p) { p.tick(); }); }
  putar(); setInterval(function () { if (!document.hidden) putar(); }, 2200);
  window.addEventListener('sim-update', function () { setTimeout(putar, 700); });
  document.querySelectorAll('[data-sim-tab]').forEach(function (b) {
    b.addEventListener('click', function () {
      var t = b.getAttribute('data-sim-tab');
      document.querySelectorAll('[data-sim-tab]').forEach(function (x) { x.classList.toggle('on', x === b); });
      document.querySelectorAll('[data-sim-col]').forEach(function (c) { c.classList.toggle('d-none', c.getAttribute('data-sim-col') !== t); c.classList.toggle('d-lg-block', true); });
    });
  });
})();
