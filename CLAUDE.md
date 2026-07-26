# CLAUDE.md

このファイルはプロジェクトの固定ルール・規約を定義します。
コーディング・解析・リファクタリングを行う際は必ず本ファイルを参照してください。

## プロジェクト構成

週報システム（週報の記載 → 提出 → 承認 → 差し戻し → 出力）。

- フレームワーク: Laravel 12 / PHP 8.2
- 画面UI: Inertia（`inertiajs/inertia-laravel` v3）+ Vue 3 + Tailwind CSS 4 + Vite 7
  - Blade はルートテンプレート `resources/views/app.blade.php` のみ。画面は Vue の単一ファイルコンポーネントで作る
  - 画面コンポーネントは `resources/js/Pages/` 配下に置き、`Inertia::render('Report/Edit', [...])` の第1引数と同じパスで対応させる
  - Ziggy は採用しない。Vue 側では `/reports/${report_id}/approve` のようにパスを直接記述する
- DB: MySQL（`weekly_report_system` / utf8mb4_unicode_ci）
- ルーティング:
  - 管理画面: `routes/manage.php`
  - 公開サイト: `routes/web.php`
- アーキテクチャ: MVC + FormRequest + サービスクラス

## コーディングルール

### 基本規約

1. **PSR規約に準拠すること**（PSR-1 / PSR-12）
2. **命名規則**
   - 変数・定数: スネークケース（例: `$user_name`, `MAX_RETRY_COUNT`）
   - クラス名: パスカルケース（例: `UserService`）
   - メソッド名: キャメルケース（例: `getUserList()`）
3. **比較演算子は必ず `===` / `!==` を使用すること**（`==` / `!=` は禁止）

### 型・記述スタイル

- Controller のメソッドは戻り値の型を厳格に指定すること
  ```php
  public function index(): \Inertia\Response
  {
      return Inertia::render('Report/Index', [
          'reports' => $this->report_service->getListForUser($request->user()),
      ]);
  }
  ```
- 画面を返すメソッドは `\Inertia\Response`、更新後にリダイレクトするメソッドは
  `\Illuminate\Http\RedirectResponse`、CSV などのダウンロードは
  `\Symfony\Component\HttpFoundation\StreamedResponse` を明示する

### クラス構成（必須）

生成時に省略されやすいため、以下は**必ず**作成すること:

- バリデーションは **FormRequest** クラスに定義する（Controller内に直接書かない）
- ビジネスロジックは **サービスクラス** に切り出す（ファットコントローラー禁止）

### 実装前の確認

- **テーブルを扱うコードを書く前に、必ず最新のマイグレーション / テーブル定義を参照すること**
  記憶や既存コードの記述に頼ると、変更前のカラム名のまま生成してしまう
- 基底クラスが存在する場合はそれを継承して実装すること

### 禁止事項

- `==` / `!=` による緩い比較
- Controller へのビジネスロジックの直書き
- 既存マイグレーションファイルの編集・削除
  （テーブルに変更が生じる場合は新しいマイグレーションファイルを作成する）
- モックデータ・ダミー実装での代替（明示的に指示された場合を除く）

## 参照ファイルマッピング

トークン消費と参照時間を抑えるため、目的別の参照先を以下に定義する。

| 目的 | 参照先 |
|---|---|
| テーブル定義 | `database/migrations/` |
| バリデーション | `app/Http/Requests/` |
| ビジネスロジック | `app/Services/` |
| 権限判定 | `app/Policies/` |
| 管理画面ルーティング | `routes/manage.php` |
| 公開ルーティング | `routes/web.php` |
| 画面コンポーネント | `resources/js/Pages/` |
| 共通UIコンポーネント | `resources/js/Components/` |
| 画面共通レイアウト | `resources/js/Layouts/` |
| 全画面で共有するプロパティ（ログイン利用者・権限・フラッシュ） | `app/Http/Middleware/HandleInertiaRequests.php` |
| フロントエンドのビルド設定 | `vite.config.js` |
| 配色・フォント等のデザイントークン | `resources/css/app.css` |

## 生成後のチェック

- 生成コードは必ず担当者がレビュー・動作確認を行う前提とする
- リファクタリング依頼時: 重複コード削除・複雑なロジックの簡略化・可読性向上・関数分割・無駄な抽象化の削除を行う
- レビュー依頼時: 脆弱性・危険コード・セキュリティリスク・権限問題の観点でチェックする
