<?php

namespace App\Http\Requests\Report;

use App\Models\WeeklyReport;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class SubmitReportRequest extends FormRequest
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
        return [];
    }

    /**
     * 保存済みの内容に必須項目が揃っているかを検証する（BR-07）。
     */
    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            $weekly_report = $this->route('report');

            if ($weekly_report instanceof WeeklyReport !== true) {
                return;
            }

            if (blank($weekly_report->achievement) === true) {
                $validator->errors()->add('achievement', '今週の実績を入力してください。');
            }

            if (blank($weekly_report->plan) === true) {
                $validator->errors()->add('plan', '来週の予定を入力してください。');
            }
        });
    }
}
