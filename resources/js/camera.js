/* Pilihan kamera belakang untuk memindai QR dari dekat.
   Android: Chrome kadang membuka lensa ultra-wide tanpa autofokus; kamera utama berlabel "camera2 0, facing back".
   iPhone 13 Pro ke atas: lensa utama tidak bisa fokus di bawah ~20 cm, sedangkan kamera gabungan
   (Back Triple / Back Dual Wide Camera) pindah sendiri ke lensa makro saat HP didekatkan. */
const PREFERRED = [/^camera2 0, facing back$/i, /back triple camera/i, /back dual wide camera/i];

export const backCameras = (devices) =>
    devices.filter((d) => d.kind === 'videoinput' && !/front|depan|facing user/i.test(d.label));

/* deviceId kamera yang lebih cocok, atau null bila kamera sekarang sudah yang terbaik / tidak dikenali. */
export function pickBackCamera(devices, currentId) {
    const cams = backCameras(devices);
    for (const re of PREFERRED) {
        const cam = cams.find((d) => re.test(d.label));
        if (cam) return cam.deviceId === currentId ? null : cam.deviceId;
    }
    return null;
}

/* Kamera belakang berikutnya untuk tombol Ganti kamera, berputar ke awal setelah yang terakhir. */
export function nextCamera(devices, currentId) {
    const cams = backCameras(devices);
    if (cams.length < 2) return null;
    return cams[(cams.findIndex((d) => d.deviceId === currentId) + 1) % cams.length].deviceId;
}
