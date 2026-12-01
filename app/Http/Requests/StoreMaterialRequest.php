<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreMaterialRequest extends FormRequest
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
            'content' => ['nullable', 'string', 'max:20000'],
            'external_url' => ['nullable', 'url', 'max:500'],
            'youtube_url' => ['nullable', 'url', 'max:500'],
            'attachments' => ['nullable', 'array', 'max:8'],
            'attachments.*' => ['file', 'mimes:pdf,docx,zip,jpg,jpeg,png', 'max:10240'],
            'remove_attachments' => ['nullable', 'array'],
            'remove_attachments.*' => ['integer'],
        ];
    }
}
