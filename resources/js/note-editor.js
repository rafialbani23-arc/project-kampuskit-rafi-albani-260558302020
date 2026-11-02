export function characterCount(value) {
    return Array.from(value).length;
}

export function noteEditor() {
    return {
        visibility: 'private',
        titleLength: 0,
        contentLength: 0,
        init() {
            this.visibility = this.$el.querySelector('[name="visibility"]').value;
            this.updateCounts();
        },
        updateCounts() {
            this.titleLength = characterCount(this.$el.querySelector('[name="title"]').value);
            this.contentLength = characterCount(this.$el.querySelector('[name="content"]').value);
        },
        get privacyMessage() {
            return this.visibility === 'public'
                ? 'Publik: pengguna KampusKit yang login dapat membaca. Hanya kamu yang dapat mengedit atau menghapus.'
                : 'Private: isi catatan hanya dapat dibaca olehmu.';
        },
    };
}
