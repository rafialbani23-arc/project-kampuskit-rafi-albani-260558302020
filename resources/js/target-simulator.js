const decimal = (value) => typeof value === 'string' && /^-?\d+\.\d{2}$/.test(value);
export const validTarget = (value) => typeof value === 'string' && /^(?:[0-3](?:\.\d{0,2})?|4(?:\.0{0,2})?)$/.test(value);
export const validCredits = (value) => /^\d+$/.test(String(value)) && Number(value) >= 1 && Number(value) <= 24;

export function validSimulation(data, snapshot) {
    const statuses = snapshot.mode === 'cumulative' ? ['achievable', 'already_secured', 'impossible']
        : ['achievable', 'already_secured', 'impossible', 'empty', 'no_remaining_credits'];
    const terminal = ['empty', 'no_remaining_credits'].includes(data?.status);
    return data && data.mode === snapshot.mode && data.semester_id === snapshot.semesterId
        && data.target_gpa === snapshot.target && statuses.includes(data.status)
        && (data.current_gpa === null || decimal(data.current_gpa))
        && Number.isInteger(data.current_credits) && data.current_credits >= 0
        && Number.isInteger(data.planned_credits) && data.planned_credits >= 0
        && (snapshot.mode !== 'cumulative' || data.planned_credits === snapshot.credits)
        && (terminal ? data.required_average === null : decimal(data.required_average))
        && [data.minimum_possible, data.maximum_possible, data.effective_minimum_average].every(value => value === null || decimal(value))
        && typeof data.message === 'string' && typeof data.recommendations?.message === 'string';
}

export function targetSimulator(initial, options = {}) {
    return {
        mode: initial.mode,
        target: '3.50',
        sliderTarget: '3.50',
        credits: '18',
        semesterId: initial.semesterId === null ? '' : String(initial.semesterId ?? ''),
        semesters: initial.semesters ?? [],
        result: null,
        busy: false,
        state: 'idle',
        error: '',
        version: 0,
        timer: null,
        controller: null,
        init() { this.queue(); },
        destroy() { this.invalidate(); },
        get selectedSemester() { return this.semesters.find(item => String(item.id) === String(this.semesterId)) ?? null; },
        get targetValid() { return validTarget(this.target); },
        get creditsValid() { return validCredits(this.credits); },
        get targetLabel() { return validTarget(this.target) ? Number(this.target).toFixed(2) : '—'; },
        get statusLabel() {
            return ({ achievable: 'Target Memungkinkan', already_secured: 'Target Sudah Aman', impossible: 'Target Tidak Memungkinkan',
                empty: 'Semester Belum Memiliki Mata Kuliah', no_remaining_credits: 'Tidak Ada SKS Tersisa' })[this.result?.status] ?? '';
        },
        targetInput(value) {
            this.target = String(value);
            if (validTarget(this.target)) this.sliderTarget = this.target;
            this.queue();
        },
        normalizeTarget() {
            if (validTarget(this.target)) this.target = this.sliderTarget = Number(this.target).toFixed(2);
        },
        creditsInput(value) { this.credits = String(value); this.queue(); },
        selectSemester(value) { this.semesterId = String(value); this.queue(); },
        invalidate() {
            clearTimeout(this.timer);
            this.timer = null;
            this.version++;
            this.controller?.abort();
            this.controller = null;
            this.result = null;
            this.busy = false;
            this.error = '';
        },
        validate() {
            if (!validTarget(this.target)) {
                this.error = 'Masukkan target 0.00–4.00 dengan maksimal dua angka desimal.';
                this.state = 'invalid'; return false;
            }
            if (this.mode === 'cumulative' && !validCredits(this.credits)) {
                this.error = 'Rencana SKS harus bilangan bulat antara 1 dan 24.';
                this.state = 'invalid'; return false;
            }
            if (this.mode === 'semester' && !this.selectedSemester) {
                this.state = 'idle'; return false;
            }
            return true;
        },
        queue() {
            this.invalidate();
            if (!this.validate()) return;
            this.state = 'waiting';
            const version = this.version;
            this.timer = setTimeout(() => this.execute(version), options.debounce ?? 350);
        },
        runNow() {
            this.invalidate();
            if (!this.validate()) return;
            return this.execute(this.version);
        },
        async execute(version) {
            if (version !== this.version) return;
            const snapshot = { mode: this.mode, target: Number(this.target).toFixed(2),
                semesterId: this.mode === 'semester' ? this.selectedSemester.id : null, credits: Number(this.credits) };
            const endpoint = this.mode === 'semester' ? this.selectedSemester.endpoint : initial.endpoint;
            const controller = new AbortController();
            this.controller = controller;
            this.busy = true; this.state = 'loading';
            let timedOut = false;
            const timeout = setTimeout(() => { timedOut = true; controller.abort(); }, options.timeout ?? 15000);
            try {
                const token = options.csrfToken ?? document.querySelector('meta[name="csrf-token"]')?.content;
                if (!token) throw new Error('Sesi tidak tersedia. Muat ulang halaman.');
                const response = await (options.fetcher ?? fetch)(endpoint, {
                    method: 'POST', credentials: 'same-origin', signal: controller.signal,
                    headers: { Accept: 'application/json', 'Content-Type': 'application/json', 'X-CSRF-TOKEN': token },
                    body: JSON.stringify({ target_gpa: snapshot.target, ...(this.mode === 'cumulative' ? { planned_credits: snapshot.credits } : {}) }),
                });
                if (version !== this.version) return;
                if (!response.ok) {
                    const messages = { 401: 'Sesi berakhir. Silakan login kembali.', 403: 'Kamu tidak diizinkan mengakses simulasi ini.',
                        404: 'Semester tidak tersedia. Muat ulang halaman.', 419: 'Sesi kedaluwarsa. Muat ulang halaman.',
                        422: 'Input ditolak server. Periksa target dan SKS, lalu coba lagi.' };
                    throw new Error(messages[response.status] ?? 'Simulasi gagal diproses. Silakan coba lagi.');
                }
                const payload = await response.json();
                if (version !== this.version) return;
                if (!validSimulation(payload?.data, snapshot)) throw new Error('Respons server tidak sesuai. Silakan coba lagi.');
                this.result = payload.data;
                this.state = 'success';
            } catch (error) {
                if (version !== this.version) return;
                this.result = null;
                this.state = 'error';
                this.error = timedOut ? 'Server belum merespons. Silakan coba lagi.'
                    : error.name === 'AbortError' ? 'Simulasi dibatalkan. Silakan coba lagi.'
                        : error instanceof TypeError ? 'Koneksi terputus. Periksa koneksi dan coba lagi.'
                            : error instanceof SyntaxError ? 'Respons server tidak valid. Silakan coba lagi.' : error.message;
            } finally {
                clearTimeout(timeout);
                if (version === this.version) { this.busy = false; this.controller = null; }
            }
        },
    };
}
