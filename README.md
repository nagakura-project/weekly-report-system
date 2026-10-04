# 週報システム

週報の記載から提出・承認・差し戻し・CSV出力までを扱う社内向けシステム。

独自要素として **未提出者の自動リマインド** を備える。提出期限を基準に未提出者を検出し、
キュー経由でリマインドメールを送信、送信ログで重複送信を防ぎ、管理者には提出状況を
マトリクス表示する。

## 機能

権限は **メンバー** と **管理者** の2種。管理者も週報の提出対象とする。
承認は利用者ごとに **主承認者**（必須）と **代理承認者**（任意）を割り当てる方式で、
担当する週報のみ承認・差し戻しできる。自分の週報は自分で承認できない。

| 記号 | 機能 | 概要 |
|---|---|---|
| AUTH | 認証 | ログイン・ログアウト・パスワード変更 |
| MENU | メニュー | 今週の状態・期限超過・差し戻し件数・承認待ち件数を表示 |
| RPT | 週報報告 | 作成・下書き保存・提出・閲覧。記載は自由記述3項目 |
| APV | 承認 | 承認・差し戻し・承認取り消し。理由は必須 |
| CSV | 出力 | CSV出力（UTF-8 BOM付き）。メンバーは自分の分のみ |
| USR | 利用者管理 | 利用者の一覧・登録・編集・パスワード再発行 |
| RMD | リマインド | 未提出者の自動催促・提出状況マトリクス・設定 |

主な業務ルール:

- 対象週は月曜〜日曜。提出期限は **対象週の翌週月曜 9:00**
- 期限後も提出できるが、遅延として記録する
- 週報は「利用者 × 対象週」で一意（1人1週1件）
- 承認済みは編集不可。誤承認は承認取り消しで提出済みに戻す
- リマインドは締切後に **1回のみ**、未提出者本人へ送信する

画面は13画面。詳細は [docs/screen-design.md](docs/screen-design.md) を参照。

## ドキュメント

| 書面 | ファイル | 内容 |
|---|---|---|
| 決定事項一覧 | [docs/decisions.md](docs/decisions.md) | 設計判断26件とその根拠 |
| 要件定義書 | [docs/requirements.md](docs/requirements.md) | 機能要件・業務ルール・非機能要件 |
| DB設計書 | [docs/database-design.md](docs/database-design.md) | ER図・テーブル定義7本 |
| 画面設計書 | [docs/screen-design.md](docs/screen-design.md) | 画面レイアウト・項目定義・メッセージ一覧 |
| 詳細設計書 | [docs/detailed-design.md](docs/detailed-design.md) | クラス構成・ルーティング・バッチ処理 |

コーディング規約は [CLAUDE.md](CLAUDE.md) を参照。

## 技術構成

| 領域 | 採用技術 |
|---|---|
| バックエンド | Laravel 12 / PHP 8.2 |
| 画面 | Inertia v3 + Vue 3 + Tailwind CSS 4 |
| ビルド | Vite 7 |
| DB | MySQL 8（utf8mb4_unicode_ci） |
| キュー | database ドライバ |
| メール | 開発: log ドライバ / 本番: SMTP |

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
   `DB_*` を修正する。`APP_TIMEZONE` は `Asia/Tokyo` とすること。週の区切り・提出期限・
   遅延判定がこの設定に依存する。

4. マイグレーションと初期データを実行する

   ```bash
   php artisan migrate
   php artisan db:seed
   ```

   シーダーで部署3件と利用者5名が投入される。管理者2名は承認者を相互に設定しており、
   承認者が未設定の利用者が残らないようにしている。

5. 当週の週次期間を生成する

   ```bash
   php artisan weekly-period:generate
   ```

   週次期間が無いと週報を作成できない。通常は毎週月曜にスケジューラが自動生成する。

6. フロントエンドをビルドする

   ```bash
   npm run build
   ```

   `public/build/` は Git 管理外のため、取得直後は必ずビルドが必要。

### 初期アカウント（開発用）

パスワードはいずれも `password`。**検証用のダミーデータであり、運用環境には持ち込まないこと。**

| 社員番号 | 氏名 | メールアドレス | 権限 | 備考 |
|---|---|---|---|---|
| E-0001 | 山田 太郎 | yamada@example.com | 管理者 | 佐藤の主承認者 |
| E-0002 | 田中 三郎 | tanaka@example.com | 管理者 | 鈴木・高橋の主承認者 |
| E-0012 | 佐藤 花子 | sato@example.com | メンバー | |
| E-0021 | 鈴木 一郎 | suzuki@example.com | メンバー | |
| E-0022 | 高橋 次郎 | takahashi@example.com | メンバー | 状態が「停止」。ログイン不可の確認用 |

## 起動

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

### 常駐させるプロセス

週次期間の自動生成とリマインドの送信には、以下の2つが動いている必要がある。

```bash
php artisan schedule:work   # スケジューラ（本番はタスクスケジューラから schedule:run を毎分）
php artisan queue:work      # キューワーカー（リマインドメールの送信）
```

リマインドの送信時刻は画面から変更できるため、スケジューラは毎分 `reminder:send` を実行し、
コマンド側で設定値と時刻を突き合わせている。手動で実行する場合は時刻判定を飛ばせる。

```bash
php artisan reminder:send --force
```

## 実装状況

設計書5本の作成と、全13画面の実装・動作確認が完了している。

- [x] Laravel 12 / Inertia v3 / Vue 3 / Tailwind 4 / Vite 7 の基盤構築
- [x] 設計書（決定事項・要件定義・DB設計・画面設計・詳細設計）
- [x] DB設計とマイグレーション（部署・利用者拡張・週次期間・週報・状態遷移履歴・リマインド設定・送信ログ）
- [x] 権限制御（メンバー / 管理者）と承認者の割り当て
- [x] 週報ワークフロー（記載 → 提出 → 承認 → 差し戻し → 再提出 → 承認取り消し）
- [x] 未提出者の自動リマインド（検出・キュー・メール送信・送信ログ・提出状況マトリクス）
- [x] CSV出力
- [x] 画面一式（13画面）
- [x] 自動テスト（Feature テスト50件。認証・権限・週報ワークフロー・承認・リマインド）

テストは SQLite のインメモリDBで動くため、MySQL を起動していなくても実行できる。

```bash
php artisan test
```

### 対象外（将来対応）

設計時に対象外と判断した項目。詳細は [docs/decisions.md](docs/decisions.md) を参照。

| 項目 | 理由 |
|---|---|
| PDF出力 | 今回はCSVで運用する（`SC-1`） |
| 招待制の認証 | 管理者が初期パスワードを発行する方式とした（`AC-1`） |
| メールによるパスワード再設定 | 忘れた場合は管理者が再発行する（`SC-4`） |
| 部署マスタの管理画面 | 部署の追加・変更はシーダーで対応する（`SC-3`） |
| 週報の作業明細・工数集計 | 記載を自由記述3項目のみとしたため（`WR-1`） |

## リポジトリの運用

Private リポジトリの招待制で運用する。参加者の追加は Settings > Collaborators and teams から
行い、**ロールは Read（プルのみ）** を付与する。

`.env` は Git 管理外。接続情報や認証情報をコミットしないこと。設定項目を追加した場合は
`.env.example` にも反映する。
