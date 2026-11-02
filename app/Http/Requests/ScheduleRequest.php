<?php

namespace App\Http\Requests;

use App\Models\Schedule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

abstract class ScheduleRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'course_name' => ['required', 'string', 'max:255'],
            'lecturer' => ['nullable', 'string', 'max:255'],
            'day_of_week' => ['required', 'integer', 'between:1,7'],
            'start_time' => ['bail', 'required', 'date_format:H:i'],
            'end_time' => ['bail', 'required', 'date_format:H:i', 'after:start_time'],
            'room' => ['nullable', 'string', 'max:255'],
            'notes' => ['nullable', 'string'],
        ];
    }

    public function after(): array
    {
        return [function (Validator $validator): void {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }

            $schedule = $this->route('schedule');
            $conflicts = $this->user()->schedules()->overlapping(
                (int) $this->input('day_of_week'),
                $this->input('start_time'),
                $this->input('end_time'),
                $schedule instanceof Schedule ? $schedule->id : null,
            )->exists();

            if ($conflicts) {
                $validator->errors()->add('start_time', 'Jadwal bentrok dengan jadwal kuliah lain pada hari dan waktu yang sama.');
            }
        }];
    }

    public function messages(): array
    {
        return [
            'course_name.required' => 'Nama mata kuliah wajib diisi.',
            'course_name.string' => 'Nama mata kuliah harus berupa teks.',
            'course_name.max' => 'Nama mata kuliah maksimal 255 karakter.',
            'lecturer.string' => 'Nama dosen harus berupa teks.',
            'lecturer.max' => 'Nama dosen maksimal 255 karakter.',
            'day_of_week.required' => 'Hari kuliah wajib dipilih.',
            'day_of_week.integer' => 'Hari kuliah harus berupa bilangan bulat.',
            'day_of_week.between' => 'Hari kuliah harus antara 1 (Senin) dan 7 (Minggu).',
            'start_time.required' => 'Waktu mulai wajib diisi.',
            'start_time.date_format' => 'Waktu mulai harus menggunakan format HH:mm, misalnya 09:30.',
            'end_time.required' => 'Waktu selesai wajib diisi.',
            'end_time.date_format' => 'Waktu selesai harus menggunakan format HH:mm, misalnya 11:00.',
            'end_time.after' => 'Waktu selesai harus lebih akhir dari waktu mulai pada hari yang sama.',
            'room.string' => 'Ruangan harus berupa teks.',
            'room.max' => 'Ruangan maksimal 255 karakter.',
            'notes.string' => 'Catatan harus berupa teks.',
        ];
    }
}
