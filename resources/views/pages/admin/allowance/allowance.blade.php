@extends('layouts.base')

@section('title', '手当管理')

@section('content')
@php
    // 現在のルート名から表示するタブを決める
    $routeName = request()->route()?->getName();
    $activeTab = $activeTab ?? match ($routeName) {
        'admin.allowance_sales' => 'sales',
        'admin.allowance_skill' => 'skill',
        default => 'phone',
    };

    // タブごとに引き継ぐ条件を分けて、別タブの絞り込み条件が混ざらないようにする
    $baseTabQuery = collect(request()->only(['month']))
        ->filter(static fn ($value) => $value !== null && $value !== '')
        ->all();

    $phoneTabQuery = $baseTabQuery;

    $salesTabQuery = $baseTabQuery;
    if (request()->filled('user_id')) {
        $salesTabQuery['user_id'] = request('user_id');
    }

    $skillTabQuery = $baseTabQuery;
    if (request()->filled('project_id')) {
        $skillTabQuery['project_id'] = request('project_id');
    }

    $monthlySalesTabQuery = $baseTabQuery;
    if (request()->filled('company_code')) {
        $monthlySalesTabQuery['company_code'] = request('company_code');
    }

    $canViewAllowanceManagement = (int) ($login_user->user_type ?? 1) === 0
        || (int) ($login_user->auth_labor ?? 0) === 1
        || ((int) ($login_user->position_id ?? 9999) <= 9);
@endphp

<div class="card shadow-sm">
    <ul class="nav nav-tabs mb-3" id="allowanceTab" role="tablist">
        <li class="nav-item" role="presentation">
            <a
                class="nav-link {{ $activeTab === 'phone' ? 'active' : '' }}"
                href="{{ route('admin.allowance', $phoneTabQuery) }}"
            >
                営業活動評価手当
            </a>
        </li>
        <li class="nav-item" role="presentation">
            <a
                class="nav-link {{ $activeTab === 'sales' ? 'active' : '' }}"
                href="{{ route('admin.allowance_sales', $salesTabQuery) }}"
            >
                営業実績評価手当
            </a>
        </li>
        <li class="nav-item" role="presentation">
            <a
                class="nav-link {{ $activeTab === 'skill' ? 'active' : '' }}"
                href="{{ route('admin.allowance_skill', $skillTabQuery) }}"
            >
                技術職能率手当
            </a>
        </li>
        <li class="nav-item" role="presentation">
            <a
                class="nav-link {{ $activeTab === 'monthly_sales' ? 'active' : '' }}"
                href="{{ route('admin.allowance_monthly_sales', $monthlySalesTabQuery) }}"
            >
                月商達成手当
            </a>
        </li>
    </ul>

    <div class="card-body p-0">
        @if ($activeTab === 'phone')
            @include('pages.admin.allowance.allowance_phone_content')
        @elseif ($activeTab === 'sales')
            @include('pages.admin.allowance.allowance_sales_content')
        @elseif ($activeTab === 'skill')
            @include('pages.admin.allowance.allowance_skill_content')
        @elseif ($activeTab === 'monthly_sales')
            @include('pages.admin.allowance.allowance_monthly_sales_content')
        @endif
    </div>
</div>
@endsection
