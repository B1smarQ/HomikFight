<?php

namespace App\Http\Requests\Events;

use App\Models\Event;
use Illuminate\Foundation\Http\FormRequest;

class SaveHamsterRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('manage', [Event::class, $this->route('team')]);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return ['name' => ['required', 'string', 'max:255'], 'description' => ['required', 'string', 'max:2000']];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return ['required' => 'Заполните это поле.', 'string' => 'Введите текст.', 'max' => 'Сократите текст.'];
    }
}
