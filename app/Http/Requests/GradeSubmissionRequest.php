<?php

namespace App\Http\Requests;

use App\Models\Assignment;
use Illuminate\Foundation\Http\FormRequest;

class GradeSubmissionRequest extends FormRequest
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
        /** @var Assignment|null $assignment */
        $assignment = $this->route('assignment');
        $maxPoints = $assignment?->max_points ?? 100;

        return [
            'score' => ['required', 'integer', 'min:0', 'max:' . $maxPoints],
            'feedback' => ['nullable', 'string', 'max:3000'],
        ];
    }
}
