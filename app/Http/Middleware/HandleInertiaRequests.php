<?php

namespace App\Http\Middleware;

use Illuminate\Http\Request;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    /**
     * The root template that's loaded on the first page visit.
     *
     * @var string
     */
    protected $rootView = 'app';

    /**
     * Define the props that are shared by default.
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        $user = $request->user();

        return array_merge(parent::share($request), [
            'appName' => config('app.name'),

            // 画面側のナビゲーション表示・操作可否の判定に使う。権限の最終判定は
            // 常にサーバ側で行い、ここで渡す値は表示制御専用とする（詳細設計書 10.1）。
            'auth' => [
                'user' => $user === null ? null : [
                    'id' => $user->id,
                    'name' => $user->name,
                    'email' => $user->email,
                    'role' => $user->role->value,
                    'department_name' => $user->department?->name,
                ],
                'is_admin' => $user !== null && $user->isAdmin(),
            ],

            // CSV出力はファイル応答のため Inertia を経由せず通常のフォームで送信する。
            // そのトークンとして画面側に渡す。
            'csrf_token' => fn (): string => csrf_token(),

            // 種別ごとに出し分けられるよう、フラッシュメッセージは個別キーで渡す。
            'flash' => [
                'success' => fn () => $request->session()->get('success'),
                'error' => fn () => $request->session()->get('error'),
            ],
        ]);
    }
}
