<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\WeeklyPeriod;
use App\Models\WeeklyReport;
use Database\Seeders\ReminderSettingSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Routing\Route as RouteDefinition;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

/**
 * 登録されている全ルートを対象に、表示できるか・認証と権限で守られているかを確かめる。
 * ルートはルーターから取得するため、追加したルートも自動で対象になる。
 */
class RouteSmokeTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $member;

    private WeeklyPeriod $period;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->admin()->create();
        $this->member = User::factory()->create();

        $this->period = WeeklyPeriod::factory()->create();

        // リマインド設定画面は1レコードを前提とする
        $this->seed(ReminderSettingSeeder::class);
    }

    public function test_管理者はログイン後のすべての画面を表示できる(): void
    {
        $this->assertGetRoutesOk($this->admin, $this->routesWith('auth'));
    }

    public function test_メンバーは管理画面以外のすべての画面を表示できる(): void
    {
        $routes = array_filter(
            $this->routesWith('auth'),
            fn (RouteDefinition $route): bool => $this->hasMiddleware($route, 'admin') === false
        );

        $this->assertGetRoutesOk($this->member, $routes);
    }

    public function test_未ログインでログイン前の画面を表示できる(): void
    {
        $this->withoutExceptionHandling();

        foreach ($this->getRoutes($this->routesWith('guest')) as $route) {
            $url = $this->urlFor($route, null);

            $this->assertSame(200, $this->get($url)->status(), "GET {$url}");
        }
    }

    public function test_未ログインでは認証が必要なルートからログイン画面へ転送される(): void
    {
        $report = WeeklyReport::factory()->for($this->member)->for($this->period)->create();

        foreach ($this->routesWith('auth') as $route) {
            $method = $this->methodOf($route);
            $url = $this->urlFor($route, $report);
            $response = $this->call($method, $url);

            $this->assertSame(302, $response->status(), "{$method} {$url}");
            $this->assertSame(url('/login'), $response->headers->get('Location'), "{$method} {$url}");
        }
    }

    public function test_メンバーは管理画面のルートにアクセスできない(): void
    {
        $report = WeeklyReport::factory()->for($this->member)->for($this->period)->submitted()->create();

        $this->actingAs($this->member);

        foreach ($this->routesWith('admin') as $route) {
            $method = $this->methodOf($route);
            $url = $this->urlFor($route, $report);

            $this->assertSame(403, $this->call($method, $url)->status(), "{$method} {$url}");
        }
    }

    /**
     * 編集画面も表示できるよう、本人の下書き週報をパラメータに使う。
     *
     * @param  array<RouteDefinition>  $routes
     */
    private function assertGetRoutesOk(User $user, array $routes): void
    {
        $this->withoutExceptionHandling();

        $report = WeeklyReport::factory()->for($user)->for($this->period)->create();

        $this->actingAs($user);

        foreach ($this->getRoutes($routes) as $route) {
            $url = $this->urlFor($route, $report);

            $this->assertSame(200, $this->get($url)->status(), "GET {$url}");
        }
    }

    /**
     * アプリケーションで定義したルートのうち、指定のミドルウェアを持つもの。
     *
     * @return array<RouteDefinition>
     */
    private function routesWith(string $middleware): array
    {
        $routes = array_filter(
            Route::getRoutes()->getRoutes(),
            fn (RouteDefinition $route): bool => str_starts_with($route->getActionName(), 'App\\Http\\Controllers\\')
                && $this->hasMiddleware($route, $middleware)
        );

        $this->assertNotEmpty($routes, "{$middleware} ミドルウェアのルートが見つからない");

        return $routes;
    }

    /**
     * @param  array<RouteDefinition>  $routes
     * @return array<RouteDefinition>
     */
    private function getRoutes(array $routes): array
    {
        return array_filter(
            $routes,
            static fn (RouteDefinition $route): bool => in_array('GET', $route->methods(), true)
        );
    }

    private function hasMiddleware(RouteDefinition $route, string $middleware): bool
    {
        return in_array($middleware, $route->gatherMiddleware(), true);
    }

    private function methodOf(RouteDefinition $route): string
    {
        return $route->methods()[0];
    }

    /**
     * ルートのパラメータを実在するレコードの ID に置き換えた URL を返す。
     */
    private function urlFor(RouteDefinition $route, ?WeeklyReport $report): string
    {
        $parameter_values = [
            'report' => $report?->id,
            'user' => $this->member->id,
        ];

        $path = preg_replace_callback(
            '/\{(\w+)\??\}/',
            function (array $matches) use ($route, $parameter_values): string {
                $value = $parameter_values[$matches[1]] ?? null;

                if ($value === null) {
                    $this->fail("{$route->uri()} のパラメータ {$matches[1]} の値を urlFor() に定義してください");
                }

                return (string) $value;
            },
            $route->uri()
        );

        return '/' . ltrim($path, '/');
    }
}
