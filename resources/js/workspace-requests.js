// Transport feedback only; business rules and persisted state stay on the server.
export function registerWorkspaceRequests(Livewire, emit = detail => window.dispatchEvent(new CustomEvent('workspace-request-state', { detail }))) {
    const names = new Set(['resource-form', 'workspace-index', 'delete-record', 'note-rating', 'notification-center']);
    Livewire.interceptMessage(({ message, onSend, onFailure, onError }) => {
        if (!names.has(message.component.name) && !message.component.name.startsWith('campus.')) return;
        const id = message.component.id;
        onSend(() => emit({ id, error: '' }));
        const fail = () => emit({ id, error: 'Perubahan belum dapat dikonfirmasi. Periksa koneksi atau muat ulang halaman sebelum mencoba lagi.' });
        onError(fail);
        onFailure(fail);
    });
}
