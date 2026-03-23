<?php

namespace App\Http\Requests;

use App\Models\Evaluation;
use Illuminate\Foundation\Http\FormRequest;

class DownloadReportRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        // Verify the user owns this evaluation
        $evaluationId = $this->input('evaluation_id');

        if (!$evaluationId) {
            return false;
        }

        $evaluation = Evaluation::find($evaluationId);

        return $evaluation && $evaluation->user_id === $this->user()->id;
    }

    /**
     * Get the validation rules that apply to the request.
     */
    public function rules(): array
    {
        return [
            'evaluation_id' => ['required', 'integer', 'exists:evaluations,id'],
            'report_type' => ['required', 'string', 'in:SKILL_GAP,LINKEDIN_OPT,CV_OPT,FULL_PACKET'],
            'format' => ['sometimes', 'string', 'in:pdf,json,docx'],
        ];
    }

    /**
     * Get custom error messages.
     */
    public function messages(): array
    {
        return [
            'evaluation_id.exists' => 'Evaluation not found.',
            'report_type.in' => 'Invalid report type. Must be one of: SKILL_GAP, LINKEDIN_OPT, CV_OPT, FULL_PACKET.',
        ];
    }
}
