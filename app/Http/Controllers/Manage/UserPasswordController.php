<?php

namespace App\Http\Controllers\Manage;

use App\Http\Controllers\Controller;
use App\Http\Requests\Manage\UpdateUserPasswordRequest;
use App\Models\User;
use App\Services\UserService;
use Illuminate\Http\RedirectResponse;

class UserPasswordController extends Controller
{
    public function __construct(
        private readonly UserService $user_service,
    ) {
    }

    /**
     * 管理者が利用者のパスワードを再発行する（FR-USR-05）。
     */
    public function update(UpdateUserPasswordRequest $request, User $user): RedirectResponse
    {
        $this->user_service->updatePassword($user, $request->validated('password'));

        return redirect('/manage/users/' . $user->id . '/edit')
            ->with('success', 'パスワードを再発行しました。');
    }
}
