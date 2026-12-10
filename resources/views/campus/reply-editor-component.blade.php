<section class="campus-workspace campus-record-editor">
    <x-campus.feedback :message="$message" />
    <form class="campus-panel" wire:submit="saveReply">
        <x-editor.field name="reply" label="Balasan" type="textarea" wire:model="reply" :old-input="false" :value="$reply" />
        <div class="campus-actions">
            <button class="notes-primary-button" wire:loading.attr="disabled">Simpan balasan</button>
            <a href="{{ route('campus.forum') }}">Batal</a>
        </div>
    </form>
</section>
