<?php

namespace App\Casts;

use Illuminate\Contracts\Database\Eloquent\CastsAttributes;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * 日付のみのカラムを Y-m-d 形式で保存するキャスト。
 *
 * 標準の date キャストは Y-m-d H:i:s で書き込むため、DATE 型を持たない
 * SQLite では文字列が一致せず、firstOrCreate や where による等価比較が外れる。
 */
class DateOnly implements CastsAttributes
{
    public function get(Model $model, string $key, mixed $value, array $attributes): ?Carbon
    {
        return $value === null ? null : Carbon::parse($value)->startOfDay();
    }

    public function set(Model $model, string $key, mixed $value, array $attributes): ?string
    {
        return $value === null ? null : Carbon::parse($value)->toDateString();
    }
}
