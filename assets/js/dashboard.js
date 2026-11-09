/*
  MoneyNote Dashboard Charts (dashboard.php)
  Membaca data JSON dari elemen #mnChartData dan merender 3 grafik Chart.js.
  Otomatis memperbarui palet warna saat event mn:theme dipicu.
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
      keluar: v('--mn-out'),
      pinjam: v('--mn-loan'),
      grid: v('--mn-line'),
      tick: v('--mn-text-3'),
      tip: v('--mn-raised'),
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
          border: { display: false },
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

  function line(label, values, color, quiet) {
    return {
      label: label,
      data: values,
      borderColor: color,
      backgroundColor: color,
      borderWidth: quiet ? 1.5 : 2,
      borderDash: quiet ? [4, 4] : [],
      tension: 0.35,
      pointRadius: 0,
      pointHoverRadius: 4,
      pointHoverBorderWidth: 0
    };
  }

  function bars(label, values, color) {
    return {
      label: label,
      data: values,
      backgroundColor: color,
      borderRadius: 4,
      maxBarThickness: 14
    };
  }

  function build(animate) {
    var c = palette();
    charts.forEach(function (ch) { ch.destroy(); });
    charts = [
      new Chart(document.getElementById('keuanganChart'), {
        type: 'line',
        data: {
          labels: ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'],
          datasets: [
            line('Pemasukan', data.tahunan.masuk, c.masuk),
            line('Pengeluaran', data.tahunan.keluar, c.keluar),
            line('Pinjaman', data.tahunan.pinjam, c.pinjam, true)
          ]
        },
        options: options(c, animate)
      }),
      new Chart(document.getElementById('weeklyChart'), {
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
      new Chart(document.getElementById('dailyChart'), {
        type: 'line',
        data: {
          labels: data.harian.labels,
          datasets: [
            line('Pemasukan', data.harian.masuk, c.masuk),
            line('Pengeluaran', data.harian.keluar, c.keluar),
            line('Pinjaman', data.harian.pinjam, c.pinjam, true)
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
