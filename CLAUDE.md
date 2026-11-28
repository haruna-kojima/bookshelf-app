# CLAUDE.md

質問の回答はすべて日本語で表示。

## 環境

PHP 8.5
Laravel 10.x
DB MySQL 8.4
フロントエンド Vite,Tailwind CSS ^3.4.0 @tailwindcss/forms
開発ツール: Docker, Laravel Sail, phpMyAdmin
DockerとDocker Composeを使用して環境をコンテナ化する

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
・DB操作にはEloquentを最大限活用し、クエリビルダや生SQLは原則使用しない
・N+1問題を避けるため、with()メソッドによるEager Loadingを適切に使用する
・コントローラーはリクエストの受付とレスポンスの返却に専念させる
・複雑なビジネスロジックはモデルやサービスクラス（任意）に記述する
・バリデーションロジックは必ずFormRequestクラスに分離する

## git 

プッシュ時に作業ブランチを切ってPRを作る

## 日本語化（バリデーション・認証メッセージ）について（基本）
config/app.php の locale を ja にし、lang/ja/ にメッセージファイルを手動配置して行います。
laravel-lang/lang などの laravel-lang/* 系パッケージ（composer require laravel-lang/...）は導入しないでください。
