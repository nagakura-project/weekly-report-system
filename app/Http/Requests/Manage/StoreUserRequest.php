<?php

namespace App\Http\Requests\Manage;

use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\Validator;

class StoreUserRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null && $this->user()->isAdmin();
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'employee_number' => ['required', 'string', 'max:20', 'unique:users,employee_number'],
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', Password::min(8)],
            'role' => ['required', Rule::enum(UserRole::class)],
            'status' => ['required', Rule::enum(UserStatus::class)],
            'department_id' => ['required', 'integer', 'exists:departments,id'],
            'approver_id' => ['required', 'integer', 'exists:users,id'],
            'deputy_approver_id' => ['nullable', 'integer', 'exists:users,id'],
        ];
    }

    /**
     * 承認者は有効な管理者に限る（BR-17）。代理承認者は主承認者と別人とする。
     */
    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            $approver_id = $this->input('approver_id');
            $deputy_approver_id = $this->input('deputy_approver_id');

            if ($approver_id !== null && $this->isActiveAdmin((int) $approver_id) !== true) {
                $validator->errors()->add('approver_id', '承認者には有効な管理者を指定してください。');
            }

            if ($deputy_approver_id === null || $deputy_approver_id === '') {
                return;
            }

            if ($this->isActiveAdmin((int) $deputy_approver_id) !== true) {
                $validator->errors()->add('deputy_approver_id', '承認者には有効な管理者を指定してください。');
            }

            if ((int) $deputy_approver_id === (int) $approver_id) {
                $validator->errors()->add(
                    'deputy_approver_id',
                    '代理承認者には主承認者と異なる利用者を指定してください。'
                );
            }
        });
    }

    protected function isActiveAdmin(int $user_id): bool
    {
        $user = User::query()->find($user_id);

        return $user !== null && $user->isAdmin() === true && $user->isActive() === true;
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'employee_number' => '社員番号',
            'name' => '氏名',
            'email' => 'メールアドレス',
            'password' => '初期パスワード',
            'role' => '権限',
            'status' => '状態',
            'department_id' => '所属部署',
            'approver_id' => '主承認者',
            'deputy_approver_id' => '代理承認者',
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
            'email.email' => 'メールアドレスの形式が正しくありません。',
            'employee_number.unique' => 'この社員番号は既に登録されています。',
            'email.unique' => 'このメールアドレスは既に登録されています。',
            'password.min' => 'パスワードは8文字以上で入力してください。',
        ];
    }
}
