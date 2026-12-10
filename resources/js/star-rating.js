export function validScore(value) {
    return Number.isInteger(value) && value >= 1 && value <= 5;
}

export function validStatistics(value) {
    return value && Number.isInteger(value.total_ratings) && value.total_ratings >= 0
        && (value.total_ratings === 0 ? value.average_rating === null
            : Number.isFinite(value.average_rating) && value.average_rating >= 1 && value.average_rating <= 5)
        && (value.current_user_rating === null || (value.total_ratings > 0 && validScore(value.current_user_rating)));
}

export function starRating(initial, options = {}) {
    return {
        noteId: initial.noteId,
        endpoint: initial.endpoint,
        ratingId: initial.ratingId,
        savedRating: initial.statistics.current_user_rating,
        selectedRating: initial.statistics.current_user_rating,
        statistics: initial.statistics,
        canRate: initial.canRate,
        previewValue: 0,
        busy: false,
        message: '',
        error: '',
        get highlightedValue() {
            return this.previewValue || this.selectedRating || 0;
        },
        get averageLabel() {
            if (!this.statistics) return 'Statistik tidak tersedia';
            return this.statistics.total_ratings === 0 ? 'Belum ada penilaian' : `${this.statistics.average_rating.toFixed(1)} / 5`;
        },
        get totalLabel() {
            return this.statistics ? `${this.statistics.total_ratings} penilaian` : '';
        },
        get savedLabel() {
            return this.savedRating === null ? 'Kamu belum memberi rating.' : `Ratingmu tersimpan: ${this.savedRating} / 5.`;
        },
        get choiceLabel() {
            if (this.previewValue) return `Pratinjau: ${this.previewValue} / 5`;
            return this.selectedRating === null ? 'Pilih 1–5 bintang.' : `Pilihan sementara: ${this.selectedRating} / 5`;
        },
        preview(score) {
            if (!this.busy && this.canRate && validScore(score)) this.previewValue = score;
        },
        clearPreview() {
            this.previewValue = 0;
        },
        async save() {
            if (!this.canRate || this.busy || this.selectedRating === this.savedRating) return;
            if (!validScore(this.selectedRating)) {
                this.error = 'Pilih rating berupa bilangan bulat antara 1 dan 5.';
                return;
            }
            return this.mutate(false, this.selectedRating);
        },
        async remove() {
            if (!this.canRate || this.busy || this.ratingId === null) return;
            if (!(options.confirm ?? ((message) => window.confirm(message)))('Hapus penilaianmu untuk catatan ini?')) return;
            return this.mutate(true, null);
        },
        async mutate(removing, score) {
            if (this.busy || !this.canRate) return;
            const previousId = this.ratingId;
            const method = removing ? 'DELETE' : previousId === null ? 'POST' : 'PATCH';
            const url = previousId === null ? this.endpoint : `${this.endpoint}/${previousId}`;
            this.busy = true;
            this.error = '';
            this.message = removing ? 'Menghapus penilaian…' : 'Menyimpan penilaian…';
            this.clearPreview();
            const controller = new AbortController();
            const timeout = setTimeout(() => controller.abort(), options.timeout ?? 15000);
            try {
                const token = options.csrfToken ?? document.querySelector('meta[name="csrf-token"]')?.content;
                if (!token) throw new Error('Sesi tidak tersedia. Muat ulang halaman sebelum mencoba lagi.');
                const response = await (options.fetcher ?? fetch)(url, {
                    method, credentials: 'same-origin', signal: controller.signal,
                    headers: { Accept: 'application/json', 'Content-Type': 'application/json', 'X-CSRF-TOKEN': token },
                    ...(removing ? {} : { body: JSON.stringify({ rating: score }) }),
                });
                if (!response.ok) {
                    const messages = {
                        401: 'Sesi berakhir. Silakan login kembali.',
                        403: 'Kamu tidak diizinkan memberi atau mengubah rating catatan ini.',
                        404: 'Catatan atau rating tidak tersedia. Muat ulang halaman.',
                        419: 'Sesi kedaluwarsa. Muat ulang halaman dan coba lagi.',
                        422: 'Rating belum dapat disimpan. Muat ulang halaman untuk menyelaraskan penilaianmu.',
                    };
                    throw new Error(messages[response.status] ?? 'Penilaian gagal diproses. Coba lagi atau muat ulang halaman.');
                }
                const result = await response.json();
                const stats = result?.data?.statistics;
                if (removing && stats === null) {
                    // The backend allows withdrawal after a note becomes private; never invent new aggregates.
                    this.statistics = null;
                    this.ratingId = null;
                    this.savedRating = null;
                    this.selectedRating = null;
                    this.canRate = false;
                    this.message = 'Penilaian dihapus. Statistik tidak tersedia; muat ulang halaman.';
                    return;
                }
                if (!validStatistics(stats) || stats.current_user_rating !== (removing ? null : score)) {
                    throw new Error('Konfirmasi server tidak valid. Muat ulang halaman untuk memeriksa penilaian.');
                }
                if (!removing) {
                    const rating = result.data.rating;
                    if (!Number.isInteger(rating?.id) || rating.id < 1 || rating.note_id !== this.noteId
                        || rating.rating !== score || (previousId !== null && rating.id !== previousId) || stats.total_ratings < 1) {
                        throw new Error('Konfirmasi server tidak valid. Muat ulang halaman untuk memeriksa penilaian.');
                    }
                }
                // Commit stored score, ID and aggregates together only after the complete response is validated.
                this.statistics = { ...stats };
                this.ratingId = removing ? null : result.data.rating.id;
                this.savedRating = removing ? null : score;
                this.selectedRating = this.savedRating;
                this.message = removing ? 'Penilaian berhasil dihapus.' : `Rating ${score} / 5 berhasil disimpan.`;
            } catch (error) {
                this.selectedRating = this.savedRating;
                this.previewValue = 0;
                this.message = '';
                this.error = error.name === 'AbortError'
                    ? 'Server belum merespons. Nilai sebelumnya tetap ditampilkan; muat ulang untuk memastikan status terbaru.'
                    : error instanceof TypeError ? 'Koneksi terputus. Nilai sebelumnya tetap ditampilkan; muat ulang untuk memeriksa penilaian.'
                    : error instanceof SyntaxError ? 'Konfirmasi server tidak valid. Muat ulang halaman untuk memeriksa penilaian.' : error.message;
            } finally {
                clearTimeout(timeout);
                this.busy = false;
            }
        },
    };
}
