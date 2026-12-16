<?php require_once dirname(__DIR__) . '/config/app.php'; ?>
<section class="sera-panel" id="sera-panel" aria-label="Chat dengan Maryam" hidden>
    <header class="sera-header">
        <div class="sera-avatar" aria-hidden="true">
            <svg viewBox="0 0 32 32" fill="none">
                <path d="M16 5v3" stroke="#A7F3D0" stroke-width="2" stroke-linecap="round" />
                <circle cx="16" cy="4" r="2" fill="#A7F3D0" />
                <rect x="6.5" y="9" width="19" height="16" rx="5" stroke="white" stroke-width="2" />
                <path d="M3.5 14v5m25-5v5" stroke="white" stroke-width="2" stroke-linecap="round" />
                <circle cx="12" cy="16" r="1.5" fill="#A7F3D0" />
                <circle cx="20" cy="16" r="1.5" fill="#A7F3D0" />
                <path d="M12 21c1.1 1 2.4 1.5 4 1.5s2.9-.5 4-1.5" stroke="white" stroke-width="1.8" stroke-linecap="round" />
            </svg>
        </div>
        <div class="sera-heading">
            <strong>Maryam</strong>
            <span>Sahabat Elektronik &amp; Reparasi Aset</span>
        </div>
        <button class="sera-sound" id="sera-sound" type="button" aria-label="Matikan suara Maryam" aria-pressed="true" title="Matikan suara Maryam">
            <svg viewBox="0 0 24 24" fill="none" aria-hidden="true">
                <path d="M4 10v4h4l5 4V6l-5 4H4Z" stroke="currentColor" stroke-width="1.8" stroke-linejoin="round" />
                <path class="sera-sound-waves" d="M16 9a5 5 0 0 1 0 6m2.5-8.5a8.5 8.5 0 0 1 0 11" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" />
                <path class="sera-sound-muted" d="m16 9 5 6m0-6-5 6" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" />
            </svg>
        </button>
        <div class="sera-controls">
            <button class="sera-restart" id="sera-restart" type="button" aria-label="Mulai ulang percakapan" title="Mulai ulang percakapan">
                <svg viewBox="0 0 24 24" fill="none" aria-hidden="true">
                    <path d="M20 7v5h-5M4.9 9a7.5 7.5 0 0 1 12.5-2L20 12M4 17v-5h5m10.1 3a7.5 7.5 0 0 1-12.5 2L4 12" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" />
                </svg>
            </button>
            <button class="sera-close" id="sera-close" type="button" aria-label="Tutup chat">×</button>
        </div>
    </header>
    <div class="sera-messages" id="sera-messages" role="log" aria-live="polite">
        <div class="sera-message sera-message-bot">Halo! Saya Maryam, asisten pengelolaan servis Anda. Saya bisa membantu melihat ringkasan data dan menunjukkan cara menggunakan aplikasi. Ada yang bisa saya bantu?</div>
    </div>
    <div class="sera-suggestions" aria-label="Pertanyaan cepat">
        <button class="sera-suggestion" type="button">Ringkasan data</button>
        <button class="sera-suggestion" type="button">Cara mencatat unit</button>
        <button class="sera-suggestion" type="button">Komponen rusak</button>
    </div>
    <form class="sera-form" id="sera-form" data-api-url="<?= htmlspecialchars(appUrl('api/assistant_chat.php'), ENT_QUOTES, 'UTF-8') ?>">
        <input class="sera-input" id="sera-input" type="text" maxlength="500" placeholder="Tulis pertanyaan..." autocomplete="off" aria-label="Tulis pertanyaan untuk Maryam" required>
        <button class="sera-send" id="sera-send" type="submit" aria-label="Kirim pesan">➤</button>
    </form>
</section>
<button class="sera-launcher" id="sera-launcher" type="button" aria-label="Buka chat Maryam" aria-expanded="false">
    <svg viewBox="0 0 32 32" fill="none" aria-hidden="true">
        <path d="M16 5v3" stroke="#A7F3D0" stroke-width="2" stroke-linecap="round" />
        <circle cx="16" cy="4" r="2" fill="#A7F3D0" />
        <rect x="6.5" y="9" width="19" height="16" rx="5" stroke="white" stroke-width="2" />
        <path d="M3.5 14v5m25-5v5" stroke="white" stroke-width="2" stroke-linecap="round" />
        <circle cx="12" cy="16" r="1.5" fill="#A7F3D0" />
        <circle cx="20" cy="16" r="1.5" fill="#A7F3D0" />
        <path d="M12 21c1.1 1 2.4 1.5 4 1.5s2.9-.5 4-1.5" stroke="white" stroke-width="1.8" stroke-linecap="round" />
    </svg>
</button>
<script src="<?= htmlspecialchars(appUrl('assets/js/assistant_widget.js'), ENT_QUOTES, 'UTF-8') ?>"></script>