<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateOrderRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'customer_id' => ['sometimes', 'required', 'integer', 'exists:customers,id'],
            'shipping_address' => ['sometimes', 'required', 'string', 'max:1000'],
            'courier' => ['sometimes', 'nullable', 'string', Rule::in(config('shipping.couriers', []))],
            'tax_amount' => ['sometimes', 'numeric', 'min:0', 'max:9999999999.99', 'decimal:0,2'],
            'order_status' => [
                'sometimes', 'required',
                Rule::in(['pending', 'processing', 'shipped', 'delivered', 'cancelled']),
            ],
            'items' => ['sometimes', 'required', 'array', 'min:1'],
            'items.*.product_id' => [
                'required', 'integer', 'distinct', 'exists:products,id',
            ],
            'items.*.quantity_ordered' => [
                'required', 'integer', 'min:1', 'max:4294967295',
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'order_status.in' => 'Select a valid order status.',
            'courier.in' => 'Select a valid courier.',
            'tax_amount.numeric' => 'Tax must be a valid number.',
            'tax_amount.min' => 'Tax cannot be negative.',
            'tax_amount.max' => 'Tax cannot exceed ₱9,999,999,999.99.',
            'tax_amount.decimal' => 'Tax can have no more than 2 decimal places.',
            'items.*.product_id.distinct' => 'Each product may only appear once per order.',
            'items.*.quantity_ordered.min' => 'Order quantity must be at least one.',
            'items.*.quantity_ordered.max' => 'Order quantity exceeds the supported limit.',
        ];
    }
}