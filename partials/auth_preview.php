<?php // Panel contoh tampilan untuk halaman masuk dan daftar. Isinya contoh, bukan data pengguna. ?>
<aside class="mn-auth-side" aria-hidden="true">
    <svg class="mn-preview-rings" viewBox="0 0 600 600" fill="none" focusable="false">
        <circle cx="300" cy="300" r="140" stroke="currentColor" stroke-dasharray="4 6" />
        <circle cx="300" cy="300" r="220" stroke="currentColor" />
        <circle cx="300" cy="300" r="290" stroke="currentColor" stroke-dasharray="2 8" />
        <line x1="60" y1="300" x2="540" y2="300" stroke="currentColor" stroke-opacity="0.5" />
        <line x1="300" y1="60" x2="300" y2="540" stroke="currentColor" stroke-opacity="0.5" />
    </svg>

    <div class="mn-preview-stage">
        <div class="mn-float-card is-top">
            <span class="mn-ic-box is-in"><i class="fa-solid fa-arrow-trend-up"></i></span>
            <div class="mn-float-meta">
                <span>Pemasukan bulan ini</span>
                <strong class="mn-fig is-in">+Rp 6.250.000</strong>
            </div>
        </div>

        <div class="mn-preview mn-rise mn-d2">
            <div class="mn-preview-head">
                <span class="mn-label"><span class="mn-dot is-ok"></span> Saldo terakhir</span>
                <span class="mn-tag is-admin">Contoh tampilan</span>
            </div>
            <p class="mn-fig mn-fig-xl">Rp 5.350.000</p>

            <svg viewBox="0 0 440 112" preserveAspectRatio="none" focusable="false">
                <defs>
                    <linearGradient id="mnPrevGrad" x1="0" y1="0" x2="0" y2="1">
                        <stop offset="0%" stop-color="var(--mn-accent)" stop-opacity="0.32" />
                        <stop offset="100%" stop-color="var(--mn-accent)" stop-opacity="0" />
                    </linearGradient>
                </defs>
                <line x1="0" y1="28" x2="440" y2="28" stroke="var(--mn-line)" stroke-dasharray="3 3" />
                <line x1="0" y1="60" x2="440" y2="60" stroke="var(--mn-line)" stroke-dasharray="3 3" />
                <line x1="0" y1="92" x2="440" y2="92" stroke="var(--mn-line)" stroke-dasharray="3 3" />
                <path d="M0 86 C40 82 60 66 100 68 S160 88 200 62 S270 32 320 40 S400 20 440 14 L440 112 L0 112 Z"
                    fill="url(#mnPrevGrad)" />
                <path class="mn-draw" d="M0 86 C40 82 60 66 100 68 S160 88 200 62 S270 32 320 40 S400 20 440 14"
                    fill="none" stroke="var(--mn-accent)" stroke-width="2.25" stroke-linecap="round" vector-effect="non-scaling-stroke" />
                <circle cx="200" cy="62" r="4" fill="var(--mn-card)" stroke="var(--mn-accent)" stroke-width="2" />
                <circle cx="320" cy="40" r="4" fill="var(--mn-card)" stroke="var(--mn-accent)" stroke-width="2" />
                <circle cx="436" cy="15" r="4.5" fill="var(--mn-accent)" />
            </svg>

            <div class="mn-prev-row mn-rise mn-d4">
                <span class="mn-prev-left"><span class="mn-row-ic is-in"><i class="fa-solid fa-arrow-up"></i></span>Gaji bulanan</span>
                <span class="mn-fig is-in">+Rp 5.000.000</span>
            </div>
            <div class="mn-prev-row mn-rise mn-d5">
                <span class="mn-prev-left"><span class="mn-row-ic is-out"><i class="fa-solid fa-arrow-down"></i></span>Beli BBM</span>
                <span class="mn-fig is-out">-Rp 150.000</span>
            </div>
            <div class="mn-prev-row mn-rise mn-d6">
                <span class="mn-prev-left"><span class="mn-row-ic is-in"><i class="fa-solid fa-arrow-up"></i></span>Bonus proyek</span>
                <span class="mn-fig is-in">+Rp 1.250.000</span>
            </div>
        </div>

        <div class="mn-float-card is-bottom">
            <span class="mn-ic-box is-accent"><i class="fa-solid fa-book-bookmark"></i></span>
            <div class="mn-float-meta">
                <span>Catatan terstruktur</span>
                <strong class="mn-fig">Masuk, keluar, & pinjam</strong>
            </div>
        </div>
    </div>
</aside>
