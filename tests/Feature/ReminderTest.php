<?php

namespace Tests\Feature;

use App\Enums\ReminderResult;
use App\Mail\ReminderMail;
use App\Models\ReminderLog;
use App\Models\ReminderSetting;
use App\Models\User;
use App\Models\WeeklyPeriod;
use App\Models\WeeklyReport;
use App\Services\ReminderService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class ReminderTest extends TestCase
{
    use RefreshDatabase;

    private ReminderService $reminder_service;

    private WeeklyPeriod $period;

    protected function setUp(): void
    {
        parent::setUp();

        $this->reminder_service = app(ReminderService::class);
        $this->period = WeeklyPeriod::factory()->deadlinePassed()->create();

        ReminderSetting::query()->create([
            'is_enabled' => true,
            'send_time' => '09:30:00',
        ]);
    }

    public function test_週報が無い利用者は未提出として検出される(): void
    {
        $user = User::factory()->create();

        $unsubmitted = $this->reminder_service->findUnsubmittedUsers($this->period);

        $this->assertTrue($unsubmitted->contains('id', $user->id));
    }

    public function test_下書きのままの利用者も未提出として検出される(): void
    {
        $user = User::factory()->create();
        WeeklyReport::factory()->for($user)->for($this->period)->create();

        $unsubmitted = $this->reminder_service->findUnsubmittedUsers($this->period);

        $this->assertTrue($unsubmitted->contains('id', $user->id));
    }

    public function test_提出済みの利用者は検出されない(): void
    {
        $user = User::factory()->create();
        WeeklyReport::factory()->for($user)->for($this->period)->submitted()->create();

        $unsubmitted = $this->reminder_service->findUnsubmittedUsers($this->period);

        $this->assertFalse($unsubmitted->contains('id', $user->id));
    }

    public function test_停止中の利用者は検出されない(): void
    {
        $suspended = User::factory()->suspended()->create();

        $unsubmitted = $this->reminder_service->findUnsubmittedUsers($this->period);

        $this->assertFalse($unsubmitted->contains('id', $suspended->id));
    }

    public function test_未提出者にリマインドメールが送られ送信ログが残る(): void
    {
        Mail::fake();

        $user = User::factory()->create();

        $dispatched_count = $this->reminder_service->dispatchReminders($this->period);

        $this->assertSame(1, $dispatched_count);

        Mail::assertSent(ReminderMail::class, 1);

        $log = ReminderLog::query()->firstOrFail();

        $this->assertSame($user->id, $log->user_id);
        $this->assertSame($this->period->id, $log->weekly_period_id);
        $this->assertSame(ReminderResult::SUCCESS, $log->result);
        $this->assertNotNull($log->sent_at);
    }

    public function test_同じ対象週には二重に送信されない(): void
    {
        Mail::fake();

        User::factory()->create();

        $first = $this->reminder_service->dispatchReminders($this->period);
        $second = $this->reminder_service->dispatchReminders($this->period);

        $this->assertSame(1, $first);
        $this->assertSame(0, $second);

        Mail::assertSent(ReminderMail::class, 1);
        $this->assertSame(1, ReminderLog::query()->count());
    }

    public function test_メール本文に週報の内容を含めない(): void
    {
        Mail::fake();

        $user = User::factory()->create();
        WeeklyReport::factory()->for($user)->for($this->period)->create([
            'achievement' => '外部に出したくない機密の記載',
        ]);

        $this->reminder_service->dispatchReminders($this->period);

        Mail::assertSent(ReminderMail::class, function (ReminderMail $mail): bool {
            $rendered = $mail->render();

            return str_contains($rendered, '外部に出したくない機密の記載') === false;
        });
    }

    public function test_設定が無効なら送信時刻でも送らない(): void
    {
        ReminderSetting::current()->update(['is_enabled' => false]);

        $now = Carbon::parse('2026-09-14 09:30:00');

        $this->assertFalse($this->reminder_service->shouldSendNow($now));
    }

    public function test_送信時刻と一致しなければ送らない(): void
    {
        $this->assertFalse(
            $this->reminder_service->shouldSendNow(Carbon::parse('2026-09-14 10:00:00'))
        );
    }

    public function test_送信時刻と一致すれば送る(): void
    {
        $this->assertTrue(
            $this->reminder_service->shouldSendNow(Carbon::parse('2026-09-14 09:30:00'))
        );
    }

    public function test_対象は提出期限を過ぎた最新の週になる(): void
    {
        // 実行する曜日に左右されないよう、どちらも確実に期限を過ぎた週にする
        WeeklyPeriod::query()->delete();
        WeeklyPeriod::factory()->forWeekOf(Carbon::today()->subWeeks(4))->create();
        $newer = WeeklyPeriod::factory()->forWeekOf(Carbon::today()->subWeeks(3))->create();

        $target = $this->reminder_service->findTargetPeriod(Carbon::now());

        $this->assertSame($newer->id, $target?->id);
    }

    public function test_提出期限前の週は対象にならない(): void
    {
        WeeklyPeriod::query()->delete();
        WeeklyPeriod::factory()->create();

        $this->assertNull($this->reminder_service->findTargetPeriod(Carbon::now()));
    }

    public function test_コマンドは強制実行で未提出者を投入する(): void
    {
        Mail::fake();

        User::factory()->create();

        $this->artisan('reminder:send --force')->assertSuccessful();

        $this->assertSame(1, ReminderLog::query()->count());
    }

    public function test_週次期間の生成は重複しない(): void
    {
        $before = WeeklyPeriod::query()->count();

        $this->artisan('weekly-period:generate')->assertSuccessful();
        $this->artisan('weekly-period:generate')->assertSuccessful();

        $this->assertSame($before + 1, WeeklyPeriod::query()->count());
    }
}
