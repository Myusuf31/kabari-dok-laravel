/* KABARI-DOK — widget live chat pasien (tanpa login; pemilik percakapan = token di browser) */
(function () {
  'use strict';
  var BASE = document.body.getAttribute('data-base') || '';
  var btn = document.getElementById('kbChatBtn'), box = document.getElementById('kbChat');
  if (!btn || !box) return;
  var body = document.getElementById('kbChatBody'), dot = document.getElementById('kbChatDot'), jam = box.getAttribute('data-jam') || '';
  var KEY = 'kb_chat_token', token = null, after = 0, timer = null, buka = false;
  try { token = localStorage.getItem(KEY); } catch (e) { }
  function simpan(t) { token = t; try { t ? localStorage.setItem(KEY, t) : localStorage.removeItem(KEY); } catch (e) { } }
  function esc(s) { return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]; }); }
  function api(r, qs, data) {
    var o = { cache: 'no-store' };
    if (data) { o.method = 'POST'; o.headers = { 'Content-Type': 'application/json' }; o.body = JSON.stringify(data); }
    return fetch(BASE + '/api/chat?r=' + r + (qs ? '&' + qs : ''), o).then(function (res) {
      return res.json().then(function (j) { if (!res.ok) { var e = new Error(j.error || res.status); e.status = res.status; throw e; } return j; });
    });
  }

  function formMulai() {
    after = 0; clearInterval(timer);
    body.innerHTML = '<form class="kb-chat-form" id="cfMulai" novalidate>' +
      '<p class="kb-sub mb-2">Ada pertanyaan atau keluhan? Tulis di sini, admisi akan membalas pada jam layanan (' + esc(jam) + ').</p>' +
      '<div class="kb-alert warn mb-2" style="font-size:12.5px"><i class="bi bi-exclamation-triangle-fill"></i><div>Jangan kirim diagnosis atau data medis pribadi. <b>Keadaan darurat: segera ke IGD.</b></div></div>' +
      '<input class="form-control mb-2" id="cfNama" placeholder="Nama Anda" maxlength="80" autocomplete="name" required>' +
      '<select class="form-control mb-2" id="cfKat"><option value="PERTANYAAN">Pertanyaan</option><option value="KELUHAN">Keluhan</option><option value="SARAN">Saran</option></select>' +
      '<input class="form-control mb-2" id="cfKontak" placeholder="No. WhatsApp (opsional, bila ingin dihubungi)" inputmode="tel" maxlength="20" autocomplete="tel">' +
      '<textarea class="form-control mb-2" id="cfPesan" rows="3" placeholder="Tulis pesan Anda…" maxlength="1000" required></textarea>' +
      '<div style="position:absolute;left:-9999px" aria-hidden="true"><input id="cfWeb" tabindex="-1" autocomplete="off"></div>' +
      '<div class="kb-alert err mb-2 d-none" id="cfErr" role="alert"></div>' +
      '<button class="kb-btn w-100" type="submit"><i class="bi bi-send"></i> Mulai chat</button></form>';
    document.getElementById('cfMulai').addEventListener('submit', function (e) {
      e.preventDefault();
      var er = document.getElementById('cfErr'), b = e.target.querySelector('button'); b.disabled = true; er.classList.add('d-none');
      api('mulai', '', { nama: document.getElementById('cfNama').value, kategori: document.getElementById('cfKat').value, kontak: document.getElementById('cfKontak').value, pesan: document.getElementById('cfPesan').value, website: document.getElementById('cfWeb').value })
        .then(function (j) { simpan(j.token); percakapan(); })
        .catch(function (x) { er.textContent = x.message; er.classList.remove('d-none'); b.disabled = false; });
    });
  }

  function percakapan() {
    after = 0;
    body.innerHTML = '<div class="kb-chat-msgs" id="cMsgs" aria-live="polite"></div><div class="kb-chat-closed d-none" id="cClosed">Percakapan ditutup. <a href="#" id="cBaru">Mulai percakapan baru</a></div>' +
      '<form class="kb-chat-send" id="cSend"><input id="cIsi" placeholder="Tulis pesan…" maxlength="1000" autocomplete="off" aria-label="Pesan"><button aria-label="Kirim"><i class="bi bi-send-fill"></i></button></form>';
    document.getElementById('cSend').addEventListener('submit', function (e) {
      e.preventDefault();
      var inp = document.getElementById('cIsi'), v = inp.value.trim(); if (!v) return;
      inp.value = '';
      api('kirim', '', { token: token, isi: v }).then(poll).catch(function (x) { inp.value = v; alert(x.message); });
    });
    document.getElementById('cBaru').addEventListener('click', function (e) { e.preventDefault(); simpan(null); formMulai(); });
    poll(); clearInterval(timer); timer = setInterval(poll, 3500);
  }

  function poll() {
    if (!token) return;
    api('poll', 'token=' + token + '&after=' + after).then(function (j) {
      if (!buka) { dot.classList.toggle('d-none', !j.baru); return; }
      var m = document.getElementById('cMsgs'); if (!m) return;
      var dekat = m.scrollHeight - m.scrollTop - m.clientHeight < 60;
      j.msgs.forEach(function (x) {
        after = Math.max(after, x.id);
        var d = document.createElement('div');
        d.className = 'cm ' + (x.dari === 'PASIEN' ? 'me' : x.dari === 'STAF' ? 'staf' : 'sis');
        d.innerHTML = (x.dari === 'STAF' ? '<small class="who">' + esc(x.oleh || 'Admisi') + '</small>' : '') + '<div class="b">' + esc(x.isi).replace(/\n/g, '<br>') + '</div><small class="t">' + esc(x.jam) + '</small>';
        m.appendChild(d);
      });
      if (j.msgs.length && dekat) m.scrollTop = m.scrollHeight;
      document.getElementById('cClosed').classList.toggle('d-none', j.status !== 'CLOSED');
      dot.classList.add('d-none');
    }).catch(function (x) { if (x.status === 404) { simpan(null); if (buka) formMulai(); } });
  }

  function toggle(v) {
    buka = v; box.classList.toggle('d-none', !v); btn.classList.toggle('d-none', v && window.innerWidth < 576);
    if (v) { dot.classList.add('d-none'); token ? percakapan() : formMulai(); }
    else { clearInterval(timer); if (token) timer = setInterval(poll, 20000); }
  }
  btn.addEventListener('click', function () { toggle(true); });
  document.getElementById('kbChatX').addEventListener('click', function () { toggle(false); });
  document.querySelectorAll('[data-buka-chat]').forEach(function (a) { a.addEventListener('click', function (e) { e.preventDefault(); toggle(true); }); });
  if (token) { poll(); timer = setInterval(poll, 20000); }
})();
