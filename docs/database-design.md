# 週報システム DB設計書

| 版 | 日付 | 内容 |
|---|---|---|
| 1.0 | 2026-08-23 | 初版作成 |
| 1.1 | 2026-09-14 | `reminder_logs` の `sent_at` / `result` を NULL 許可に変更（製造時の指摘反映） |

---

## 1. 本書について

### 1.1 目的

週報システムのデータベース構造を定義する。マイグレーション作成時は本書を参照する。

### 1.2 関連ドキュメント

| 書面 | ファイル |
|---|---|
| 決定事項一覧 | [decisions.md](decisions.md) |
| 要件定義書 | [requirements.md](requirements.md) |
| 画面設計書 | `screen-design.md`（未作成） |

### 1.3 データベース

| 項目 | 内容 |
|---|---|
| DBMS | MySQL 8 |
| データベース名 | `weekly_report_system` |
| 文字セット | `utf8mb4` |
| 照合順序 | `utf8mb4_unicode_ci` |

---

## 2. 設計方針

| 方針 | 内容 |
|---|---|
| 論理削除 | **使用しない。** 利用者の退職・休止は `users.status` で表現する（BR-23） |
| 固定値の列 | MySQL の `ENUM` を使用する |
| 主キー | `BIGINT UNSIGNED AUTO_INCREMENT`（Laravel の `id()`） |
| 外部キー | 原則 `ON DELETE RESTRICT`。参照先を削除しない運用のため |
| 日時 | 作成・更新日時は `created_at` / `updated_at`（Laravel の `timestamps()`） |
| 命名 | テーブルは複数形スネークケース、カラムはスネークケース |
| 長文項目 | `TEXT` 型とし、文字数上限はアプリケーション側で検証する |

### 2.1 既存テーブルの扱い

Laravel 標準のマイグレーションで作成済みのテーブルは編集しない。
`users` への項目追加は新規マイグレーションで行う（CLAUDE.md の規約）。

| テーブル | 扱い |
|---|---|
| `users` | 新規マイグレーションで項目を追加する |
| `password_reset_tokens` | 作成済みだが本システムでは使用しない（SC-4 でメール再設定は対象外） |
| `sessions` / `cache` / `jobs` | Laravel 標準のまま使用する |

---

## 3. ER図

```mermaid
erDiagram
    departments ||--o{ users : "所属する"
    users ||--o{ users : "承認する"
    users ||--o{ weekly_reports : "提出する"
    users ||--o{ report_status_histories : "操作する"
    users ||--o{ reminder_logs : "受信する"
    weekly_periods ||--o{ weekly_reports : "対象週"
    weekly_periods ||--o{ reminder_logs : "対象週"
    weekly_reports ||--o{ report_status_histories : "履歴を持つ"

    departments {
        bigint id PK
        string name
        int sort_order
    }

    users {
        bigint id PK
        string employee_number UK
        string name
        string email UK
        string password
        enum role
        enum status
        bigint department_id FK
        bigint approver_id FK
        bigint deputy_approver_id FK
    }

    weekly_periods {
        bigint id PK
        date start_date UK
        date end_date
        datetime submission_deadline
    }

    weekly_reports {
        bigint id PK
        bigint user_id FK
        bigint weekly_period_id FK
        text achievement
        text plan
        text issue
        enum status
        datetime submitted_at
        boolean is_late
        bigint approved_by FK
        datetime approved_at
    }

    report_status_histories {
        bigint id PK
        bigint weekly_report_id FK
        bigint operated_by FK
        enum action
        enum from_status
        enum to_status
        text reason
    }

    reminder_settings {
        bigint id PK
        boolean is_enabled
        time send_time
    }

    reminder_logs {
        bigint id PK
        bigint user_id FK
        bigint weekly_period_id FK
        datetime sent_at
        enum result
        text error_message
    }
```

---

## 4. テーブル一覧

| # | テーブル名 | 論理名 | 区分 |
|---|---|---|---|
| 1 | `departments` | 部署 | マスタ |
| 2 | `users` | 利用者 | マスタ（既存を拡張） |
| 3 | `weekly_periods` | 週次期間 | マスタ |
| 4 | `weekly_reports` | 週報 | トランザクション |
| 5 | `report_status_histories` | 状態遷移履歴 | トランザクション |
| 6 | `reminder_settings` | リマインド設定 | 設定 |
| 7 | `reminder_logs` | リマインド送信ログ | ログ |

---

## 5. テーブル定義

### 5.1 departments（部署）

部署のマスタ。表示・絞り込みにのみ使用し、権限判定には使用しない（BR-19）。

| カラム名 | 型 | NULL | 既定値 | 説明 |
|---|---|---|---|---|
| `id` | BIGINT UNSIGNED | NO | AUTO | 主キー |
| `name` | VARCHAR(100) | NO | | 部署名 |
| `sort_order` | INT | NO | 0 | 表示順 |
| `created_at` | TIMESTAMP | YES | NULL | 作成日時 |
| `updated_at` | TIMESTAMP | YES | NULL | 更新日時 |

**インデックス**

| 種別 | 対象 |
|---|---|
| PRIMARY | `id` |
| UNIQUE | `name` |

**備考**

- 管理画面は作成しない。追加・変更はシーダーで行う（SC-3）

---

### 5.2 users（利用者）

Laravel 標準の `users` テーブルに項目を追加して使用する。

**既存カラム（変更しない）**

| カラム名 | 型 | NULL | 説明 |
|---|---|---|---|
| `id` | BIGINT UNSIGNED | NO | 主キー |
| `name` | VARCHAR(255) | NO | 氏名 |
| `email` | VARCHAR(255) | NO | メールアドレス（ログインID / リマインド宛先） |
| `email_verified_at` | TIMESTAMP | YES | 本システムでは使用しない |
| `password` | VARCHAR(255) | NO | ハッシュ化パスワード |
| `remember_token` | VARCHAR(100) | YES | ログイン保持用トークン |
| `created_at` | TIMESTAMP | YES | 作成日時 |
| `updated_at` | TIMESTAMP | YES | 更新日時 |

**追加カラム**

| カラム名 | 型 | NULL | 既定値 | 説明 |
|---|---|---|---|---|
| `employee_number` | VARCHAR(20) | NO | | 社員番号。表示・CSV出力に使用 |
| `role` | ENUM('member','admin') | NO | 'member' | 権限 |
| `status` | ENUM('active','suspended') | NO | 'active' | 状態（有効 / 停止） |
| `department_id` | BIGINT UNSIGNED | NO | | 所属部署 |
| `approver_id` | BIGINT UNSIGNED | YES | NULL | 主承認者 |
| `deputy_approver_id` | BIGINT UNSIGNED | YES | NULL | 代理承認者 |

**インデックス**

| 種別 | 対象 |
|---|---|
| PRIMARY | `id` |
| UNIQUE | `email`（既存） |
| UNIQUE | `employee_number` |
| INDEX | `department_id` |
| INDEX | `approver_id` |
| INDEX | `deputy_approver_id` |
| INDEX | `status`, `role` |

**外部キー**

| カラム | 参照先 | 削除時 |
|---|---|---|
| `department_id` | `departments.id` | RESTRICT |
| `approver_id` | `users.id` | RESTRICT |
| `deputy_approver_id` | `users.id` | RESTRICT |

**備考**

- `approver_id` は業務上必須だが（BR-16）、**DB上は NULL 許可とする。**
  最初の管理者を登録する時点では承認者に指定できる管理者が存在しないため。
  画面からの登録では FormRequest で必須とし、初期データはシーダーで相互設定する
- 承認者に指定できるのは `role = 'admin'` かつ `status = 'active'` の利用者のみ（BR-17）。
  この制約はアプリケーション側で担保する
- 自分自身を承認者に設定できない（FR-USR-10）。アプリケーション側で担保する
- 利用者は削除しない。退職時は `status = 'suspended'` とする（BR-23）

---

### 5.3 weekly_periods（週次期間）

対象週と提出期限を保持する。毎週バッチで自動生成する（BR-02）。

| カラム名 | 型 | NULL | 既定値 | 説明 |
|---|---|---|---|---|
| `id` | BIGINT UNSIGNED | NO | AUTO | 主キー |
| `start_date` | DATE | NO | | 対象週の開始日（月曜日） |
| `end_date` | DATE | NO | | 対象週の終了日（日曜日） |
| `submission_deadline` | DATETIME | NO | | 提出期限（翌週月曜 9:00） |
| `created_at` | TIMESTAMP | YES | NULL | 作成日時 |
| `updated_at` | TIMESTAMP | YES | NULL | 更新日時 |

**インデックス**

| 種別 | 対象 |
|---|---|
| PRIMARY | `id` |
| UNIQUE | `start_date` |

**備考**

- `start_date` の一意制約により、同じ対象週が重複生成されない（FR-RMD-21）
- 対象週は月曜〜日曜の7日間（BR-01）
- 提出期限は `end_date` の翌日 9:00 にあたる（BR-03）

---

### 5.4 weekly_reports（週報）

週報の本体。1利用者・1対象週につき1件（BR-05）。

| カラム名 | 型 | NULL | 既定値 | 説明 |
|---|---|---|---|---|
| `id` | BIGINT UNSIGNED | NO | AUTO | 主キー |
| `user_id` | BIGINT UNSIGNED | NO | | 提出者 |
| `weekly_period_id` | BIGINT UNSIGNED | NO | | 対象の週次期間 |
| `achievement` | TEXT | YES | NULL | 今週の実績（提出時必須 / 2000字） |
| `plan` | TEXT | YES | NULL | 来週の予定（提出時必須 / 2000字） |
| `issue` | TEXT | YES | NULL | 課題・相談事項（任意 / 1000字） |
| `status` | ENUM('draft','submitted','approved','returned') | NO | 'draft' | 状態 |
| `submitted_at` | DATETIME | YES | NULL | 提出日時 |
| `is_late` | BOOLEAN | NO | false | 遅延して提出されたか |
| `approved_by` | BIGINT UNSIGNED | YES | NULL | 承認者 |
| `approved_at` | DATETIME | YES | NULL | 承認日時 |
| `created_at` | TIMESTAMP | YES | NULL | 作成日時 |
| `updated_at` | TIMESTAMP | YES | NULL | 更新日時 |

**インデックス**

| 種別 | 対象 |
|---|---|
| PRIMARY | `id` |
| UNIQUE | `user_id`, `weekly_period_id` |
| INDEX | `weekly_period_id`, `status` |
| INDEX | `status` |
| INDEX | `approved_by` |

**外部キー**

| カラム | 参照先 | 削除時 |
|---|---|---|
| `user_id` | `users.id` | RESTRICT |
| `weekly_period_id` | `weekly_periods.id` | RESTRICT |
| `approved_by` | `users.id` | RESTRICT |

**備考**

- 記載項目は自由記述3項目のみ。明細テーブルは持たない（BR-06）
- `achievement` / `plan` は下書き時に未入力を許すため NULL 許可とし、
  提出時に FormRequest で必須検証する（BR-07）
- `is_late` は提出時に `submitted_at > weekly_periods.submission_deadline` を
  判定して設定する（BR-04）
- 承認取り消し時は `status` を `submitted` に戻し、`approved_by` と
  `approved_at` を NULL に戻す（BR-12）
- `user_id` + `weekly_period_id` の一意制約が、1人1週1件を担保する

---

### 5.5 report_status_histories（状態遷移履歴）

週報の状態が変わるたびに記録する。更新・削除は行わない（BR-13）。

| カラム名 | 型 | NULL | 既定値 | 説明 |
|---|---|---|---|---|
| `id` | BIGINT UNSIGNED | NO | AUTO | 主キー |
| `weekly_report_id` | BIGINT UNSIGNED | NO | | 対象の週報 |
| `operated_by` | BIGINT UNSIGNED | NO | | 操作者 |
| `action` | ENUM('submit','approve','return','cancel_approval') | NO | | 操作種別 |
| `from_status` | ENUM('draft','submitted','approved','returned') | NO | | 遷移前の状態 |
| `to_status` | ENUM('draft','submitted','approved','returned') | NO | | 遷移後の状態 |
| `reason` | TEXT | YES | NULL | 理由（差し戻し・承認取り消し時は必須） |
| `created_at` | TIMESTAMP | YES | NULL | 操作日時 |
| `updated_at` | TIMESTAMP | YES | NULL | 更新日時 |

**インデックス**

| 種別 | 対象 |
|---|---|
| PRIMARY | `id` |
| INDEX | `weekly_report_id`, `created_at` |
| INDEX | `operated_by` |

**外部キー**

| カラム | 参照先 | 削除時 |
|---|---|---|
| `weekly_report_id` | `weekly_reports.id` | CASCADE |
| `operated_by` | `users.id` | RESTRICT |

**操作種別と状態遷移の対応**

| `action` | `from_status` | `to_status` | 理由 |
|---|---|---|---|
| `submit` | `draft` / `returned` | `submitted` | 任意 |
| `approve` | `submitted` | `approved` | 任意 |
| `return` | `submitted` | `returned` | **必須** |
| `cancel_approval` | `approved` | `submitted` | **必須** |

**備考**

- 週報詳細画面で `created_at` の昇順に全件表示する（FR-RPT-10）
- 理由の必須判定はアプリケーション側で行う（BR-11）

---

### 5.6 reminder_settings（リマインド設定）

リマインドの動作設定。**1レコードのみ**保持する（RM-3）。

| カラム名 | 型 | NULL | 既定値 | 説明 |
|---|---|---|---|---|
| `id` | BIGINT UNSIGNED | NO | AUTO | 主キー |
| `is_enabled` | BOOLEAN | NO | true | リマインドの有効 / 無効 |
| `send_time` | TIME | NO | '09:30:00' | 送信時刻 |
| `created_at` | TIMESTAMP | YES | NULL | 作成日時 |
| `updated_at` | TIMESTAMP | YES | NULL | 更新日時 |

**インデックス**

| 種別 | 対象 |
|---|---|
| PRIMARY | `id` |

**備考**

- 初期レコードはシーダーで投入する（`is_enabled = true`, `send_time = '09:30:00'`）
- 件名・本文はテンプレート固定のため、テーブルに持たない（FR-RMD-17）
- 複数レコードを想定しない。取得時は先頭1件を使用する

---

### 5.7 reminder_logs（リマインド送信ログ）

リマインドメールの送信結果。重複送信の防止に使用する（BR-22）。

| カラム名 | 型 | NULL | 既定値 | 説明 |
|---|---|---|---|---|
| `id` | BIGINT UNSIGNED | NO | AUTO | 主キー |
| `user_id` | BIGINT UNSIGNED | NO | | 宛先の利用者 |
| `weekly_period_id` | BIGINT UNSIGNED | NO | | 対象の週次期間 |
| `sent_at` | DATETIME | YES | NULL | 送信日時。キュー投入時点では未確定のため NULL |
| `result` | ENUM('success','failed') | YES | NULL | 送信結果。NULL は送信待ち |
| `error_message` | TEXT | YES | NULL | 失敗時のエラー内容 |
| `created_at` | TIMESTAMP | YES | NULL | 作成日時 |
| `updated_at` | TIMESTAMP | YES | NULL | 更新日時 |

**インデックス**

| 種別 | 対象 |
|---|---|
| PRIMARY | `id` |
| UNIQUE | `user_id`, `weekly_period_id` |
| INDEX | `weekly_period_id` |

**外部キー**

| カラム | 参照先 | 削除時 |
|---|---|---|
| `user_id` | `users.id` | RESTRICT |
| `weekly_period_id` | `weekly_periods.id` | RESTRICT |

**備考**

- `user_id` + `weekly_period_id` の一意制約により、同一利用者・同一対象週への
  二重送信を DB レベルで防止する（FR-RMD-04）
- レコードはキュー投入時に作成し、送信結果が確定した時点で `sent_at` と `result` を更新する。
  **投入時点では成否が決まっていないため、この2列は NULL 許可とする**（`result` が NULL の
  レコードは送信待ちを意味する）
- 送信に失敗したレコードが残るため、再送を行う場合はこのレコードを削除する運用とする

---

## 6. ENUM 定義一覧

| テーブル | カラム | 値 | 意味 |
|---|---|---|---|
| `users` | `role` | `member` | メンバー |
| | | `admin` | 管理者 |
| `users` | `status` | `active` | 有効 |
| | | `suspended` | 停止 |
| `weekly_reports` | `status` | `draft` | 下書き |
| | | `submitted` | 提出済み |
| | | `approved` | 承認済み |
| | | `returned` | 差し戻し |
| `report_status_histories` | `action` | `submit` | 提出 |
| | | `approve` | 承認 |
| | | `return` | 差し戻し |
| | | `cancel_approval` | 承認取り消し |
| `reminder_logs` | `result` | `success` | 送信成功 |
| | | `failed` | 送信失敗 |

---

## 7. マイグレーション作成順序

外部キーの依存関係により、以下の順序で作成する。

| # | マイグレーション | 内容 |
|---|---|---|
| 1 | `create_departments_table` | 部署テーブルを作成 |
| 2 | `add_columns_to_users_table` | `users` に項目を追加し、外部キーを設定 |
| 3 | `create_weekly_periods_table` | 週次期間テーブルを作成 |
| 4 | `create_weekly_reports_table` | 週報テーブルを作成 |
| 5 | `create_report_status_histories_table` | 状態遷移履歴テーブルを作成 |
| 6 | `create_reminder_settings_table` | リマインド設定テーブルを作成 |
| 7 | `create_reminder_logs_table` | リマインド送信ログテーブルを作成 |

`add_columns_to_users_table` は `departments` の作成後に実行する必要がある。
既存のマイグレーションファイルは編集しない。

### 7.1 シーダー

| # | シーダー | 内容 |
|---|---|---|
| 1 | `DepartmentSeeder` | 部署マスタを投入 |
| 2 | `UserSeeder` | 初期管理者を投入し、承認者を相互に設定 |
| 3 | `ReminderSettingSeeder` | リマインド設定の初期レコードを投入 |

`UserSeeder` は管理者を2名以上作成し、相互に `approver_id` を設定する。
これにより `approver_id` が NULL の利用者が残らない状態にする。

---

## 8. 要件との対応

主要な業務ルールをどこで担保するかを示す。

| ルール | 担保する場所 |
|---|---|
| BR-05 週報は利用者×対象週で一意 | `weekly_reports` の UNIQUE 制約 |
| BR-16 主承認者は必須 | FormRequest（DBは NULL 許可） |
| BR-17 承認者は有効な管理者のみ | FormRequest / サービスクラス |
| BR-10 承認できるのは担当・代理のみ | Policy |
| BR-11 差し戻し・取り消しは理由必須 | FormRequest |
| BR-13 全状態遷移を履歴に記録 | サービスクラス（`report_status_histories` へ登録） |
| BR-14 メンバーは自分の週報のみ | Policy / クエリスコープ |
| BR-22 リマインドの重複送信防止 | `reminder_logs` の UNIQUE 制約 |
| BR-23 利用者を削除しない | 外部キー RESTRICT / 削除機能を設けない |
| FR-RMD-21 週次期間の重複生成防止 | `weekly_periods.start_date` の UNIQUE 制約 |
