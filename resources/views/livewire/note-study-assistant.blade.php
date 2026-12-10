<section class="study-assistant" aria-labelledby="study-assistant-title">
    <header class="study-assistant-header">
        <p class="workspace-eyebrow">BELAJAR DENGAN AI</p>
        <h2 id="study-assistant-title">Asisten belajar</h2>
        <p>Pahami catatan ini lewat ringkasan, penjelasan sederhana, atau latihan soal.</p>
    </header>
    @unless($configured)
        <p class="study-assistant-notice" role="status">Koneksi AI belum aktif. Pengelola perlu memasang API key sebelum fitur ini bisa digunakan.</p>
    @endunless
    <form wire:submit="generate" class="study-assistant-form">
        <fieldset wire:loading.attr="disabled" wire:target="generate" @disabled(!$configured)>
            <div class="study-assistant-controls">
                <div class="study-assistant-field">
                    <label for="study-mode-{{ $noteId }}">Apa yang ingin kamu buat?</label>
                    <select id="study-mode-{{ $noteId }}" wire:model.live="mode" @disabled(!$configured) wire:loading.attr="disabled" wire:target="generate">
                        <option value="summary">Ringkasan catatan</option>
                        <option value="explain">Penjelasan sederhana</option>
                        <option value="quiz">5 soal latihan</option>
                    </select>
                    @error('mode')<p class="study-assistant-error" role="alert">Pilih jenis bantuan yang tersedia.</p>@enderror
                </div>
                <button type="submit" class="study-assistant-submit"><span wire:loading.remove wire:target="generate">Buat dengan AI</span><span wire:loading wire:target="generate">Sedang membuat…</span></button>
            </div>
            <label class="study-assistant-consent" for="study-consent-{{ $noteId }}">
                <input id="study-consent-{{ $noteId }}" type="checkbox" wire:model="consent" aria-describedby="study-privacy-{{ $noteId }}">
                <span>Saya setuju mengirim judul, mata kuliah, dan isi catatan ini ke {{ $provider }} untuk diproses.</span>
            </label>
            @if($gemini)<p class="study-assistant-hint">Pada layanan gratis Gemini, materi dapat digunakan Google untuk meningkatkan produknya. Hindari mengirim informasi sensitif.</p>@endif
            @error('consent')<p class="study-assistant-error" role="alert">{{ $message }}</p>@enderror
        </fieldset>
        <p id="study-privacy-{{ $noteId }}" class="study-assistant-hint">Hasil tidak mengubah catatan asli dan tidak disimpan di koleksi. Maksimal 20.000 karakter per catatan dan 10 permintaan per jam.</p>
        @error('assistant')<p class="study-assistant-error" role="alert">{{ $message }}</p>@enderror
        @error('content')<p class="study-assistant-error" role="alert">{{ $message }}</p>@enderror
        <p wire:loading wire:target="generate" role="status" class="study-assistant-hint">AI sedang membaca catatan. Proses ini dapat memerlukan sekitar satu menit.</p>
    </form>
    <div wire:loading.remove wire:target="generate">
        @if($result)
            <article class="study-assistant-result" aria-live="polite">
                <p class="workspace-eyebrow">{{ match($mode) { 'quiz' => 'LATIHAN SOAL', 'explain' => 'PENJELASAN SEDERHANA', default => 'RINGKASAN CATATAN' } }} · HASIL AI</p>
                <h3>{{ $result['title'] }}</h3>
                @if(count($result['questions']))
                    <p class="study-assistant-text">Jawab lima pertanyaan berikut, lalu buka jawaban untuk memeriksa pemahamanmu.</p>
                @else
                    <p class="study-assistant-text">{{ $result['content'] }}</p>
                @endif
                @if(count($result['questions']))
                    <ol class="study-assistant-questions">
                        @foreach($result['questions'] as $question)
                            <li wire:key="study-question-{{ $loop->index }}-{{ md5($question['question']) }}">
                                <p>{{ $question['question'] }}</p>
                                <details><summary>Lihat jawaban dan pembahasan</summary><p class="study-assistant-text">{{ $question['answer'] }}</p><p class="study-assistant-text study-assistant-hint">{{ $question['explanation'] }}</p></details>
                            </li>
                        @endforeach
                    </ol>
                @endif
                <p class="study-assistant-hint">AI dapat keliru. Cocokkan kembali fakta dan jawaban dengan materi kuliah. Hasil akan hilang saat halaman dimuat ulang.</p>
            </article>
        @endif
    </div>
</section>
