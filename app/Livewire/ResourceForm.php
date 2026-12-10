<?php

namespace App\Livewire;

use App\Support\Livewire\ResourceActions;
use Livewire\Attributes\Locked;
use Livewire\Component;

class ResourceForm extends Component
{
    #[Locked]
    public string $resource;

    #[Locked]
    public ?int $recordId = null;

    #[Locked]
    public ?int $parentId = null;

    #[Locked]
    public ?string $completedUrl = null;

    public array $data = [];

    public function boot(): void
    {
        abort_unless(auth()->check(), 401);
    }

    public function mount(string $resource, ?int $recordId = null, ?int $parentId = null): void
    {
        abort_unless(in_array($resource, ['schedules', 'notes', 'semesters', 'courses']), 404);
        $this->resource = $resource;
        $this->recordId = $recordId;
        $this->parentId = $parentId;
        [$model] = $this->context();
        $fields = app(ResourceActions::class)->definition($resource)[5];
        foreach ($fields as $field) {
            $value = old($field, $model->getAttribute($field));
            if (in_array($field, ['start_time', 'end_time']) && is_string($value)) {
                $value = substr($value, 0, 5);
            }
            $this->data[$field] = $value ?? '';
        }
        if (session()->has('errors')) {
            $this->setErrorBag(session('errors')->getBag('default'));
        }
    }

    private function context(): array
    {
        return app(ResourceActions::class)->authorize($this->resource, $this->recordId, $this->parentId, $this->recordId ? 'update' : 'create');
    }

    public function save()
    {
        $this->context();
        if ($this->completedUrl) {
            return $this->redirect($this->completedUrl);
        }
        // Unexpected keys are deliberately passed to existing missing rules, not trusted as ownership.
        $response = app(ResourceActions::class)->save($this->resource, $this->recordId, $this->parentId, $this->data);
        $this->completedUrl = $response->getTargetUrl();

        return $this->redirect($this->completedUrl);
    }

    public function render()
    {
        [$model, $parameters] = $this->context();
        $parameter = app(ResourceActions::class)->definition($this->resource)[2];
        foreach (app(ResourceActions::class)->definition($this->resource)[5] as $field) {
            $value = $this->data[$field] ?? null;
            if (is_scalar($value) || $value === null) {
                $model->setAttribute($field, $value);
            }
        }

        return view('livewire.resource-form', [$parameter => $model, ...($this->resource === 'courses' ? ['semester' => $parameters['semester']] : [])]);
    }
}
