<?php

namespace Tests\Feature;

use App\Enums\UserStatus;
use App\Models\ReminderSetting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_未ログインでメニューを開くとログイン画面へ遷移する(): void
    {
        $this->get('/')->assertRedirect('/login');
    }

    public function test_有効な利用者はログインできる(): void
    {
        $user = User::factory()->create([
            'email' => 'member@example.com',
            'password' => 'password',
        ]);

        $this->post('/login', [
            'email' => 'member@example.com',
            'password' => 'password',
        ])->assertRedirect('/');

        $this->assertAuthenticatedAs($user);
    }

    public function test_停止中の利用者はログインできない(): void
    {
        User::factory()->suspended()->create([
            'email' => 'suspended@example.com',
            'password' => 'password',
        ]);

        $this->post('/login', [
            'email' => 'suspended@example.com',
            'password' => 'password',
        ])->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_パスワードが誤っている場合はどちらの誤りか特定できない文言を返す(): void
    {
        User::factory()->create([
            'email' => 'member@example.com',
            'password' => 'password',
        ]);

        $this->post('/login', [
            'email' => 'member@example.com',
            'password' => 'wrong-password',
        ])->assertSessionHasErrors([
            'email' => 'メールアドレスまたはパスワードが正しくありません。',
        ]);

        $this->assertGuest();
    }

    public function test_ログアウトできる(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->post('/logout')->assertRedirect('/login');

        $this->assertGuest();
    }

    public function test_本人はパスワードを変更できる(): void
    {
        $user = User::factory()->create(['password' => 'old-password']);

        $this->actingAs($user)->put('/password', [
            'current_password' => 'old-password',
            'password' => 'new-password',
            'password_confirmation' => 'new-password',
        ])->assertRedirect('/');

        $this->assertTrue(Hash::check('new-password', $user->fresh()->password));
    }

    public function test_現在のパスワードが誤っていると変更できない(): void
    {
        $user = User::factory()->create(['password' => 'old-password']);

        $this->actingAs($user)->put('/password', [
            'current_password' => 'wrong-password',
            'password' => 'new-password',
            'password_confirmation' => 'new-password',
        ])->assertSessionHasErrors('current_password');

        $this->assertTrue(Hash::check('old-password', $user->fresh()->password));
    }

    public function test_新しいパスワードの確認が一致しないと変更できない(): void
    {
        $user = User::factory()->create(['password' => 'old-password']);

        $this->actingAs($user)->put('/password', [
            'current_password' => 'old-password',
            'password' => 'new-password',
            'password_confirmation' => 'different-password',
        ])->assertSessionHasErrors('password');
    }

    public function test_メンバーは管理画面にアクセスできない(): void
    {
        $member = User::factory()->create();

        $this->actingAs($member)->get('/manage/approvals')->assertForbidden();
        $this->actingAs($member)->get('/manage/users')->assertForbidden();
        $this->actingAs($member)->get('/manage/submission-status')->assertForbidden();
        $this->actingAs($member)->get('/manage/reminder-settings')->assertForbidden();
    }

    public function test_管理者は管理画面にアクセスできる(): void
    {
        $admin = User::factory()->admin()->create();

        // リマインド設定は1レコードを前提とするため先に用意する
        ReminderSetting::query()->create([
            'is_enabled' => true,
            'send_time' => '09:30:00',
        ]);

        $this->actingAs($admin)->get('/manage/approvals')->assertOk();
        $this->actingAs($admin)->get('/manage/users')->assertOk();
        $this->actingAs($admin)->get('/manage/submission-status')->assertOk();
        $this->actingAs($admin)->get('/manage/reminder-settings')->assertOk();
    }

    public function test_停止中の判定は状態で行う(): void
    {
        $active = User::factory()->create();
        $suspended = User::factory()->suspended()->create();

        $this->assertTrue($active->isActive());
        $this->assertFalse($suspended->isActive());
        $this->assertSame(UserStatus::SUSPENDED, $suspended->status);
    }
}
