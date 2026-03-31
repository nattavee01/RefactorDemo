<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;

class CreateOrderRequest extends FormRequest
{
    public function authorize(): bool
    {
        return Auth::check();
    }

    public function rules(): array
    {
        return [
            'product_number'   => ['required', 'array', 'min:1'],
            'product_number.*' => ['required', 'string', 'exists:products,product_number'],
            'quantity'         => ['required', 'array', 'min:1'],
            'quantity.*'       => ['required', 'integer', 'min:1'],
        ];
    }
}
