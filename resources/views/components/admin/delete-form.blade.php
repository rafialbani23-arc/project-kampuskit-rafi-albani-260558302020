@props(['action', 'label' => 'Hapus', 'confirmation' => 'Hapus data ini? Perubahan akan dicatat dalam riwayat.'])
<form method="POST" action="{{ $action }}" class="admin-delete-form" x-data="authSubmit" @submit="if (!confirm(@js($confirmation))) $event.preventDefault(); else submit($event)" @pageshow.window="reset()" @pagehide.window="reset()">
    @csrf @method('DELETE')
    <div class="editor-field"><label for="reason-{{ md5($action) }}">Alasan penghapusan</label><textarea id="reason-{{ md5($action) }}" name="reason" required minlength="3" maxlength="2000" rows="2" aria-describedby="reason-error-{{ md5($action) }}"></textarea>@error('reason')<p role="alert" id="reason-error-{{ md5($action) }}">{{ $message }}</p>@else<span id="reason-error-{{ md5($action) }}" class="editor-field-hint">Alasan akan dicatat dalam riwayat.</span>@enderror</div>
    <button class="academic-secondary-button" :disabled="submitting">{{ $label }}</button>
</form>
