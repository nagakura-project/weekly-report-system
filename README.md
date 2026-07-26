# 週報システム

週報の記載から提出・承認・差し戻し・出力までを扱う社内向けシステム。

独自要素として **未提出者の自動リマインド** を備える。提出期限を基準に未提出者を検出し、
キュー経由でリマインドメールを送信、送信ログで重複送信を防ぎ、管理者には提出状況を
マトリクス表示する。

## 技術構成

| 領域 | 採用技術 |
|---|---|
| バックエンド | Laravel 12 / PHP 8.2 |
| 画面 | Inertia v3 + Vue 3 + Tailwind CSS 4 |
| ビルド | Vite 7 |
| DB | MySQL 8（utf8mb4_unicode_ci） |

コーディング規約は [CLAUDE.md](CLAUDE.md) を参照。

## 開発環境の構築

### 前提

- PHP 8.2 以上（XAMPP 同梱の PHP を利用）
- Composer 2
- **Node.js 20 以上**（Vite 7 の要件。18 系ではビルドできない）
- MySQL 8（XAMPP 同梱の MySQL を利用）

### 手順

1. データベースを作成する

   ```sql
   CREATE DATABASE weekly_report_system
     CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
   ```

2. 依存パッケージを取得する

   ```bash
   composer install
   npm install
   ```

3. 環境設定ファイルを用意する

   ```bash
   cp .env.example .env
   php artisan key:generate
   ```

   接続先が既定（`127.0.0.1:3306` / `root` / パスワードなし）と異なる場合は `.env` の
   `DB_*` を修正する。

4. マイグレーションを実行する

   ```bash
   php artisan migrate
   ```

5. フロントエンドをビルドする

   ```bash
   npm run build
   ```

   `public/build/` は Git 管理外のため、取得直後は必ずビルドが必要。

### 起動

`APP_URL` は `https://localhost` を想定している。HTTPS で動かす場合は XAMPP の Apache に
DocumentRoot を本プロジェクトの `public/` に向けた VirtualHost を設定する。

HTTP で手早く確認する場合は、`.env` の `APP_URL` を `http://127.0.0.1:8000` に変更した上で
以下を実行する。

```bash
php artisan serve
```

なお HTTPS ページから Vite 開発サーバー（`http://localhost:5173`）の資産を読むと混在
コンテンツとしてブロックされるため、HTTPS で動かす間は `npm run dev` ではなく
`npm run build` 済みの資産を使う。

## 実装状況

Laravel + Inertia + Vue の基盤構築までが完了している。

- [x] Laravel 12 / Inertia v3 / Vue 3 / Tailwind 4 / Vite 7 の基盤構築
- [x] MySQL 接続設定と Laravel 標準テーブルのマイグレーション
- [ ] DB 設計（部署・利用者拡張・招待・週次期間・週報・明細・状態遷移履歴・リマインド）
- [ ] 権限制御（管理者 / 承認者 / 一般）と招待制の認証
- [ ] 週報ワークフロー（記載 → 提出 → 承認 → 差し戻し）
- [ ] 未提出者の自動リマインド
- [ ] 出力処理（CSV / PDF）
- [ ] 画面一式（ダッシュボード・週報・管理者画面）
- [ ] DB 設計書・画面デザイン仕様

## リポジトリの運用

Private リポジトリの招待制で運用する。参加者の追加は Settings > Collaborators から行う。

`.env` は Git 管理外。接続情報や認証情報をコミットしないこと。設定項目を追加した場合は
`.env.example` にも反映する。
