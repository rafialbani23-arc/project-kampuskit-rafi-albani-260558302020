export function registerTaskFilterRequests(Livewire, emit = name => window.dispatchEvent(new CustomEvent(name))) {
    Livewire.interceptMessage(({ message, onSend, onFailure, onError, onSuccess, onFinish }) => {
        if (message.component.name !== 'task-filters') return;
        let started = false;
        onSend(() => {
            if (!started) emit('task-filter-started');
            started = true;
        });
        onError(() => emit('task-filter-failed'));
        onFailure(() => emit('task-filter-failed'));
        onSuccess(({ payload, onRender }) => onRender(() => {
            if (!payload.effects?.dispatches?.some(event => event.name === 'task-filter-results')) emit('task-filter-failed');
        }));
        onFinish(() => { if (started) { started = false; emit('task-filter-settled'); } });
    });
}
