<?php

namespace App\Http\Requests;

use App\Models\Order;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;

class ConfirmOrderRequest extends FormRequest
{
    public function authorize(): bool
    {
        $order = Order::findOrFail($this->route('order'));
        return Auth::user()->can('saveAddress', $order);
    }

    public function rules(): array
    {
        return [
            'shipping_address' => ['required', 'string', 'max:500'],
        ];
    }
}
