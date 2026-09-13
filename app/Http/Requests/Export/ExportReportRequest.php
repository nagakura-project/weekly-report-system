<?php

namespace App\Http\Requests\Export;

use App\Enums\ReportStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class ExportReportRequest extends FormRequest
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
        return [
            'from' => ['required', 'date'],
            'to' => ['required', 'date'],
            'statuses' => ['required', 'array', 'min:1'],
            'statuses.*' => [Rule::enum(ReportStatus::class)],
            'department_id' => ['nullable', 'integer', 'exists:departments,id'],
            'user_id' => ['nullable', 'integer', 'exists:users,id'],
        ];
    }

    /**
     * 期間の前後関係と上限を検証する（画面設計書 CSV-01）。
     */
    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            if ($validator->errors()->isNotEmpty() === true) {
                return;
            }

            $from = Carbon::parse($this->input('from'))->startOfDay();
            $to = Carbon::parse($this->input('to'))->startOfDay();

            if ($from->greaterThan($to) === true) {
                $validator->errors()->add(
                    'from',
                    '対象期間の開始日は終了日より前の日付を指定してください。'
                );

                return;
            }

            if ($from->diffInDays($to) > 366) {
                $validator->errors()->add('to', '対象期間は1年以内で指定してください。');
            }
        });
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'from' => '対象期間（開始）',
            'to' => '対象期間（終了）',
            'statuses' => '状態',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'from.required' => '対象期間（開始）を入力してください。',
            'to.required' => '対象期間（終了）を入力してください。',
            'from.date' => '日付の形式が正しくありません。',
            'to.date' => '日付の形式が正しくありません。',
            'statuses.required' => '状態を1つ以上選択してください。',
            'statuses.min' => '状態を1つ以上選択してください。',
        ];
    }
}
