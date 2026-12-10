<?php

namespace App\Livewire\Campus;

use App\Models\ForumReply;

class ForumReplyEditor extends Forum
{
    public function mount(?int $recordId = null): void
    {
        abort_if($recordId === null, 404);
        $reply = $this->owned(ForumReply::class, $recordId);
        $this->open($reply->forum_topic_id);
        $this->editReply($recordId);
    }

    public function saveReply(): void
    {
        abort_if($this->editingReply === null, 404);
        parent::saveReply();
        session()->flash('status', $this->message);
        $this->redirectRoute('campus.forum');
    }

    public function render()
    {
        return view('campus.reply-editor-component');
    }
}
