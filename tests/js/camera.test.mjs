import assert from 'node:assert/strict';
import { backCameras, nextCamera, pickBackCamera } from '../../resources/js/camera.js';
const cam = (deviceId, label) => ({ kind: 'videoinput', deviceId, label });
// Samsung: Chrome membuka ultra-wide (camera2 2), kamera utama camera2 0.
const samsung = [cam('f', 'camera2 1, facing front'), cam('uw', 'camera2 2, facing back'), cam('main', 'camera2 0, facing back'), { kind: 'audioinput', deviceId: 'mic', label: 'mic' }];
assert.equal(pickBackCamera(samsung, 'uw'), 'main');
assert.equal(pickBackCamera(samsung, 'main'), null);
assert.deepEqual(backCameras(samsung).map((d) => d.deviceId), ['uw', 'main']);
// iPhone Pro: kamera gabungan dipilih daripada lensa utama.
const iphone = [cam('f', 'Front Camera'), cam('wide', 'Back Camera'), cam('uw', 'Back Ultra Wide Camera'), cam('tri', 'Back Triple Camera'), cam('dw', 'Back Dual Wide Camera')];
assert.equal(pickBackCamera(iphone, 'wide'), 'tri');
// Label tidak dikenal (bahasa lain, laptop): tidak diganti otomatis.
assert.equal(pickBackCamera([cam('a', 'Kamera Belakang'), cam('b', 'Kamera Depan')], 'a'), null);
assert.equal(pickBackCamera([cam('w', 'Integrated Webcam')], 'w'), null);
// Ganti kamera berputar di kamera belakang saja.
assert.equal(nextCamera(samsung, 'uw'), 'main');
assert.equal(nextCamera(samsung, 'main'), 'uw');
assert.equal(nextCamera(samsung, 'tidak-ada'), 'uw');
assert.equal(nextCamera([cam('w', 'Integrated Webcam')], 'w'), null);
console.log('camera.js: semua cek lolos');
