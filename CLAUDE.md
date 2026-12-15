# CLAUDE.md

質問の回答はすべて日本語で表示。

## 環境

PHP 8.5
Laravel 10.x
DB MySQL 8.4
フロントエンド Vite,Tailwind CSS ^3.4.0 @tailwindcss/forms
開発ツール: Docker, Laravel Sail, phpMyAdmin
DockerとDocker Composeを使用して環境をコンテナ化する
COACHTECH側が提示した環境構築手順（「環境構築手順」シート）を遵守する

## アーキテクチャ（Traditional Web + 公開API）

・Webブラウザ向け機能は Traditional Web（Blade + セッション認証（Cookie））で実装する
  - routes/web.php と通常のコントローラー（app/Http/Controllers/）を使用する
・外部アプリケーション向けの公開API（JSON）も基本機能として実装する
  - routes/api.php と Api\V1 名前空間のコントローラー（app/Http/Controllers/Api/V1/）を使用する
  - 基本機能では認証なしの CRUD として実装し、応用機能で Sanctum によるトークン認証を後付けする

## Blade が前提にしているバックエンド仕様

Blade は変更せずにバックエンドを合わせる方針。実装時は以下の名前を Blade と一致させること。

## 命名規則

・Laravelの標準命名規則（PSR-12準拠）に従うこと
- 変数/メソッド: camelCase
- クラス: PascalCase
- DBテーブル: snake_case（複数形）
- DBカラム: snake_case（単数形）
- モデル名：アッパーキャメル
- コントローラー名：アッパーキャメル
- フォームリクエスト名：アッパーキャメル
- マイグレーションファイル名：スネークケース
- シーディングファイル名：アッパーキャメル
・変数名やメソッド名に a, x など意味のない命名をしないこと
・ローマ字（例: okyakusama）など英単語ではないもので命名しないこと

## コード品質

・Laravel Pintを使用してコードを自動整形すること
  - コミット前に vendor/bin/pint を実行し、整形されたコードをコミットする
  - 採点基準: sail bin pint --test を実行し「No fixable issues were found」と表示されること
・DB操作にはEloquentを最大限活用し、クエリビルダや生SQLは原則使用しない
・N+1問題を避けるため、with()メソッドによるEager Loadingを適切に使用する
・コントローラーはリクエストの受付とレスポンスの返却に専念させる
・複雑なビジネスロジックはモデルやサービスクラス（任意）に記述する
・バリデーションロジックは必ずFormRequestクラスに分離する
・認可処理（リソースの所有者チェック等）は必ずPolicyクラスで実装する
・コントローラーで $this->authorize() を使用してPolicyを適用する
・DB接続情報やAPIキーなどの設定値は必ず.envファイルで管理し、コード内に直接書き込まない（ハードコーディング禁止）

## 要件遵守

・開発言語はCOACHTECHの教材内の言語を使用する
・案件シート内の設計に沿って作成する
・認証やバリデーションなど、指定された技術以外で実装しない

## git 

プッシュ時に作業ブランチを切ってPRを作る
・【重要】機能ごとにブランチを作成し、mainブランチにマージする
・コミットメッセージは「何をしたか」が明確にわかるように記述する（例: feat: 書籍一覧表示を実装）

## README.md 記載必須項目

- プロジェクト名: 「BookShelf 書籍レビューアプリ」など、内容がわかるタイトル
- 概要: プロジェクトの目的と、実装した機能の概要説明
- ER図: 自分で設計したER図の画像またはMermaid記法でのテキスト
- 環境構築手順: 「環境構築手順」シートを参考に、誰でも環境構築ができるように詳細に記載
- 使用技術: Laravel 10, MySQL, Dockerなど、使用した技術スタック一覧
- 作成者: 自分の名前
- APIエンドポイント一覧: 実装したAPIのエンドポイント一覧（メソッド・パス・概要）
- 開発環境URL: 開発環境のURL（例: http://localhost ）

## 日本語化（バリデーション・認証メッセージ）について（基本）
config/app.php の locale を ja にし、lang/ja/ にメッセージファイルを手動配置して行います。
laravel-lang/lang などの laravel-lang/* 系パッケージ（composer require laravel-lang/...）は導入しないでください。
