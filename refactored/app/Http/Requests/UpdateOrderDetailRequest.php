<?php

namespace App\Http\Requests;

use App\Models\Order;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;

class UpdateOrderDetailRequest extends FormRequest
{
    public function authorize(): bool
    {
        $order = Order::findOrFail($this->route('order'));
        return Auth::user()->can('update', $order);
    }

    public function rules(): array
    {
        return [
            'product_number' => ['required', 'string', 'exists:products,product_number'],
            'quantity'       => ['required', 'integer', 'min:0'],
        ];
    }
}
