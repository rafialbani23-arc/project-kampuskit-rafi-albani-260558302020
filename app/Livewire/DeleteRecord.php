<?php

namespace App\Livewire;

use App\Support\Livewire\ResourceActions;
use Livewire\Attributes\Locked;
use Livewire\Component;

class DeleteRecord extends Component
{
    #[Locked]
    public string $resource;

    #[Locked]
    public int $recordId;

    #[Locked]
    public ?int $parentId = null;

    #[Locked]
    public string $label = 'Hapus';

    #[Locked]
    public string $confirmation = 'Hapus data ini secara permanen?';

    public function boot(): void
    {
        abort_unless(auth()->check(), 401);
    }

    public function mount(string $resource, int $recordId, ?int $parentId = null, string $label = 'Hapus', string $confirmation = 'Hapus data ini secara permanen?'): void
    {
        $this->resource = $resource;
        $this->recordId = $recordId;
        $this->parentId = $parentId;
        $this->label = $label;
        $this->confirmation = $confirmation;
    }

    public function delete()
    {
        $response = app(ResourceActions::class)->delete($this->resource, $this->recordId, $this->parentId);

        return $this->redirect($response->getTargetUrl());
    }

    public function render()
    {
        [, $parameters] = app(ResourceActions::class)->authorize($this->resource, $this->recordId, $this->parentId, 'delete');
        $route = match ($this->resource) {
            'semesters' => 'academic.semesters.destroy', 'courses' => 'academic.semesters.courses.destroy', default => $this->resource.'.destroy'
        };

        return view('livewire.delete-record', ['action' => route($route, $parameters)]);
    }
}
