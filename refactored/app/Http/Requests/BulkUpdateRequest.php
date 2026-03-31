<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;

class BulkUpdateRequest extends FormRequest
{
    public function authorize(): bool
    {
        return Auth::check() && Auth::user()->isAdmin();
    }

    public function rules(): array
    {
        return [
            'selected_orders'   => ['required', 'array', 'min:1'],
            'selected_orders.*' => ['required', 'string', 'exists:orders,order_number'],
        ];
    }
}

