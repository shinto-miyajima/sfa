# SFA マルチテナント化 設計メモ

最終更新: 2026-06-09

## 1. 目的

SFA を **sysad_hub（中央ハブ）** 配下のマルチテナント SaaS として動かす。

- 企業（テナント）ごとにデータを分離する
- 企業ごとに使える機能を制限する（`tenant_features`）
- ユーザーは所属テナント（`tenant_id`）に紐づく

---

## 2. 現状整理（2026-06-09 時点）

### sysad_hub（中央ハブ）= 構築済み

| テーブル | 役割 |
|---|---|
| `tenants` | 契約企業。**企業ごとに DB を分離**する情報を保持（`db_database` / `db_host` / `db_username` / `db_password_encrypted` / `db_port`）。`user_limit` / `contract_status` あり |
| `users` | **全テナント横断のログインアカウント**。各行に `tenant_id`・`login_id`・`email`・`password`・`user_status`。`UNIQUE(tenant_id, email)` / `UNIQUE(tenant_id, login_id)` |
| `apps` | サービス定義（`crm` / `sfa`） |
| `features` | アプリ別の機能キー。SFA は home / schedule / report / analytics / timecard / overtime / leave / project / allowance / user / settings |
| `tenant_features` | テナント × 機能の ON/OFF（`enabled`） |
| `tenant_apps` | テナントの契約アプリ・プラン・上限 |
| `plans` | プラン定義 |
| `roles` / `role_permissions` / `role_user` / `permissions` | 権限（tenant_admin / sfa_admin / sfa_user 等） |
| `master_users` | ハブ運営者（sysad 側の管理者） |

> 注意: `tenants.db_database` は `tenant_t1001_db` 等を指すが、**それらの DB はまだ存在しない**（`SHOW DATABASES LIKE 'tenant_%'` が空）。設計は DB 分離型だが実体は未作成。

### SFA 本体（このプロジェクト）= テナント連携 未実装

- DB は `sfa` 1つ。全テナント分のデータがここに入る前提の構造。
- `sfa.users` = **業務ユーザー（社員）テーブル**。`username` / `email` / `password` に加え、`workplace_id` / `department_id` / `position_id` / `user_type` / `auth_labor` / 勤務体制 など SFA 固有プロフィールを持つ。
- 業務データ（`dailies` / `timecards` / `schedules` / `projects` / `leave_*` 等）はすべて `sfa.users.id` を FK で参照。
- 認証は Laravel Breeze。`config/auth.php`: guard=`web`(session) / provider=`users` → `App\Models\User`（= `sfa.users`）。`tenant` の概念なし。
- `config/database.php` に hub / tenant 用コネクションなし。

### 核心的な論点：ユーザーが二重構造

| | sysad_hub.users | sfa.users（業務） |
|---|---|---|
| 役割 | ログイン認証・テナント所属の管理 | 社員プロフィール・業務データの所有者 |
| tenant_id | あり | なし |
| password | あり | あり |
| 業務 FK | なし | あり（全業務データが参照） |

→ **どちらを「ログインの真実」とし、どう対応付けるか**を決める必要がある。

---

## 3. アーキテクチャの選択肢

### 案 A：DB 分離型（ハブ設計どおり）

- テナントごとに `tenant_xxxx_db`（中身は現 `sfa` スキーマ）を作成。
- ログインは `sysad_hub.users` で認証 → `tenant_id` 確定 → `tenants.db_database` へ**動的に DB 接続を切替**。
- 業務ユーザーはテナント DB 内の `users`。hub.users とは `login_id`（または email）で対応付け。
- 機能制限は `tenant_features`。

**長所**: データ分離が物理的に強固／ハブの既存設計と完全一致／テナント単位のバックアップ・移設が容易。
**短所**: 接続切替・マイグレーションの仕組みが必要／全テナント横断集計がしづらい／ユーザー二重管理（hub と tenant）。

### 案 B：行レベル分離（単一 DB + tenant_id 列）

- `sfa` DB を維持し、`users` をはじめ各テーブルに `tenant_id` を追加。
- Eloquent のグローバルスコープで全クエリを `tenant_id` で絞る。
- ログインは `sfa.users`（tenant_id 付き）で認証、または hub で認証して tenant_id を session 保持。

**長所**: 実装が比較的軽い／横断集計が容易／DB 1つで運用シンプル。
**短所**: ハブの `db_database` 設計と乖離／スコープ漏れ＝情報漏洩リスク／全テーブル改修。

### 案 C：ハイブリッド（認証はハブ集約・データは行レベル）

- 認証は `sysad_hub.users` に一元化（テナント横断 SSO）。
- データは案 B（単一 `sfa` DB + tenant_id 列）。
- DB 分離は将来 `db_database` を使って案 A へ移行可能な余地を残す。

---

## 4. 決定：案 C（単一 DB + tenant_id 行レベル分離）

2026-06-09 ユーザー決定。

- `sfa` DB を維持し、テナント所有テーブルに `tenant_id` 列を追加。
- Eloquent グローバルスコープで全クエリを現在テナントの `tenant_id` で自動絞り込み＋作成時に自動付与。
- ハブ（`sysad_hub`）は **コントロールプレーン**として利用：テナント情報・契約状態・`tenant_features`（機能制限）の参照元。データプレーンは `sfa` DB に一本化。
- `tenants.db_database` 等の DB 分離カラムは案 C では未使用（将来案 A へ移行する余地として残す）。

---

## 5. 案 C での設計詳細

### 5.1 DB コネクション

`config/database.php` に `hub` コネクション（`sysad_hub` 固定）を追加。

- `mysql`（既定 = `sfa`）：業務データプレーン。`tenant_id` 列で行レベル分離。
- `hub`（`sysad_hub`）：テナント情報・契約状態・`tenant_features`（機能制限）の参照専用。

ハブ系モデル（`Tenant` / `TenantFeature` 等）は `protected $connection = 'hub'`。業務モデルは既定 `mysql` のまま。

### 5.2 tenant_id 列の追加

テナント所有テーブルすべてに `tenant_id`（bigint unsigned, NOT NULL, index）を追加。対象（業務データ）:

`users` / `departments` / `workplaces` / `positions` / `projects` / `dailies` / `timecards` / `schedules` / `leave_*` / `overtime_*` / `allowance_*` / `monthly_work_infos` / `holidays` / `categories` / `comments` / `notifications` / `system_settings` ほか、テナント単位で閉じる全テーブル。

- 既存全レコードは初期テナントへ一括 UPDATE して埋める（§6-3）。
- ユニーク制約は `(tenant_id, ...)` の複合へ作り直す（例 `users_email_unique` → `UNIQUE(tenant_id, email)`）。
- マスタ系（auth_types / leave_types 等の固定マスタ）はテナント共通にするか個別にするか要判断（§6 未決2）。

### 5.3-bis 認証元の変更：hub.users へ集約（2026-06-09 後半 決定）

**ユーザーの実体は `sysad_hub.users` に一本化。SFA 側にはユーザーテーブルを置かない。**

- `sysad_hub.users` を SFA ユーザー構造に拡張済み（`user_type` / `auth_labor` / `auth_project` / `workplace_id` / `department_id` / `position_id` / `working_hour` / `working_system` / `trial_period` / `joining_date` / `username` / `caocam_*` / `is_active` / `email_verified_at` / `remember_token` 等を追加、`email` をグローバル一意化）。← ハブ側で実施済み。
- 既存 `sfa.users`（27件, id 1〜28）は**同一 ID のまま** hub.users へ移行済み（全 tenant_id=9）。業務データの user_id 参照はズレない。
- **`sfa.users` テーブルは削除し、`sysad_hub.users` への更新可能ビュー（同名 `users`）に置換**。
  - 実行 SQL: `buckup/users_to_view.sql`（入力FK23本を drop → DROP TABLE users → `CREATE VIEW users AS SELECT * FROM sysad_hub.users`）。
  - 同一 MySQL サーバーのため、SFA 連携（JOIN・pivot・生クエリ・Eloquent リレーション）は**コード無変更で動作**。SELECT/INSERT/UPDATE/DELETE すべてビュー経由で hub.users に反映（検証済み）。
- これにより「SFA にユーザーを置かない」「認証は hub.users を見に行く」を満たしつつ、業務ロジックを壊さない。
- `App\Models\User` は既定（sfa）接続のまま（ビュー経由で hub.users を参照）。`$connection='hub'` への切替は不要・非推奨（リレーション・pivot・JOIN が DB 跨ぎで壊れるため）。

### 5.3 認証フロー（テナント特定 = メールで一意。2026-06-09 決定）

`email` を**全テナントでグローバル一意**とし、メールアドレスからテナントを逆引きする。ログイン UI は現行 Breeze（email + password）をほぼ変更せず使える。

```
[ログイン画面]  入力: email + password （現行のまま）
        ↓
  ① sfa.users を email でグローバル検索し password 検証（Breeze 標準）
        ↓
  ② 認証済み $user->tenant_id を取得
        ↓
  ③ hub.tenants で契約状態チェック（停止中テナントは拒否してログアウト）
        ↓
  ④ is_active / user_status 確認、session に tenant_id を保存、機能集合をロード
```

- 認証元は **`sfa.users`（tenant_id 付き）** に一本化。`hub.users` は SFA では使わない（同期は当面しない＝§6 未決3）。
- **制約**: 同一メールアドレスは 1 テナントにしか所属できない。`users_email_unique` は **グローバル UNIQUE(email) のまま維持**（tenant_id との複合化は不要）。`username` は `UNIQUE(tenant_id, username)` の複合にする。
- テナント解決はログイン直後の `Authenticated` イベント / `AuthenticatedSessionController::store` 後段で実施。

### 5.4 テナントスコープ（行レベル分離の中核）

- 現在テナントを保持する `CurrentTenant`（シングルトン / コンテナbind）を用意。`ResolveTenant` ミドルウェアが session の `tenant_id` をセット。
- `BelongsToTenant` トレイト + `TenantScope`（Eloquent グローバルスコープ）を業務モデルに付与:
  - SELECT 時に `where tenant_id = 現在テナント` を自動付与。
  - `creating` 時に `tenant_id` を自動セット。
- これにより既存コントローラの大半は無改修でテナント分離が効く（生 `DB::` クエリ・`withoutGlobalScope` 箇所は個別確認が必要）。

### 5.5 機能制限

- `hub.tenant_features`（tenant_id, app_id=SFA(=2), feature_key, enabled=1）を参照。
- 各リクエストで `ResolveTenant` が現テナントの有効 feature_key 集合をハブから取得し `CurrentTenant` に保持。**ハブのオン/オフ切替を即時反映するためキャッシュしない**（`tenant_features` は索引付きの軽量クエリ）。
- ミドルウェア `CheckFeature:{feature_key}` をルートグループに付与し、無効機能は 403 / リダイレクト。
- サイドメニュー（`resources/views/components/side.blade.php`）を feature で出し分け。
- Blade ディレクティブ `@feature('schedule') ... @endfeature` を用意。

### 5.6 ロール／権限

- 当面は SFA 既存の `user_type` / `auth_labor` / `auth_project` を維持（機能制限はテナント単位の `tenant_features` で別軸）。
- hub の `roles` 連携は将来課題（§6 未決2）。

---

## 6. 未決事項（要ユーザー判断）

1. **マスタ・権限の扱い**：固定マスタ（auth_types 等）をテナント共通にするか個別 tenant_id にするか。権限は SFA 既存維持で良いか。
2. **既存 `sfa` データの初期テナント**：現行データを `tenants` のどの行（例 T1001）に割り当てるか。
3. **`hub.users` との関係**：SFA の認証は `sfa.users` に一本化し、`hub.users` とは当面同期しない方針で良いか。
4. **app_id**：SFA = `apps.id = 2` 固定で良いか（`app_code='sfa'` から解決）。

> 決定済み: アーキテクチャ=案C（§4）／テナント特定=メールでグローバル一意（§5.3）。

---

## 7. 実装ステップ（案 C）＝ 実装状況（2026-06-09）

1. ✅ `config/database.php` に `hub` コネクション追加 + `.env` に hub DB 設定。
2. ✅ ハブ系モデル `App\Models\Hub\Tenant` / `TenantFeature`（`hub` 接続）作成。
3. ✅ 全業務テーブル（30）へ `tenant_id` 追加マイグレーション + ユニーク再構築 + 既存データを T1006(id=9) へ割当。
   - `database/migrations/2026_06_09_135746_add_tenant_id_to_business_tables.php`
   - バックアップ: `buckup/sfa_before_tenant_*.sql`
4. ✅ テナント基盤 `App\Tenancy\`（`CurrentTenant` / `TenantScope` / `BelongsToTenant` / `TenantFeatureResolver`）+ `ResolveTenant` ミドルウェア（web group append）。27 業務モデルへ `BelongsToTenant` 適用。
5. ✅ ログイン: email グローバル認証のまま、`AuthenticatedSessionController::store` でテナント契約状態を確認。`ResolveTenant` が毎リクエストで tenant_id・機能集合を解決。
6. ✅ `CheckFeature`（alias `feature:`）+ Blade `@feature` + サイドメニュー出し分け。ルートは module 単位で `feature:xxx` ゲート（schedule/report/analytics/timecard/overtime/leave/project/allowance/user/settings）。
7. ✅ `UserRegController::store` で `user_limit` 超過チェック（`Tenant::effectiveUserLimit`）。email 重複チェックを `withoutTenant()` でグローバル化。
8. ⏳ **生クエリ棚卸し（継続中）** → §8。

---

## 8. 生クエリ（DB::table）漏洩監査 ＝ 残タスク

`DB::table('...')` はグローバルスコープを迂回するため、**2社目のデータ投入時にテナント横断で漏洩する**。現状は全データが T1006(id=9) のみのため未顕在。

### 対処方針
- **一覧・全件取得系**（`->get()` / `->paginate()` でユーザー条件なし、マスタの drop-down 等）が高リスク → `->where('テーブル.tenant_id', \App\Helpers\Helper::tenantId())` を追加。
- `->where('user_id', auth()->id())` 等で**実質ユーザー単位に絞られている**クエリは低リスク（ユーザーが単一テナント所属のため自然に分離）。ただし JOIN 先のマスタ全件結合は要確認。
- 可能なら `DB::table()` を Eloquent モデル（自動スコープ）へ置換するのが恒久対策。
- ヘルパー `App\Helpers\Helper::tenantId()` を用意済み（現テナント ID、CLI 時 null）。

### 監査対象（生クエリを含む 27 ファイル / 約 180 箇所）
Console: `CopyProjectTargetForNewMonth`(3)
Exports: `ProjectRowExport`(2)
Controllers: `AllowanceMonthlySales`(1) `AllowanceSales`(3) `AllowanceSkill`(7) `AllowancePhone`(5) `Calendar`(1) `Dashboard`(11) `Leave`(5) `CalendarMobile`(2) `LeaveApproval`(4) `FileUpload`(6) `Overtime`(21) `ProjectEdit`(6) `MyPage`(2) `OvertimeApproval`(4) `ProjectDetail`(3) `ProjectTotalExcel`(4) `Setting`(13) `ProjectList`(11) `ScheduleRegistration`(3) `SettingEdit`(23) `TimecardExport`(16) `TimeCard`(16) `UserReg`(3) `UserList`(1) `UserEdit`(4)

### 対応済み（代表例）
- ✅ `UserListController`（ユーザー一覧）: `users.tenant_id` 絞り込み追加。
- ✅ `UserRegController`（index の勤務先/部署/役職 drop-down、store の email 重複チェック）。

### 推奨着手順（高リスク順）
1. 管理系の全件一覧/マスタ drop-down: `UserEdit` / `Setting` / `SettingEdit` / 各 `Allowance*`。
2. 集計・横断系: `Dashboard` / `ProjectList` / `ProjectTotalExcel` / `SaleTally*`。
3. その他 `Overtime` / `TimeCard` / `Leave` 系（多くはユーザー条件付きで低リスク、要個別確認）。
4. CLI: `CopyProjectTargetForNewMonth`（バッチはテナントループが必要）。

> CLI / バッチはログインコンテキストが無く `CurrentTenant` 未設定 → スコープが効かない。テナントごとに明示ループする設計が必要（別タスク）。
