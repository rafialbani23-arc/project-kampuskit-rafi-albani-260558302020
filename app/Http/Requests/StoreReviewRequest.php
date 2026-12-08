<?php

namespace App\Http\Requests;

use App\Models\ReviewRequest;
use App\Services\ReviewSubjects;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreReviewRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return ['kind' => ['required', Rule::in(array_keys(ReviewRequest::KINDS))], 'subject_type' => ['required', Rule::in(array_keys(ReviewSubjects::TYPES))], 'subject_id' => 'required|integer|min:1', 'reason' => 'required|string|min:10|max:2000', 'requester_id' => 'missing', 'user_id' => 'missing', 'status' => 'missing', 'reviewed_by' => 'missing'];
    }

    public function messages(): array
    {
        return ['reason.required' => 'Jelaskan bagian yang perlu ditinjau.', 'reason.min' => 'Penjelasan setidaknya 10 karakter.', 'reason.max' => 'Penjelasan maksimal 2000 karakter.', 'missing' => 'Kolom :attribute tidak boleh dikirim.', 'in' => 'Pilihan :attribute tidak tersedia.'];
    }
}
