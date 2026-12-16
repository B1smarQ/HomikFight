<?php

namespace App\Http\Requests\Events;

use App\Models\Event;
use App\Models\Team;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SaveEventRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('manage', [Event::class, $this->route('team')]);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        /** @var Team $team */
        $team = $this->route('team');
        /** @var Event|null $event */
        $event = $this->route('event');
        if ($event && $event->status !== 'draft') {
            return ['description' => ['required', 'string', 'max:10000'], 'capacity' => ['required', 'integer', 'min:1', 'max:1000000'],
                ...array_fill_keys(['title', 'venue', 'address', 'starts_at', 'ends_at', 'timezone', 'bouts'], ['prohibited'])];
        }

        return [
            'title' => ['required', 'string', 'max:255'],
            'description' => ['required', 'string', 'max:10000'],
            'venue' => ['required', 'string', 'max:255'],
            'address' => ['required', 'string', 'max:255'],
            'starts_at' => ['required', 'date_format:Y-m-d\TH:i'],
            'ends_at' => ['required', 'date_format:Y-m-d\TH:i', 'after:starts_at'],
            'timezone' => ['required', 'timezone:all'],
            'capacity' => ['required', 'integer', 'min:1', 'max:1000000'],
            'bouts' => ['present', 'array', 'max:100'],
            'bouts.*' => ['array:first_hamster_id,second_hamster_id'],
            'bouts.*.first_hamster_id' => ['required', 'integer', Rule::exists('hamsters', 'id')->where('team_id', $team->id)],
            'bouts.*.second_hamster_id' => ['required', 'integer', 'different:bouts.*.first_hamster_id', Rule::exists('hamsters', 'id')->where('team_id', $team->id)],
        ];
    }

    /** @return list<array{first_hamster_id: int, second_hamster_id: int}> */
    public function bouts(): array
    {
        return $this->validated('bouts', []);
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'required' => 'Заполните это поле.', 'string' => 'Введите текст.', 'integer' => 'Введите целое число.',
            'max' => 'Значение слишком велико.', 'min' => 'Значение должно быть положительным.',
            'date_format' => 'Укажите дату и время.', 'after' => 'Окончание должно быть позже начала.',
            'timezone' => 'Выберите действительный часовой пояс.', 'prohibited' => 'После публикации это поле изменить нельзя.',
            'exists' => 'Выберите хомяка своей команды.', 'different' => 'В бою должны участвовать два разных хомяка.',
            'array' => 'Некорректная программа.', 'present' => 'Передайте программу мероприятия.',
        ];
    }
}
