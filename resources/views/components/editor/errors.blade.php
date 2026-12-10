@props(['subject' => 'Data'])
@if($errors->any())<div role="alert" class="editor-error-summary"><p>{{ $subject }} belum disimpan. Periksa kembali kolom yang ditandai.</p><ul>@foreach($errors->all() as $message)<li>{{ $message }}</li>@endforeach</ul></div>@endif
