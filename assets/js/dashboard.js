/*
  MoneyNote Dashboard Charts (dashboard.php)
  Membaca data JSON dari elemen #mnChartData dan merender 3 grafik Chart.js.
  Otomatis memperbarui palet warna dan gradien area saat event mn:theme dipicu.
*/
(function () {
  'use strict';

  var wraps = document.querySelectorAll('[data-mn-chart]');
  var rawEl = document.getElementById('mnChartData');
  if (!wraps.length || !rawEl) { return; }

  if (typeof Chart === 'undefined') {
    wraps.forEach(function (w) {
      w.classList.remove('is-loading');
      w.classList.add('is-error');
    });
    return;
  }

  var data;
  try {
    data = JSON.parse(rawEl.textContent || '{}');
  } catch (e) {
    wraps.forEach(function (w) {
      w.classList.remove('is-loading');
      w.classList.add('is-error');
    });
    return;
  }

  var charts = [];
  var mono = "'Geist Mono', ui-monospace, monospace";
  var rupiah = new Intl.NumberFormat('id-ID');
  var ringkas = new Intl.NumberFormat('id-ID', { notation: 'compact' });

  function palette() {
    var s = getComputedStyle(document.documentElement);
    function v(name) { return s.getPropertyValue(name).trim(); }
    return {
      masuk: v('--mn-in'),
      masukSoft: v('--mn-in-soft'),
      keluar: v('--mn-out'),
      keluarSoft: v('--mn-out-soft'),
      pinjam: v('--mn-loan'),
      pinjamSoft: v('--mn-loan-soft'),
      grid: v('--mn-line'),
      tick: v('--mn-text-3'),
      tip: v('--mn-raised'),
      card: v('--mn-card'),
      text: v('--mn-text')
    };
  }

  function options(c, animate) {
    return {
      responsive: true,
      maintainAspectRatio: false,
      animation: animate ? { duration: 900, easing: 'easeOutQuart' } : false,
      interaction: { mode: 'index', intersect: false },
      plugins: {
        legend: { display: false },
        tooltip: {
          backgroundColor: c.tip,
          titleColor: c.text,
          bodyColor: c.text,
          borderColor: c.grid,
          borderWidth: 1,
          padding: 12,
          cornerRadius: 8,
          boxPadding: 4,
          callbacks: {
            label: function (ctx) {
              return ctx.dataset.label + ': Rp ' + rupiah.format(ctx.parsed.y);
            }
          }
        }
      },
      scales: {
        x: {
          grid: { display: false },
          border: { color: c.grid },
          ticks: { color: c.tick, font: { family: mono, size: 11 }, maxRotation: 0, autoSkip: true }
        },
        y: {
          grid: { color: c.grid },
          border: { display: false, dash: [4, 4] },
          beginAtZero: true,
          ticks: {
            color: c.tick,
            font: { family: mono, size: 11 },
            callback: function (v) { return ringkas.format(v); }
          }
        }
      }
    };
  }

  function areaFill(canvas, softColor) {
    var ctx = canvas.getContext('2d');
    var g = ctx.createLinearGradient(0, 0, 0, canvas.parentNode.clientHeight || 280);
    g.addColorStop(0, softColor);
    g.addColorStop(1, 'rgba(0, 0, 0, 0)');
    return g;
  }

  function line(canvas, label, values, color, softColor, cardColor, quiet) {
    return {
      label: label,
      data: values,
      borderColor: color,
      backgroundColor: quiet ? 'transparent' : areaFill(canvas, softColor),
      fill: !quiet,
      borderWidth: quiet ? 1.75 : 2.25,
      borderDash: quiet ? [4, 4] : [],
      tension: 0.36,
      pointRadius: quiet ? 0 : 2.5,
      pointBackgroundColor: cardColor,
      pointBorderColor: color,
      pointBorderWidth: 1.75,
      pointHoverRadius: 5,
      pointHoverBackgroundColor: color,
      pointHoverBorderWidth: 0
    };
  }

  function bars(label, values, color) {
    return {
      label: label,
      data: values,
      backgroundColor: color,
      borderRadius: 5,
      maxBarThickness: 14
    };
  }

  function build(animate) {
    var c = palette();
    var elYear = document.getElementById('keuanganChart');
    var elWeek = document.getElementById('weeklyChart');
    var elDay = document.getElementById('dailyChart');
    charts.forEach(function (ch) { ch.destroy(); });
    charts = [
      new Chart(elYear, {
        type: 'line',
        data: {
          labels: ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'],
          datasets: [
            line(elYear, 'Pemasukan', data.tahunan.masuk, c.masuk, c.masukSoft, c.card),
            line(elYear, 'Pengeluaran', data.tahunan.keluar, c.keluar, c.keluarSoft, c.card),
            line(elYear, 'Pinjaman', data.tahunan.pinjam, c.pinjam, c.pinjamSoft, c.card, true)
          ]
        },
        options: options(c, animate)
      }),
      new Chart(elWeek, {
        type: 'bar',
        data: {
          labels: ['Mgg 1', 'Mgg 2', 'Mgg 3', 'Mgg 4', 'Mgg 5'],
          datasets: [
            bars('Pemasukan', data.mingguan.masuk, c.masuk),
            bars('Pengeluaran', data.mingguan.keluar, c.keluar),
            bars('Pinjaman', data.mingguan.pinjam, c.pinjam)
          ]
        },
        options: options(c, animate)
      }),
      new Chart(elDay, {
        type: 'line',
        data: {
          labels: data.harian.labels,
          datasets: [
            line(elDay, 'Pemasukan', data.harian.masuk, c.masuk, c.masukSoft, c.card),
            line(elDay, 'Pengeluaran', data.harian.keluar, c.keluar, c.keluarSoft, c.card),
            line(elDay, 'Pinjaman', data.harian.pinjam, c.pinjam, c.pinjamSoft, c.card, true)
          ]
        },
        options: options(c, animate)
      })
    ];
    wraps.forEach(function (w) { w.classList.remove('is-loading'); });
  }

  build(true);
  document.addEventListener('mn:theme', function () { build(false); });
})();
