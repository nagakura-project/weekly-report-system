<?php

namespace App\Http\Requests\Report;

use App\Models\WeeklyReport;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class SaveReportRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * 下書き保存時は必須チェックを行わず、提出時のみ検証する（BR-07）。
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $is_submitting = $this->input('action') === 'submit';

        return [
            'action' => ['required', 'in:draft,submit'],
            'weekly_period_id' => ['required', 'integer', 'exists:weekly_periods,id'],
            'achievement' => [$is_submitting ? 'required' : 'nullable', 'string', 'max:2000'],
            'plan' => [$is_submitting ? 'required' : 'nullable', 'string', 'max:2000'],
            'issue' => ['nullable', 'string', 'max:1000'],
        ];
    }

    /**
     * 同一利用者・同一週の重複を禁じる（BR-05）。新規作成時のみ検証する。
     */
    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            if ($this->route('report') !== null) {
                return;
            }

            $exists = WeeklyReport::query()
                ->where('user_id', $this->user()->id)
                ->where('weekly_period_id', $this->input('weekly_period_id'))
                ->exists();

            if ($exists === true) {
                $validator->errors()->add(
                    'weekly_period_id',
                    '選択した対象週の週報は既に作成されています。'
                );
            }
        });
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'weekly_period_id' => '対象週',
            'achievement' => '今週の実績',
            'plan' => '来週の予定',
            'issue' => '課題・相談事項',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'required' => ':attributeを入力してください。',
            'max' => ':attributeは:max文字以内で入力してください。',
        ];
    }
}
