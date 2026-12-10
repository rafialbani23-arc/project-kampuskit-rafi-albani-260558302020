@props(['resource' => null, 'recordId' => null, 'edit', 'back', 'destroy', 'editLabel', 'deleteLabel', 'backLabel', 'confirmation'])
<footer class="task-detail-actions">
    <div class="task-detail-primary-actions"><a href="{{ $edit }}" class="academic-secondary-button"><x-icon name="edit" size="16" />{{ $editLabel }}</a><a href="{{ $back }}" class="task-detail-back">{{ $backLabel }}</a></div>
    @if($resource)
        <livewire:delete-record :resource="$resource" :record-id="$recordId" :label="$deleteLabel" :confirmation="$confirmation" />
    @else
    <form method="POST" action="{{ $destroy }}" x-data @submit="if (!confirm(@js($confirmation))) $event.preventDefault()">
        @csrf
        @method('DELETE')
        <button type="submit" class="task-detail-delete">{{ $deleteLabel }}</button>
    </form>
    @endif
</footer>
