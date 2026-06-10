<nav class="rounded-top bg-secondary-subtle w-100">
    <div class="nav nav-underline gap-0" id="myTab" role="tablist" style="max-width: 700px; width: 100%;">
        @if($login_user->user_type == 0 || $login_user->auth_labor == 1)
            <button class="retention_tab nav-link main_nav rounded-top-1 fw-bold flex-fill text-secondary {{ $activeTab == 'employee' ? 'active' : '' }}"
                    id="employee-tab"
                    data-bs-toggle="tab" data-bs-target="#employee"
                    type="button" role="tab" aria-controls="employee"
                    aria-selected="{{ $activeTab == 'employee' ? 'true' : 'false' }}">
                社員管理一覧表
            </button>
        @endif
        <button class="retention_tab nav-link main_nav rounded-top-1 fw-bold flex-fill text-secondary {{ $activeTab == 'leave' ? 'active' : '' }}"
                id="leave-tab" data-bs-toggle="tab" data-bs-target="#leave" type="button" role="tab" aria-controls="leave"
                aria-selected="{{ $activeTab == 'leave' ? 'true' : 'false' }}">
            休暇情報
        </button>
        <button class="retention_tab nav-link main_nav rounded-top-1 fw-bold flex-fill text-secondary {{ $activeTab == 'person' ? 'active' : '' }}"
                id="person-tab" data-bs-toggle="tab" data-bs-target="#person" type="button" role="tab" aria-controls="person"
                aria-selected="{{ $activeTab == 'person' ? 'true' : 'false' }}">
            個人管理表
        </button>
        <button class="retention_tab nav-link main_nav rounded-top-1 fw-bold flex-fill text-secondary {{ $activeTab == 'calendar' ? 'active' : '' }}"
                id="calendar-tab" data-bs-toggle="tab" data-bs-target="#calendar" type="button" role="tab" aria-controls="calendar"
                aria-selected="{{ $activeTab == 'calendar' ? 'true' : 'false' }}">
            カレンダー
        </button>
        @if($login_user->user_type == 2)<!--完成したら０に変更-->
            <button class="retention_tab nav-link main_nav rounded-top-1 fw-bold flex-fills text-secondary {{ $activeTab == 'leave-log' ? 'active' : '' }}"
                    id="leave-log-tab" data-bs-toggle="tab" data-bs-target="#leave-log" type="button" role="tab" aria-controls="leave-log"
                    aria-selected="{{ $activeTab == 'leave-log' ? 'true' : 'false' }}">
                ログ
            </button>
        @endif
    </div>
</nav>
