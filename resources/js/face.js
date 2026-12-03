// Deteksi wajah di perangkat siswa (MediaPipe BlazeFace). Video tidak dikirim ke server;
// hanya saat wajah hilang/tertutup atau ada >1 wajah selama HOLD_MS, onIncident() dipanggil (lalu difoto).
import { FaceDetector, FilesetResolver } from '@mediapipe/tasks-vision';

const BASE = '/vendor/mediapipe';
const HOLD_MS = 3000;      // kondisi harus bertahan selama ini sebelum dianggap kejadian
const CHECK_MS = 700;      // jarak antar pemeriksaan
const MIN_SCORE = 0.75; // wajah asli biasanya > 0.85; pola/benda acak bisa ~0.6
const REPEAT_MS = 20000;   // kejadian yang sama berlanjut → foto lagi paling cepat tiap 20 detik

export async function startFaceWatch({ video, onIncident, onStatus, isActive }) {
    const files = await FilesetResolver.forVisionTasks(BASE);
    const detector = await FaceDetector.createFromOptions(files, {
        baseOptions: { modelAssetPath: `${BASE}/blaze_face_short_range.tflite`, delegate: 'CPU' },
        runningMode: 'VIDEO',
        minDetectionConfidence: 0.3,
    });

    let state = 'ok', since = 0, lastReport = { wajah_hilang: 0, wajah_ganda: 0 }, reported = false;
    const timer = setInterval(() => {
        if (!isActive()) return;
        if (!video.videoWidth || video.readyState < 2) return;
        let faces = 0;
        let dets;
        try { dets = detector.detectForVideo(video, performance.now()).detections; } catch { return; }
        faces = dets.filter((d) => (d.categories[0]?.score ?? 1) >= MIN_SCORE).length;
        const now = Date.now();
        const next = faces === 0 ? 'wajah_hilang' : faces > 1 ? 'wajah_ganda' : 'ok';
        if (next !== state) { state = next; since = now; reported = false; onStatus?.(state); }
        if (state === 'ok' || now - since < HOLD_MS) return;
        if (!reported || now - lastReport[state] >= REPEAT_MS) {
            reported = true; lastReport[state] = now;
            onIncident(state, faces);
        }
    }, CHECK_MS);

    return () => { clearInterval(timer); detector.close(); };
}
