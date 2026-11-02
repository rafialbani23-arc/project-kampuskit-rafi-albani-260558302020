<?php

namespace App\Livewire\Campus;

use App\Models\CampusEvent;
use App\Rules\SafeWebUrl;
use Illuminate\Validation\Rule;

class Events extends Discovery
{
    protected function modelClass(): string
    {
        return CampusEvent::class;
    }

    protected function defaults(): array
    {
        return ['title' => '', 'type' => 'academic', 'organization' => '', 'location' => '', 'description' => '', 'starts_at' => '', 'deadline' => '', 'url' => ''];
    }

    protected function types(): array
    {
        return ['academic' => 'Akademik', 'competition' => 'Lomba', 'arts' => 'Seni', 'sports' => 'Olahraga'];
    }

    protected function statuses(): array
    {
        return ['interested' => 'Disimpan / tertarik', 'going' => 'Akan mengikuti', 'attended' => 'Sudah mengikuti', 'cancelled' => 'Batal'];
    }

    protected function fields(): array
    {
        return ['title' => ['Nama event', 'text', [], true], 'type' => ['Kategori', 'select', $this->types(), true], 'organization' => ['Penyelenggara', 'text', [], true], 'location' => ['Lokasi / daring', 'text', [], true], 'description' => ['Informasi', 'textarea', [], true], 'starts_at' => ['Mulai (WIB)', 'datetime-local', [], true], 'deadline' => ['Batas pendaftaran', 'date'], 'url' => ['Tautan sumber', 'url']];
    }

    protected function rulesForForm(): array
    {
        return ['title' => 'required|string|max:255', 'type' => ['required', Rule::in(array_keys($this->types()))], 'organization' => 'required|string|max:255', 'location' => 'required|string|max:255', 'description' => 'required|string|max:20000', 'starts_at' => 'required|date_format:Y-m-d\TH:i', 'deadline' => 'nullable|date_format:Y-m-d|before_or_equal:form.starts_at', 'url' => ['nullable', 'string', 'max:2000', new SafeWebUrl]];
    }
}
