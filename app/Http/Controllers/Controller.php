<?php

namespace App\Http\Controllers;

use Illuminate\Foundation\Auth\Access\AuthorizesRequests;

abstract class Controller
{
    // Policy による権限判定を各コントローラで使えるようにする（詳細設計書 7.1）
    use AuthorizesRequests;
}
