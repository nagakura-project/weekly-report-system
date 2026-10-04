<?php

namespace Tests\Feature;

use App\Enums\HistoryAction;
use App\Enums\ReportStatus;
use App\Models\User;
use App\Models\WeeklyPeriod;
use App\Models\WeeklyReport;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ApprovalTest extends TestCase
{
    use RefreshDatabase;

    private User $approver;

    private User $deputy;

    private User $member;

    protected function setUp(): void
    {
        parent::setUp();

        $this->approver = User::factory()->admin()->create();
        $this->deputy = User::factory()->admin()->create();
        $this->member = User::factory()->create([
            'approver_id' => $this->approver->id,
            'deputy_approver_id' => $this->deputy->id,
        ]);
    }

    public function test_担当承認者は承認できる(): void
    {
        $report = WeeklyReport::factory()->for($this->member)->submitted()->create();

        $this->actingAs($this->approver)
            ->post("/manage/approvals/{$report->id}/approve")
            ->assertRedirect('/manage/approvals');

        $report->refresh();

        $this->assertSame(ReportStatus::APPROVED, $report->status);
        $this->assertSame($this->approver->id, $report->approved_by);
        $this->assertNotNull($report->approved_at);
    }

    public function test_代理承認者も承認できる(): void
    {
        $report = WeeklyReport::factory()->for($this->member)->submitted()->create();

        $this->actingAs($this->deputy)
            ->post("/manage/approvals/{$report->id}/approve")
            ->assertRedirect('/manage/approvals');

        $this->assertSame(ReportStatus::APPROVED, $report->fresh()->status);
    }

    public function test_担当外の管理者は承認できない(): void
    {
        $outsider = User::factory()->admin()->create();
        $report = WeeklyReport::factory()->for($this->member)->submitted()->create();

        $this->actingAs($outsider)
            ->post("/manage/approvals/{$report->id}/approve")
            ->assertForbidden();

        $this->assertSame(ReportStatus::SUBMITTED, $report->fresh()->status);
    }

    public function test_自分の週報は自分で承認できない(): void
    {
        $report = WeeklyReport::factory()->for($this->approver)->submitted()->create();

        $this->actingAs($this->approver)
            ->post("/manage/approvals/{$report->id}/approve")
            ->assertForbidden();

        $this->assertSame(ReportStatus::SUBMITTED, $report->fresh()->status);
    }

    public function test_承認待ち一覧に自分の週報は出ない(): void
    {
        // 週次期間は対象週で一意のため、2人分の週報で同じ期間を共有する
        $period = WeeklyPeriod::factory()->create();
        WeeklyReport::factory()->for($this->approver)->for($period)->submitted()->create();
        WeeklyReport::factory()->for($this->member)->for($period)->submitted()->create();

        $this->actingAs($this->approver)->get('/manage/approvals')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Manage/Approval/Index')
                ->where('rows.total', 1)
                ->where('rows.data.0.user_name', $this->member->name));
    }

    public function test_差し戻しは理由が必須(): void
    {
        $report = WeeklyReport::factory()->for($this->member)->submitted()->create();

        $this->actingAs($this->approver)
            ->post("/manage/approvals/{$report->id}/return", ['reason' => ''])
            ->assertSessionHasErrors('reason');

        $this->assertSame(ReportStatus::SUBMITTED, $report->fresh()->status);
    }

    public function test_理由を添えて差し戻せる(): void
    {
        $report = WeeklyReport::factory()->for($this->member)->submitted()->create();

        $this->actingAs($this->approver)
            ->post("/manage/approvals/{$report->id}/return", ['reason' => '来週の予定を具体的に'])
            ->assertRedirect('/manage/approvals');

        $report->refresh();
        $history = $report->statusHistories()->firstOrFail();

        $this->assertSame(ReportStatus::RETURNED, $report->status);
        $this->assertSame(HistoryAction::RETURN_REPORT, $history->action);
        $this->assertSame('来週の予定を具体的に', $history->reason);
    }

    public function test_承認取り消しで提出済みに戻る(): void
    {
        $report = WeeklyReport::factory()
            ->for($this->member)
            ->approved($this->approver)
            ->create();

        $this->actingAs($this->approver)
            ->post("/manage/approvals/{$report->id}/cancel", ['reason' => '誤って承認した'])
            ->assertRedirect('/manage/approvals');

        $report->refresh();

        $this->assertSame(ReportStatus::SUBMITTED, $report->status);
        $this->assertNull($report->approved_by);
        $this->assertNull($report->approved_at);
        $this->assertSame(
            HistoryAction::CANCEL_APPROVAL,
            $report->statusHistories()->firstOrFail()->action
        );
    }

    public function test_承認取り消しも理由が必須(): void
    {
        $report = WeeklyReport::factory()
            ->for($this->member)
            ->approved($this->approver)
            ->create();

        $this->actingAs($this->approver)
            ->post("/manage/approvals/{$report->id}/cancel", ['reason' => ''])
            ->assertSessionHasErrors('reason');

        $this->assertSame(ReportStatus::APPROVED, $report->fresh()->status);
    }

    public function test_提出済みでない週報は承認できない(): void
    {
        $report = WeeklyReport::factory()->for($this->member)->create();

        $this->actingAs($this->approver)
            ->post("/manage/approvals/{$report->id}/approve")
            ->assertForbidden();
    }

    public function test_メンバーは承認操作を行えない(): void
    {
        $report = WeeklyReport::factory()->for($this->member)->submitted()->create();
        $other = User::factory()->create();

        $this->actingAs($other)
            ->post("/manage/approvals/{$report->id}/approve")
            ->assertForbidden();
    }
}
