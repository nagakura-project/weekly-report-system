# 週報システム 詳細設計書

| 版 | 日付 | 内容 |
|---|---|---|
| 1.0 | 2026-08-23 | 初版作成 |
| 1.1 | 2026-09-14 | ルートパラメータを暗黙のモデルバインディング用に変更、`ApprovalService::getListFor` への改名、`findTargetPeriod` / `countAssignedAsApprover` の追加、共有プロパティに `csrf_token` を追加（製造時の実装に合わせて修正） |

---

## 1. 本書について

### 1.1 目的

サーバ側のクラス構成・ルーティング・バッチ処理の設計を定義する。
製造（実装）はすべて本書に従って行う。

### 1.2 関連ドキュメント

| 書面 | ファイル |
|---|---|
| 決定事項一覧 | [decisions.md](decisions.md) |
| 要件定義書 | [requirements.md](requirements.md) |
| DB設計書 | [database-design.md](database-design.md) |
| 画面設計書 | [screen-design.md](screen-design.md) |
| コーディング規約 | [../CLAUDE.md](../CLAUDE.md) |

### 1.3 実装方針

CLAUDE.md の規約に従う。特に以下を厳守する。

| 方針 | 内容 |
|---|---|
| バリデーション | すべて FormRequest に定義する。コントローラに直接書かない |
| ビジネスロジック | サービスクラスに実装する。ファットコントローラを禁止する |
| 権限判定 | Policy に集約する |
| 比較演算子 | `===` / `!==` のみ使用する |
| 命名 | 変数はスネークケース、メソッドはキャメルケース、クラスはパスカルケース |
| 戻り値の型 | コントローラのメソッドは戻り値の型を厳格に指定する |

---

## 2. 全体構成

### 2.1 レイヤ構成

```
リクエスト
    ↓
Middleware（認証・権限）
    ↓
FormRequest（入力検証）
    ↓
Controller（薄く保つ。サービスの呼び出しとレスポンス返却のみ）
    ↓
Policy（操作可否の判定）
    ↓
Service（業務ロジック）
    ↓
Model（データアクセス）
    ↓
Database
```

### 2.2 ディレクトリ構成

```
app/
  Console/Commands/
    GenerateWeeklyPeriodsCommand.php
    SendRemindersCommand.php
  Enums/
    UserRole.php
    UserStatus.php
    ReportStatus.php
    HistoryAction.php
    ReminderResult.php
  Http/
    Controllers/
      Auth/
        LoginController.php
        PasswordController.php
      MenuController.php
      ReportController.php
      ReportSubmissionController.php
      ExportController.php
      Manage/
        ApprovalController.php
        UserController.php
        UserPasswordController.php
        SubmissionStatusController.php
        ReminderSettingController.php
    Middleware/
      EnsureUserIsAdmin.php
      HandleInertiaRequests.php   ← 既存を拡張
    Requests/
      Auth/
        LoginRequest.php
        UpdatePasswordRequest.php
      Report/
        SaveReportRequest.php
        SubmitReportRequest.php
      Export/
        ExportReportRequest.php
      Manage/
        ReturnReportRequest.php
        CancelApprovalRequest.php
        StoreUserRequest.php
        UpdateUserRequest.php
        UpdateUserPasswordRequest.php
        UpdateReminderSettingRequest.php
  Jobs/
    SendReminderMailJob.php
  Mail/
    ReminderMail.php
  Models/
    Department.php
    User.php                      ← 既存を拡張
    WeeklyPeriod.php
    WeeklyReport.php
    ReportStatusHistory.php
    ReminderSetting.php
    ReminderLog.php
  Policies/
    WeeklyReportPolicy.php
  Services/
    MenuService.php
    ReportService.php
    ApprovalService.php
    ReportHistoryService.php
    ReportExportService.php
    UserService.php
    SubmissionStatusService.php
    WeeklyPeriodService.php
    ReminderService.php
```

---

## 3. ルーティング定義

### 3.1 routes/web.php

すべて `auth` ミドルウェアを適用する（ログイン画面を除く）。

| メソッド | URL | コントローラ@アクション | 画面ID | 戻り値の型 |
|---|---|---|---|---|
| GET | `/login` | `Auth\LoginController@create` | AUTH-01 | `\Inertia\Response` |
| POST | `/login` | `Auth\LoginController@store` | ― | `\Illuminate\Http\RedirectResponse` |
| POST | `/logout` | `Auth\LoginController@destroy` | ― | `\Illuminate\Http\RedirectResponse` |
| GET | `/password/edit` | `Auth\PasswordController@edit` | AUTH-02 | `\Inertia\Response` |
| PUT | `/password` | `Auth\PasswordController@update` | ― | `\Illuminate\Http\RedirectResponse` |
| GET | `/` | `MenuController@index` | MENU-01 | `\Inertia\Response` |
| GET | `/reports` | `ReportController@index` | RPT-01 | `\Inertia\Response` |
| GET | `/reports/create` | `ReportController@create` | RPT-02 | `\Inertia\Response` |
| POST | `/reports` | `ReportController@store` | ― | `\Illuminate\Http\RedirectResponse` |
| GET | `/reports/{report}` | `ReportController@show` | RPT-03 | `\Inertia\Response` |
| GET | `/reports/{report}/edit` | `ReportController@edit` | RPT-02 | `\Inertia\Response` |
| PUT | `/reports/{report}` | `ReportController@update` | ― | `\Illuminate\Http\RedirectResponse` |
| POST | `/reports/{report}/submit` | `ReportSubmissionController@store` | ― | `\Illuminate\Http\RedirectResponse` |
| GET | `/exports` | `ExportController@index` | CSV-01 | `\Inertia\Response` |
| POST | `/exports` | `ExportController@store` | ― | `\Symfony\Component\HttpFoundation\StreamedResponse` |

### 3.2 routes/manage.php

`auth` に加えて `EnsureUserIsAdmin` ミドルウェアを適用する。
URL のプレフィックスは `/manage`。

| メソッド | URL | コントローラ@アクション | 画面ID | 戻り値の型 |
|---|---|---|---|---|
| GET | `/manage/approvals` | `Manage\ApprovalController@index` | APV-01 | `\Inertia\Response` |
| GET | `/manage/approvals/{report}` | `Manage\ApprovalController@show` | APV-02 | `\Inertia\Response` |
| POST | `/manage/approvals/{report}/approve` | `Manage\ApprovalController@approve` | ― | `\Illuminate\Http\RedirectResponse` |
| POST | `/manage/approvals/{report}/return` | `Manage\ApprovalController@returnReport` | ― | `\Illuminate\Http\RedirectResponse` |
| POST | `/manage/approvals/{report}/cancel` | `Manage\ApprovalController@cancelApproval` | ― | `\Illuminate\Http\RedirectResponse` |
| GET | `/manage/users` | `Manage\UserController@index` | USR-01 | `\Inertia\Response` |
| GET | `/manage/users/create` | `Manage\UserController@create` | USR-02 | `\Inertia\Response` |
| POST | `/manage/users` | `Manage\UserController@store` | ― | `\Illuminate\Http\RedirectResponse` |
| GET | `/manage/users/{user}/edit` | `Manage\UserController@edit` | USR-02 | `\Inertia\Response` |
| PUT | `/manage/users/{user}` | `Manage\UserController@update` | ― | `\Illuminate\Http\RedirectResponse` |
| PUT | `/manage/users/{user}/password` | `Manage\UserPasswordController@update` | ― | `\Illuminate\Http\RedirectResponse` |
| GET | `/manage/submission-status` | `Manage\SubmissionStatusController@index` | RMD-01 | `\Inertia\Response` |
| GET | `/manage/reminder-settings` | `Manage\ReminderSettingController@edit` | RMD-02 | `\Inertia\Response` |
| PUT | `/manage/reminder-settings` | `Manage\ReminderSettingController@update` | ― | `\Illuminate\Http\RedirectResponse` |

**備考**

- `return` は PHP の予約語のため、差し戻しのアクション名は `returnReport` とする
- `routes/manage.php` は `bootstrap/app.php` の `withRouting` で読み込む
- Ziggy は使用しないため、Vue 側ではパスを直接記述する（例: `/reports/${report}/submit`）

---

## 4. Enum 定義

DB の ENUM 値と一対一で対応させる。`app/Enums/` に配置し、モデルの `casts` で変換する。

| クラス | 値 | 表示名 |
|---|---|---|
| `UserRole` | `member` | メンバー |
| | `admin` | 管理者 |
| `UserStatus` | `active` | 有効 |
| | `suspended` | 停止 |
| `ReportStatus` | `draft` | 下書き |
| | `submitted` | 提出済み |
| | `approved` | 承認済み |
| | `returned` | 差し戻し |
| `HistoryAction` | `submit` | 提出 |
| | `approve` | 承認 |
| | `return` | 差し戻し |
| | `cancel_approval` | 承認取り消し |
| `ReminderResult` | `success` | 成功 |
| | `failed` | 失敗 |

各 Enum は表示名を返す `label()` メソッドを持つ。

```php
enum ReportStatus: string
{
    case DRAFT = 'draft';
    case SUBMITTED = 'submitted';
    case APPROVED = 'approved';
    case RETURNED = 'returned';

    public function label(): string
    {
        return match ($this) {
            self::DRAFT => '下書き',
            self::SUBMITTED => '提出済み',
            self::APPROVED => '承認済み',
            self::RETURNED => '差し戻し',
        };
    }
}
```

---

## 5. モデル設計

### 5.1 モデル一覧とリレーション

| モデル | テーブル | リレーション |
|---|---|---|
| `Department` | `departments` | `hasMany(User)` |
| `User` | `users` | `belongsTo(Department)`<br>`belongsTo(User, 'approver_id')` as `approver`<br>`belongsTo(User, 'deputy_approver_id')` as `deputyApprover`<br>`hasMany(WeeklyReport)`<br>`hasMany(ReminderLog)` |
| `WeeklyPeriod` | `weekly_periods` | `hasMany(WeeklyReport)`<br>`hasMany(ReminderLog)` |
| `WeeklyReport` | `weekly_reports` | `belongsTo(User)`<br>`belongsTo(WeeklyPeriod)`<br>`belongsTo(User, 'approved_by')` as `approver`<br>`hasMany(ReportStatusHistory)` |
| `ReportStatusHistory` | `report_status_histories` | `belongsTo(WeeklyReport)`<br>`belongsTo(User, 'operated_by')` as `operator` |
| `ReminderSetting` | `reminder_settings` | ― |
| `ReminderLog` | `reminder_logs` | `belongsTo(User)`<br>`belongsTo(WeeklyPeriod)` |

### 5.2 主なクエリスコープ

| モデル | スコープ | 内容 |
|---|---|---|
| `User` | `scopeActive` | `status === UserStatus::ACTIVE` の利用者に限定 |
| `User` | `scopeAdmins` | `role === UserRole::ADMIN` の利用者に限定 |
| `WeeklyReport` | `scopeOwnedBy` | 指定利用者の週報に限定（BR-14） |
| `WeeklyReport` | `scopeApprovableBy` | 指定利用者が主承認者または代理承認者である週報に限定（BR-10） |
| `WeeklyReport` | `scopeWaitingApproval` | `status === ReportStatus::SUBMITTED` に限定 |
| `WeeklyPeriod` | `scopeLatestFirst` | `start_date` の降順 |

### 5.3 User モデルの補助メソッド

| メソッド | 戻り値 | 内容 |
|---|---|---|
| `isAdmin()` | `bool` | 権限が管理者か |
| `isActive()` | `bool` | 状態が有効か |
| `canApproveFor(User $target_user)` | `bool` | 対象利用者の主承認者または代理承認者か |

### 5.4 WeeklyReport モデルの補助メソッド

| メソッド | 戻り値 | 内容 |
|---|---|---|
| `isEditable()` | `bool` | `draft` または `returned` か（BR-08） |
| `isWaitingApproval()` | `bool` | `submitted` か |
| `latestReturnReason()` | `?string` | 直近の差し戻し理由 |

---

## 6. サービスクラス設計

各サービスはコンストラクタインジェクションで依存を受け取る。

### 6.1 MenuService

| メソッド | 引数 | 戻り値 | 処理 |
|---|---|---|---|
| `getDashboardForUser` | `User $user` | `array` | 直近の週次期間、自分の週報の状態、期限超過の有無、差し戻し件数、承認待ち件数（管理者のみ）を返す（FR-MENU-01〜05） |

### 6.2 ReportService

| メソッド | 引数 | 戻り値 | 処理 |
|---|---|---|---|
| `getListForUser` | `User $user`, `array $conditions` | `LengthAwarePaginator` | 自分の週報を対象週・状態で絞り込んで取得（FR-RPT-01〜03） |
| `getSelectablePeriods` | `User $user` | `Collection` | 週報が未作成の週次期間を取得（RPT-02 の対象週プルダウン用） |
| `saveDraft` | `User $user`, `array $input` | `WeeklyReport` | 下書きを新規作成または更新（FR-RPT-06） |
| `submit` | `WeeklyReport $report` | `void` | 状態を `submitted` に更新。`submitted_at` を設定し、提出期限を過ぎていれば `is_late` を true にする。履歴に `submit` を記録（FR-RPT-07, BR-04） |
| `getDetail` | `WeeklyReport $weekly_report` | `WeeklyReport` | 週報と履歴を取得（FR-RPT-10）。ルートの暗黙バインディングで解決したモデルを受け取る |

**submit の処理詳細**

1. トランザクションを開始する
2. `submitted_at` に現在日時を設定する
3. `submitted_at > weekly_period->submission_deadline` の場合、`is_late` を true にする
4. `status` を `submitted` に更新する
5. `ReportHistoryService::record()` で履歴を記録する（`from_status` は変更前の状態）
6. コミットする

### 6.3 ApprovalService

| メソッド | 引数 | 戻り値 | 処理 |
|---|---|---|---|
| `getListFor` | `User $approver`, `array $conditions` | `LengthAwarePaginator` | 自分が承認できる週報を取得（FR-APV-01〜03）。既定は提出済みのみ。承認取り消しのため `status` に `approved` / `all` も指定できる |
| `approve` | `WeeklyReport $report`, `User $approver` | `void` | 状態を `approved` に更新し、`approved_by` と `approved_at` を設定。履歴に `approve` を記録 |
| `returnReport` | `WeeklyReport $report`, `User $approver`, `string $reason` | `void` | 状態を `returned` に更新。履歴に `return` と理由を記録 |
| `cancelApproval` | `WeeklyReport $report`, `User $approver`, `string $reason` | `void` | 状態を `submitted` に戻し、`approved_by` と `approved_at` を NULL に更新。履歴に `cancel_approval` と理由を記録（BR-12） |

いずれもトランザクション内で状態更新と履歴記録を行う。

### 6.4 ReportHistoryService

| メソッド | 引数 | 戻り値 | 処理 |
|---|---|---|---|
| `record` | `WeeklyReport $report`, `User $operator`, `HistoryAction $action`, `ReportStatus $from_status`, `ReportStatus $to_status`, `?string $reason` | `void` | 状態遷移履歴を1件登録する（BR-13） |
| `getTimeline` | `WeeklyReport $report` | `Collection` | 履歴を `created_at` の昇順で取得する |

### 6.5 ReportExportService

| メソッド | 引数 | 戻り値 | 処理 |
|---|---|---|---|
| `countTarget` | `User $user`, `array $conditions` | `int` | 出力対象の件数を取得（CSV-01 の件数表示用） |
| `export` | `User $user`, `array $conditions` | `StreamedResponse` | 条件に合致する週報をCSVで出力する |

**出力処理の詳細**

- メンバーの場合は自分の週報に限定する（BR-14）。管理者は全員分を対象とする
- 先頭に UTF-8 の BOM（`\xEF\xBB\xBF`）を書き出す（FR-CSV-05）
- `fputcsv()` で1行ずつ書き出し、メモリを抑えるため `cursor()` で取得する
- ファイル名は `weekly_reports_YYYYMMDD_HHMMSS.csv`

### 6.6 UserService

| メソッド | 引数 | 戻り値 | 処理 |
|---|---|---|---|
| `getList` | `array $conditions` | `LengthAwarePaginator` | 部署・権限・状態で絞り込んで取得（FR-USR-01） |
| `getApproverCandidates` | `?int $exclude_user_id` | `Collection` | 有効な管理者を取得。自分自身は除外する（BR-17, FR-USR-10） |
| `store` | `array $input` | `User` | 利用者を登録する。パスワードはハッシュ化する |
| `update` | `User $user`, `array $input` | `void` | 利用者を更新する。パスワードは対象外 |
| `updatePassword` | `User $user`, `string $new_password` | `void` | パスワードを再発行する |
| `countAssignedAsApprover` | `User $user` | `int` | その利用者が何名の承認者に設定されているかを数える。権限をメンバーに変える／状態を停止にする際、承認者不在の週報が生じることを画面で知らせるために使う |

### 6.7 SubmissionStatusService

| メソッド | 引数 | 戻り値 | 処理 |
|---|---|---|---|
| `getMatrix` | `int $week_count`, `?int $department_id` | `array` | 行を利用者、列を週次期間としたマトリクスを構築する（FR-RMD-09〜13） |

**構築の詳細**

- 対象利用者は `status === UserStatus::ACTIVE` のみ
- 対象の週次期間を `start_date` の降順で `week_count` 件取得する
- 週報を「利用者ID × 週次期間ID」で引ける形に整形する
- セルの値は次の規則で決定する

| 条件 | 値 |
|---|---|
| 週報が存在する | その `status` |
| 週報が存在せず、提出期限を過ぎている | `not_submitted` |
| 週報が存在せず、提出期限前 | `before_deadline` |

- 遅延して提出されたものは `is_late` を併せて返す

### 6.8 WeeklyPeriodService

| メソッド | 引数 | 戻り値 | 処理 |
|---|---|---|---|
| `getCurrent` | ― | `?WeeklyPeriod` | 本日が属する週次期間を取得する |
| `generateFor` | `CarbonInterface $date` | `?WeeklyPeriod` | 指定日が属する週の週次期間を生成する。既に存在する場合は生成しない（FR-RMD-21） |

**生成規則（BR-01, BR-03）**

| 項目 | 値 |
|---|---|
| `start_date` | 指定日が属する週の月曜日 |
| `end_date` | 同じ週の日曜日 |
| `submission_deadline` | `end_date` の翌日 9:00 |

### 6.9 ReminderService

| メソッド | 引数 | 戻り値 | 処理 |
|---|---|---|---|
| `getSetting` | ― | `ReminderSetting` | 設定を取得する（先頭1件） |
| `updateSetting` | `array $input` | `void` | 設定を更新する |
| `shouldSendNow` | `CarbonInterface $now` | `bool` | 設定が有効で、かつ現在時刻が送信時刻と一致するか判定する |
| `findTargetPeriod` | `CarbonInterface $now` | `?WeeklyPeriod` | 提出期限を過ぎた週次期間のうち最も新しいものを対象として返す |
| `findUnsubmittedUsers` | `WeeklyPeriod $period` | `Collection` | 提出期限を過ぎた週次期間について、週報を提出していない有効な利用者を取得する（FR-RMD-02, 05） |
| `dispatchReminders` | `WeeklyPeriod $period` | `int` | 未提出者ごとに送信ログを作成し、`SendReminderMailJob` をキューに投入する。投入件数を返す |
| `recordResult` | `ReminderLog $log`, `ReminderResult $result`, `?string $error_message` | `void` | 送信結果を記録する（FR-RMD-07） |

**未提出者の判定（FR-RMD-02）**

「週報が存在しない」または「状態が `draft`」の利用者を未提出とする。
`submitted` / `approved` / `returned` は提出済みとして扱い、対象外とする。

**重複送信の防止（FR-RMD-04, BR-22）**

`reminder_logs` の `UNIQUE(user_id, weekly_period_id)` により担保する。
既にログが存在する利用者はキュー投入の対象から除外する。

---

## 7. Policy 設計

### 7.1 WeeklyReportPolicy

| メソッド | 判定内容 | 根拠 |
|---|---|---|
| `view` | 本人であること。または操作者が管理者であること | BR-14, BR-15 |
| `update` | 本人であり、かつ状態が `draft` または `returned` であること | BR-08, BR-09 |
| `submit` | 本人であり、かつ状態が `draft` または `returned` であること | ― |
| `approve` | 操作者が管理者であり、対象週報の提出者の主承認者または代理承認者であり、状態が `submitted` であり、かつ**本人の週報でない**こと | BR-10, FR-APV-10 |
| `returnReport` | `approve` と同一の条件 | BR-10 |
| `cancelApproval` | 操作者が管理者であり、対象週報の提出者の主承認者または代理承認者であり、状態が `approved` であり、かつ本人の週報でないこと | BR-10, WR-4 |

### 7.2 管理者権限の判定

画面単位の管理者判定は Policy ではなくミドルウェアで行う。

```php
// app/Http/Middleware/EnsureUserIsAdmin.php
if ($request->user() === null || $request->user()->isAdmin() !== true) {
    abort(403);
}
```

`bootstrap/app.php` でエイリアスを登録し、`routes/manage.php` の全ルートに適用する。

---

## 8. 処理設計（バッチ・キュー）

### 8.1 週次期間の自動生成

| 項目 | 内容 |
|---|---|
| クラス | `App\Console\Commands\GenerateWeeklyPeriodsCommand` |
| コマンド | `weekly-period:generate` |
| 実行契機 | 毎週月曜 00:05 |
| 処理 | `WeeklyPeriodService::generateFor(今日)` を呼び出し、当週の週次期間を生成する |
| 冪等性 | `start_date` の一意制約により、重複実行しても二重生成されない（FR-RMD-21） |

### 8.2 リマインドの送信

| 項目 | 内容 |
|---|---|
| クラス | `App\Console\Commands\SendRemindersCommand` |
| コマンド | `reminder:send` |
| 実行契機 | 毎分（設定された送信時刻と一致するかをコマンド内で判定する） |

**処理フロー**

1. `ReminderService::shouldSendNow()` を呼ぶ。設定が無効、または現在時刻が送信時刻と一致しない場合は何もせず終了する（FR-RMD-08）
2. 提出期限を過ぎた週次期間のうち、最新のものを取得する
3. `findUnsubmittedUsers()` で未提出者を取得する（停止中の利用者を除外）
4. 送信ログが未作成の利用者について、ログを作成し `SendReminderMailJob` をキューに投入する
5. 投入件数をログに出力する

**送信時刻の判定について**

送信時刻を画面から変更できるため（RM-3）、スケジューラでは固定時刻を指定できない。
毎分実行し、コマンド内で `now()->format('H:i')` と設定値を比較する方式とする。

### 8.3 メール送信ジョブ

| 項目 | 内容 |
|---|---|
| クラス | `App\Jobs\SendReminderMailJob` |
| キュー | `database` ドライバ |
| リトライ | 3回まで。間隔は60秒 |
| 処理 | `ReminderMail` を送信し、結果を `ReminderService::recordResult()` で記録する |
| 失敗時 | `failed()` で `ReminderResult::FAILED` とエラー内容を記録する。週報の提出・承認業務には影響させない（非機能要件 9.3） |

### 8.4 スケジューラ定義

Laravel 12 の記法に従い `routes/console.php` に定義する。

```php
use Illuminate\Support\Facades\Schedule;

Schedule::command('weekly-period:generate')->weeklyOn(1, '00:05');
Schedule::command('reminder:send')->everyMinute()->withoutOverlapping();
```

**運用上の前提**

| 項目 | 内容 |
|---|---|
| スケジューラ | `php artisan schedule:work`（開発）またはタスクスケジューラから `schedule:run` を毎分実行（本番） |
| キューワーカー | `php artisan queue:work` を常時稼働させる |

### 8.5 シーケンス図

**週報の提出から承認まで**

```mermaid
sequenceDiagram
    participant M as メンバー
    participant C as ReportController
    participant S as ReportService
    participant H as ReportHistoryService
    participant DB as Database
    participant A as 承認者
    participant AC as ApprovalController
    participant AS as ApprovalService

    M->>C: 週報を提出
    C->>S: submit(report)
    S->>DB: status を submitted に更新
    S->>H: record(submit)
    H->>DB: 履歴を登録
    S-->>C: 完了
    C-->>M: 一覧へリダイレクト

    A->>AC: 承認
    AC->>AS: approve(report, approver)
    AS->>DB: status を approved に更新
    AS->>H: record(approve)
    H->>DB: 履歴を登録
    AS-->>AC: 完了
    AC-->>A: 一覧へリダイレクト
```

**リマインドの送信**

```mermaid
sequenceDiagram
    participant SCH as スケジューラ
    participant CMD as SendRemindersCommand
    participant RS as ReminderService
    participant Q as キュー
    participant JOB as SendReminderMailJob
    participant MAIL as メールサーバ

    SCH->>CMD: 毎分実行
    CMD->>RS: shouldSendNow()
    RS-->>CMD: true（送信時刻に一致）
    CMD->>RS: findUnsubmittedUsers(period)
    RS-->>CMD: 未提出者一覧
    CMD->>RS: dispatchReminders(period)
    RS->>Q: ログ作成 + ジョブ投入
    Q->>JOB: ジョブ実行
    JOB->>MAIL: リマインドメール送信
    JOB->>RS: recordResult(success / failed)
```

---

## 9. メール文面

### 9.1 リマインドメール

| 項目 | 内容 |
|---|---|
| クラス | `App\Mail\ReminderMail` |
| テンプレート | `resources/views/emails/reminder.blade.php` |
| 形式 | テキスト |

**件名**

```
【週報システム】週報が未提出です（2026/08/10〜2026/08/16）
```

**本文**

```
{氏名} さん

以下の対象週の週報が未提出です。

  対象週    : 2026/08/10(月) 〜 2026/08/16(日)
  提出期限  : 2026/08/17(月) 9:00

下記より提出してください。

  https://{ホスト}/reports

--
本メールは週報システムより自動送信されています。
返信は受け付けておりません。
```

**備考**

- 件名・本文は固定とし、画面からは編集できない（FR-RMD-17）
- 週報の内容はメール本文に含めない（非機能要件 9.2）

---

## 10. 共通処理

### 10.1 Inertia の共有プロパティ

`HandleInertiaRequests` の `share()` で全画面に共有する。

| プロパティ | 内容 |
|---|---|
| `auth.user.id` | 利用者ID |
| `auth.user.name` | 氏名 |
| `auth.user.email` | メールアドレス |
| `auth.user.role` | 権限（`member` / `admin`） |
| `auth.user.department_name` | 所属部署名 |
| `auth.is_admin` | 管理者かどうかの判定フラグ |
| `csrf_token` | CSRFトークン。CSV出力（CSV-01）は Inertia がファイル応答を扱えないため通常のフォーム送信とし、その隠しフィールドに使う |
| `flash.success` | 完了メッセージ |
| `flash.error` | エラーメッセージ |

権限による画面の出し分けには `auth.is_admin` を使う。
ただし表示制御のみに依存せず、サーバ側でも必ず判定する（共通仕様 4.2）。

### 10.2 エラー処理

| HTTPステータス | 発生条件 | 表示 |
|---|---|---|
| 403 | Policy またはミドルウェアで拒否 | MSG-E90 |
| 404 | 対象データが存在しない | MSG-E91 |
| 419 | CSRFトークンの期限切れ | ログイン画面へ遷移 |
| 500 | 予期しない例外 | MSG-E99 |

Inertia のエラーページは `resources/js/Pages/Error.vue` で共通化する。

### 10.3 トランザクション

以下の処理は `DB::transaction()` で囲む。状態更新と履歴登録が分離しないようにする。

| 処理 | 対象 |
|---|---|
| 週報の提出 | 週報の更新 + 履歴の登録 |
| 承認 | 週報の更新 + 履歴の登録 |
| 差し戻し | 週報の更新 + 履歴の登録 |
| 承認取り消し | 週報の更新 + 履歴の登録 |
| リマインドの投入 | 送信ログの作成 + ジョブの投入 |

---

## 11. 製造の作業順序

| # | 作業 | 内容 |
|---|---|---|
| 1 | マイグレーション | 新規7本（DB設計書 7章の順序に従う） |
| 2 | Enum | 5クラス |
| 3 | モデル | 7モデル（`User` は既存を拡張）・リレーション・スコープ |
| 4 | シーダー | 部署・初期管理者・リマインド設定 |
| 5 | ミドルウェア | `EnsureUserIsAdmin` の作成と登録 |
| 6 | 認証機能 | AUTH-01, AUTH-02 |
| 7 | Policy | `WeeklyReportPolicy` |
| 8 | 週報機能 | RPT-01〜03, MENU-01 |
| 9 | 承認機能 | APV-01, APV-02 |
| 10 | 利用者管理 | USR-01, USR-02 |
| 11 | CSV出力 | CSV-01 |
| 12 | リマインド | コマンド・ジョブ・メール・RMD-01, RMD-02 |
| 13 | 動作確認 | シーダー投入後の一連の動作確認 |
