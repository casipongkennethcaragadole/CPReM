<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class AcknowledgePmRecordRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        // The authenticated user IS the one acknowledging,
        // so no extra fields are needed from the request body.
        return [];
    }
}