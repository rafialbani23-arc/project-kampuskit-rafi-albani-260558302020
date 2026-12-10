<?php

namespace App\Livewire\Campus;

use App\Models\CampusEvent;
use App\Models\EmergencyContact;
use App\Models\Opportunity;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Livewire\Component;

abstract class CampusComponent extends Component
{
    public string $message = '';

    public function boot(): void
    {
        abort_unless(auth()->check(), 401);
    }

    protected function owned(string $class, int $id)
    {
        $query = $class::query();
        if (in_array($class, [Opportunity::class, CampusEvent::class], true)) {
            Gate::authorize('access-admin');
        } elseif ($class === EmergencyContact::class) {
            $query->where(fn ($q) => $q->where('user_id', auth()->id())->orWhere('visibility', 'public'));
        } else {
            $query->where('user_id', auth()->id());
        }
        $record = $query->findOrFail($id);
        Gate::authorize('manage-campus-record', $record);

        return $record;
    }

    protected function createOwned(string $class, array $data)
    {
        $record = new $class($data);
        $record->user_id = auth()->id();
        $record->save();

        return $record;
    }

    protected function formData(array $rules): array
    {
        $this->message = '';
        foreach ($this->form as $key => $value) {
            if (is_string($value)) {
                $this->form[$key] = Str::trim($value);
            }
        }
        $prefixed = [];
        foreach ($rules as $name => $rule) {
            $prefixed['form.'.$name] = $rule;
        }

        return $this->validate($prefixed, [
            'required' => ':attribute wajib diisi.', 'string' => ':attribute harus berupa teks.',
            'integer' => ':attribute harus bilangan bulat.', 'min' => ':attribute terlalu kecil.',
            'max' => ':attribute melewati batas yang diizinkan.', 'in' => 'Pilihan :attribute tidak valid.',
            'date' => ':attribute harus tanggal yang valid.', 'email' => 'Alamat email tidak valid.',
            'url' => 'Gunakan tautan http atau https yang valid.', 'regex' => 'Format :attribute tidak valid.',
        ])['form'];
    }
}
