<header class="header fixed-top d-flex shadow-sm">
    <link rel="shortcut icon" href="{{ asset('/favicon.ico') }}">
    <div class="d-flex align-items-center justify-content-between toggle-sidebar-btn px-2">
        <i class="bi bi-list fs-4"></i>
    </div>

    <div class="d-flex">
        <a href="{{ route('dashboard') }}" class="ps-3 logo d-flex align-items-center">
            <img src="{{ asset('build/sysad_logo.png') }}" alt="system advance">
        </a>
    </div>

    <div class="ms-auto d-flex align-items-center">
        <!-- <div class="btn-group me-3">
            <button type="button" class="btn btn-white dropdown-toggle" data-bs-toggle="dropdown" aria-expanded="false">
                <i class="bi bi-bell fs-4"></i>
            </button>
            <ul class="dropdown-menu dropdown-menu-end bg-white">
                <li class="text-center">
                    <span class="dropdown-item disabled">通知</span>
                </li>
                <li class="text-center mb-3">
                    <hr class="dropdown-divider">
                </li>
                <li class="text-center">
                    <span class="dropdown-item">新着情報はありません</span>
                </li>
            </ul>
        </div> -->
        <a href="https://forms.office.com/r/Rzz8csqcDP" target="_blank" class="btn btn-outline-secondary btn-sm">
            <i class="bi bi-exclamation-diamond"></i>
            <span class="d-none d-sm-inline">質問・バグ</span>報告
        </a>
        <div class="btn-group me-3" style="z-index: 999;">
            <a class="btn btn-white dropdown-toggle" data-bs-toggle="dropdown" aria-expanded="false">{{ $login_user->full_name }}</a>
            <ul class="dropdown-menu dropdown-menu-end bg-white">
                <li class="text-center">
                    <span class="dropdown-item disabled">{{ $login_user->department->department ?? '未設定' }}</span>
                </li>
                <li class="text-center mb-3">
                    <hr class="dropdown-divider">
                </li>
                <li class="text-center mb-3">
                    <a class="dropdown-item" href="{{ route('admin.my_page') }}"><i class="bi bi-person"></i><span>&nbsp;マイページ</span></a>
                </li>
                <li class="text-center mb-3">
                    <a class="dropdown-item" href="{{ url('/manual') }}" target="_blank"><i class="bi bi-question-circle"></i><span>&nbsp;マニュアル</span></a>
                </li>
                <li class="text-center">
                    <form id="logout-form" action="{{ route('logout') }}" method="POST" style="display: none;">
                        @csrf
                    </form>
                    <a href="#" onclick="event.preventDefault(); document.getElementById('logout-form').submit();" class="dropdown-item">ログアウト</a>
                </li>
            </ul>
        </div>
    </div>
</header>