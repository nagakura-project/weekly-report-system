<?php

namespace Tests\Feature;

use App\Enums\HistoryAction;
use App\Enums\ReportStatus;
use App\Models\User;
use App\Models\WeeklyPeriod;
use App\Models\WeeklyReport;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReportWorkflowTest extends TestCase
{
    use RefreshDatabase;

    public function test_下書き保存では必須チェックを行わない(): void
    {
        $user = User::factory()->create();
        $period = WeeklyPeriod::factory()->create();

        $this->actingAs($user)->post('/reports', [
            'action' => 'draft',
            'weekly_period_id' => $period->id,
            'achievement' => '',
            'plan' => '',
        ])->assertRedirect('/reports');

        $report = WeeklyReport::query()->firstOrFail();

        $this->assertSame(ReportStatus::DRAFT, $report->status);
        $this->assertNull($report->submitted_at);
    }

    public function test_提出時は実績と予定が必須になる(): void
    {
        $user = User::factory()->create();
        $period = WeeklyPeriod::factory()->create();

        $this->actingAs($user)->post('/reports', [
            'action' => 'submit',
            'weekly_period_id' => $period->id,
            'achievement' => '',
            'plan' => '',
        ])->assertSessionHasErrors(['achievement', 'plan']);

        $this->assertSame(0, WeeklyReport::query()->count());
    }

    public function test_作成と提出を一度に行える(): void
    {
        $user = User::factory()->create();
        $period = WeeklyPeriod::factory()->create();

        $this->actingAs($user)->post('/reports', [
            'action' => 'submit',
            'weekly_period_id' => $period->id,
            'achievement' => '実績',
            'plan' => '予定',
        ])->assertRedirect('/reports');

        $report = WeeklyReport::query()->firstOrFail();

        $this->assertSame(ReportStatus::SUBMITTED, $report->status);
        $this->assertNotNull($report->submitted_at);
    }

    public function test_提出すると履歴が記録される(): void
    {
        $user = User::factory()->create();
        $report = WeeklyReport::factory()->for($user)->create();

        $this->actingAs($user)->post("/reports/{$report->id}/submit")
            ->assertRedirect('/reports');

        $history = $report->statusHistories()->firstOrFail();

        $this->assertSame(HistoryAction::SUBMIT, $history->action);
        $this->assertSame(ReportStatus::DRAFT, $history->from_status);
        $this->assertSame(ReportStatus::SUBMITTED, $history->to_status);
        $this->assertSame($user->id, $history->operated_by);
    }

    public function test_提出期限を過ぎた提出は遅延として記録される(): void
    {
        $user = User::factory()->create();
        $period = WeeklyPeriod::factory()->deadlinePassed()->create();
        $report = WeeklyReport::factory()->for($user)->for($period)->create();

        $this->actingAs($user)->post("/reports/{$report->id}/submit");

        $this->assertTrue($report->fresh()->is_late);
    }

    public function test_期限内の提出は遅延にならない(): void
    {
        $user = User::factory()->create();
        $period = WeeklyPeriod::factory()->create();
        $report = WeeklyReport::factory()->for($user)->for($period)->create();

        $this->actingAs($user)->post("/reports/{$report->id}/submit");

        $this->assertFalse($report->fresh()->is_late);
    }

    public function test_提出済みの週報は編集できない(): void
    {
        $user = User::factory()->create();
        $report = WeeklyReport::factory()->for($user)->submitted()->create();

        $this->actingAs($user)->get("/reports/{$report->id}/edit")->assertForbidden();
    }

    public function test_差し戻された週報は編集できる(): void
    {
        $user = User::factory()->create();
        $report = WeeklyReport::factory()->for($user)->returned()->create();

        $this->actingAs($user)->get("/reports/{$report->id}/edit")->assertOk();
    }

    public function test_差し戻された週報を再提出できる(): void
    {
        $user = User::factory()->create();
        $report = WeeklyReport::factory()->for($user)->returned()->create();

        $this->actingAs($user)->put("/reports/{$report->id}", [
            'action' => 'submit',
            'weekly_period_id' => $report->weekly_period_id,
            'achievement' => '修正した実績',
            'plan' => '修正した予定',
        ])->assertRedirect('/reports');

        $report->refresh();

        $this->assertSame(ReportStatus::SUBMITTED, $report->status);
        $this->assertSame('修正した実績', $report->achievement);
    }

    public function test_メンバーは他人の週報を閲覧できない(): void
    {
        $owner = User::factory()->create();
        $other = User::factory()->create();
        $report = WeeklyReport::factory()->for($owner)->submitted()->create();

        $this->actingAs($other)->get("/reports/{$report->id}")->assertForbidden();
    }

    public function test_管理者は他人の週報を閲覧できる(): void
    {
        $owner = User::factory()->create();
        $admin = User::factory()->admin()->create();
        $report = WeeklyReport::factory()->for($owner)->submitted()->create();

        $this->actingAs($admin)->get("/reports/{$report->id}")->assertOk();
    }

    public function test_同じ対象週の週報は二重に作成できない(): void
    {
        $user = User::factory()->create();
        $period = WeeklyPeriod::factory()->create();
        WeeklyReport::factory()->for($user)->for($period)->create();

        $this->actingAs($user)->post('/reports', [
            'action' => 'draft',
            'weekly_period_id' => $period->id,
            'achievement' => '実績',
            'plan' => '予定',
        ])->assertSessionHasErrors('weekly_period_id');

        $this->assertSame(1, WeeklyReport::query()->count());
    }

    public function test_一覧には週報が未作成の週も未提出として並ぶ(): void
    {
        $user = User::factory()->create();
        WeeklyPeriod::factory()->create();

        $this->actingAs($user)->get('/reports')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Report/Index')
                ->where('rows.data.0.status_label', '未提出'));
    }
}
