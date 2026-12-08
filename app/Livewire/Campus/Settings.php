<?php

namespace App\Livewire\Campus;

use App\Models\CampusPreference;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;

class Settings extends CampusComponent
{
    public array $profile = ['name' => '', 'email' => ''];

    public array $form = ['theme' => 'light', 'schedule_notifications' => false, 'event_notifications' => true, 'minutes_before' => 15, 'share_contact' => false];

    public mixed $currentPassword = '';

    public mixed $newPassword = '';

    public mixed $newPassword_confirmation = '';

    public function mount(): void
    {
        $this->profile = auth()->user()->only(['name', 'email']);
        $p = CampusPreference::forUser(auth()->id());
        foreach ($this->form as $k => $default) {
            $this->form[$k] = $p->getAttribute($k) ?? $default;
        }
    }

    private function passwordAttempt(): void
    {
        $key = 'campus:settings-password:'.auth()->id();
        if (RateLimiter::tooManyAttempts($key, 5)) {
            throw ValidationException::withMessages(['currentPassword' => 'Terlalu banyak percobaan. Tunggu satu menit.']);
        }RateLimiter::hit($key, 60);
    }

    public function saveProfile(): void
    {
        $this->message = '';
        if (is_string($this->profile['email'] ?? null)) {
            $this->profile['email'] = mb_strtolower(trim($this->profile['email']));
        }
        if (is_string($this->profile['name'] ?? null)) {
            $this->profile['name'] = trim($this->profile['name']);
        }
        $data = $this->validate(['profile.name' => 'required|string|max:255', 'profile.email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore(auth()->id())]])['profile'];
        $u = auth()->user();
        if ($u->email !== $data['email']) {
            $this->passwordAttempt();
            $this->validate(['currentPassword' => 'required|current_password']);
            $u->email_verified_at = null;
        }
        $u->fill($data)->save();
        $this->currentPassword = '';
        $this->message = 'Profil berhasil disimpan. Muat ulang untuk memperbarui identitas pada header.';
    }

    public function savePassword(): void
    {
        $this->message = '';
        $this->passwordAttempt();
        $this->validate(['currentPassword' => 'required|current_password', 'newPassword' => ['required', 'string', 'confirmed', Password::min(12)->letters()->numbers()]]);
        auth()->user()->forceFill(['password' => Hash::make($this->newPassword), 'remember_token' => Str::random(60)])->save();
        session()->regenerate();
        session()->put('security.account_stamp', hash('sha256', auth()->user()->password.'|'.auth()->user()->email.'|'.auth()->user()->role));
        $this->reset('currentPassword', 'newPassword', 'newPassword_confirmation');
        $this->message = 'Password berhasil diperbarui.';
    }

    public function save(): void
    {
        $data = $this->formData(['theme' => 'required|in:light,dark', 'schedule_notifications' => 'required|boolean', 'event_notifications' => 'required|boolean', 'minutes_before' => 'required|integer|in:5,10,15,30,60', 'share_contact' => 'required|boolean']);
        $p = CampusPreference::where('user_id', auth()->id())->first();
        if ($p) {
            $p->update($data);
        } else {
            $this->createOwned(CampusPreference::class, $data);
        }
        $this->dispatch('campus-theme-saved', theme: $data['theme']);
        $this->message = 'Preferensi notifikasi, tema, dan privasi disimpan.';
    }

    public function render()
    {
        return view('campus.settings');
    }
}
