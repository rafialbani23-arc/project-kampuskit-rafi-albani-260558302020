@php
    $livewireForm = $livewireForm ?? ($livewireEdit ?? false);
    $selectValues = $livewireForm ? ['priority' => $priority, 'status' => $status] : ['priority' => $task->priority, 'status' => $task->status];
    $values = collect($selectValues)->map(fn ($value, $name) => is_scalar($livewireForm ? $value : old($name, $value)) ? (string) ($livewireForm ? $value : old($name, $value)) : '');
@endphp
<x-editor.errors subject="Tugas" />
<div class="editor-card-body">
    <section aria-labelledby="task-content-heading"><p class="workspace-eyebrow">THE NEXT SMALL STEP</p><h2 id="task-content-heading">Tentang tugasmu</h2><p class="editor-section-copy">Beri nama yang jelas, lalu tambahkan detail yang membantumu memulai.</p>
        <div class="editor-fields">
            <x-editor.field name="title" :wire:model="$livewireForm ? 'title' : null" :old-input="!$livewireForm" label="Judul tugas" :value="$livewireForm ? $title : $task->title" :required="true" maxlength="255" autofocus placeholder="Contoh: Ringkasan materi pertemuan 5" />
            <x-editor.field name="description" :wire:model="$livewireForm ? 'description' : null" :old-input="!$livewireForm" label="Deskripsi" type="textarea" :value="$livewireForm ? $description : $task->description" rows="6" placeholder="Tuliskan instruksi, langkah kerja, atau hal yang perlu diingat..." />
        </div>
    </section>
    <section class="editor-planning" aria-labelledby="task-planning-heading"><p class="workspace-eyebrow">A LITTLE STRUCTURE</p><h2 id="task-planning-heading">Atur langkahnya</h2><p class="editor-section-copy">Tentukan prioritas dan progres. Deadline dapat dilengkapi nanti.</p>
        <div class="editor-fields">
            <x-editor.field name="deadline" :wire:model="$livewireForm ? 'deadline' : null" :old-input="!$livewireForm" label="Deadline" type="date" :value="$livewireForm ? $deadline : $task->deadline?->format('Y-m-d')" hint="Kosongkan jika tugas belum memiliki batas waktu." />
            <x-editor.field name="priority" :wire:model="$livewireForm ? 'priority' : null" label="Prioritas" type="select" :required="true">@foreach(['low' => 'Rendah', 'medium' => 'Sedang', 'high' => 'Tinggi'] as $value => $label)<option value="{{ $value }}" @selected($values['priority'] === $value)>{{ $label }}</option>@endforeach</x-editor.field>
            <x-editor.field name="status" :wire:model="$livewireForm ? 'status' : null" label="Status" type="select" :required="true">@foreach(['todo' => 'Belum dikerjakan', 'in_progress' => 'Sedang dikerjakan', 'done' => 'Selesai'] as $value => $label)<option value="{{ $value }}" @selected($values['status'] === $value)>{{ $label }}</option>@endforeach</x-editor.field>
        </div>
    </section>
</div>
<x-editor.actions :loading-action="$livewireForm ? 'save' : null" :label="$submitLabel" :cancel="$task->exists ? route('tasks.show', $task) : route('tasks.index')" />
