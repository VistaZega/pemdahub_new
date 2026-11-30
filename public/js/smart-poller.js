/**
 * PembdaHUB Smart Meeting Poller
 *
 * Mengurangi beban server Hostinger secara drastis:
 * - Jeda total saat tab tersembunyi (visibilitychange)
 * - Backoff adaptif: interval naik kalau state tidak berubah
 * - Langsung cepat kembali kalau tab aktif atau ada interaksi
 *
 * Pemakaian (ganti setInterval lama):
 *   const poller = new SmartPoller(syncFunction, { base: 3500, max: 15000 });
 *   poller.start();  // otomatis jeda/resume saat tab hidden/visible
 *   poller.nudge();  // panggil saat user kirim chat/angkat tangan → langsung sync
 *   poller.stop();   // saat keluar meeting
 */
class SmartPoller {
    constructor(fn, opts = {}) {
        this.fn = fn;                           // async function yang dipanggil
        this.base = opts.base || 3500;          // interval minimum (ms)
        this.max = opts.max || 15000;           // interval maksimum saat idle
        this.step = opts.step || 1500;          // kenaikan per siklus tanpa perubahan
        this.current = this.base;               // interval saat ini
        this.timer = null;
        this.running = false;
        this.lastHash = null;                   // hash terakhir dari server
        this.paused = false;

        // Jeda saat tab tersembunyi
        this._onVisibility = () => {
            if (document.hidden) {
                this._pause();
            } else {
                this._resume();
            }
        };
    }

    start() {
        if (this.running) return;
        this.running = true;
        this.current = this.base;
        document.addEventListener('visibilitychange', this._onVisibility);
        this._tick();
    }

    stop() {
        this.running = false;
        clearTimeout(this.timer);
        this.timer = null;
        document.removeEventListener('visibilitychange', this._onVisibility);
    }

    /** Panggil saat user melakukan aksi (chat, hand, poll) → langsung sync & reset interval */
    nudge() {
        if (!this.running) return;
        this.current = this.base;
        clearTimeout(this.timer);
        this._tick();
    }

    /** Callback setelah sync selesai: panggil dengan hash dari respons server */
    onResponse(hash) {
        if (hash && hash === this.lastHash) {
            // State tidak berubah → naikkan interval (backoff)
            this.current = Math.min(this.current + this.step, this.max);
        } else {
            // State berubah → kembali ke interval cepat
            this.current = this.base;
        }
        this.lastHash = hash;
    }

    _pause() {
        this.paused = true;
        clearTimeout(this.timer);
        this.timer = null;
    }

    _resume() {
        if (!this.running) return;
        this.paused = false;
        this.current = this.base; // langsung cepat saat kembali
        this._tick();
    }

    _tick() {
        if (!this.running || this.paused) return;
        clearTimeout(this.timer);
        this.timer = setTimeout(async () => {
            try {
                await this.fn();
            } catch (e) {
                console.warn('[SmartPoller] sync error:', e);
                // Error → backoff lebih agresif
                this.current = Math.min(this.current + this.step * 2, this.max);
            }
            this._tick();
        }, this.current);
    }
}

// Ekspor global agar bisa dipakai di Blade inline scripts
window.SmartPoller = SmartPoller;
