<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreAssignmentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $classroom = $this->route('classroom');

        return [
            'title' => ['required', 'string', 'max:160'],
            'topic_id' => [
                'nullable',
                Rule::exists('topics', 'id')->where(fn ($query) => $query->where('class_id', $classroom?->id)),
            ],
            'instructions' => ['nullable', 'string', 'max:20000'],
            'due_at' => ['nullable', 'date'],
            'max_points' => ['required', 'integer', 'min:1', 'max:1000'],
            'attachments' => ['nullable', 'array', 'max:8'],
            'attachments.*' => ['file', 'mimes:pdf,docx,zip,jpg,jpeg,png', 'max:10240'],
            'remove_attachments' => ['nullable', 'array'],
            'remove_attachments.*' => ['integer'],
        ];
    }
}
