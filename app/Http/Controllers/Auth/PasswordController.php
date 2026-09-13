<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\UpdatePasswordRequest;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;

class PasswordController extends Controller
{
    /**
     * AUTH-02 パスワード変更画面を表示する。
     */
    public function edit(): \Inertia\Response
    {
        return Inertia::render('Auth/PasswordEdit');
    }

    /**
     * パスワードを変更する（FR-AUTH-05 / FR-AUTH-06）。
     */
    public function update(UpdatePasswordRequest $request): RedirectResponse
    {
        $request->user()->update([
            'password' => $request->validated('password'),
        ]);

        return redirect('/')->with('success', 'パスワードを変更しました。');
    }
}
