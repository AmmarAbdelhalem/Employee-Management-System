<?php

declare(strict_types=1);

namespace App\Http\Requests\WorkRequest;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreWorkRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'type' => ['required', Rule::in(['leave', 'advance'])],
            'description' => ['required', 'string'],
            'amount_or_duration' => ['required', 'string', 'max:255'],
        ];
    }
}
