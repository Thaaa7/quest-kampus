import jsQR from 'jsqr';
import { backCameras, nextCamera, pickBackCamera } from './camera.js';

const $ = (sel, root = document) => root.querySelector(sel);
const $$ = (sel, root = document) => Array.from(root.querySelectorAll(sel));

/* Toggle tema Light / Dark (DESIGN.md) dengan persistensi localStorage. */
function setupThemeToggle() {
    const buttons = $$('[data-theme-toggle]');
    if (!buttons.length) return;

    const sync = () => {
        const isDark = document.documentElement.classList.contains('dark');
        buttons.forEach((btn) => {
            btn.setAttribute('aria-pressed', String(isDark));
            btn.setAttribute('aria-label', isDark ? 'Aktifkan mode terang' : 'Aktifkan mode gelap');
            const lightIcon = $('[data-theme-light]', btn);
            const darkIcon = $('[data-theme-dark]', btn);
            const label = $('[data-theme-label]', btn);
            if (lightIcon) lightIcon.hidden = !isDark;
            if (darkIcon) darkIcon.hidden = isDark;
            if (label) label.textContent = isDark ? 'Light' : 'Dark';
        });
    };

    buttons.forEach((btn) => {
        btn.addEventListener('click', () => {
            const isDark = document.documentElement.classList.toggle('dark');
            try {
                localStorage.setItem('lfk-theme', isDark ? 'dark' : 'light');
            } catch {}
            sync();
        });
    });

    sync();
}

/* Stopwatch durasi prioritas mendesak: angka dari server diperbarui tiap detik. */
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
        form.addEventListener('submit', (e) => {
            if (e.defaultPrevented) return;
            const btn = $('button[type="submit"]', form) || (form.id && $(`button[type="submit"][form="${form.id}"]`));
            if (!btn) return;
            btn.disabled = true;
            btn.dataset.label = btn.textContent;
            btn.textContent = form.dataset.submitting;
        });
    });
}

/* Nonaktifkan tombol submit hingga file gambar (seperti Foto After teknisi) dipilih. */
function setupRequireFile() {
    $$('form[data-require-file]').forEach((form) => {
        const selector = form.dataset.requireFile;
        const fileInput = $(selector, form) || $(`input[name="${selector}"]`, form);
        const submitBtn = $('button[type="submit"]', form);
        if (!fileInput || !submitBtn) return;

        const sync = () => {
            submitBtn.disabled = !(fileInput.files && fileInput.files.length > 0);
        };

        fileInput.addEventListener('change', sync);
        sync();
    });
}

function setupCounters() {
    $$('[data-counter]').forEach((field) => {
        const out = $(`#${field.dataset.counter}`);
        if (!out) return;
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
        if (!input) return;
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
        $('#password').value = 'laporfasilitas';
        $('#password').focus();
    }));
}

/* Panel Menu di ponsel ditutup dengan Escape, fokus kembali ke tombolnya. */
function setupMenu() {
    document.addEventListener('keydown', (e) => {
        const open = $('details[data-menu][open]');
        if (e.key === 'Escape' && open) {
            open.open = false;
            open.querySelector('summary')?.focus();
        }
    });
}

function setupCopy() {
    $$('[data-copy]').forEach((btn) => {
        btn.addEventListener('click', async () => {
            try {
                await navigator.clipboard.writeText(btn.dataset.copy);
                const label = $('[data-copy-label]', btn);
                if (!label) return;
                const original = label.textContent;
                label.textContent = 'Tersalin';
                setTimeout(() => (label.textContent = original), 2000);
            } catch {
                window.prompt('Salin teks ini:', btn.dataset.copy);
            }
        });
    });
}

/* Tombol cetak stiker aktif setelah minimal satu ruangan dicentang, plus dukungan Pilih Semua. */
function setupRequireChecked() {
    $$('form[data-require-checked]').forEach((form) => {
        const btn = $('button[type="submit"]', form);
        const countEl = $('[data-checked-count]', form);
        const items = $$('input[data-check-item]', form);
        const allBoxes = $$('input[data-check-all]', form);
        if (!btn) return;

        const sync = () => {
            const checked = items.filter((cb) => cb.checked).length;
            btn.disabled = checked === 0;
            if (countEl) countEl.textContent = checked > 0 ? `(${checked})` : '';
            allBoxes.forEach((all) => {
                all.checked = items.length > 0 && checked === items.length;
                all.indeterminate = checked > 0 && checked < items.length;
            });
        };

        allBoxes.forEach((all) => {
            all.addEventListener('change', () => {
                items.forEach((cb) => (cb.checked = all.checked));
                sync();
            });
        });

        form.addEventListener('change', (e) => {
            if (!e.target.matches('[data-check-all]')) sync();
        });
        sync();
    });
}

function setupPrint() {
    $$('[data-print]').forEach((btn) => btn.addEventListener('click', () => window.print()));
}

/* Peringatan saat kategori yang dipilih sudah punya laporan aktif di ruangan terpilih. */
function setupDuplicateHint() {
    const form = $('[data-report-form]');
    if (!form) return;
    const box = $('#duplicate-hint');
    const link = $('#duplicate-link');
    const label = $('#duplicate-label');
    const roomSelect = $('#room_id', form);
    let byRoom = {};
    try {
        byRoom = JSON.parse(form.dataset.duplicatesByRoom || '{}');
    } catch {}

    const sync = () => {
        const radio = $('input[name="category"]:checked', form);
        if (!radio) {
            box.hidden = true;
            return;
        }
        const roomId = roomSelect?.value;
        const url = (roomId && byRoom[roomId]?.[radio.value]) || radio.dataset.confirmUrl;
        box.hidden = !url;
        if (url) {
            link.href = url;
            label.textContent = radio.dataset.short;
        }
    };

    $$('input[name="category"]', form).forEach((radio) => radio.addEventListener('change', sync));
    roomSelect?.addEventListener('change', sync);
    sync();
}

/* Saring opsi ruangan di form lapor langsung agar sesuai gedung yang dipilih. */
function setupBuildingRoomSelect() {
    const buildingSelect = $('[data-building-filter]');
    const roomSelect = $('#room_id');
    if (!buildingSelect || !roomSelect) return;

    const groups = $$('optgroup[data-building-group]', roomSelect);
    const apply = () => {
        const bId = buildingSelect.value;
        let selectedVisible = false;
        groups.forEach((group) => {
            const match = !bId || group.dataset.buildingGroup === bId;
            group.hidden = !match;
            group.disabled = !match;
            $$('option', group).forEach((opt) => {
                opt.hidden = !match;
                opt.disabled = !match;
                if (match && opt.selected) selectedVisible = true;
            });
        });
        if (!selectedVisible && roomSelect.value !== '') {
            roomSelect.value = '';
        }
        roomSelect.dispatchEvent(new Event('change', { bubbles: true }));
    };

    buildingSelect.addEventListener('change', apply);
    apply();
}

/* Pilihan cepat gejala umum sesuai kategori terpilih agar pelapor tidak perlu mengetik panjang di HP. */
function setupSymptomChips() {
    const form = $('[data-report-form]');
    const wrap = $('#symptom-chips-wrap');
    const container = $('#symptom-chips');
    const textarea = $('#description');
    if (!form || !wrap || !container || !textarea) return;

    let map = {};
    try {
        map = JSON.parse(form.dataset.symptoms || '{}');
    } catch {
        return;
    }

    const syncActive = () => {
        const current = textarea.value.toLowerCase();
        $$('button', container).forEach((btn) => {
            const active = current.includes(btn.dataset.symptom.toLowerCase());
            btn.classList.toggle('chip-active', active);
            btn.setAttribute('aria-pressed', String(active));
        });
    };

    const render = (category) => {
        const items = map[category] || [];
        container.replaceChildren();
        wrap.hidden = items.length === 0;
        items.forEach((text) => {
            const btn = document.createElement('button');
            btn.type = 'button';
            btn.className = 'chip min-h-[38px] px-sm py-xs text-[13px]';
            btn.dataset.symptom = text;
            btn.setAttribute('aria-pressed', 'false');
            btn.textContent = text;
            btn.addEventListener('click', () => {
                const cur = textarea.value.trim();
                if (!cur) {
                    textarea.value = text;
                } else if (!cur.toLowerCase().includes(text.toLowerCase())) {
                    const next = `${cur}, ${text}`;
                    textarea.value = next.slice(0, textarea.maxLength || 200);
                }
                textarea.dispatchEvent(new Event('input', { bubbles: true }));
                syncActive();
                textarea.focus();
            });
            container.appendChild(btn);
        });
        syncActive();
    };

    $$('input[name="category"]', form).forEach((radio) => {
        radio.addEventListener('change', () => render(radio.value));
    });
    textarea.addEventListener('input', syncActive);

    const checked = $('input[name="category"]:checked', form);
    if (checked) render(checked.value);
}

/* Validasi sisi klien pada form lapor supaya foto tidak hangus terhapus oleh reload saat ada field yang terlewat. */
function setupReportValidation() {
    const form = $('form[data-validate-report]');
    const box = $('#report-client-error');
    if (!form || !box) return;

    const getMissing = () => {
        const issues = [];
        const roomSelect = $('#room_id', form);
        const category = $('input[name="category"]:checked', form);
        const photo = $('input[name="photo"]', form);
        const desc = $('#description', form);
        if (roomSelect && !roomSelect.value) issues.push({ msg: 'Pilih ruangan terlebih dahulu.', target: roomSelect });
        if (!category) issues.push({ msg: 'Pilih kategori kerusakan dulu.', target: $('fieldset', form) });
        if (!photo?.files?.length) issues.push({ msg: 'Ambil atau unggah foto kerusakan dulu.', target: $('[data-camera-open]', form) || $('[data-camera]', form) });
        if (!desc?.value?.trim()) issues.push({ msg: 'Tulis keterangan singkat kerusakannya.', target: desc });
        return issues;
    };

    const clearIfReady = () => {
        if (!box.hidden && getMissing().length === 0) {
            box.hidden = true;
            box.replaceChildren();
        }
    };

    form.addEventListener('submit', (e) => {
        const issues = getMissing();
        if (!issues.length) {
            box.hidden = true;
            return;
        }
        e.preventDefault();
        box.replaceChildren();
        const title = document.createElement('p');
        title.className = 'font-semibold';
        title.textContent = 'Lengkapi bagian berikut sebelum mengirim:';
        const list = document.createElement('ul');
        list.className = 'list-disc pl-lg font-body';
        issues.forEach((item) => {
            const li = document.createElement('li');
            li.textContent = item.msg;
            list.appendChild(li);
        });
        box.append(title, list);
        box.hidden = false;
        const first = issues[0]?.target;
        first?.scrollIntoView({ behavior: 'smooth', block: 'center' });
        first?.focus?.();
    });

    form.addEventListener('input', clearIfReady);
    form.addEventListener('change', clearIfReady);
}

/*
 * Kamera atau unggah berkas foto laporan. Mendukung kamera langsung (getUserMedia)
 * serta pemilihan berkas gambar dari galeri/laptop.
 */
function setupCameraCapture() {
    $$('[data-camera]').forEach((root) => {
        const input = $('input[type="file"]', root);
        const preview = $('[data-camera-preview]', root);
        const img = $('img', preview);
        const empty = $('[data-camera-empty]', root);
        const dialog = $('#camera-dialog');
        const video = dialog ? $('video', dialog) : null;
        const status = dialog ? $('[data-camera-status]', dialog) : null;
        let stream = null;

        const showFile = (file) => {
            img.src = URL.createObjectURL(file);
            preview.hidden = false;
            empty.hidden = true;
            $('[data-camera-error]', root)?.remove();
        };

        const stop = () => {
            stream?.getTracks().forEach((t) => t.stop());
            stream = null;
        };

        const open = async () => {
            if (!dialog || !video || !navigator.mediaDevices?.getUserMedia) {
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
            if (status) status.textContent = '';
            dialog.showModal();
            video.play().catch(() => {});
        };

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
                input.dispatchEvent(new Event('change', { bubbles: true }));
                dialog?.close();
                return;
            }
            dialog?.close();
            input.click();
        };

        $$('[data-camera-open]', root).forEach((btn) => btn.addEventListener('click', open));
        $$('[data-file-pick]', root).forEach((btn) => btn.addEventListener('click', () => input.click()));
        input.addEventListener('change', () => input.files?.[0] && showFile(input.files[0]));

        if (dialog && video) {
            const shootBtn = $('[data-camera-shoot]', dialog);
            if (shootBtn) {
                shootBtn.onclick = () => {
                    if (!video.videoWidth) {
                        if (status) status.textContent = 'Kamera belum siap. Tunggu sebentar lalu coba lagi.';
                        return;
                    }
                    const canvas = document.createElement('canvas');
                    const scale = Math.min(1, 1600 / Math.max(video.videoWidth, video.videoHeight));
                    canvas.width = Math.round(video.videoWidth * scale);
                    canvas.height = Math.round(video.videoHeight * scale);
                    canvas.getContext('2d').drawImage(video, 0, 0, canvas.width, canvas.height);
                    canvas.toBlob((blob) => {
                        if (!blob) {
                            if (status) status.textContent = 'Foto gagal disimpan. Ambil ulang sekali lagi.';
                            return;
                        }
                        attach(new File([blob], `foto-${Date.now()}.jpg`, { type: 'image/jpeg' }));
                    }, 'image/jpeg', 0.85);
                };
            }
            dialog.addEventListener('close', stop);
        }
    });
}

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

/* Pemindai QR ruangan. Hanya alamat stiker Lapor Fasilitas Kampus (/r/<token>) yang diterima. */
function setupScanner() {
    const root = $('[data-scanner]');
    if (!root) return;
    const prefix = root.dataset.prefix;
    const video = $('video', root);
    const ctx = document.createElement('canvas').getContext('2d', { willReadFrequently: true });
    const denied = $('#scan-denied');
    const live = $('#scan-live');
    const unknown = $('#scan-unknown');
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
            unknown?.showModal();
        }
        return true;
    };

    const detect = async (source) => {
        const found = await Promise.race([detector.detect(source), new Promise((r) => setTimeout(r, 1500))]).catch(() => null);
        if (!found) detector = null;
        return found?.[0]?.rawValue ?? null;
    };

    const scan = async () => {
        if (!stream || busy) return;
        if (!unknown?.open && video.readyState >= 2 && video.videoWidth) {
            let text = null;
            if (detector) {
                text = await detect(video);
            }
            if (!text) {
                try {
                    const pass = [{ crop: 0.65, maxSide: 1080 }, { crop: 1 }, { crop: 1, maxSide: 480 }][frame % 3];
                    text = decodeQr(video, video.videoWidth, video.videoHeight, ctx, pass);
                } catch {}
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
        photoStatus.textContent = 'Membaca QR dari gambar...';
        try {
            const image = await createImageBitmap(file);
            let text = null;
            if (detector) text = await detect(image);
            for (const [crop, maxSide] of [[1, 1200], [0.6, 1200], [1, 800], [0.6, 800]]) {
                if (text) break;
                text = decodeQr(image, image.width, image.height, ctx, { crop, maxSide, inversion: 'attemptBoth' });
            }
            image.close?.();
            if (handle(text)) {
                photoStatus.hidden = true;
            } else {
                photoStatus.textContent = 'QR belum terbaca. Pastikan gambar QR terlihat jelas dan tidak buram, lalu coba lagi.';
            }
        } catch {
            photoStatus.textContent = 'Gambar tidak dapat dibuka. Pilih file gambar lain (JPG/PNG/WEBP).';
        }
    });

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
        if (hint) {
            hint.hidden = true;
            clearTimeout(hintTimer);
            hintTimer = setTimeout(() => (hint.hidden = false), 8000);
        }
    };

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
            $('[data-denied-reason]', denied).textContent = 'Browser ini belum bisa membuka kamera dari halaman ini. Gunakan Upload Gambar QR di bawah.';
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
        const devices = await navigator.mediaDevices.enumerateDevices().catch(() => []);
        if (switchBtn) switchBtn.hidden = backCameras(devices).length < 2;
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

/* Lightbox foto bukti dengan tombol pembanding Before dan After. */
function setupPhotoLightbox() {
    const dialog = $('#photo-lightbox');
    if (!dialog) return;
    const img = $('#lightbox-img', dialog);
    const title = $('#lightbox-title', dialog);
    const caption = $('#lightbox-caption', dialog);
    const compare = $('#lightbox-compare', dialog);
    const beforeBtn = $('[data-lightbox-tab="before"]', dialog);
    const afterBtn = $('[data-lightbox-tab="after"]', dialog);
    let currentBefore = '';
    let currentAfter = '';

    const setMode = (mode) => {
        const isAfter = mode === 'after' && currentAfter;
        img.src = isAfter ? currentAfter : currentBefore;
        beforeBtn.className = isAfter ? 'btn-secondary btn-sm' : 'btn-primary btn-sm';
        afterBtn.className = isAfter ? 'btn-primary btn-sm' : 'btn-secondary btn-sm';
    };

    beforeBtn?.addEventListener('click', () => setMode('before'));
    afterBtn?.addEventListener('click', () => setMode('after'));

    document.addEventListener('click', (e) => {
        const trigger = e.target.closest('[data-lightbox-src]');
        if (!trigger) return;
        currentBefore = trigger.dataset.lightboxBefore || trigger.dataset.lightboxSrc;
        currentAfter = trigger.dataset.lightboxAfter || '';
        title.textContent = trigger.dataset.lightboxTitle || 'Foto bukti';
        caption.textContent = trigger.dataset.lightboxCaption || '';
        caption.hidden = !caption.textContent;
        if (currentAfter) {
            compare.hidden = false;
            setMode(trigger.dataset.lightboxMode || 'before');
        } else {
            compare.hidden = true;
            img.src = trigger.dataset.lightboxSrc;
        }
        img.alt = title.textContent;
        dialog.showModal();
    });
}

/* Pratinjau tiket teknisi tanpa reload halaman penuh; di bawah 1280 px membuka modal agar ringkas. */
function setupQueuePreview() {
    const links = $$('[data-queue-select]');
    const aside = $('#queue-preview');
    const modal = $('#queue-preview-dialog');
    if (!links.length || (!aside && !modal)) return;

    const fill = (root, data) => {
        if (!root) return;
        const num = $('[data-preview-number]', root);
        const stamp = $('[data-preview-stamp]', root);
        const stampDot = $('[data-preview-stamp-dot]', root);
        const stampLabel = $('[data-preview-stamp-label]', root);
        const photo = $('[data-preview-photo]', root);
        const desc = $('[data-preview-description]', root);
        const loc = $('[data-preview-location]', root);
        const rep = $('[data-preview-reporter]', root);
        const flagged = $('[data-preview-flagged]', root);
        const startForm = $('[data-preview-start-form]', root);
        const ticketLink = $('[data-preview-ticket-link]', root);

        if (num) num.textContent = `#${data.number}`;
        if (stamp) {
            stamp.className = `inline-flex items-center gap-[6px] whitespace-nowrap rounded-full px-sm py-[3px] font-label text-[12px] font-medium leading-[16px] ${data.stampClass}`;
            if (stampDot) stampDot.className = `h-[7px] w-[7px] shrink-0 rounded-full ${data.stampDot || 'bg-outline'}`;
            if (stampLabel) {
                stampLabel.textContent = data.stampLabel;
            } else {
                stamp.textContent = data.stampLabel;
            }
        }
        if (photo) {
            photo.src = data.photoUrl;
            photo.alt = data.photoAlt;
        }
        if (desc) desc.textContent = data.description;
        if (loc) loc.textContent = data.location;
        if (rep) rep.textContent = data.reporter;
        if (flagged) {
            flagged.hidden = !data.flaggedReason;
            flagged.textContent = data.flaggedReason || '';
        }
        if (startForm) {
            startForm.hidden = !data.canStart;
            startForm.action = data.startUrl;
        }
        if (ticketLink) ticketLink.href = data.ticketUrl;
    };

    links.forEach((link) => {
        link.addEventListener('click', (e) => {
            if (e.metaKey || e.ctrlKey || e.shiftKey) return;
            let data;
            try {
                data = JSON.parse(link.dataset.preview || '{}');
            } catch {
                return;
            }
            e.preventDefault();
            $$('[data-queue-row]').forEach((tr) => tr.classList.remove('bg-primary-container/60'));
            $$('[data-queue-select]').forEach((a) => a.removeAttribute('aria-current'));
            link.closest('[data-queue-row]')?.classList.add('bg-primary-container/60');
            link.setAttribute('aria-current', 'true');

            fill(aside, data);
            aside?.setAttribute('aria-label', `Detail laporan ${data.number}`);
            fill(modal, data);

            const url = new URL(window.location.href);
            url.searchParams.set('pilih', data.number);
            window.history.replaceState({}, '', url);

            if (window.innerWidth < 1280 && modal) {
                modal.showModal();
            }
        });
    });
}

/* Pratinjau stiker QR ruangan admin di dalam modal tanpa reload halaman. */
function setupStickerPreview() {
    const modal = $('#sticker-modal');
    const body = $('#sticker-modal-body');
    const title = $('#sticker-modal-title');
    if (!modal || !body || !title) return;

    $$('[data-sticker-open]').forEach((btn) => {
        btn.addEventListener('click', () => {
            const tpl = $(`#sticker-tpl-${btn.dataset.stickerOpen}`);
            if (!tpl) return;
            title.textContent = `Pratinjau stiker ${btn.dataset.stickerCode}`;
            body.replaceChildren(tpl.content.cloneNode(true));
            modal.showModal();
        });
    });
}

/* Kanvas Denah QR (Admin & Teknisi): pindah pin/ruangan tanpa reload + jaga posisi scroll. */
function setupFloorPlan() {
    const SCROLL_KEY = 'lfk-fp-scroll';

    try {
        const raw = sessionStorage.getItem(SCROLL_KEY);
        if (raw) {
            sessionStorage.removeItem(SCROLL_KEY);
            const saved = JSON.parse(raw);
            if (saved && saved.path === window.location.pathname && Number.isFinite(saved.y)) {
                requestAnimationFrame(() => window.scrollTo({ top: saved.y, behavior: 'instant' }));
            }
        }
    } catch {}

    const saveScroll = () => {
        try {
            sessionStorage.setItem(SCROLL_KEY, JSON.stringify({
                path: window.location.pathname,
                y: window.scrollY,
            }));
        } catch {}
    };

    $$('a[data-fp-preserve-scroll]').forEach((link) => {
        link.addEventListener('click', (e) => {
            if (e.metaKey || e.ctrlKey || e.shiftKey || e.altKey || e.button !== 0) return;
            saveScroll();
        });
    });

    $$('form[data-fp-preserve-scroll]').forEach((form) => {
        form.addEventListener('submit', saveScroll);
    });

    const canvas = $('[data-floorplan-canvas]');
    if (!canvas) return;

    const isEdit = canvas.dataset.editMode === 'true';
    const inputX = $('#qr_pin_x');
    const inputY = $('#qr_pin_y');
    const inputNote = $('#qr_location_note');
    const coordsLabel = $('[data-pin-coords]');
    const newPin = $('[data-fp-new-pin]', canvas);
    const newPinLabel = $('[data-fp-new-pin-label]', canvas);
    let activePin = $('[data-active-pin]', canvas) || (newPin && !newPin.hidden ? newPin : null);

    const applyWaveTone = (el, tone) => {
        if (!el || !tone) return;
        const tones = ['red', 'amber', 'green', 'blue'];
        const target = tones.includes(tone) ? tone : 'blue';
        tones.forEach((t) => el.classList.remove(`wave-${t}`));
        el.classList.add(`wave-${target}`);
        $$('[data-wave-blob] path', el).forEach((p) => {
            tones.forEach((t) => p.classList.remove(`wave-blob-${t}`));
            p.classList.add(`wave-blob-${target}`);
        });
    };

    const syncPinHighlights = (roomId) => {
        const idStr = String(roomId);
        $$('[data-pin-id]', canvas).forEach((pin) => {
            const idleBorder = pin.dataset.pinIdleBorder || 'border-primary';
            const isSel = pin.dataset.pinId === idStr;
            pin.classList.remove('border-primary', 'ring-4', 'ring-primary/25', 'z-20', idleBorder);
            if (isSel) {
                pin.classList.add('border-primary', 'ring-4', 'ring-primary/25', 'z-20');
            } else {
                pin.classList.add(idleBorder);
            }
        });

        $$('[data-list-room-id]').forEach((item) => {
            const isSel = item.dataset.listRoomId === idStr;
            item.classList.remove(
                'border-primary', 'bg-primary-container', 'text-on-primary-container',
                'border-outline-variant', 'bg-surface-inset', 'text-on-surface', 'hover:border-outline'
            );
            if (isSel) {
                item.classList.add('border-primary', 'bg-primary-container', 'text-on-primary-container');
            } else {
                item.classList.add('border-outline-variant', 'bg-surface-inset', 'text-on-surface', 'hover:border-outline');
            }
        });
    };

    const updateMarker = (x, y) => {
        if (!isEdit || !inputX || !inputY) return;
        const clampedX = Math.max(0, Math.min(100, Math.round(x * 10) / 10));
        const clampedY = Math.max(0, Math.min(100, Math.round(y * 10) / 10));
        inputX.value = clampedX.toFixed(1);
        inputY.value = clampedY.toFixed(1);
        if (coordsLabel) {
            coordsLabel.textContent = `X: ${clampedX.toFixed(1)}% · Y: ${clampedY.toFixed(1)}%`;
        }
        if (activePin) {
            activePin.hidden = false;
            activePin.style.left = `${clampedX}%`;
            activePin.style.top = `${clampedY}%`;
        }
    };

    if (isEdit && inputX && inputY) {
        canvas.addEventListener('click', (e) => {
            if (e.target.closest('a[href]')) return;
            const rect = canvas.getBoundingClientRect();
            if (!rect.width || !rect.height) return;
            const xPct = ((e.clientX - rect.left) / rect.width) * 100;
            const yPct = ((e.clientY - rect.top) / rect.height) * 100;
            updateMarker(xPct, yPct);
        });

        inputX.addEventListener('input', () => updateMarker(Number(inputX.value || 0), Number(inputY.value || 0)));
        inputY.addEventListener('input', () => updateMarker(Number(inputX.value || 0), Number(inputY.value || 0)));
    }

    const adminInspector = $('[data-fp-inspector]');
    const adminEditor = $('[data-fp-editor]');
    const techInspector = $('[data-fp-tech-inspector]');

    const renderTechReports = (listEl, reports) => {
        if (!listEl) return;
        listEl.innerHTML = '';
        if (!reports || !reports.length) {
            const empty = document.createElement('p');
            empty.className = 'panel p-md text-center meta';
            empty.textContent = 'Tidak ada laporan kerusakan aktif di ruangan ini.';
            listEl.appendChild(empty);
            return;
        }
        const stampMap = {
            mendesak: ['Mendesak', 'bg-accent-container text-on-accent-container border-accent/30', 'bg-accent'],
            sedang_dikerjakan: ['Sedang dikerjakan', 'bg-secondary-container text-secondary border-secondary/25', 'bg-secondary-fill'],
            menunggu: ['Menunggu', 'bg-primary-container text-on-primary-container border-primary/25', 'bg-primary'],
        };

        reports.forEach((rep) => {
            const a = document.createElement('a');
            a.href = rep.ticketUrl;
            a.className = 'flex flex-col gap-xs rounded-xl border border-outline-variant bg-surface-inset p-md hover:border-primary';

            const top = document.createElement('div');
            top.className = 'flex items-center justify-between gap-xs';

            const num = document.createElement('span');
            num.className = 'font-code text-[12px] font-bold text-primary';
            num.textContent = `#${rep.number}`;

            const [sLabel, sPill, sDot] = stampMap[rep.stamp] || stampMap.menunggu;
            const badge = document.createElement('span');
            badge.className = `inline-flex items-center gap-[6px] whitespace-nowrap rounded-full border font-label font-medium px-sm py-[3px] text-[12px] leading-[16px] ${sPill}`;
            const dot = document.createElement('span');
            dot.className = `h-[6px] w-[6px] shrink-0 rounded-full ${sDot}`;
            dot.setAttribute('aria-hidden', 'true');
            badge.append(dot, document.createTextNode(sLabel));

            top.append(num, badge);

            const desc = document.createElement('p');
            desc.className = 'font-label text-[13px] font-medium text-on-surface';
            desc.textContent = rep.description;

            const meta = document.createElement('span');
            meta.className = 'meta';
            meta.textContent = `${rep.categoryShort} · ${rep.confirmationsCount} konfirmasi · Buka Tiket →`;

            a.append(top, desc, meta);
            listEl.appendChild(a);
        });
    };

    const selectRoomInPlace = (data) => {
        if (!data) return;
        syncPinHighlights(data.id);

        if (adminInspector) {
            applyWaveTone($('[data-fp-wave]', adminInspector), data.pinTone);
            const codeEl = $('[data-fp-code]', adminInspector);
            const nameEl = $('[data-fp-name]', adminInspector);
            const locEl = $('[data-fp-location]', adminInspector);
            const pinLbl = $('[data-fp-pin-label]', adminInspector);
            const qrWrap = $('[data-fp-qr]', adminInspector);
            const printedEl = $('[data-fp-printed]', adminInspector);
            const pinTxt = $('[data-fp-pin-text]', adminInspector);
            const noteEl = $('[data-fp-location-note]', adminInspector);
            const condEl = $('[data-fp-condition]', adminInspector);
            const printInput = $('[data-fp-print-room]', adminInspector);
            const editLink = $('[data-fp-edit-link]', adminInspector);
            const resetForm = $('[data-fp-reset-form]', adminInspector);

            if (codeEl) codeEl.textContent = data.code;
            if (nameEl) nameEl.textContent = data.name;
            if (locEl) locEl.textContent = data.location;
            if (pinLbl) pinLbl.textContent = data.pinLabel;
            if (printedEl) printedEl.textContent = data.printedText;
            if (pinTxt) {
                pinTxt.textContent = data.hasPin
                    ? `Pin: X ${Number(data.x).toFixed(1)}% · Y ${Number(data.y).toFixed(1)}%`
                    : 'Pin belum ditempatkan';
            }
            if (noteEl) noteEl.textContent = data.locationNote || 'Belum diisi';
            if (condEl) condEl.textContent = `${data.conditionLabel} (${data.openCount})`;
            if (printInput) printInput.value = String(data.id);
            if (editLink) editLink.href = data.editUrl;
            if (resetForm) resetForm.action = data.resetUrl;

            const tpl = document.getElementById(`fp-qr-${data.id}`);
            if (qrWrap && tpl) {
                qrWrap.innerHTML = '';
                qrWrap.appendChild(tpl.content.cloneNode(true));
            }
        }

        if (adminEditor && isEdit) {
            const saveForm = $('[data-fp-save-form]', adminEditor);
            const clearForm = $('[data-fp-clear-form]', adminEditor);
            const targetCode = $('[data-fp-target-code]', adminEditor);

            if (saveForm) saveForm.action = data.saveUrl;
            if (targetCode) targetCode.textContent = `Target: ${data.code}`;
            if (inputNote) inputNote.value = data.locationNote || '';
            if (clearForm) {
                clearForm.hidden = !data.hasPin;
                clearForm.action = data.clearUrl;
            }

            if (data.hasPin) {
                if (newPin) newPin.hidden = true;
                activePin = $(`[data-pin-id="${data.id}"]`, canvas);
                updateMarker(Number(data.x), Number(data.y));
            } else {
                activePin = newPin;
                if (newPinLabel) newPinLabel.textContent = `PIN BARU: ${data.code}`;
                updateMarker(50, 50);
            }
        }

        if (techInspector) {
            applyWaveTone($('[data-fp-wave]', techInspector), data.conditionTone);
            const codeEl = $('[data-fp-code]', techInspector);
            const nameEl = $('[data-fp-name]', techInspector);
            const locEl = $('[data-fp-location]', techInspector);
            const condLbl = $('[data-fp-condition-label]', techInspector);
            const coordsEl = $('[data-fp-coords]', techInspector);
            const noteEl = $('[data-fp-location-note]', techInspector);
            const qrStatusEl = $('[data-fp-qr-status]', techInspector);
            const openCountEl = $('[data-fp-open-count]', techInspector);
            const openListEl = $('[data-fp-open-list]', techInspector);

            if (codeEl) codeEl.textContent = data.code;
            if (nameEl) nameEl.textContent = data.name;
            if (locEl) locEl.textContent = data.location;
            if (condLbl) condLbl.textContent = data.conditionLabel;
            if (coordsEl) {
                coordsEl.textContent = data.hasPin
                    ? `X ${Number(data.x).toFixed(1)}% · Y ${Number(data.y).toFixed(1)}%`
                    : 'Belum dipetakan Admin';
            }
            if (noteEl) noteEl.textContent = data.locationNote || 'Belum ada catatan';
            if (qrStatusEl) qrStatusEl.textContent = data.qrPinLabel;
            if (openCountEl) openCountEl.textContent = String((data.openReports || []).length);
            renderTechReports(openListEl, data.openReports || []);
        }
    };

    $$('[data-fp-select]').forEach((el) => {
        el.addEventListener('click', (e) => {
            if (e.metaKey || e.ctrlKey || e.shiftKey || e.altKey || e.button !== 0) return;
            let data = null;
            try {
                data = JSON.parse(el.dataset.fpRoom || 'null');
            } catch {}
            if (!data) return;
            e.preventDefault();
            selectRoomInPlace(data);
            if (el.href) {
                try {
                    window.history.replaceState(null, '', el.href);
                } catch {}
            }
        });
    });

    let scale = 1;
    const zoomLabel = $('[data-map-zoom-label]');
    $$('[data-map-zoom]').forEach((btn) => {
        btn.addEventListener('click', () => {
            scale = btn.dataset.mapZoom === 'in' ? Math.min(1.6, scale + 0.15) : Math.max(0.85, scale - 0.15);
            canvas.style.transform = `scale(${scale.toFixed(2)})`;
            if (zoomLabel) zoomLabel.textContent = `${Math.round(scale * 100)}%`;
        });
    });
}

document.addEventListener('DOMContentLoaded', () => {
    setupThemeToggle();
    startStopwatches();
    setupDialogs();
    setupBuildingRoomSelect();
    setupDuplicateHint();
    setupSymptomChips();
    setupReportValidation();
    setupSubmitting();
    setupRequireFile();
    setupCounters();
    setupPasswordToggle();
    setupCopy();
    setupDemoFill();
    setupMenu();
    setupPrint();
    setupRequireChecked();
    setupCameraCapture();
    setupScanner();
    setupPhotoLightbox();
    setupQueuePreview();
    setupStickerPreview();
    setupFloorPlan();
});
