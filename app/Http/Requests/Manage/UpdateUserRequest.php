<?php

namespace App\Http\Requests\Manage;

use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class UpdateUserRequest extends FormRequest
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
        $user_id = $this->targetUser()?->id;

        return [
            'employee_number' => [
                'required', 'string', 'max:20',
                Rule::unique('users', 'employee_number')->ignore($user_id),
            ],
            'name' => ['required', 'string', 'max:100'],
            'email' => [
                'required', 'string', 'email', 'max:255',
                Rule::unique('users', 'email')->ignore($user_id),
            ],
            'role' => ['required', Rule::enum(UserRole::class)],
            'status' => ['required', Rule::enum(UserStatus::class)],
            'department_id' => ['required', 'integer', 'exists:departments,id'],
            'approver_id' => ['required', 'integer', 'exists:users,id'],
            'deputy_approver_id' => ['nullable', 'integer', 'exists:users,id'],
        ];
    }

    /**
     * 承認者は有効な管理者に限り（BR-17）、自分自身は指定できない（FR-USR-10）。
     */
    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            $target_user = $this->targetUser();
            $approver_id = $this->input('approver_id');
            $deputy_approver_id = $this->input('deputy_approver_id');

            if ($approver_id !== null && $this->isActiveAdmin((int) $approver_id) !== true) {
                $validator->errors()->add('approver_id', '承認者には有効な管理者を指定してください。');
            }

            if ($target_user !== null && (int) $approver_id === $target_user->id) {
                $validator->errors()->add('approver_id', '自分自身を承認者に指定することはできません。');
            }

            if ($deputy_approver_id === null || $deputy_approver_id === '') {
                return;
            }

            if ($this->isActiveAdmin((int) $deputy_approver_id) !== true) {
                $validator->errors()->add('deputy_approver_id', '承認者には有効な管理者を指定してください。');
            }

            if ($target_user !== null && (int) $deputy_approver_id === $target_user->id) {
                $validator->errors()->add('deputy_approver_id', '自分自身を承認者に指定することはできません。');
            }

            if ((int) $deputy_approver_id === (int) $approver_id) {
                $validator->errors()->add(
                    'deputy_approver_id',
                    '代理承認者には主承認者と異なる利用者を指定してください。'
                );
            }
        });
    }

    protected function targetUser(): ?User
    {
        $target_user = $this->route('user');

        return $target_user instanceof User ? $target_user : null;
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
        ];
    }
}
