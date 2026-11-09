<?php
// Head bersama semua halaman. Variabel opsional: $pageTitle, $extraHead.
$pageTitle = $pageTitle ?? 'MoneyNote';

if (!function_exists('mn_bulan_label')) {
    // Ubah "2026-06" menjadi "Juni 2026"
    function mn_bulan_label($periode)
    {
        $nama = ['01' => 'Januari', '02' => 'Februari', '03' => 'Maret', '04' => 'April', '05' => 'Mei', '06' => 'Juni', '07' => 'Juli', '08' => 'Agustus', '09' => 'September', '10' => 'Oktober', '11' => 'November', '12' => 'Desember'];
        $bulan = substr((string) $periode, 5, 2);
        return ($nama[$bulan] ?? '') . ' ' . substr((string) $periode, 0, 4);
    }
}
?>
<!DOCTYPE html>
<html lang="id" data-theme="dark">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($pageTitle) ?> - MoneyNote</title>
    <link rel="icon" href="new_logo_fix.png" type="image/png">

    <script>
        // Terapkan tema dan status sidebar sebelum render agar tidak berkedip
        (function () {
            try {
                var t = localStorage.getItem('mn-theme');
                if (!t) { t = window.matchMedia('(prefers-color-scheme: light)').matches ? 'light' : 'dark'; }
                document.documentElement.setAttribute('data-theme', t);
                if (localStorage.getItem('mn-side') === '1') { document.documentElement.classList.add('is-side-collapsed'); }
            } catch (e) { }
        })();
    </script>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Geist:wght@400;500;600&family=Geist+Mono:wght@400;500&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

    <link rel="stylesheet" href="/assets/bootstrap/bootstrap.min.css">
    <link rel="stylesheet" href="/assets/tailwind/tailwind.css">
    <link rel="stylesheet" href="assets/css/moneynote.css">
    <?= $extraHead ?? '' ?>
</head>
