<?php

namespace App\Services;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

class UserService
{
    /**
     * 利用者を部署・権限・状態で絞り込んで取得する（FR-USR-01）。
     *
     * @param  array<string, mixed>  $conditions
     */
    public function getList(array $conditions): LengthAwarePaginator
    {
        $department_id = $conditions['department_id'] ?? null;
        $role = $conditions['role'] ?? null;
        $status = $conditions['status'] ?? null;

        return User::query()
            ->with(['department', 'approver', 'deputyApprover'])
            ->when($department_id !== null && $department_id !== '', static function (Builder $query) use ($department_id): void {
                $query->where('department_id', $department_id);
            })
            ->when($role !== null && $role !== '', static function (Builder $query) use ($role): void {
                $query->where('role', $role);
            })
            // ConvertEmptyStringsToNull により空文字は null になり既定値が効いてしまうため、
            // 「すべて」は 'all' という明示的な値で表す
            ->when($status !== null && $status !== '' && $status !== 'all', static function (Builder $query) use ($status): void {
                $query->where('status', $status);
            })
            ->orderBy('employee_number')
            ->paginate(50)
            ->withQueryString();
    }

    /**
     * 承認者に指定できる利用者を取得する（BR-17 / FR-USR-09）。
     * 自分自身は候補から除外する（FR-USR-10）。
     */
    public function getApproverCandidates(?int $exclude_user_id = null): Collection
    {
        return User::query()
            ->active()
            ->admins()
            ->when($exclude_user_id !== null, static function (Builder $query) use ($exclude_user_id): void {
                $query->whereKeyNot($exclude_user_id);
            })
            ->orderBy('employee_number')
            ->get();
    }

    /**
     * 利用者を登録する（FR-USR-02 / FR-USR-03）。
     *
     * @param  array<string, mixed>  $input
     */
    public function store(array $input): User
    {
        return User::query()->create([
            'employee_number' => $input['employee_number'],
            'name' => $input['name'],
            'email' => $input['email'],
            // User モデルの casts で hashed が指定されているため平文を渡す
            'password' => $input['password'],
            'role' => $input['role'],
            'status' => $input['status'],
            'department_id' => $input['department_id'],
            'approver_id' => $input['approver_id'],
            'deputy_approver_id' => $input['deputy_approver_id'] ?? null,
        ]);
    }

    /**
     * 利用者を更新する（FR-USR-04）。パスワードは対象外とする。
     *
     * @param  array<string, mixed>  $input
     */
    public function update(User $user, array $input): void
    {
        $user->update([
            'employee_number' => $input['employee_number'],
            'name' => $input['name'],
            'email' => $input['email'],
            'role' => $input['role'],
            'status' => $input['status'],
            'department_id' => $input['department_id'],
            'approver_id' => $input['approver_id'],
            'deputy_approver_id' => $input['deputy_approver_id'] ?? null,
        ]);
    }

    /**
     * パスワードを再発行する（FR-USR-05）。
     */
    public function updatePassword(User $user, string $new_password): void
    {
        $user->update([
            'password' => $new_password,
        ]);
    }

    /**
     * 権限が管理者から外れる利用者が、誰かの承認者に残っていないかを調べる。
     * 承認者不在の週報が発生するのを防ぐための確認に使う。
     */
    public function countAssignedAsApprover(User $user): int
    {
        return User::query()
            ->where(static function (Builder $query) use ($user): void {
                $query->where('approver_id', $user->id)
                    ->orWhere('deputy_approver_id', $user->id);
            })
            ->whereKeyNot($user->id)
            ->count();
    }

    /**
     * 権限の選択肢を返す。
     *
     * @return array<int, array{value: string, label: string}>
     */
    public function roleOptions(): array
    {
        return UserRole::options();
    }
}
