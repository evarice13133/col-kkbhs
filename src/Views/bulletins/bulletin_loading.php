<script>
    document.documentElement.classList.add('bulletin-loading');
</script>
<div class="bulletin-loading-overlay" id="bulletin-loading-overlay" role="status" aria-live="polite" aria-busy="true">
    <div class="bulletin-loading-card">
        <div class="bulletin-loading-spinner" aria-hidden="true"></div>
        <h1 class="bulletin-loading-title"><?= htmlspecialchars(__('bulletin_loading_title'), ENT_QUOTES, 'UTF-8') ?></h1>
        <p class="bulletin-loading-message" id="bulletin-loading-message">
            <?= htmlspecialchars(__('bulletin_loading_layout'), ENT_QUOTES, 'UTF-8') ?>
        </p>
        <div class="bulletin-loading-track" aria-hidden="true"></div>
    </div>
</div>
<script>
    (function () {
        const overlay = document.getElementById('bulletin-loading-overlay');
        const message = document.getElementById('bulletin-loading-message');
        const messages = [
            <?= json_encode(__('bulletin_loading_layout'), JSON_UNESCAPED_UNICODE) ?>,
            <?= json_encode(__('bulletin_loading_visuals'), JSON_UNESCAPED_UNICODE) ?>,
            <?= json_encode(__('bulletin_loading_finish'), JSON_UNESCAPED_UNICODE) ?>
        ];
        const startedAt = performance.now();
        let messageIndex = 0;
        let finished = false;

        const messageTimer = window.setInterval(function () {
            messageIndex = (messageIndex + 1) % messages.length;
            message.textContent = messages[messageIndex];
        }, 1400);

        function finishLoading() {
            if (finished) return;
            finished = true;
            window.clearTimeout(fallbackTimer);
            window.clearInterval(messageTimer);

            const minimumDuration = 700;
            const remainingDuration = Math.max(0, minimumDuration - (performance.now() - startedAt));
            window.setTimeout(function () {
                overlay.setAttribute('aria-busy', 'false');
                overlay.classList.add('is-closing');
                window.setTimeout(function () {
                    document.documentElement.classList.remove('bulletin-loading');
                }, 250);
            }, remainingDuration);
        }

        const fallbackTimer = window.setTimeout(finishLoading, 15000);
        window.addEventListener('load', finishLoading, { once: true });
        if (document.readyState === 'complete') finishLoading();
    })();
</script>
