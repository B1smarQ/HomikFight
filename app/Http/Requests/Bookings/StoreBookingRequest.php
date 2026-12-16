<?php

namespace App\Http\Requests\Bookings;

use Illuminate\Foundation\Http\FormRequest;

class StoreBookingRequest extends FormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return ['quantity' => ['required', 'integer', 'between:1,10'], 'request_key' => ['required', 'uuid']];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return ['quantity.required' => 'Выберите количество билетов.', 'quantity.integer' => 'Количество должно быть целым числом.',
            'quantity.between' => 'Выберите от 1 до 10 билетов.', 'request_key.required' => 'Обновите страницу и повторите бронирование.',
            'request_key.uuid' => 'Обновите страницу и повторите бронирование.'];
    }
}
