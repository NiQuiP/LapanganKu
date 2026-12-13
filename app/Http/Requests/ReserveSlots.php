<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ReserveSlots extends FormRequest
{
    public function rules(): array
    {
        return [
            'slotIds' => ['required', 'array', 'min:1', 'max:6'],
            'slotIds.*' => ['required', 'uuid', 'distinct:ignore_case'],
            'idempotencyKey' => ['required', 'uuid'],
        ];
    }
}
