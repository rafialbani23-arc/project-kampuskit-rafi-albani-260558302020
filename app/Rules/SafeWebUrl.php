<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

class SafeWebUrl implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if ($value === null || $value === '') {
            return;
        }
        $p = is_string($value) ? parse_url($value) : false;
        if (! $p || ! in_array(strtolower($p['scheme'] ?? ''), ['http', 'https']) || empty($p['host']) || isset($p['user']) || isset($p['pass'])) {
            $fail('Tautan harus http/https tanpa credential.');
        }
    }
}
