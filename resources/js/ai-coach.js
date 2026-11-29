/*
 * FITWIZZ multimodal AI coach — browser side.
 * Exposes Alpine factories used by Livewire components (Alpine itself ships with Livewire):
 *   x-data="fitwizzVoiceCoach(...)"  floating mic orb (MediaRecorder → 16 kHz mono WAV → Livewire upload)
 *   x-data="fitwizzBodyScan(...)"    guided camera capture with spoken instructions + countdown
 *   fitwizzCompressImage(file)       client-side JPEG downscale before upload
 *   fitwizzSpeak(text, lang)         Web Speech synthesis (natural voice when the OS provides one)
 */

const TARGET_RATE = 16000;
const MAX_RECORD_SECONDS = 60;

/* ------------------------------------------------------------------ speech output */

function pickVoice(lang) {
    const voices = window.speechSynthesis?.getVoices?.() ?? [];
    const want = lang === 'ar' ? 'ar' : 'en';
    return voices.find((v) => v.lang?.toLowerCase().startsWith(want) && /natural|neural|online|google/i.test(v.name))
        ?? voices.find((v) => v.lang?.toLowerCase().startsWith(want))
        ?? null;
}

window.fitwizzSpeak = function (text, lang = 'ar', onEnd = null) {
    if (!text || !('speechSynthesis' in window)) {
        onEnd?.();
        return false;
    }
    window.speechSynthesis.cancel();
    const u = new SpeechSynthesisUtterance(text);
    u.lang = lang === 'ar' ? 'ar-SA' : 'en-US';
    const voice = pickVoice(lang);
    if (voice) u.voice = voice;
    u.rate = 1;
    u.onend = () => onEnd?.();
    u.onerror = () => onEnd?.();
    window.speechSynthesis.speak(u);
    return true;
};
// Voices load asynchronously in Chrome.
if ('speechSynthesis' in window) window.speechSynthesis.onvoiceschanged = () => {};

/* ------------------------------------------------------------------ audio → WAV */

function encodeWav(samples, sampleRate) {
    const buffer = new ArrayBuffer(44 + samples.length * 2);
    const view = new DataView(buffer);
    const write = (offset, str) => { for (let i = 0; i < str.length; i++) view.setUint8(offset + i, str.charCodeAt(i)); };
    write(0, 'RIFF'); view.setUint32(4, 36 + samples.length * 2, true); write(8, 'WAVE');
    write(12, 'fmt '); view.setUint32(16, 16, true); view.setUint16(20, 1, true); view.setUint16(22, 1, true);
    view.setUint32(24, sampleRate, true); view.setUint32(28, sampleRate * 2, true); view.setUint16(32, 2, true); view.setUint16(34, 16, true);
    write(36, 'data'); view.setUint32(40, samples.length * 2, true);
    let o = 44;
    for (let i = 0; i < samples.length; i++, o += 2) {
        const s = Math.max(-1, Math.min(1, samples[i]));
        view.setInt16(o, s < 0 ? s * 0x8000 : s * 0x7fff, true);
    }
    return new Blob([view], { type: 'audio/wav' });
}

async function blobToWav(blob) {
    const ctx = new (window.AudioContext || window.webkitAudioContext)();
    try {
        const decoded = await ctx.decodeAudioData(await blob.arrayBuffer());
        const length = Math.ceil(decoded.duration * TARGET_RATE);
        const offline = new OfflineAudioContext(1, length, TARGET_RATE);
        const src = offline.createBufferSource();
        src.buffer = decoded;
        src.connect(offline.destination);
        src.start(0);
        const rendered = await offline.startRendering();
        return encodeWav(rendered.getChannelData(0), TARGET_RATE);
    } finally {
        ctx.close?.();
    }
}

/* ------------------------------------------------------------------ images */

window.fitwizzCompressImage = function (fileOrBlob, maxSide = 1280, quality = 0.85, name = 'photo.jpg') {
    return new Promise((resolve) => {
        const img = new Image();
        const url = URL.createObjectURL(fileOrBlob);
        img.onload = () => {
            const scale = Math.min(1, maxSide / Math.max(img.width, img.height));
            const canvas = document.createElement('canvas');
            canvas.width = Math.round(img.width * scale);
            canvas.height = Math.round(img.height * scale);
            canvas.getContext('2d').drawImage(img, 0, 0, canvas.width, canvas.height);
            URL.revokeObjectURL(url);
            canvas.toBlob((b) => resolve(new File([b], name, { type: 'image/jpeg' })), 'image/jpeg', quality);
        };
        img.onerror = () => { URL.revokeObjectURL(url); resolve(fileOrBlob); };
        img.src = url;
    });
};

/* ------------------------------------------------------------------ voice orb */

window.fitwizzVoiceCoach = function (cfg = {}) {
    return {
        open: false,
        recording: false,
        busy: false,
        seconds: 0,
        level: 0,
        reply: '',
        replyError: false,
        speaking: false,
        unsupported: !(navigator.mediaDevices?.getUserMedia && window.MediaRecorder),
        denied: false,
        tts: true,
        _rec: null, _chunks: [], _stream: null, _timer: null, _raf: null, _analyser: null,

        init() {
            try { this.tts = localStorage.getItem('fitwizz.tts') !== '0'; } catch (e) { /* storage blocked */ }
        },

        toggleTts() {
            this.tts = !this.tts;
            try { localStorage.setItem('fitwizz.tts', this.tts ? '1' : '0'); } catch (e) { /* ignore */ }
            if (!this.tts) window.speechSynthesis?.cancel();
        },

        async toggle() {
            if (this.busy) return;
            this.recording ? this.stop() : await this.start();
        },

        async start() {
            if (this.unsupported) { this.open = true; return; }
            window.speechSynthesis?.cancel();
            try {
                this._stream = await navigator.mediaDevices.getUserMedia({ audio: { echoCancellation: true, noiseSuppression: true } });
            } catch (e) {
                this.denied = true; this.open = true; return;
            }
            this.denied = false;
            const type = ['audio/webm;codecs=opus', 'audio/ogg;codecs=opus', 'audio/mp4', ''].find((t) => !t || MediaRecorder.isTypeSupported(t));
            this._rec = new MediaRecorder(this._stream, type ? { mimeType: type } : undefined);
            this._chunks = [];
            this._rec.ondataavailable = (e) => e.data.size && this._chunks.push(e.data);
            this._rec.onstop = () => this.finish();
            this._rec.start();
            this.recording = true;
            this.seconds = 0;
            this._timer = setInterval(() => { if (++this.seconds >= MAX_RECORD_SECONDS) this.stop(); }, 1000);
            this.meter();
        },

        meter() {
            try {
                const ctx = new (window.AudioContext || window.webkitAudioContext)();
                const src = ctx.createMediaStreamSource(this._stream);
                this._analyser = ctx.createAnalyser();
                this._analyser.fftSize = 256;
                src.connect(this._analyser);
                const data = new Uint8Array(this._analyser.frequencyBinCount);
                const tick = () => {
                    if (!this.recording) { ctx.close?.(); return; }
                    this._analyser.getByteTimeDomainData(data);
                    let peak = 0;
                    for (const v of data) peak = Math.max(peak, Math.abs(v - 128));
                    this.level = Math.min(1, peak / 64);
                    this._raf = requestAnimationFrame(tick);
                };
                tick();
            } catch (e) { /* metering is optional */ }
        },

        stop() {
            clearInterval(this._timer);
            cancelAnimationFrame(this._raf);
            this.recording = false;
            this.level = 0;
            if (this._rec?.state === 'recording') this._rec.stop();
            this._stream?.getTracks().forEach((t) => t.stop());
        },

        cancel() {
            if (this._rec) this._rec.onstop = null;
            this.stop();
            this._chunks = [];
        },

        async finish() {
            if (!this._chunks.length || this.seconds < 1) { this._chunks = []; return; }
            this.busy = true;
            this.open = true;
            const raw = new Blob(this._chunks, { type: this._rec?.mimeType || 'audio/webm' });
            let file;
            try {
                file = new File([await blobToWav(raw)], 'voice.wav', { type: 'audio/wav' });
            } catch (e) {
                const ext = raw.type.includes('ogg') ? 'ogg' : raw.type.includes('mp4') ? 'm4a' : 'webm';
                file = new File([raw], 'voice.' + ext, { type: raw.type });
            }
            const secs = this.seconds;
            this.$wire.upload('audio', file,
                () => this.$wire.processAudio(secs, location.pathname).finally(() => { this.busy = false; }),
                () => { this.busy = false; this.showReply({ text: cfg.uploadError || 'Upload failed', error: true }); });
        },

        sendText() {
            if (this.busy || !this.$wire.text?.trim()) return;
            this.busy = true;
            this.$wire.sendText(location.pathname).finally(() => { this.busy = false; });
        },

        showReply(d) {
            this.reply = d.text || '';
            this.replyError = !!d.error;
            this.open = true;
            const go = () => { if (d.navigate) setTimeout(() => window.Livewire?.navigate ? Livewire.navigate(d.navigate) : (location.href = d.navigate), 300); };
            if (this.tts && this.reply) {
                this.speaking = true;
                const spoke = window.fitwizzSpeak(this.reply, d.lang, () => { this.speaking = false; });
                if (!spoke) this.speaking = false;
                // Navigate right away; speech keeps playing across wire:navigate (the orb is persisted).
                go();
            } else {
                go();
            }
        },

        mmss() {
            return `0:${String(this.seconds).padStart(2, '0')}`;
        },
    };
};

/* ------------------------------------------------------------------ body scan camera */

window.fitwizzBodyScan = function (cfg = {}) {
    return {
        views: cfg.views || ['front', 'side', 'back'],
        guide: cfg.guide || {},
        step: 0,
        stream: null,
        facing: 'user',
        countdown: 0,
        delay: 10,
        previews: {},
        uploading: null,
        cameraError: false,
        voice: true,
        _timer: null,

        init() {
            this._leave = () => this.destroy();
            document.addEventListener('livewire:navigating', this._leave, { once: true });
        },

        get view() { return this.views[this.step]; },
        get done() { return ['front', 'side'].every((v) => this.previews[v]); },

        async startCamera() {
            this.stopCamera();
            try {
                this.stream = await navigator.mediaDevices.getUserMedia({
                    video: { facingMode: this.facing, width: { ideal: 1280 }, height: { ideal: 1920 } }, audio: false,
                });
                this.$refs.video.srcObject = this.stream;
                await this.$refs.video.play();
                this.cameraError = false;
                this.say(this.guide.intro);
                setTimeout(() => this.say(this.guide[this.view]), 2500);
            } catch (e) {
                this.cameraError = true;
            }
        },

        stopCamera() {
            this.stream?.getTracks().forEach((t) => t.stop());
            this.stream = null;
            clearInterval(this._timer);
            this.countdown = 0;
        },

        flip() { this.facing = this.facing === 'user' ? 'environment' : 'user'; this.startCamera(); },

        say(text) { if (this.voice && text) window.fitwizzSpeak(text, cfg.lang || 'ar'); },

        go(i) { this.step = i; this.say(this.guide[this.view]); },

        shoot() {
            if (!this.stream || this.countdown) return;
            this.countdown = this.delay;
            this.say(this.guide.countdown);
            this._timer = setInterval(() => {
                this.countdown--;
                if (this.countdown <= 3 && this.countdown > 0 && this.voice && 'speechSynthesis' in window) {
                    window.fitwizzSpeak(String(this.countdown), cfg.lang || 'ar');
                }
                if (this.countdown <= 0) { clearInterval(this._timer); this.capture(); }
            }, 1000);
        },

        capture() {
            const v = this.$refs.video;
            const canvas = document.createElement('canvas');
            const scale = Math.min(1, 1280 / Math.max(v.videoWidth, v.videoHeight));
            canvas.width = Math.round(v.videoWidth * scale);
            canvas.height = Math.round(v.videoHeight * scale);
            const g = canvas.getContext('2d');
            if (this.facing === 'user') { g.translate(canvas.width, 0); g.scale(-1, 1); }
            g.drawImage(v, 0, 0, canvas.width, canvas.height);
            canvas.toBlob((b) => this.upload(new File([b], this.view + '.jpg', { type: 'image/jpeg' })), 'image/jpeg', 0.88);
            this.say(this.guide.captured);
        },

        async pick(e) {
            const f = e.target.files?.[0];
            if (f) this.upload(await window.fitwizzCompressImage(f, 1280, 0.88, this.view + '.jpg'));
            e.target.value = '';
        },

        upload(file) {
            const view = this.view;
            this.previews[view] = URL.createObjectURL(file);
            this.uploading = view;
            this.$wire.upload(view, file, () => {
                this.uploading = null;
                if (this.step < this.views.length - 1) this.go(this.step + 1);
                else this.say(this.guide.ready);
            }, () => { this.uploading = null; delete this.previews[view]; });
        },

        analyze() {
            this.stopCamera();
            this.say(this.guide.analyzing);
            this.$wire.analyze();
        },

        destroy() { this.stopCamera(); window.speechSynthesis?.cancel(); },
    };
};
