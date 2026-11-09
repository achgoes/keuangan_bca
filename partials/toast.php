<?php
// Toast status. Variabel: $toastMsg (teks), $toastType ('ok' atau 'err').
if (!empty($toastMsg)): ?>
    <div class="mn-toast" data-mn-toast role="status" aria-live="polite">
        <span class="mn-dot is-<?= ($toastType ?? 'ok') === 'err' ? 'err' : 'ok' ?> <?= ($toastType ?? 'ok') === 'err' ? 'is-err' : '' ?>"></span>
        <span><?= htmlspecialchars($toastMsg) ?></span>
    </div>
<?php endif; ?>
