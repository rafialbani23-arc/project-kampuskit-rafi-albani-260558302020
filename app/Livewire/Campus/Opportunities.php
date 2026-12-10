<?php

namespace App\Livewire\Campus;

use App\Models\Opportunity;
use App\Rules\SafeWebUrl;
use Illuminate\Validation\Rule;

class Opportunities extends Discovery
{
    protected function modelClass(): string
    {
        return Opportunity::class;
    }

    protected function defaults(): array
    {
        return ['title' => '', 'type' => 'internship', 'organization' => '', 'location' => '', 'description' => '', 'deadline' => '', 'url' => ''];
    }

    protected function types(): array
    {
        return ['internship' => 'Magang', 'scholarship' => 'Beasiswa'];
    }

    protected function statuses(): array
    {
        return ['saved' => 'Disimpan', 'applied' => 'Sudah mendaftar', 'interview' => 'Seleksi/wawancara', 'accepted' => 'Diterima', 'rejected' => 'Belum diterima', 'withdrawn' => 'Dibatalkan'];
    }

    protected function fields(): array
    {
        return ['title' => ['Judul', 'text', [], true], 'type' => ['Jenis', 'select', $this->types(), true], 'organization' => ['Penyelenggara', 'text', [], true], 'location' => ['Lokasi / daring', 'text'], 'description' => ['Deskripsi', 'textarea', [], true], 'deadline' => ['Deadline', 'date'], 'url' => ['Tautan sumber', 'url']];
    }

    protected function rulesForForm(): array
    {
        return ['title' => 'required|string|max:255', 'type' => ['required', Rule::in(array_keys($this->types()))], 'organization' => 'required|string|max:255', 'location' => 'nullable|string|max:255', 'description' => 'required|string|max:20000', 'deadline' => 'nullable|date_format:Y-m-d', 'url' => ['nullable', 'string', 'max:2000', new SafeWebUrl]];
    }
}
