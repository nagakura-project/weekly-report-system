<?php

namespace App\Http\Controllers\Manage;

use App\Http\Controllers\Controller;
use App\Http\Requests\Manage\UpdateReminderSettingRequest;
use App\Services\ReminderService;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;

class ReminderSettingController extends Controller
{
    public function __construct(
        private readonly ReminderService $reminder_service,
    ) {
    }

    /**
     * RMD-02 リマインド設定画面を表示する。
     */
    public function edit(): \Inertia\Response
    {
        $setting = $this->reminder_service->getSetting();

        return Inertia::render('Manage/ReminderSetting/Edit', [
            'setting' => [
                'is_enabled' => $setting->is_enabled,
                // input[type=time] に渡すため HH:MM に整える
                'send_time' => substr((string) $setting->send_time, 0, 5),
            ],
        ]);
    }

    /**
     * リマインド設定を更新する（FR-RMD-15 / FR-RMD-16）。
     */
    public function update(UpdateReminderSettingRequest $request): RedirectResponse
    {
        $this->reminder_service->updateSetting($request->validated());

        return redirect('/manage/reminder-settings')
            ->with('success', 'リマインド設定を保存しました。');
    }
}
