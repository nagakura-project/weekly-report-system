<?php

namespace App\Http\Controllers\Manage;

use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Manage\StoreUserRequest;
use App\Http\Requests\Manage\UpdateUserRequest;
use App\Models\Department;
use App\Models\User;
use App\Services\UserService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;

class UserController extends Controller
{
    public function __construct(
        private readonly UserService $user_service,
    ) {
    }

    /**
     * USR-01 利用者一覧を表示する。
     */
    public function index(Request $request): \Inertia\Response
    {
        $conditions = [
            'department_id' => $request->query('department_id'),
            'role' => $request->query('role'),
            'status' => $request->query('status', UserStatus::ACTIVE->value),
        ];

        $users = $this->user_service->getList($conditions);

        return Inertia::render('Manage/User/Index', [
            'rows' => $users->through(static fn (User $user): array => [
                'id' => $user->id,
                'employee_number' => $user->employee_number,
                'name' => $user->name,
                'department_name' => $user->department?->name,
                'role_label' => $user->role->label(),
                'approver_name' => $user->approver?->name,
                'deputy_approver_name' => $user->deputyApprover?->name,
                'status' => $user->status->value,
                'status_label' => $user->status->label(),
            ]),
            'conditions' => $conditions,
            'department_options' => $this->departmentOptions(),
            'role_options' => UserRole::options(),
            'status_options' => UserStatus::options(),
        ]);
    }

    /**
     * USR-02 利用者登録画面を表示する。
     */
    public function create(): \Inertia\Response
    {
        return Inertia::render('Manage/User/Edit', [
            'user' => null,
            'department_options' => $this->departmentOptions(),
            'role_options' => UserRole::options(),
            'status_options' => UserStatus::options(),
            'approver_options' => $this->approverOptions(null),
        ]);
    }

    /**
     * 利用者を登録する（FR-USR-02）。
     */
    public function store(StoreUserRequest $request): RedirectResponse
    {
        $this->user_service->store($request->validated());

        return redirect('/manage/users')->with('success', '利用者を登録しました。');
    }

    /**
     * USR-02 利用者編集画面を表示する。
     */
    public function edit(User $user): \Inertia\Response
    {
        return Inertia::render('Manage/User/Edit', [
            'user' => [
                'id' => $user->id,
                'employee_number' => $user->employee_number,
                'name' => $user->name,
                'email' => $user->email,
                'role' => $user->role->value,
                'status' => $user->status->value,
                'department_id' => $user->department_id,
                'approver_id' => $user->approver_id,
                'deputy_approver_id' => $user->deputy_approver_id,
            ],
            'department_options' => $this->departmentOptions(),
            'role_options' => UserRole::options(),
            'status_options' => UserStatus::options(),
            'approver_options' => $this->approverOptions($user->id),
            // 権限や状態を変えると承認者不在の週報が生じうるため件数を知らせる
            'assigned_as_approver_count' => $this->user_service->countAssignedAsApprover($user),
        ]);
    }

    /**
     * 利用者を更新する（FR-USR-04）。
     */
    public function update(UpdateUserRequest $request, User $user): RedirectResponse
    {
        $this->user_service->update($user, $request->validated());

        return redirect('/manage/users')->with('success', '利用者の情報を更新しました。');
    }

    /**
     * @return array<int, array{value: string, label: string}>
     */
    private function departmentOptions(): array
    {
        return Department::query()
            ->orderBy('sort_order')
            ->get()
            ->map(static fn (Department $department): array => [
                'value' => (string) $department->id,
                'label' => $department->name,
            ])->all();
    }

    /**
     * 承認者の候補（有効な管理者。自分自身は除く）。
     *
     * @return array<int, array{value: string, label: string}>
     */
    private function approverOptions(?int $exclude_user_id): array
    {
        return $this->user_service->getApproverCandidates($exclude_user_id)
            ->map(static fn (User $user): array => [
                'value' => (string) $user->id,
                'label' => $user->name . '（' . $user->employee_number . '）',
            ])->all();
    }
}
