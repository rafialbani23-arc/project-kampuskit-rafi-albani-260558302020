<?php

namespace App\Livewire\Campus\Concerns;

use App\Livewire\Campus\Discovery;

trait EditsOnSeparatePage
{
    public function mount(?int $recordId = null): void
    {
        abort_if($recordId === null, 404);
        if (method_exists(get_parent_class($this), 'mount')) {
            parent::mount();
        }
        $this->edit($recordId);
    }

    public function save(): void
    {
        abort_if($this->editing === null, 404);
        parent::save();
        session()->flash('status', $this->message);
        $this->redirectRoute(static::RETURN_ROUTE);
    }

    public function render()
    {
        return view('campus.record-editor-component', [
            'editorPartial' => static::EDITOR_PARTIAL,
            'returnRoute' => static::RETURN_ROUTE,
            'fields' => $this instanceof Discovery ? $this->fields() : [],
        ]);
    }
}
