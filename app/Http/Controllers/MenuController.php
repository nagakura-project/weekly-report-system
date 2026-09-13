<?php

namespace App\Http\Controllers;

use App\Services\MenuService;
use Illuminate\Http\Request;
use Inertia\Inertia;

class MenuController extends Controller
{
    public function __construct(
        private readonly MenuService $menu_service,
    ) {
    }

    /**
     * MENU-01 メニュー画面を表示する。
     */
    public function index(Request $request): \Inertia\Response
    {
        return Inertia::render('Menu/Index', [
            'dashboard' => $this->menu_service->getDashboardForUser($request->user()),
        ]);
    }
}
