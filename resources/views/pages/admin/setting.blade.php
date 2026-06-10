@extends('layouts.base')

@section('title', '設定')

@section('content')
@include('modals.setting_approval_modal')

<style>
#approvalDropdown, #masterDropdown {
    display: flex;
    justify-content: center;
    align-items: center;
    width: 100%;
}
#approvalDropdown::after, #masterDropdown::after {
    font-size: 1.5rem;
    margin-left: 8px;
}
.no_color {
        background-color: transparent !important;
        pointer-events: none;
}
.no_color button {
        pointer-events: auto;
}
</style>

<!-- DB登録結果 -->
<div class="toast-container position-fixed top-0 end-0">
    @if (session('success'))
        <div id="liveToast" class="toast text-bg-success show">
            <div class="toast-body d-flex justify-content-between align-items-center">
                <span>{!! session('success') !!}</span>
                <button type="button" class="btn-close" data-bs-dismiss="toast" aria-label="Close"></button>
            </div>
        </div>
    @elseif (session('error'))
        <div id="liveToast" class="toast text-bg-danger show">
            <div class="toast-body d-flex justify-content-between align-items-center">
                <span>{!! session('error') !!}</span>
                <button type="button" class="btn-close" data-bs-dismiss="toast" aria-label="Close"></button>
            </div>
        </div>
    @endif
</div>

<!-- 削除確認モーダル -->
<div class="modal fade" id="confirmDeleteModal" tabindex="-1" aria-labelledby="confirmDeleteModalLabel" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="confirmDeleteModalLabel">削除の確認</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                ユーザーを削除しますか？
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">キャンセル</button>
                <!-- 削除ボタン -->
                <button type="submit" name="delete" class="btn btn-danger" form="deleteForm">削除する</button>
            </div>
        </div>
    </div>
</div>

<!-- 承認設定とマスタ設定の切り替えタブ -->
<div>
    <nav class="rounded-top bg-secondary-subtle w-100">
        <div class="nav nav-underline gap-0">
            <!-- 承認設定のドロップダウンボタン -->
            <div class="nav-item dropdown w-15 text-center">
                <button class="nav-link main_nav fw-bold text-secondary dropdown-toggle w-100 rounded-top-1 active" id="approvalDropdown" data-bs-toggle="dropdown" aria-expanded="true">
                    承認設定
                </button>
                <ul class="dropdown-menu" aria-labelledby="approvalDropdown">
                    <li><button class="dropdown-item active" data-bs-toggle="tab" data-bs-target="#approvalTab-1">休暇承認</button></li>
                    <li><button class="dropdown-item" data-bs-toggle="tab" data-bs-target="#approvalTab-2">残業承認</button></li>
                    <li><button class="dropdown-item" data-bs-toggle="tab" data-bs-target="#approvalTab-3">日報承認</button></li>
                </ul>
            </div>

            <!-- マスタ設定のドロップダウンボタン -->
            <div class="nav-item dropdown w-15 text-center">
                <button class="nav-link main_nav fw-bold text-secondary dropdown-toggle w-100 rounded-top-1" id="masterDropdown" data-bs-toggle="dropdown">
                    マスタ設定
                </button>
                <ul class="dropdown-menu" aria-labelledby="masterDropdown">
                    <li><button class="dropdown-item" data-bs-toggle="tab" data-bs-target="#masterTab-1">勤務先</button></li>
                    <li><button class="dropdown-item" data-bs-toggle="tab" data-bs-target="#masterTab-2">休日</button></li>
                    <li><button class="dropdown-item" data-bs-toggle="tab" data-bs-target="#masterTab-3">日報（業務内容）</button></li>
                    <li><button class="dropdown-item" data-bs-toggle="tab" data-bs-target="#masterTab-4">日報（定期業務）</button></li>
                    <li><button class="dropdown-item" data-bs-toggle="tab" data-bs-target="#masterTab-5">システム設定</button></li>
                </ul>
            </div>
        </div>
    </nav>
</div>

<div class="card shadow h-auto p-0 mb-3 tab-content">

    <!-- 承認設定 -->
    <form method="post" action="{{ route('setting_approval.store') }}" id="deleteForm">
        @csrf
        <input type="hidden" name="id" id="data_id">
        <input type="hidden" name="auth_type_id" id="auth_type_id">
        <input type="hidden" name="last_name" id="last_name">
        <input type="hidden" name="first_name" id="first_name">
        <input type="hidden" name="approval_title" id="approval_title">
    </form>

    <div class="tab-pane fade show active" id="approvalTab-1">
        <div class="m-4">
            <div class="d-flex flex-wrap justify-content-center align-items-stretch">
                <div class="border col-11 col-md-3 mx-4 mb-4">
                    <div class="d-flex justify-content-between align-items-center bg-light p-2 border-bottom">
                        <h6 class="m-0 fw-bold">休暇承認者１</h6>
                        <button class="btn btn-primary btn-sm fw-bold approval_add" data-approval-title="休暇承認者１" data-value="1" data-bs-toggle="modal" data-bs-target="#settingApprovalModal">
                            <i class="bi bi-plus"></i> 追加
                        </button>
                    </div>
                    <div class="m-4">
                        <table class="table table-borderless">
                            <tbody>
                                @php
                                    $workplace_name = null;
                                @endphp
                                @foreach ($workplace_ids as $workplace_id)
                                    @php
                                        $has_content = false;
                                    @endphp
                                    @foreach ($approval_auth as $val)
                                        @if ($val->auth_type_id == 1 && $val->workplace_id == $workplace_id)
                                            @if (!$has_content)
                                                <tr>
                                                    <td class="text-center fw-bold rounded-top" style="background: #c1d8ac;" colspan="2">{{ $val->workplace }}</td>
                                                </tr>
                                                @php
                                                    $has_content = true;
                                                @endphp
                                            @endif
                                            <tr class="border-bottom align-middle">
                                                <td class="text-start py-3">{{ $val->last_name }}{{ $val->first_name }}</td>
                                                <td class="text-end">
                                                    <button type="button" name="delete" class="btn setting_delete"
                                                        data-id="{{ $val->id }}" data-auth-type-id="{{ $val->auth_type_id }}" data-last-name="{{ $val->last_name }}" data-first-name="{{ $val->first_name }}" data-approval-title="休暇承認者１" data-bs-toggle="modal" data-bs-target="#confirmDeleteModal">
                                                        <i class="bi bi-x-circle fs-5"></i>
                                                    </button>
                                                </td>
                                            </tr>
                                        @endif
                                    @endforeach
                                    @if ($has_content)
                                        <tr>
                                            <td class="bg-white" style="height: 30px;" colspan="2"></td>
                                        </tr>
                                    @endif
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
                <div class="border col-11 col-md-3 mb-4">
                    <div class="d-flex justify-content-between align-items-center bg-light p-2 m-0 border-bottom">
                        <h6 class="m-0 fw-bold">休暇承認者２</h6>
                        <button class="btn btn-primary btn-sm fw-bold approval_add" data-approval-title="休暇承認者２" data-value="2" data-bs-toggle="modal" data-bs-target="#settingApprovalModal">
                            <i class="bi bi-plus-lg"></i> 追加
                        </button>
                    </div>
                    <div class="m-4">
                        <table class="table table-borderless">
                            <tbody>
                                @php
                                    $workplace_name = null;
                                @endphp
                                @foreach ($workplace_ids as $workplace_id)
                                    @php
                                        $has_content = false;
                                    @endphp
                                    @foreach ($approval_auth as $val)
                                        @if ($val->auth_type_id == 2 && $val->workplace_id == $workplace_id)
                                            @if (!$has_content)
                                                <tr>
                                                    <td class="text-center fw-bold rounded-top" style="background: #c1d8ac;" colspan="2">{{ $val->workplace }}</td>
                                                </tr>
                                                @php
                                                    $has_content = true;
                                                @endphp
                                            @endif
                                            <tr class="border-bottom align-middle">
                                                <td class="text-start py-3">{{ $val->last_name }}{{ $val->first_name }}</td>
                                                <td class="text-end">
                                                    <button type="button" name="delete" class="btn setting_delete"
                                                        data-id="{{ $val->id }}" data-auth-type-id="{{ $val->auth_type_id }}" data-last-name="{{ $val->last_name }}" data-first-name="{{ $val->first_name }}" data-approval-title="休暇承認者２" data-bs-toggle="modal" data-bs-target="#confirmDeleteModal">
                                                        <i class="bi bi-x-circle fs-5"></i>
                                                    </button>
                                                </td>
                                            </tr>
                                        @endif
                                    @endforeach
                                    @if ($has_content)
                                        <tr>
                                            <td class="bg-white" style="height: 30px;" colspan="2"></td>
                                        </tr>
                                    @endif
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <div class="tab-pane fade" id="approvalTab-2">
        <div class="m-4">
            <div class="d-flex justify-content-center align-items-stretch">
                <div class="border col-11 col-md-3 mb-4">
                    <div class="d-flex justify-content-between align-items-center bg-light p-2 border-bottom">
                        <h6 class="m-0 fw-bold">残業承認者１</h6>
                        <button class="btn btn-primary btn-sm fw-bold approval_add" data-approval-title="残業承認者１" data-value="3" data-bs-toggle="modal" data-bs-target="#settingApprovalModal">
                            <i class="bi bi-plus"></i> 追加
                        </button>
                    </div>
                    <div class="m-4">
                        <table class="table table-borderless">
                            <tbody>
                                @php
                                    $workplace_name = null;
                                @endphp
                                @foreach ($workplace_ids as $workplace_id)
                                    @php
                                        $has_content = false;
                                    @endphp
                                    @foreach ($approval_auth as $val)
                                        @if ($val->auth_type_id == 3 && $val->workplace_id == $workplace_id)
                                            @if (!$has_content)
                                                <tr>
                                                    <td class="text-center fw-bold rounded-top" style="background: #c1d8ac;" colspan="2">{{ $val->workplace }}</td>
                                                </tr>
                                                @php
                                                    $has_content = true;
                                                @endphp
                                            @endif
                                            <tr class="border-bottom align-middle">
                                                <td class="text-start py-3">{{ $val->last_name }}{{ $val->first_name }}</td>
                                                <td class="text-end">
                                                    <button type="button" name="delete" class="btn setting_delete"
                                                        data-id="{{ $val->id }}" data-auth-type-id="{{ $val->auth_type_id }}" data-last-name="{{ $val->last_name }}" data-first-name="{{ $val->first_name }}" data-approval-title="残業承認者１" data-bs-toggle="modal" data-bs-target="#confirmDeleteModal">
                                                        <i class="bi bi-x-circle fs-5"></i>
                                                    </button>
                                                </td>
                                            </tr>
                                        @endif
                                    @endforeach
                                    @if ($has_content)
                                        <tr>
                                            <td class="bg-white" style="height: 30px;" colspan="2"></td>
                                        </tr>
                                    @endif
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
                <div class="border col-11 col-md-3 ms-3 mb-4">
                    <div class="d-flex justify-content-between align-items-center bg-light p-2 border-bottom">
                        <h6 class="m-0 fw-bold">残業承認者２</h6>
                        <button class="btn btn-primary btn-sm fw-bold approval_add" data-approval-title="残業承認者２" data-value="4" data-bs-toggle="modal" data-bs-target="#settingApprovalModal">
                            <i class="bi bi-plus"></i> 追加
                        </button>
                    </div>
                    <div class="m-4">
                        <table class="table table-borderless">
                            <tbody>
                                @php
                                    $workplace_name = null;
                                @endphp
                                @foreach ($workplace_ids as $workplace_id)
                                    @php
                                        $has_content = false;
                                    @endphp
                                    @foreach ($approval_auth as $val)
                                        @if ($val->auth_type_id == 4 && $val->workplace_id == $workplace_id)
                                            @if (!$has_content)
                                                <tr>
                                                    <td class="text-center fw-bold rounded-top" style="background: #c1d8ac;" colspan="2">{{ $val->workplace }}</td>
                                                </tr>
                                                @php
                                                    $has_content = true;
                                                @endphp
                                            @endif
                                            <tr class="border-bottom align-middle">
                                                <td class="text-start py-3">{{ $val->last_name }}{{ $val->first_name }}</td>
                                                <td class="text-end">
                                                    <button type="button" name="delete" class="btn setting_delete"
                                                        data-id="{{ $val->id }}" data-auth-type-id="{{ $val->auth_type_id }}" data-last-name="{{ $val->last_name }}" data-first-name="{{ $val->first_name }}" data-approval-title="残業承認者２" data-bs-toggle="modal" data-bs-target="#confirmDeleteModal">
                                                        <i class="bi bi-x-circle fs-5"></i>
                                                    </button>
                                                </td>
                                            </tr>
                                        @endif
                                    @endforeach
                                    @if ($has_content)
                                        <tr>
                                            <td class="bg-white" style="height: 30px;" colspan="2"></td>
                                        </tr>
                                    @endif
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <div class="tab-pane fade" id="approvalTab-3">
        <div class="m-4">
            <div class="d-flex justify-content-center align-items-stretch">
                <div class="border col-11 col-md-3 mb-4">
                <div class="d-flex justify-content-between align-items-center bg-light p-2 border-bottom">
                        <h6 class="m-0 fw-bold">日報承認者１（総務）</h6>
                        <button class="btn btn-primary btn-sm fw-bold approval_add" data-approval-title="日報承認者１" data-value="5" data-bs-toggle="modal" data-bs-target="#settingApprovalModal">
                            <i class="bi bi-plus"></i> 追加
                        </button>
                    </div>
                    <div class="m-4">
                        <table class="table table-borderless">
                            <tbody>
                                @php
                                    $workplace_name = null;
                                @endphp
                                @foreach ($workplace_ids as $workplace_id)
                                    @php
                                        $has_content = false;
                                    @endphp
                                    @foreach ($approval_auth as $val)
                                        @if ($val->auth_type_id == 5 && $val->workplace_id == $workplace_id)
                                            @if (!$has_content)
                                                <tr>
                                                    <td class="text-center fw-bold rounded-top" style="background: #c1d8ac;" colspan="2">{{ $val->workplace }}</td>
                                                </tr>
                                                @php
                                                    $has_content = true;
                                                @endphp
                                            @endif
                                            <tr class="border-bottom align-middle">
                                                <td class="text-start py-3">{{ $val->last_name }}{{ $val->first_name }}</td>
                                                <td class="text-end">
                                                    <button type="button" name="delete" class="btn setting_delete"
                                                        data-id="{{ $val->id }}" data-auth-type-id="{{ $val->auth_type_id }}" data-last-name="{{ $val->last_name }}" data-first-name="{{ $val->first_name }}" data-approval-title="日報承認者１" data-bs-toggle="modal" data-bs-target="#confirmDeleteModal">
                                                        <i class="bi bi-x-circle fs-5"></i>
                                                    </button>
                                                </td>
                                            </tr>
                                        @endif
                                    @endforeach
                                    @if ($has_content)
                                        <tr>
                                            <td class="bg-white" style="height: 30px;" colspan="2"></td>
                                        </tr>
                                    @endif
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
                <div class="border col-11 col-md-3 ms-3 mb-4">
                <div class="d-flex justify-content-between align-items-center bg-light p-2 border-bottom">
                        <h6 class="m-0 fw-bold">日報承認者２</h6>
                        <button class="btn btn-primary btn-sm fw-bold approval_add" data-approval-title="日報承認者2" data-value="6" data-bs-toggle="modal" data-bs-target="#settingApprovalModal">
                            <i class="bi bi-plus"></i> 追加
                        </button>
                    </div>
                    <div class="m-4">
                        <table class="table table-borderless">
                            <tbody>
                                @php
                                    $workplace_name = null;
                                @endphp
                                @foreach ($workplace_ids as $workplace_id)
                                    @php
                                        $has_content = false;
                                    @endphp
                                    @foreach ($approval_auth as $val)
                                        @if ($val->auth_type_id == 6 && $val->workplace_id == $workplace_id)
                                            @if (!$has_content)
                                                <tr>
                                                    <td class="text-center fw-bold rounded-top" style="background: #c1d8ac;" colspan="2">{{ $val->workplace }}</td>
                                                </tr>
                                                @php
                                                    $has_content = true;
                                                @endphp
                                            @endif
                                            <tr class="border-bottom align-middle">
                                                <td class="text-start py-3">{{ $val->last_name }}{{ $val->first_name }}</td>
                                                <td class="text-end">
                                                    <button type="button" name="delete" class="btn setting_delete"
                                                        data-id="{{ $val->id }}" data-auth-type-id="{{ $val->auth_type_id }}" data-last-name="{{ $val->last_name }}" data-first-name="{{ $val->first_name }}" data-approval-title="日報承認者２" data-bs-toggle="modal" data-bs-target="#confirmDeleteModal">
                                                        <i class="bi bi-x-circle fs-5"></i>
                                                    </button>
                                                </td>
                                            </tr>
                                        @endif
                                    @endforeach
                                    @if ($has_content)
                                        <tr>
                                            <td class="bg-white" style="height: 30px;" colspan="2"></td>
                                        </tr>
                                    @endif
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- マスタ設定 -->
    <div class="tab-pane fade" id="masterTab-1">
        <div class="table-responsive">
            <div class="card-body p-4">
                <div class="mb-4 collapse bg-dark bg-opacity-10 p-4" id="settingCollapse-1">
                    <form method="post" action="{{ route('setting.store') }}">
                        @csrf
                        <input type="hidden" name="master_type_id" value="masterTab-1">
                        <div class="d-flex align-items-center">
                            <label for="workplace_name" class="me-2 fw-bold">勤務先</label>
                                <input type="text" name="workplace" class="form-control w-20 me-4" id="workplace_name" placeholder="勤務先名を入力">
                            <label for="alias_name" class="me-2 fw-bold">勤務先略称</label>
                                <input type="text" name="alias" class="form-control w-20 me-4" id="alias_name" placeholder="勤務先略称を入力">
                            <label for="workplace_department" class="me-2 fw-bold">部署</label>
                                <input type="text" name="department" class="form-control w-20 me-4" id="workplace_department" placeholder="部署を入力">
                            <button type="button" class="btn btn-secondary me-2" data-bs-toggle="collapse" data-bs-target="#settingCollapse-1">キャンセル</button>
                            <button type="submit" name="workplace_btn" class="btn btn-primary">登録する</button>
                        </div>
                    </form>
                </div>
                <table class="table text-center table-sm table-bordered text-nowrap">
                    <thead class="table-light lh-lg">
                        <tr>
                            <th style="width: 5%;">No.</th>
                            <th style="width: 20%;">勤務先名</th>
                            <th style="width: 15%;">勤務先略称</th>
                            <th style="width: 15%;">登録日</th>
                            <th style="width: 15%;">更新日</th>
                            <th style="width: 10%;">編集</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($workplaces as $index => $val)
                            <tr class="align-middle">
                                <td>{{ $index + 1 }}</td>
                                <td>{{ $val->workplace }}</td>
                                <td>{{ $val->alias }}</td>
                                <td>{{ $val->created_at }}</td>
                                <td>{{ $val->updated_at }}</td>
                                <td>
                                    <a href="{{ route('admin.setting_edit') }}/master1/{{ $val->id }}/" class="p-2 edit-btn">
                                        <i class="bi bi-pencil-square fs-5"></i>
                                    </a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
                <div class="text-end">
                    <button class="btn btn-primary fw-bold" data-bs-toggle="collapse" data-bs-target="#settingCollapse-1">
                        <i class="bi bi-plus-lg"></i>追加
                    </button>
                </div>
            </div>
        </div>
    </div>
    <div class="tab-pane fade" id="masterTab-2">
        <div class="table-responsive">
            <div class="card-body p-4">
                <div class="mb-4 collapse bg-dark bg-opacity-10 p-4" id="settingCollapse-2">
                    <form method="post" action="{{ route('setting.store') }}">
                        @csrf
                        <input type="hidden" name="master_type_id" value="masterTab-2">
                        <div class="d-flex align-items-center">
                            <label for="holiday_name" class="me-2 fw-bold">休日名</label>
                                <input type="text" name="holiday" class="form-control w-25 me-4" id="holiday_name" placeholder="登録する休日名を入力してください">
                            <label for="holiday_start" class="me-2 fw-bold">開始日</label>
                                <input type="text" name="start_date" class="form-control w-15 me-4 f-date" id="holiday_start" placeholder="日付を選択してください">
                            <label for="holiday_end" class="me-2 fw-bold">終了日</label>
                                <input type="text" name="end_date" class="form-control w-15 me-4 f-date" id="holiday_end" placeholder="日付を選択してください">
                            <button type="button" class="btn btn-secondary me-2" data-bs-toggle="collapse" data-bs-target="#settingCollapse-2">キャンセル</button>
                            <button type="submit" name="holiday_btn" class="btn btn-primary">登録する</button>
                        </div>
                    </form>
                </div>
                <table class="table text-center table-sm table-bordered text-nowrap">
                    <thead class="table-light lh-lg">
                        <tr>
                            <th style="width: 5%;">No.</th>
                            <th style="width: 10%;">休日名</th>
                            <th style="width: 10%;">休日開始日</th>
                            <th style="width: 10%;">休日終了日</th>
                            <th style="width: 10%;">登録日</th>
                            <th style="width: 10%;">更新日</th>
                            <th style="width: 10%;">編集</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($holidays as $index => $val)
                            <tr class="align-middle">
                                <td>{{ $index + 1 }}</td>
                                <td>{{ $val->holiday }}</td>
                                <td>{{ $val->start_date }}</td>
                                <td>{{ $val->end_date }}</td>
                                <td>{{ $val->created_at }}</td>
                                <td>{{ $val->updated_at }}</td>
                                <td>
                                    <a href="{{ route('admin.setting_edit') }}/master2/{{ $val->id }}/" class="p-2 edit-btn">
                                        <i class="bi bi-pencil-square fs-5"></i>
                                    </a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
                <div class="text-end">
                    <button class="btn btn-primary fw-bold" data-bs-toggle="collapse" data-bs-target="#settingCollapse-2">
                        <i class="bi bi-plus-lg"></i>追加
                    </button>
                </div>
            </div>
        </div>
    </div>
    <div class="tab-pane fade" id="masterTab-3">
        <div class="table-responsive">
            <div class="card-body p-4">
                <div class="mb-4 collapse bg-dark bg-opacity-10 p-4" id="settingCollapse-3">
                    <form method="post" action="{{ route('setting.store') }}">
                        @csrf
                        <input type="hidden" name="master_type_id" value="masterTab-3">
                        <div class="d-flex align-items-center">
                            <label for="daily_work_name" class="me-2 fw-bold">業務内容</label>
                                <input type="text" name="daily_work_content" class="form-control w-25 me-4" id="daily_work_name" placeholder="登録する業務内容を入力してください">
                            <label for="daily_work_name" class="me-2 fw-bold">勤務形態</label>
                                <select name="is_outside" class="form-select w-15 me-4">
                                    <option selected disabled>選択してください</option>
                                    <option value="0">内勤</option>
                                    <option value="1">外勤</option>
                                </select>
                            <button type="button" class="btn btn-secondary me-2" data-bs-toggle="collapse" data-bs-target="#settingCollapse-3">キャンセル</button>
                            <button type="submit" name="daily_work_btn" class="btn btn-primary">登録する</button>
                        </div>
                    </form>
                </div>
                <table class="table text-center table-sm table-bordered text-nowrap">
                    <thead class="table-light lh-lg">
                        <tr>
                            <th style="width: 5%;">No.</th>
                            <th style="width: 15%;">業務内容</th>
                            <th style="width: 5%;">勤務</th>
                            <th style="width: 10%;">登録日</th>
                            <th style="width: 10%;">更新日</th>
                            <th style="width: 10%;">編集</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($daily_work_contents as $index => $val)
                            <tr class="align-middle">
                                <td>{{ $index + 1 }}</td>
                                <td>{{ $val->daily_work_content }}</td>
                                <td>
                                    @if ( $val->is_outside == 0)
                                        内勤
                                    @else
                                        外勤
                                    @endif
                                </td>
                                <td>{{ $val->created_at }}</td>
                                <td>{{ $val->updated_at }}</td>
                                <td>
                                    <a href="{{ route('admin.setting_edit') }}/master3/{{ $val->id }}/" class="p-2 edit-btn">
                                        <i class="bi bi-pencil-square fs-5"></i>
                                    </a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
                <div class="text-end">
                    <button class="btn btn-primary fw-bold" data-bs-toggle="collapse" data-bs-target="#settingCollapse-3">
                        <i class="bi bi-plus-lg"></i>追加
                    </button>
                </div>
            </div>
        </div>
    </div>
    <div class="tab-pane fade" id="masterTab-4">
        <div class="table-responsive">
            <div class="card-body p-4">
                <div class="mb-4 collapse bg-dark bg-opacity-10 p-4" id="settingCollapse-4">
                    <form method="post" action="{{ route('setting.store') }}">
                        @csrf
                        <input type="hidden" name="master_type_id" value="masterTab-4">
                        <div>
                            <div class="d-flex align-items-center mb-4">
                                <label for="work_type" class="me-2 fw-bold">分類</label>
                                    <select name="work_class" id="work_type" class="form-select w-15 me-4">
                                        <option selected disabled>選択してください</option>
                                        <option value="0">受注案件</option>
                                        <option value="1">社内業務</option>
                                        <option value="2">顧客業務</option>
                                    </select>
                                <label for="detail_name" class="me-2 fw-bold">業務詳細</label>
                                    <input type="text" name="work_detail" class="form-control w-25 me-2" id="detail_name" placeholder="登録する定期業務を入力してください">
                            </div>
                            <div class="d-flex align-items-center mb-4">
                                <label for="work_start" class="me-2 fw-bold">業務開始時間</label>
                                    <input type="text" name="start_at" class="form-control w-15 me-4 f-time" id="work_start" placeholder="時間を選択してください">
                                <label for="work_end" class="me-2 fw-bold">業務終了時間</label>
                                    <input type="text" name="end_at" class="form-control w-15 me-4 f-time" id="work_end" placeholder="時間を選択してください">
                                <label for="work_week" class="me-2 fw-bold">入力曜日</label>
                                <div class="dropdown w-15 me-3">
                                    <button type="button" class="form-control dropdown-toggle" id="dropdownMenuButton-1" data-bs-toggle="dropdown" aria-expanded="false">入力曜日を選択</button>
                                    <ul class="dropdown-menu overflow-auto" aria-labelledby="dropdownMenuButton-1" style="max-height: 200px;">
                                        <li class="dropdown-item"><label class="form-check-label"><input type="checkbox" name="day_of_week[]" class="form-check-input me-2" value="1">月</label></li>
                                        <li class="dropdown-item"><label class="form-check-label"><input type="checkbox" name="day_of_week[]" class="form-check-input me-2" value="2">火</label></li>
                                        <li class="dropdown-item"><label class="form-check-label"><input type="checkbox" name="day_of_week[]" class="form-check-input me-2" value="3">水</label></li>
                                        <li class="dropdown-item"><label class="form-check-label"><input type="checkbox" name="day_of_week[]" class="form-check-input me-2" value="4">木</label></li>
                                        <li class="dropdown-item"><label class="form-check-label"><input type="checkbox" name="day_of_week[]" class="form-check-input me-2" value="5">金</label></li>
                                        <li class="dropdown-item"><label class="form-check-label"><input type="checkbox" name="day_of_week[]" class="form-check-input me-2" value="6">土</label></li>
                                        <li class="dropdown-item"><label class="form-check-label"><input type="checkbox" name="day_of_week[]" class="form-check-input me-2" value="7">日</label></li>
                                    </ul>
                                </div>
                            </div>
                            <div class="d-flex align-items-center">
                                <label for="target-group" class="me-2 fw-bold">対象者</label>
                                <div class="dropdown w-15 me-3">
                                    <button type="button" class="form-control dropdown-toggle" id="dropdownMenuButton-2" data-bs-toggle="dropdown" aria-expanded="false">勤務先別に選択</button>
                                    <ul class="dropdown-menu  overflow-auto" id="workplaceList" aria-labelledby="dropdownMenuButton-2" style="max-height: 200px;">
                                        @foreach ($workplaces as $val)
                                            <li class="dropdown-item">
                                                <label class="form-check-label">
                                                    <input type="checkbox" name="workplace[]" class="form-check-input me-2" value="{{ $val->id }}">
                                                    {{ $val->workplace }}
                                                </label>
                                            </li>
                                        @endforeach
                                        <li class="dropdown-item text-center no_color">
                                            <button type="button" class="btn btn-outline-secondary btn-sm" id="clearCheck_workplace">全てのチェックを外す</button>
                                        </li>
                                    </ul>
                                </div>
                                <div class="dropdown w-15 me-4">
                                    <button type="button" class="form-control dropdown-toggle" id="dropdownMenuButton-3" data-bs-toggle="dropdown" aria-expanded="false">ユーザー別に選択</button>
                                    <ul class="dropdown-menu overflow-auto" id="userList" aria-labelledby="dropdownMenuButton-3" style="max-height: 200px;">
                                        @foreach ($users as $val)
                                            <li class="dropdown-item">
                                                <label class="form-check-label">
                                                    <input type="checkbox" name="users[]" class="form-check-input me-2" value="{{ $val->id }}">
                                                    {{ $val->last_name }}{{ $val->first_name }}
                                                </label>
                                            </li>
                                        @endforeach
                                        <li class="dropdown-item text-center no_color">
                                            <button type="button" class="btn btn-outline-secondary btn-sm" id="clearCheck_user">全てのチェックを外す</button>
                                        </li>
                                    </ul>
                                </div>
                                <button type="button" class="btn btn-secondary me-2" data-bs-toggle="collapse" data-bs-target="#settingCollapse-4">キャンセル</button>
                                <button type="submit" name="regular_works_btn" class="btn btn-primary">登録する</button>
                            </div>
                        </div>
                    </form>
                </div>
                <table class="table text-center table-sm table-bordered text-nowrap">
                    <thead class="table-light lh-lg">
                        <tr>
                            <th style="width: 5%;">No.</th>
                            <th style="width: 10%;">分類</th>
                            <th style="width: 10%;">業務詳細</th>
                            <th style="width: 10%;">作業時刻</th>
                            <th style="width: 10%;">入力曜日設定</th>
                            <th style="width: 5%;">対象ユーザー</th>
                            <th style="width: 10%;">登録日</th>
                            <th style="width: 10%;">更新日</th>
                            <th style="width: 5%;">編集</th>
                        </tr>
                    </thead>
                    <tbody>
                        @php
                            $regular_daily_works_id = [];
                            $row = 1;
                        @endphp

                        @foreach ($regular_daily_works as $val)
                            @if (in_array($val->id, $regular_daily_works_id))
                                @continue
                            @endif
                            @php
                                $regular_daily_works_id[] = $val->id;
                            @endphp
                            <tr class="align-middle">
                                <td>{{ $row }}</td>
                                <td>
                                    @if ( $val->work_class == 0)
                                        受注案件
                                    @elseif ( $val->work_class == 1)
                                        社内業務
                                    @elseif ( $val->work_class == 2)
                                        顧客業務
                                    @endif
                                </td>
                                <td>{{ $val->work_detail }}</td>
                                <td>{{ \Carbon\Carbon::parse($val->start_at)->format('H:i') }}～{{ \Carbon\Carbon::parse($val->end_at)->format('H:i') }}</td>
                                <td>
                                    @foreach (explode(',', $val->day_of_week) as $day)
                                        @if ($day == 1) 月
                                        @elseif ($day == 2) 火
                                        @elseif ($day == 3) 水
                                        @elseif ($day == 4) 木
                                        @elseif ($day == 5) 金
                                        @elseif ($day == 6) 土
                                        @elseif ($day == 7) 日
                                        @endif
                                    @endforeach
                                </td>
                                <!-- <td>
                                    @php
                                        //同じユーザーが出力されないようにする
                                        $output_users = [];
                                    @endphp
                                    @foreach ($regular_daily_works->where('id', $val->id) as $user)
                                        @if (!in_array($user->user_id, $output_users))
                                            <span class="d-block">
                                                {{ $user->last_name }} {{ $user->first_name }} ({{ $user->workplace }})
                                            </span>
                                            @php
                                                $output_users[] = $user->user_id;  //出力済みに追加
                                            @endphp
                                        @endif
                                    @endforeach
                                </td> -->
                                <td>
                                    <div class="dropdown">
                                        <button type="button" class="btn btn-outline-primary btn-sm dropdown-toggle" id="userDropdown-{{ $val->id }}" data-bs-toggle="dropdown" aria-expanded="false">
                                            確認
                                        </button>
                                        <ul class="dropdown-menu overflow-auto" aria-labelledby="userDropdown-{{ $val->id }}" style="max-height: 200px;">
                                            @php
                                                $output_users = [];
                                            @endphp
                                            @foreach ($regular_daily_works->where('id', $val->id) as $user)
                                                @if (!in_array($user->user_id, $output_users))
                                                    <li class="dropdown-item no_color">
                                                        {{ $user->last_name }} {{ $user->first_name }} ({{ $user->workplace }})
                                                    </li>
                                                    @php
                                                        $output_users[] = $user->user_id;
                                                    @endphp
                                                @endif
                                            @endforeach
                                        </ul>
                                    </div>
                                </td>
                                <td>{{ $val->created_at }}</td>
                                <td>{{ $val->updated_at }}</td>
                                <td>
                                    <a href="{{ route('admin.setting_edit') }}/master4/{{ $val->id }}/" class="p-2 edit-btn">
                                        <i class="bi bi-pencil-square fs-5"></i>
                                    </a>
                                </td>
                            </tr>
                            @php
                                $row++;
                            @endphp
                        @endforeach
                    </tbody>
                </table>
                <div class="text-end">
                    <button class="btn btn-primary fw-bold" data-bs-toggle="collapse" data-bs-target="#settingCollapse-4">
                        <i class="bi bi-plus-lg"></i>追加
                    </button>
                </div>
            </div>
        </div>
    </div>
    <div class="tab-pane fade" id="masterTab-5">
        <div class="table-responsive">
            <div class="card-body p-4">
                <form method="post" action="{{ route('setting.store') }}" class="border rounded p-4">
                    @csrf
                    <input type="hidden" name="master_type_id" value="masterTab-5">
                    <input type="hidden" name="leave_consumption_order" value="added_first">
                    <input type="hidden" name="leave_info_edit_enabled" value="0">

                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h6 class="fw-bold mb-2">年間有給の消化順</h6>
                            <div class="text-muted">
                                前年度繰越分から先に消化する場合はオン、付与日数から先に消化する旧仕様はオフにしてください。
                            </div>
                        </div>
                        <div class="form-check form-switch concern-switch fs-5">
                            {{-- オンの場合は前年度繰越分から消化、オフの場合は旧仕様の付与日数から消化する --}}
                            <input
                                class="form-check-input me-3"
                                type="checkbox"
                                role="switch"
                                id="leave_consumption_order"
                                name="leave_consumption_order"
                                value="carried_first"
                                {{ ($leaveConsumptionOrder ?? 'carried_first') === 'carried_first' ? 'checked' : '' }}>
                            <label class="form-check-label" for="leave_consumption_order">繰越分から消化</label>
                        </div>
                    </div>

                    <div class="d-flex justify-content-between align-items-center border-top mt-4 pt-4">
                        <div>
                            <h6 class="fw-bold mb-2">休暇個人管理表の手入力</h6>
                            <div class="text-muted">
                                オンにすると、休暇の個人管理表で基準日・付与日数・繰越日数・合計日数をダブルクリックで登録できます。
                            </div>
                        </div>
                        <div class="form-check form-switch concern-switch fs-5">
                            <input
                                class="form-check-input me-3"
                                type="checkbox"
                                role="switch"
                                id="leave_info_edit_enabled"
                                name="leave_info_edit_enabled"
                                value="1"
                                {{ ($leaveInfoEditEnabled ?? true) ? 'checked' : '' }}>
                            <label class="form-check-label" for="leave_info_edit_enabled">手入力を許可</label>
                        </div>
                    </div>

                    <div class="text-end mt-4">
                        <button type="submit" name="system_setting_btn" class="btn btn-primary">更新する</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
<script>
// ドロップダウンリスト内の入力フォームやリスト項目をクリックしてもドロップダウンを閉じないようにする
document.addEventListener('DOMContentLoaded', function() {
    // 「入力曜日」のリスト内クリックでドロップダウンが閉じないようにする
    document.querySelectorAll('#dropdownMenuButton-1, #dropdownMenuButton-1 ~ .dropdown-menu .dropdown-item').forEach(function(item) {
        item.addEventListener('click', function(event) {
            event.stopPropagation();
        });
    });

    // 「勤務先別に選択」のリスト内クリックでドロップダウンが閉じないようにする
    document.querySelectorAll('#dropdownMenuButton-2, #dropdownMenuButton-2 ~ .dropdown-menu .dropdown-item').forEach(function(item) {
        item.addEventListener('click', function(event) {
            event.stopPropagation();
        });
    });

    // 「ユーザー別に選択」のリスト内クリックでドロップダウンが閉じないようにする
    document.querySelectorAll('#dropdownMenuButton-3, #dropdownMenuButton-3 ~ .dropdown-menu .dropdown-item').forEach(function(item) {
        item.addEventListener('click', function(event) {
            event.stopPropagation();
        });
    });
});

//DB操作後ページバックした時にactiveにするタブを判別する
document.addEventListener('DOMContentLoaded', function () {
    var activeTabId = '{{ session("active_tab") }}';
    if (activeTabId) {
        var activeButton = document.querySelector(`button[data-bs-target="#${activeTabId}"]`);
        var activePane = document.getElementById(activeTabId);
        var dropdownButtons = document.querySelectorAll('.dropdown-menu .dropdown-item');
        var navButtons = document.querySelectorAll('.nav-item .nav-link');

        if (activeButton && activePane) {
            //タブとボタンからクラス:activeを削除する
            dropdownButtons.forEach(button => button.classList.remove('active'));
            document.querySelectorAll('.tab-pane').forEach(pane => pane.classList.remove('active', 'show'));
            navButtons.forEach(nav => nav.classList.remove('active'));

            //選択されたタブとボタンにクラス:activeを追加する
            activeButton.classList.add('active');
            activePane.classList.add('active', 'show');

            //ドロップダウンボタンにもクラス:activeを追加する
            var dropdown = activeButton.closest('.dropdown');
            if (dropdown) {
                var navButton = dropdown.querySelector('.nav-link');
                if (navButton) {
                    navButton.classList.add('active');
                }
            }
        }
    }
});

//勤務先別選択のリストとユーザー別選択のリストを同時に開かない
document.addEventListener('DOMContentLoaded', function(){
    var dropdownMenuButton_2 = document.getElementById('dropdownMenuButton-2');
    var dropdownMenuButton_3 = document.getElementById('dropdownMenuButton-3');

    var dropdown_2 = new bootstrap.Dropdown(dropdownMenuButton_2);
    var dropdown_3 = new bootstrap.Dropdown(dropdownMenuButton_3);

    dropdownMenuButton_2.addEventListener('click', function(){
        dropdown_3.hide();
    });

    dropdownMenuButton_3.addEventListener('click', function(){
        dropdown_2.hide();
    });
})

//全てのチェックを外すをクリック時にチェックを外す（勤務別）
document.getElementById('clearCheck_workplace').addEventListener('click', function () {
    var clearCheck = document.querySelectorAll('#workplaceList input[type="checkbox"]');
    clearCheck.forEach(function (checkbox) {
        checkbox.checked = false;
    });
    //チェックが外れた時、disabled状態を解除
    updateButton();
});

//全てのチェックを外すをクリック時にチェックを外す（ユーザー別）
document.getElementById('clearCheck_user').addEventListener('click', function () {
    var clearCheck = document.querySelectorAll('#userList input[type="checkbox"]');
    clearCheck.forEach(function (checkbox) {
        checkbox.checked = false;
    });
    //チェックが外れた時、disabled状態を解除
    updateButton();
});

//勤務先かユーザーのどちらかのひとつでもチェックがある場合、勤務先orユーザーをdisabledに設定
var dropdownMenuButton_2 = document.getElementById('dropdownMenuButton-2');
var dropdownMenuButton_3 = document.getElementById('dropdownMenuButton-3');

function updateButton() {
    var workplaceCheck = document.querySelectorAll('#workplaceList input[type="checkbox"]:checked').length > 0;
    var userCheck = document.querySelectorAll('#userList input[type="checkbox"]:checked').length > 0;

    dropdownMenuButton_3.disabled = workplaceCheck;
    dropdownMenuButton_2.disabled = userCheck;
}

document.querySelectorAll('#workplaceList input[type="checkbox"]').forEach(function(checkbox) {
    checkbox.addEventListener('change', updateButton);
});

document.querySelectorAll('#userList input[type="checkbox"]').forEach(function(checkbox){
    checkbox.addEventListener('change', updateButton);
});

updateButton();
</script>
@endsection
