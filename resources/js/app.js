import jsQR from 'jsqr';
import { backCameras, nextCamera, pickBackCamera } from './camera.js';

const $ = (sel, root = document) => root.querySelector(sel);
const $$ = (sel, root = document) => Array.from(root.querySelectorAll(sel));

/* Stopwatch durasi kerusakan: angka dari server diperbarui tiap detik. */
function pad(n) {
    return String(n).padStart(2, '0');
}

function formatClock(seconds) {
    const s = Math.max(0, Math.floor(seconds));
    return `${pad(Math.floor(s / 3600))}:${pad(Math.floor((s % 3600) / 60))}:${pad(s % 60)}`;
}

function startStopwatches() {
    const items = $$('[data-stopwatch-since]');
    if (!items.length) return;
    const tick = () => {
        const now = Date.now();
        items.forEach((el) => {
            el.textContent = formatClock((now - Number(el.dataset.stopwatchSince) * 1000) / 1000);
        });
    };
    tick();
    setInterval(tick, 1000);
}

/* Dialog: tombol data-dialog-open="id" membuka <dialog>, Escape menutup (bawaan browser). */
function setupDialogs() {
    $$('[data-dialog-open]').forEach((btn) => {
        btn.addEventListener('click', () => $(`#${btn.dataset.dialogOpen}`)?.showModal());
    });
    $$('[data-dialog-close]').forEach((btn) => {
        btn.addEventListener('click', () => btn.closest('dialog')?.close());
    });
    $$('dialog[data-open-on-load]').forEach((d) => d.showModal());
}

/* Tombol kirim berubah jadi state memuat supaya tidak terkirim dua kali. */
function setupSubmitting() {
    $$('form[data-submitting]').forEach((form) => {
        form.addEventListener('submit', () => {
            const btn = $('button[type="submit"]', form) || (form.id && $(`button[type="submit"][form="${form.id}"]`));
            if (!btn) return;
            btn.disabled = true;
            btn.dataset.label = btn.textContent;
            btn.textContent = form.dataset.submitting;
        });
    });
}

function setupCounters() {
    $$('[data-counter]').forEach((field) => {
        const out = $(`#${field.dataset.counter}`);
        const update = () => {
            out.textContent = `${field.value.length}/${field.maxLength}`;
        };
        field.addEventListener('input', update);
        update();
    });
}

function setupPasswordToggle() {
    $$('[data-toggle-password]').forEach((btn) => {
        const input = $(`#${btn.dataset.togglePassword}`);
        btn.addEventListener('click', () => {
            const show = input.type === 'password';
            input.type = show ? 'text' : 'password';
            btn.setAttribute('aria-pressed', String(show));
            btn.setAttribute('aria-label', show ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi');
            $('[data-icon-show]', btn).hidden = show;
            $('[data-icon-hide]', btn).hidden = !show;
        });
    });
}

/* Tombol Isi akun demo (hanya muncul di lingkungan lokal). */
function setupDemoFill() {
    $$('[data-fill-login]').forEach((btn) => btn.addEventListener('click', () => {
        $('#identifier').value = btn.dataset.fillLogin;
        $('#password').value = 'kampusquest';
        $('#password').focus();
    }));
}

/* Panel Menu di ponsel ditutup dengan Escape, fokus kembali ke tombolnya. */
function setupMenu() {
    document.addEventListener('keydown', (e) => {
        const open = $('details[data-menu][open]');
        if (e.key === 'Escape' && open) {
            open.open = false;
            open.querySelector('summary').focus();
        }
    });
}

function setupCopy() {
    $$('[data-copy]').forEach((btn) => {
        btn.addEventListener('click', async () => {
            try {
                await navigator.clipboard.writeText(btn.dataset.copy);
                const label = $('[data-copy-label]', btn);
                const original = label.textContent;
                label.textContent = 'Tersalin';
                setTimeout(() => (label.textContent = original), 2000);
            } catch {
                window.prompt('Salin nomor seri ini:', btn.dataset.copy);
            }
        });
    });
}

/* Tombol cetak stiker aktif setelah minimal satu ruangan dicentang. */
function setupRequireChecked() {
    $$('form[data-require-checked]').forEach((form) => {
        const btn = $('button[type="submit"]', form);
        if (!btn) return; // gedung tanpa ruangan: tidak ada tombol cetak
        const update = () => (btn.disabled = !$$('input[type="checkbox"]:checked', form).length);
        form.addEventListener('change', update);
        update();
    });
}

function setupPrint() {
    $$('[data-print]').forEach((btn) => btn.addEventListener('click', () => window.print()));
}

/* Peringatan saat kategori yang dipilih sudah punya laporan aktif di ruangan ini. */
function setupDuplicateHint() {
    const form = $('[data-report-form]');
    if (!form) return;
    const box = $('#duplicate-hint');
    const link = $('#duplicate-link');
    const label = $('#duplicate-label');
    $$('input[name="category"]', form).forEach((radio) => {
        radio.addEventListener('change', () => {
            const url = radio.dataset.joinUrl;
            box.hidden = !url;
            if (url) {
                link.href = url;
                label.textContent = radio.dataset.short;
            }
        });
    });
    $('input[name="category"]:checked', form)?.dispatchEvent(new Event('change'));
}

/*
 * Kamera untuk foto laporan. Foto diambil dari kamera langsung (getUserMedia).
 * Bila browser tidak mengizinkan (misalnya situs dibuka lewat http di jaringan
 * lokal), dipakai input file dengan atribut capture yang membuka kamera ponsel.
 */
function setupCameraCapture() {
    $$('[data-camera]').forEach((root) => {
        const input = $('input[type="file"]', root);
        const preview = $('[data-camera-preview]', root);
        const img = $('img', preview);
        const empty = $('[data-camera-empty]', root);
        const dialog = $('#camera-dialog');
        const video = $('video', dialog);
        const status = $('[data-camera-status]', dialog);
        let stream = null;

        const showFile = (file) => {
            img.src = URL.createObjectURL(file);
            preview.hidden = false;
            empty.hidden = true;
            $('[data-camera-error]', root)?.remove();
            $$('[data-enable-on-photo]', root.closest('form') || document).forEach((btn) => (btn.disabled = false));
        };

        const stop = () => {
            stream?.getTracks().forEach((t) => t.stop());
            stream = null;
        };

        const open = async () => {
            if (!navigator.mediaDevices?.getUserMedia) {
                input.click();
                return;
            }
            try {
                stream = await navigator.mediaDevices.getUserMedia({ video: { facingMode: 'environment' }, audio: false });
            } catch {
                input.click();
                return;
            }
            video.srcObject = stream;
            status.textContent = '';
            dialog.showModal();
            video.play().catch(() => {});
        };

        /* Sebagian browser HP menolak mengisi input file dari skrip. Kalau itu terjadi,
           buka kamera bawaan lewat input file supaya laporan tetap bisa dikirim. */
        const attach = (file) => {
            try {
                const transfer = new DataTransfer();
                transfer.items.add(file);
                input.files = transfer.files;
            } catch {
                /* ditangani di bawah */
            }
            if (input.files?.length) {
                showFile(file);
                dialog.close();
                return;
            }
            dialog.close();
            input.click();
        };

        $$('[data-camera-open]', root).forEach((btn) => btn.addEventListener('click', open));
        input.addEventListener('change', () => input.files[0] && showFile(input.files[0]));

        $('[data-camera-shoot]', dialog).onclick = () => {
            if (!video.videoWidth) {
                status.textContent = 'Kamera belum siap. Tunggu sebentar lalu coba lagi.';
                return;
            }
            const canvas = document.createElement('canvas');
            const scale = Math.min(1, 1600 / Math.max(video.videoWidth, video.videoHeight));
            canvas.width = Math.round(video.videoWidth * scale);
            canvas.height = Math.round(video.videoHeight * scale);
            canvas.getContext('2d').drawImage(video, 0, 0, canvas.width, canvas.height);
            canvas.toBlob((blob) => {
                if (!blob) {
                    status.textContent = 'Foto gagal disimpan. Jepret sekali lagi.';
                    return;
                }
                attach(new File([blob], `foto-${Date.now()}.jpg`, { type: 'image/jpeg' }));
            }, 'image/jpeg', 0.85);
        };
        dialog.addEventListener('close', stop);
    });
}

/* Foto HP (4000 px) yang langsung diperkecil ke ~1000 px jadi bergerigi dan QR-nya tidak terbaca.
   Diperkecil bertahap setengah demi setengah dengan penghalusan kualitas tinggi. */
function drawScaled(ctx, source, sx, sy, sw, sh, w, h) {
    let src = source;
    let box = [sx, sy, sw, sh];
    while (box[2] > w * 2 && box[3] > h * 2) {
        const step = document.createElement('canvas');
        step.width = Math.round(box[2] / 2);
        step.height = Math.round(box[3] / 2);
        const sctx = step.getContext('2d');
        sctx.imageSmoothingQuality = 'high';
        sctx.drawImage(src, ...box, 0, 0, step.width, step.height);
        src = step;
        box = [0, 0, step.width, step.height];
    }
    ctx.imageSmoothingQuality = 'high';
    ctx.drawImage(src, ...box, 0, 0, w, h);
}

/* Baca QR dari bagian tengah gambar (crop 1 = seluruh gambar), diperkecil supaya cepat. */
function decodeQr(source, width, height, ctx, { crop = 1, maxSide = 720, inversion = 'dontInvert' } = {}) {
    const sw = width * crop;
    const sh = height * crop;
    const scale = Math.min(1, maxSide / Math.max(sw, sh));
    const w = Math.max(1, Math.round(sw * scale));
    const h = Math.max(1, Math.round(sh * scale));
    ctx.canvas.width = w;
    ctx.canvas.height = h;
    drawScaled(ctx, source, (width - sw) / 2, (height - sh) / 2, sw, sh, w, h);
    const data = ctx.getImageData(0, 0, w, h);
    return jsQR(data.data, w, h, { inversionAttempts: inversion })?.data ?? null;
}

/* BarcodeDetector hanya dipakai kalau browser benar-benar mendukung QR. */
async function createQrDetector() {
    if (!('BarcodeDetector' in window)) return null;
    try {
        const formats = await window.BarcodeDetector.getSupportedFormats?.();
        if (formats && !formats.includes('qr_code')) return null;
        return new window.BarcodeDetector({ formats: ['qr_code'] });
    } catch {
        return null;
    }
}

/* Pemindai QR ruangan. Hanya alamat stiker Kampus Quest yang diterima.
   jsQR selalu ikut membaca, karena di sebagian ponsel Android detektor bawaan
   browser tidak mengembalikan hasil apa pun tanpa pesan galat. */
function setupScanner() {
    const root = $('[data-scanner]');
    if (!root) return;
    const prefix = root.dataset.prefix;
    const video = $('video', root);
    const ctx = document.createElement('canvas').getContext('2d', { willReadFrequently: true });
    const denied = $('#scan-denied');
    const live = $('#scan-live');
    const unknown = $('#scan-unknown');
    // Tombol senter ada di samping judul halaman, di luar root pemindai.
    const torchBtn = $('[data-torch]');
    const switchBtn = $('[data-camera-switch]', root);
    const hint = $('[data-scan-hint]', root);
    const photoInput = $('[data-scan-photo]', root);
    const photoStatus = $('[data-scan-photo-status]', root);
    let stream = null;
    let track = null;
    let detector = null;
    let busy = false;
    let lastWrong = '';
    let frame = 0;
    let hintTimer = 0;

    /* Stiker diterima bila host-nya sama dan path-nya /r/<kode>. Skema (http/https) mengikuti halaman ini,
       supaya stiker yang tercetak dengan http tetap terbuka saat situs berjalan di https. */
    const roomUrl = (text) => {
        try {
            const url = new URL(text);
            const base = new URL(prefix, window.location.href);
            if (url.host === base.host && /^\/r\/[A-Za-z0-9_-]+\/?$/.test(url.pathname)) {
                return base.origin + url.pathname.replace(/\/$/, '');
            }
        } catch {
            /* bukan alamat web */
        }
        return null;
    };

    const handle = (raw) => {
        const text = raw?.trim();
        if (!text) return false;
        const target = roomUrl(text);
        if (target) {
            busy = true;
            window.location.href = target;
            return true;
        }
        if (text !== lastWrong) {
            lastWrong = text;
            unknown.showModal();
        }
        return true;
    };

    /* detect() yang tidak pernah selesai di sebagian ponsel akan menghentikan pemindaian, jadi diberi batas waktu.
       Kalau macet atau galat, detektor bawaan tidak dipakai lagi dan jsQR yang membaca. */
    const detect = async (source) => {
        const found = await Promise.race([detector.detect(source), new Promise((r) => setTimeout(r, 1500))]).catch(() => null);
        if (!found) detector = null;
        return found?.[0]?.rawValue ?? null;
    };

    const scan = async () => {
        if (!stream || busy) return;
        if (!unknown.open && video.readyState >= 2 && video.videoWidth) {
            let text = null;
            if (detector) {
                text = await detect(video);
            }
            if (!text) {
                try {
                    // Bergantian: area bingkai di tengah dengan resolusi penuh, seluruh tampilan, lalu seluruh tampilan
                    // diperkecil (480 px meratakan noise dan buram dari kamera HP di ruangan redup).
                    const pass = [{ crop: 0.65, maxSide: 1080 }, { crop: 1 }, { crop: 1, maxSide: 480 }][frame % 3];
                    text = decodeQr(video, video.videoWidth, video.videoHeight, ctx, pass);
                } catch {
                    /* frame belum siap, coba di frame berikutnya */
                }
            }
            frame += 1;
            handle(text);
        }
        setTimeout(() => requestAnimationFrame(scan), 150);
    };

    photoInput?.addEventListener('change', async () => {
        const file = photoInput.files?.[0];
        photoInput.value = '';
        if (!file) return;
        photoStatus.hidden = false;
        photoStatus.textContent = 'Membaca QR dari foto...';
        try {
            const image = await createImageBitmap(file);
            let text = null;
            if (detector) text = await detect(image);
            // Dua ukuran: QR kecil di foto butuh resolusi tinggi, foto buram lebih mudah terbaca saat diperkecil.
            for (const [crop, maxSide] of [[1, 1200], [0.6, 1200], [1, 800], [0.6, 800]]) {
                if (text) break;
                text = decodeQr(image, image.width, image.height, ctx, { crop, maxSide, inversion: 'attemptBoth' });
            }
            image.close?.();
            if (handle(text)) {
                photoStatus.hidden = true;
            } else {
                photoStatus.textContent = 'QR belum terbaca. Foto lebih dekat sampai QR terlihat jelas dan tidak buram, lalu coba lagi.';
            }
        } catch {
            photoStatus.textContent = 'Foto tidak bisa dibuka. Coba ambil foto lagi.';
        }
    });

    /* Buka kamera (deviceId tertentu, atau kamera belakang bawaan). Kamera lama ditutup dulu,
       karena banyak ponsel Android menolak membuka dua kamera sekaligus. */
    const open = async (deviceId) => {
        stream?.getTracks().forEach((t) => t.stop());
        const size = { width: { ideal: 1920 }, height: { ideal: 1080 } };
        stream = await navigator.mediaDevices.getUserMedia({
            video: deviceId ? { deviceId: { exact: deviceId }, ...size } : { facingMode: 'environment', ...size },
            audio: false,
        });
        track = stream.getVideoTracks()[0];
        video.srcObject = stream;
        await video.play().catch(() => {});
        const caps = track?.getCapabilities?.() ?? {};
        if (caps.focusMode?.includes('continuous')) {
            await track.applyConstraints({ advanced: [{ focusMode: 'continuous' }] }).catch(() => {});
        }
        if (torchBtn) {
            torchBtn.hidden = !caps.torch;
            torchBtn.setAttribute('aria-pressed', 'false');
        }
        // Petunjuk muncul kalau 8 detik belum ada QR terbaca dari kamera ini.
        hint.hidden = true;
        clearTimeout(hintTimer);
        hintTimer = setTimeout(() => (hint.hidden = false), 8000);
    };

    /* Ganti kamera, kembali ke kamera bawaan kalau kamera pilihan gagal dibuka. */
    const reopen = (deviceId) => open(deviceId).catch(() => open().catch(() => {}));

    torchBtn?.addEventListener('click', async () => {
        const on = torchBtn.getAttribute('aria-pressed') !== 'true';
        await track?.applyConstraints({ advanced: [{ torch: on }] }).catch(() => {});
        torchBtn.setAttribute('aria-pressed', String(on));
    });

    switchBtn?.addEventListener('click', async () => {
        const devices = await navigator.mediaDevices.enumerateDevices().catch(() => []);
        const id = nextCamera(devices, track?.getSettings?.().deviceId);
        if (id) await reopen(id);
    });

    const start = async () => {
        detector = await createQrDetector();
        if (!navigator.mediaDevices?.getUserMedia) {
            live.hidden = true;
            denied.hidden = false;
            $('[data-denied-reason]', denied).textContent = 'Browser ini belum bisa membuka kamera dari halaman ini. Pakai tombol Foto QR di bawah, atau buka aplikasi kamera bawaan ponsel lalu arahkan ke stiker QR.';
            return;
        }
        try {
            await open();
        } catch {
            live.hidden = true;
            denied.hidden = false;
            return;
        }
        scan();
        // Label kamera baru terbaca setelah izin diberikan, jadi pemilihan kamera utama dilakukan sesudahnya.
        const devices = await navigator.mediaDevices.enumerateDevices().catch(() => []);
        switchBtn.hidden = backCameras(devices).length < 2;
        const better = pickBackCamera(devices, track?.getSettings?.().deviceId);
        if (better) await reopen(better);
    };

    $('[data-scan-retry]', unknown)?.addEventListener('click', () => {
        lastWrong = '';
        unknown.close();
    });
    window.addEventListener('pagehide', () => stream?.getTracks().forEach((t) => t.stop()));
    start();
}

document.addEventListener('DOMContentLoaded', () => {
    startStopwatches();
    setupDialogs();
    setupSubmitting();
    setupCounters();
    setupPasswordToggle();
    setupCopy();
    setupDemoFill();
    setupMenu();
    setupPrint();
    setupRequireChecked();
    setupDuplicateHint();
    setupCameraCapture();
    setupScanner();
});
