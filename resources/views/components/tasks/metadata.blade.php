@props(['task'])
@php
    $priorities = ['low' => 'Rendah', 'medium' => 'Sedang', 'high' => 'Tinggi'];
    $deadlineDate = $task->deadline?->toDateString();
    $today = now('Asia/Jakarta')->toDateString();
    $deadlineState = !$deadlineDate ? 'none' : ($task->status === 'done' ? 'completed' : ($deadlineDate < $today ? 'overdue' : ($deadlineDate === $today ? 'today' : 'upcoming')));
    $deadlineLabels = ['overdue' => 'Terlambat — deadline sudah terlewat.', 'today' => 'Deadline hari ini.', 'upcoming' => 'Deadline mendatang.', 'completed' => 'Tugas selesai.', 'none' => ''];
    $statuses = ['todo' => 'Belum dikerjakan', 'in_progress' => 'Sedang dikerjakan', 'done' => 'Selesai'];
@endphp
<dl class="task-detail-metadata">
    <div><dt>Status</dt><dd><span class="task-detail-badge status-{{ $task->status }}" data-task-status="{{ $task->status }}"><x-icon :name="$task->status === 'done' ? 'check' : 'clock'" size="14" />{{ $statuses[$task->status] ?? $task->status }}</span></dd></div>
    <div><dt>Prioritas</dt><dd><span class="task-detail-badge priority-{{ $task->priority }}" data-task-priority="{{ $task->priority }}">{{ $priorities[$task->priority] ?? $task->priority }}</span></dd></div>
    <div class="task-detail-deadline"><dt><x-icon name="calendar" size="15" />Deadline</dt><dd>@if($task->deadline)<time datetime="{{ $task->deadline->toDateString() }}">{{ $task->deadline->locale('id')->translatedFormat('l, d F Y') }}</time>@else<span class="task-detail-no-deadline">Belum ditentukan</span>@endif@if($deadlineDate)<p class="task-detail-deadline-note deadline-{{ $deadlineState }}" data-deadline-state="{{ $deadlineState }}">{{ $deadlineLabels[$deadlineState] }}</p>@endif</dd></div>
</dl>
