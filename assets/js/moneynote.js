/*
  MoneyNote UI: tema, sidebar, modal, toast, pencarian tabel, validasi nominal, angka count-up.
  Tidak bergantung pada Bootstrap JS, jadi halaman tetap berfungsi bila bundel itu gagal dimuat.
*/
(function () {
  'use strict';

  var doc = document;
  var root = doc.documentElement;
  var reduce = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  var mobile = window.matchMedia('(max-width: 992px)');
  var rupiah = new Intl.NumberFormat('id-ID');

  function $(sel, ctx) { return (ctx || doc).querySelector(sel); }
  function $$(sel, ctx) { return Array.prototype.slice.call((ctx || doc).querySelectorAll(sel)); }

  /* ---------- Tema ---------- */
  $$('[data-mn-theme]').forEach(function (btn) {
    btn.addEventListener('click', function () {
      var next = root.getAttribute('data-theme') === 'light' ? 'dark' : 'light';
      root.setAttribute('data-theme', next);
      try { localStorage.setItem('mn-theme', next); } catch (e) { /* abaikan */ }
      doc.dispatchEvent(new CustomEvent('mn:theme', { detail: next }));
    });
  });

  /* ---------- Sidebar ---------- */
  function closeSide() { root.classList.remove('is-side-open'); }

  $$('[data-mn-menu]').forEach(function (btn) {
    btn.addEventListener('click', function () {
      if (mobile.matches) {
        root.classList.toggle('is-side-open');
      } else {
        root.classList.toggle('is-side-collapsed');
        try { localStorage.setItem('mn-side', root.classList.contains('is-side-collapsed') ? '1' : '0'); } catch (e) { /* abaikan */ }
      }
    });
  });
  $$('[data-mn-overlay]').forEach(function (el) { el.addEventListener('click', closeSide); });
  $$('.mn-nav-link').forEach(function (el) { el.addEventListener('click', closeSide); });

  /* ---------- Modal ---------- */
  var lastFocus = null;

  function openModal(modal) {
    lastFocus = doc.activeElement;
    modal.classList.add('is-open');
    modal.setAttribute('aria-hidden', 'false');
    root.classList.add('is-modal');
    var first = $('input:not([type="hidden"]), select, textarea, a.mn-btn', modal);
    if (first) { setTimeout(function () { first.focus(); }, 40); }
  }

  function closeModal(modal) {
    modal.classList.remove('is-open');
    modal.setAttribute('aria-hidden', 'true');
    root.classList.remove('is-modal');
    if (lastFocus && lastFocus.focus) { lastFocus.focus(); }
  }

  function fillForm(modal, values) {
    var form = $('form', modal);
    if (!form) { return; }
    Object.keys(values).forEach(function (name) {
      var field = form.elements[name];
      if (field) { field.value = values[name]; }
    });
  }

  $$('[data-mn-open]').forEach(function (btn) {
    btn.addEventListener('click', function () {
      var modal = $(btn.getAttribute('data-mn-open'));
      if (!modal) { return; }
      var raw = btn.getAttribute('data-values');
      if (raw) {
        try { fillForm(modal, JSON.parse(raw)); } catch (e) { /* abaikan */ }
      }
      openModal(modal);
    });
  });

  $$('[data-mn-close]').forEach(function (btn) {
    btn.addEventListener('click', function () { closeModal(btn.closest('.mn-modal')); });
  });

  $$('.mn-modal').forEach(function (modal) {
    modal.addEventListener('mousedown', function (e) { if (e.target === modal) { closeModal(modal); } });
  });

  doc.addEventListener('keydown', function (e) {
    var open = $('.mn-modal.is-open');
    if (e.key === 'Escape') {
      if (open) { closeModal(open); } else { closeSide(); }
      return;
    }
    if (e.key === 'Tab' && open) {
      var items = $$('a[href], button:not([disabled]), input:not([type="hidden"]):not([disabled]), select, textarea', open)
        .filter(function (el) { return el.offsetParent !== null; });
      if (!items.length) { return; }
      var first = items[0];
      var last = items[items.length - 1];
      if (e.shiftKey && doc.activeElement === first) { e.preventDefault(); last.focus(); }
      else if (!e.shiftKey && doc.activeElement === last) { e.preventDefault(); first.focus(); }
    }
  });

  /* ---------- Toast ---------- */
  $$('[data-mn-toast]').forEach(function (toast) {
    var long = toast.querySelector('.is-err') ? 5000 : 3500;
    setTimeout(function () {
      toast.classList.add('is-leaving');
      setTimeout(function () { toast.remove(); }, 260);
    }, long);
  });
  if (window.history.replaceState && /[?&]status=/.test(window.location.search)) {
    var cleaned = new URL(window.location.href);
    cleaned.searchParams.delete('status');
    window.history.replaceState({}, doc.title, cleaned.pathname + (cleaned.search || ''));
  }

  /* ---------- Pencarian tabel dengan total yang ikut dihitung ulang ---------- */
  $$('[data-mn-search]').forEach(function (input) {
    var table = $(input.getAttribute('data-mn-search'));
    if (!table || !table.tBodies[0]) { return; }
    var rows = $$('tr[data-row]', table.tBodies[0]);
    var totals = $$('[data-total]', table);
    var none = $('tr[data-empty-search]', table.tBodies[0]);
    var clear = $('[data-mn-clear]', input.parentNode);

    function run() {
      var q = input.value.toLowerCase().trim();
      var visible = 0;
      var sums = {};
      rows.forEach(function (row) {
        var hit = !q || row.textContent.toLowerCase().indexOf(q) > -1;
        row.hidden = !hit;
        if (!hit) { return; }
        visible++;
        totals.forEach(function (cell) {
          var key = cell.getAttribute('data-total');
          sums[key] = (sums[key] || 0) + (parseFloat(row.getAttribute('data-' + key)) || 0);
        });
      });
      totals.forEach(function (cell) {
        cell.textContent = 'Rp ' + rupiah.format(sums[cell.getAttribute('data-total')] || 0);
      });
      if (none) { none.hidden = !(rows.length && !visible); }
      if (clear) { clear.hidden = !input.value; }
    }

    input.addEventListener('input', run);
    if (clear) {
      clear.hidden = !input.value;
      clear.addEventListener('click', function () {
        input.value = '';
        run();
        if (/[?&]keyword=/.test(window.location.search)) {
          var url = new URL(window.location.href);
          url.searchParams.delete('keyword');
          window.location.href = url.toString();
        }
        input.focus();
      });
    }
  });

  /* ---------- Validasi nominal dan status kirim ---------- */
  function showError(input, text) {
    var holder = input.closest('.mn-field') || input.parentNode;
    var note = $('.mn-error', holder);
    if (!note) {
      note = doc.createElement('p');
      note.className = 'mn-error';
      note.setAttribute('role', 'alert');
      holder.appendChild(note);
    }
    note.textContent = text;
  }

  function clearErrors(form) { $$('.mn-error', form).forEach(function (n) { n.remove(); }); }

  $$('input[name="jumlah"]').forEach(function (input) {
    input.addEventListener('keydown', function (e) {
      if (['-', '+', 'e', 'E'].indexOf(e.key) > -1) { e.preventDefault(); }
    });
  });

  $$('form').forEach(function (form) {
    form.addEventListener('submit', function (e) {
      clearErrors(form);
      var amount = form.querySelector('input[name="jumlah"]');
      if (amount) {
        var value = parseFloat(amount.value);
        if (isNaN(value) || value < 1 || amount.value.indexOf('-') > -1) {
          e.preventDefault();
          showError(amount, 'Nominal harus 1 atau lebih dan tidak boleh negatif');
          amount.focus();
          return;
        }
      }
      if ((form.getAttribute('method') || 'get').toLowerCase() !== 'post') { return; }
      if (form.getAttribute('data-busy')) { e.preventDefault(); return; }
      form.setAttribute('data-busy', '1');
      var submit = form.querySelector('[type="submit"]');
      if (submit) { submit.classList.add('is-loading'); submit.setAttribute('aria-busy', 'true'); }
    });
  });

  window.addEventListener('pageshow', function (e) {
    if (!e.persisted) { return; }
    $$('form[data-busy]').forEach(function (form) {
      form.removeAttribute('data-busy');
      $$('.is-loading', form).forEach(function (b) { b.classList.remove('is-loading'); b.removeAttribute('aria-busy'); });
    });
  });

  /* ---------- Tampilkan atau sembunyikan password ---------- */
  $$('[data-mn-eye]').forEach(function (btn) {
    btn.addEventListener('click', function () {
      var input = $(btn.getAttribute('data-mn-eye'));
      if (!input) { return; }
      var show = input.type === 'password';
      input.type = show ? 'text' : 'password';
      btn.setAttribute('aria-pressed', show ? 'true' : 'false');
      btn.setAttribute('aria-label', show ? 'Sembunyikan password' : 'Tampilkan password');
      var icon = $('i', btn);
      if (icon) {
        icon.classList.toggle('fa-eye', !show);
        icon.classList.toggle('fa-eye-slash', show);
      }
    });
  });

  /* ---------- Angka count-up ---------- */
  $$('[data-mn-count]').forEach(function (el) {
    var target = parseFloat(el.getAttribute('data-mn-count')) || 0;
    if (reduce || !target) { return; }
    var started = null;
    var duration = 900;
    el.textContent = 'Rp 0';
    function step(now) {
      if (started === null) { started = now; }
      var p = Math.min((now - started) / duration, 1);
      var eased = 1 - Math.pow(1 - p, 4);
      el.textContent = 'Rp ' + rupiah.format(Math.round(target * eased));
      if (p < 1) { window.requestAnimationFrame(step); }
    }
    window.requestAnimationFrame(step);
  });

  /* ---------- Konfirmasi hapus pengguna (users.php) ---------- */
  $$('[data-mn-open="#modalHapus"]').forEach(function (btn) {
    btn.addEventListener('click', function () {
      var nama = $('#hapusNama');
      var link = $('#hapusLink');
      if (nama) { nama.textContent = btn.getAttribute('data-delete-name') || ''; }
      if (link) { link.href = 'hapus_user.php?id=' + encodeURIComponent(btn.getAttribute('data-delete-id') || ''); }
    });
  });

  /* ---------- Sinkronisasi rentang tanggal modal ekspor (riwayat.php) ---------- */
  var btnExport = $('#btnExport');
  if (btnExport) {
    btnExport.addEventListener('click', function () {
      var mulai = $('#tanggal_mulai');
      var akhir = $('#tanggal_akhir');
      var label = $('#exportPeriod');
      var excel = $('#btnExportExcel');
      var pdf = $('#btnExportPdf');
      if (!mulai || !akhir) { return; }
      function tampil(v) {
        var p = v.split('-');
        return p.length === 3 ? p[2] + '-' + p[1] + '-' + p[0] : v;
      }
      var q = '?tanggal_mulai=' + encodeURIComponent(mulai.value) + '&tanggal_akhir=' + encodeURIComponent(akhir.value);
      if (excel) { excel.href = 'export_excel.php' + q; }
      if (pdf) { pdf.href = 'export_pdf.php' + q; }
      if (label) { label.textContent = tampil(mulai.value) + ' s.d ' + tampil(akhir.value); }
    });
  }

  /* ---------- Cetak laporan PDF (export_pdf.php) ---------- */
  $$('[data-mn-print]').forEach(function (btn) {
    btn.addEventListener('click', function () { window.print(); });
  });
  if (doc.body && doc.body.hasAttribute('data-mn-autoprint')) {
    window.addEventListener('load', function () {
      setTimeout(function () { window.print(); }, 300);
    });
  }
})();
