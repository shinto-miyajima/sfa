@php
// テナント機能制限（sysad_hub.tenant_features）。'feature' キーが無効なメニューは非表示。
$tenant = app(\App\Tenancy\CurrentTenant::class);

$rawMenus = [
    ['route' => 'dashboard', 'icon' => 'bi-house-door-fill', 'label' => 'ホーム', 'mini_label' => 'ホーム', 'feature' => 'home'],
    ['route' => 'schedule.calendar', 'icon' => 'bi-calendar3', 'label' => 'スケジュール', 'mini_label' => 'スケジュール', 'feature' => 'schedule'],
    ['heading' => '日報管理'],
    ['route' => 'daily.list', 'icon' => 'bi-envelope-paper-fill', 'label' => '日報一覧', 'mini_label' => '日報', 'feature' => 'report'],
    ['route' => 'daily.summary', 'icon' => 'bi-pie-chart-fill', 'label' => '週次・月次レポート', 'mini_label' => 'レポート', 'feature' => 'analytics'],
    ['heading' => '労務管理'],
    ['route' => 'labor.timecard', 'icon' => 'bi-calendar2-range-fill', 'label' => 'タイムカード', 'mini_label' => 'タイムカード', 'feature' => 'timecard'],
    ['route' => 'labor.overtime', 'icon' => 'bi-stack-overflow', 'label' => '残業', 'mini_label' => '残業', 'feature' => 'overtime'],
    ['route' => 'labor.leave', 'icon' => 'bi-moon-stars-fill', 'label' => '休暇' , 'mini_label' => '休暇', 'feature' => 'leave'],
    ['heading' => '案件管理'],
    ['route' => 'order.project_list', 'icon' => 'bi-file-earmark-text-fill', 'label' => '案件一覧', 'mini_label' => '案件', 'feature' => 'project'],
    ['route' => 'order.sale_tally', 'icon' => 'bi-bar-chart-line-fill', 'label' => '売上集計', 'mini_label' => '売上', 'feature' => 'project'],
    ['heading' => '手当管理'],
    ['route' => 'admin.allowance', 'icon' => 'bi-cash-stack', 'label' => '手当' , 'mini_label' => '手当', 'feature' => 'allowance'],
    ];


if ($login_user->user_type == 0) {
    $rawMenus[] = ['heading' => 'システム管理'];
    $rawMenus[] = ['route' => 'admin.user_list', 'icon' => 'bi-people-fill', 'label' => 'ユーザー管理' , 'mini_label' => 'ユーザー', 'feature' => 'user'];
    $rawMenus[] = ['route' => 'admin.setting', 'icon' => 'bi-gear-fill', 'label' => '設定' , 'mini_label' => '設定', 'feature' => 'settings'];
    if (env('APP_ENV') !== 'production'){
        $rawMenus[] = ['heading' => '外部リンク'];
        $rawMenus[] = ['route' => 'dashboard', 'icon' => 'bi-box-arrow-up-right', 'label' => 'ビジネスマッチングサイト' , 'mini_label' => 'BMリンク'];
    }
}

// 1) 無効な機能のメニュー項目を除去
$filtered = [];
foreach ($rawMenus as $menu) {
    if (isset($menu['heading'])) {
        $filtered[] = $menu;
        continue;
    }
    if (!isset($menu['feature']) || $tenant->hasFeature($menu['feature'])) {
        $filtered[] = $menu;
    }
}

// 2) 配下に表示項目が無くなった見出しを除去
$menus = [];
$count = count($filtered);
for ($i = 0; $i < $count; $i++) {
    if (isset($filtered[$i]['heading'])) {
        // 次の要素が無い or 次も見出し なら、配下が空の見出しとして除去
        $next = $filtered[$i + 1] ?? null;
        if ($next === null || isset($next['heading'])) {
            continue;
        }
    }
    $menus[] = $filtered[$i];
}

@endphp
<style>
    /* 通知バッジ共通 */
.notify-badge {
    position: absolute;
    top: 0;
    right: 0;
    z-index: 10;
    transform: translate(70%, -50%);
}

/* サイドバー展開時（ラベルに寄せる） */
.sidebar:not(.sidebar-collapsed) .notify-badge {
    right: -5.5rem; /* ラベルの右端あたりに調整 */
    top: 0rem;
    transform: none;
}

</style>
<div class="sidebar usual_sidebar sidebar-collapsed  h-100 shadow-sm bg-white" id="sidebar">
    <ul class="sidebar-nav">
        @foreach($menus as $menu)
            @if(isset($menu['heading']))
                <li class="nav-heading">{{ $menu['heading'] }}</li>
            @else
                <li class="{{ request()->routeIs($menu['route']) ? 'sidebar_active' : '' }}">
                    <a class="nav-link d-flex align-items-center" href="{{ route($menu['route']) }}" data-bs-toggle="tooltip" data-bs-placement="right" title="{{ $menu['label'] }}">
                        <div class="position-relative">
                            <i class="bi {{ $menu['icon'] }} sidebar_mini_icon sidebar_icon"></i>
                            @if($menu['route'] === 'daily.list' && ($unread_comment || $unread_reply))
                                <span class="notify-badge p-1 bg-danger border border-light rounded-circle"></span>
                            @endif
                        </div>
                        <span class="sidebar_label ms-2">{{ $menu['label'] }}</span>
                        <div class="sidebar_mini_label text-center">
                            <small>{{ $menu['mini_label'] }}</small>
                        </div>
                    </a>
                </li>
            @endif
        @endforeach
    </ul>
</div>

<div class="responsive_sidebar">
    <ul class="sidebar-nav">
        @feature('home')
        <li>
            <a class="nav-link" href="{{ route('dashboard') }}">
                <i class="bi bi-grid me-2"></i>ホーム
            </a>
        </li>
        @endfeature
        @feature('schedule')
        <li>
            <a class="nav-link" href="{{ route('schedule.calendar') }}">
                <i class="bi bi bi-calendar3 me-2"></i>スケジュール
            </a>
        </li>
        @endfeature
        <!-- 日報通知あり -->
        @feature('report')
        <li>
            <a class="nav-link" href="{{ route('daily.list') }}">
                <div class="position-relative">
                    <i class="bi bi-envelope-paper-fill me-2"></i>日報一覧
                    @if($unread_comment || $unread_reply)
                        <span class="position-absolute top-0  p-1 bg-danger border border-light rounded-circle" style="transform: translate(70%, -50%)"></span>
                    @endif
                </div>
            </a>
        </li>
        @endfeature

        @feature('analytics')
        <li>
            <a class="nav-link" href="{{ route('daily.summary') }}">
                <i class="bi bi-clipboard-data-fill me-2"></i>週次・月次レポート
            </a>
        </li>
        @endfeature

        @feature('timecard')
        <li>
            <a class="nav-link" href="{{ route('labor.timecard') }}">
                <i class="bi bi-calendar2-range-fill me-2"></i>タイムカード
            </a>
        </li>
        @endfeature

        @feature('overtime')
        <li>
            <a class="nav-link" href="{{ route('labor.overtime') }}">
                <i class="bi bi-stack-overflow me-2"></i>残業</span>
            </a>
        </li>
        @endfeature

        @feature('leave')
        <li>
            <a class="nav-link" href="{{ route('labor.leave') }}">
                <i class="bi bi-moon-stars-fill me-2"></i>休暇
            </a>
        </li>
        @endfeature

        @feature('project')
        <li>
            <a class="nav-link" href="{{ route('order.project_list') }}">
                <i class="bi bi-file-earmark-text-fill me-2"></i>案件一覧
            </a>
        </li>

        <li>
            <a class="nav-link" href="{{ route('order.sale_tally') }}">
                <i class="bi bi-bar-chart-line-fill me-2"></i>売上集計
            </a>
        </li>
        @endfeature

        @feature('allowance')
        <li>
            <a class="nav-link" href="{{ route('admin.allowance') }}">
                <i class="bi bi-cash-stack me-2"></i>電話手当
            </a>
        </li>
        @endfeature
        @if($login_user->user_type == 0)
        @feature('user')
        <li>
            <a class="nav-link" href="{{ route('admin.user_list') }}">
                <i class="bi bi-people-fill me-2"></i>ユーザ―管理
            </a>
        </li>
        @endfeature

        @feature('settings')
        <li>
            <a class="nav-link" href="{{ route('admin.setting') }}">
                <i class="bi bi-gear-fill me-2"></i>設定
            </a>
        </li>
        @endfeature
        @endif
        @if (env('APP_ENV') !== 'production')
            <li>
                <a class="nav-link" href="#">
                    <i class="bi bi-universal-access-circle me-2"></i><span>ビジネスマッチングサイト</span>
                </a>
            </li>
        @endif
    </ul>
</div>
