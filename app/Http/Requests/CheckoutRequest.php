<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class CheckoutRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'customer_name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:160'],
            'phone' => ['required', 'string', 'max:40'],
            'address' => ['required', 'string', 'max:255'],
            'city' => ['required', 'string', 'max:120'],
            'shipping_zone_id' => ['required', 'integer', 'exists:shipping_zones,id'],
            'coupon_code' => ['nullable', 'string', 'max:40'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ];
    }

    public function attributes(): array
    {
        return [
            'customer_name' => __('souq.checkout.name'),
            'email' => __('souq.checkout.email'),
            'phone' => __('souq.checkout.phone'),
            'address' => __('souq.checkout.address'),
            'city' => __('souq.checkout.city'),
            'shipping_zone_id' => __('souq.checkout.zone'),
            'notes' => __('souq.checkout.notes'),
        ];
    }
}
