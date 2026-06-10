@extends('layouts.base')

@section('title', '設定マスタ編集')

@section('content')

<style>
.table-custom {
    border-collapse: separate;
    border-spacing: 0 0.5rem;
}

.table-custom,
.table-custom thead,
.table-custom tbody,
.table-custom th,
.table-custom tr,
.table-custom td {
    background-color: white !important;
}
</style>

<!-- DB登録結果 -->
<div class="toast-container position-fixed top-0 end-0">
    @if (session('success'))
        <div id="liveToast" class="toast text-bg-success show">
            <div class="toast-body d-flex justify-content-between align-items-center">
                <span>{{ session('success') }}</span>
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

<!-- 勤務先の編集 -->
@if ($master == "master1")
    <div class="card shadow h-auto p-4 mb-3 d-flex justify-content-center">
        <form method="post" action="{{ route('admin.setting_edit.store') }}" id="deleteForm">
        @csrf
            <input type="hidden" name="id" value="{{ $workplace->id }}">
            <input type="hidden" name="master_type_id" value="masterTab-1">

            <table class="table table-borderless table-custom">
                <tr>
                    <th>
                        <div class="col-12 col-sm-5 text-end text-secondary"></div>
                    </th>
                    <td>
                        <div class="col-12 col-sm-5 text-end text-secondary">
                            「<span class="text-danger">*</span>」マークは必須項目です。
                        </div>
                    </td>
                </tr>
                <tr>
                    <th class="text-end align-middle"><span class="text-danger">*</span>勤務先名</th>
                    <td class="align-middle">
                        <div class="col-12 col-sm-5">
                            <input type="text" name="workplace" value="{{ $workplace->workplace }}" class="form-control">
                        </div>
                    </td>
                </tr>
                <tr>
                    <th class="text-end align-middle"><span class="text-danger">*</span>勤務先略称</th>
                    <td class="align-middle">
                        <div class="col-12 col-sm-5">
                            <input type="text" name="workplaces_alias" value="{{ $workplace->alias }}" class="form-control">
                        </div>
                    </td>
                </tr>
                @foreach($workplace_department as $index => $val)
                    <tr class="department-row">
                        <th class="text-end align-middle">
                            @if ($index == 0)
                                <span class="text-danger">*</span>部署名の変更
                            @endif
                        </th>
                        <td class="align-middle">
                            <div class="col-12 col-sm-5 position-relative">
                                <input type="text" name="workplace_department[{{ $val->department_id }}]" value="{{ $val->department }}" class="form-control">
                                @if ($index > 0)
                                    <i class="bi bi-x-circle fs-5 position-absolute remove-input" style="right: 10px; top: 50%; transform: translateY(-50%); cursor: pointer;" data-id="{{ $val->department_id }}"></i>
                                @endif
                                <input type="hidden" name="department_id[{{ $val->department_id }}]" value="{{ $val->department_id }}">
                            </div>
                        </td>
                    </tr>
                @endforeach
                <tr>
                    <th></th>
                    <td class="align-middle">
                        <div class="text-center col-12 col-sm-5 mb-2">
                            <button type="button" id="addInput" class="btn btn-sm btn-outline-secondary">＋部署を追加</button>
                        </div>
                    </td>
                </tr>
                <tr>
                    <th></th>
                    <td>
                        <div class="col-12 col-sm-5 text-end">
                            <button type="submit" name="workplace_edit" class="btn btn-primary mx-2">更新する</button>
                            <button type="button" class="btn btn-warning" data-bs-toggle="modal" data-bs-target="#confirmDeleteModal">削除する</button>
                        </div>
                    </td>
                </tr>
            </table>
        </form>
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
                    勤務先を削除しますか？
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">キャンセル</button>
                    <!-- 削除ボタン -->
                    <button type="submit" name="workplace_delete" class="btn btn-danger" form="deleteForm">削除する</button>
                </div>
            </div>
        </div>
    </div>

<!-- 休日の編集 -->
@elseif ($master == "master2")
    <div class="card shadow h-auto p-4 mb-3 d-flex justify-content-center">
        <form method="post" action="{{ route('admin.setting_edit.store') }}" id="deleteForm">
        @csrf
            <input type="hidden" name="id" value="{{ $holiday->id }}">
            <input type="hidden" name="master_type_id" value="masterTab-2">

            <table class="table table-borderless table-custom">
                <tr>
                    <th>
                        <div class="col-12 col-sm-5 text-end text-secondary"></div>
                    </th>
                    <td>
                        <div class="col-12 col-sm-5 text-end text-secondary">
                            「<span class="text-danger">*</span>」マークは必須項目です。
                        </div>
                    </td>
                </tr>
                <tr>
                    <th class="text-end align-middle"><span class="text-danger">*</span>休日名</th>
                    <td class="align-middle">
                        <div class="col-12 col-sm-5">
                            <input type="text" name="holiday" value="{{ $holiday->holiday }}" class="form-control">
                        </div>
                    </td>
                </tr>
                <tr>
                    <th class="text-end align-middle"><span class="text-danger">*</span>休日開始日</th>
                    <td class="align-middle">
                        <div class="col-12 col-sm-5">
                            <input type="text" name="start_date" value="{{ $holiday->start_date }}" class="form-control f-date">
                        </div>
                    </td>
                </tr>
                <tr>
                    <th class="text-end align-middle"><span class="text-danger">*</span>休日終了日</th>
                    <td class="align-middle">
                        <div class="col-12 col-sm-5">
                            <input type="text" name="end_date" value="{{ $holiday->end_date }}" class="form-control f-date">
                        </div>
                    </td>
                </tr>
                <tr>
                    <th></th>
                    <td>
                        <div class="col-12 col-sm-5 text-end">
                            <button type="submit" name="holiday_edit" class="btn btn-primary mx-2">更新する</button>
                            <button type="button" class="btn btn-warning" data-bs-toggle="modal" data-bs-target="#confirmDeleteModal">削除する</button>
                        </div>
                    </td>
                </tr>
            </table>
        </form>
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
                    休日を削除しますか？
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">キャンセル</button>
                    <!-- 削除ボタン -->
                    <button type="submit" name="holiday_delete" class="btn btn-danger" form="deleteForm">削除する</button>
                </div>
            </div>
        </div>
    </div>

<!-- 業務内容の編集 -->
@elseif ($master == "master3")
<div class="card shadow h-auto p-4 mb-3 d-flex justify-content-center">
        <form method="post" action="{{ route('admin.setting_edit.store') }}" id="deleteForm">
        @csrf
            <input type="hidden" name="id" value="{{ $daily_work_content->id }}">
            <input type="hidden" name="master_type_id" value="masterTab-3">

            <table class="table table-borderless table-custom">
                <tr>
                    <th>
                        <div class="col-12 col-sm-5 text-end text-secondary"></div>
                    </th>
                    <td>
                        <div class="col-12 col-sm-5 text-end text-secondary">
                            「<span class="text-danger">*</span>」マークは必須項目です。
                        </div>
                    </td>
                </tr>
                <tr>
                    <th class="text-end align-middle"><span class="text-danger">*</span>業務内容</th>
                    <td class="align-middle">
                        <div class="col-12 col-sm-5">
                            <input type="text" name="daily_work_content" value="{{ $daily_work_content->daily_work_content }}" class="form-control">
                        </div>
                    </td>
                </tr>
                <tr>
                    <th class="text-end align-middle"><span class="text-danger">*</span>勤務形態</th>
                    <td class="align-middle">
                        <div class="col-12 col-sm-5">
                        <select name="is_outside" class="form-select">
                            <option value="0" {{ $daily_work_content->is_outside == 0 ? 'selected' : '' }}>内勤</option>
                            <option value="1" {{ $daily_work_content->is_outside == 1 ? 'selected' : '' }}>外勤</option>
                        </select>
                        </div>
                    </td>
                </tr>
                <tr>
                    <th></th>
                    <td>
                        <div class="col-12 col-sm-5 text-end">
                            <button type="submit" name="daily_work_contents_edit" class="btn btn-primary mx-2">更新する</button>
                            <button type="button" class="btn btn-warning" data-bs-toggle="modal" data-bs-target="#confirmDeleteModal">削除する</button>
                        </div>
                    </td>
                </tr>
            </table>
        </form>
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
                    業務内容を削除しますか？
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">キャンセル</button>
                    <!-- 削除ボタン -->
                    <button type="submit" name="daily_work_contents_delete" class="btn btn-danger" form="deleteForm">削除する</button>
                </div>
            </div>
        </div>
    </div>

<!-- 定期業務の編集 -->
@elseif ($master == "master4")
    <div class="card shadow h-auto p-4 mb-3 d-flex justify-content-center">
        <form method="post" action="{{ route('admin.setting_edit.store') }}" id="deleteForm">
        @csrf
            <input type="hidden" name="id" value="{{ $regular_daily_work->id }}">
            <input type="hidden" name="master_type_id" value="masterTab-4">

            <table class="table table-borderless table-custom">
                <tr>
                    <th>
                        <div class="col-12 col-sm-5 text-end text-secondary"></div>
                    </th>
                    <td>
                        <div class="col-12 col-sm-5 text-end text-secondary">
                            「<span class="text-danger">*</span>」マークは必須項目です。
                        </div>
                    </td>
                </tr>
                <tr>
                    <th class="text-end align-middle"><span class="text-danger">*</span>分類</th>
                    <td class="align-middle">
                        <div class="col-12 col-sm-5">
                        <select name="work_class" class="form-select">
                            <option value="0" {{ $regular_daily_work->work_class == 0 ? 'selected' : '' }}>受注案件</option>
                            <option value="1" {{ $regular_daily_work->work_class == 1 ? 'selected' : '' }}>社内業務</option>
                            <option value="2" {{ $regular_daily_work->work_class == 2 ? 'selected' : '' }}>顧客業務</option>
                        </select>
                        </div>
                    </td>
                </tr>
                <tr>
                    <th class="text-end align-middle"><span class="text-danger">*</span>業務詳細</th>
                    <td class="align-middle">
                        <div class="col-12 col-sm-5">
                            <input type="text" name="work_detail" value="{{ $regular_daily_work->work_detail }}" class="form-control">
                        </div>
                    </td>
                </tr>
                <tr>
                    <th class="text-end align-middle"><span class="text-danger">*</span>業務開始時間　　</th>
                    <td class="align-middle">
                        <div class="col-12 col-sm-5">
                            <input type="text" name="start_at" value="{{ $regular_daily_work->start_at }}" class="form-control f-time">
                        </div>
                    </td>
                </tr>
                <tr>
                    <th class="text-end align-middle"><span class="text-danger">*</span>業務終了時間　　</th>
                    <td class="align-middle">
                        <div class="col-12 col-sm-5">
                            <input type="text" name="end_at" value="{{ $regular_daily_work->end_at }}" class="form-control f-time">
                        </div>
                    </td>
                </tr>
                <tr>
                    <th class="text-end align-middle"><span class="text-danger">*</span>曜日の選択</th>
                    <td class="align-middle">
                        <div class="col-12 col-sm-5">
                            @php
                                $selected_day = explode(',', $regular_daily_work->day_of_week);
                            @endphp

                            月<input type="checkbox" name="day_of_week[]" class="form-check-input me-2" value="1" {{ in_array(1, $selected_day) ? 'checked' : '' }}>
                            火<input type="checkbox" name="day_of_week[]" class="form-check-input me-2" value="2" {{ in_array(2, $selected_day) ? 'checked' : '' }}>
                            水<input type="checkbox" name="day_of_week[]" class="form-check-input me-2" value="3" {{ in_array(3, $selected_day) ? 'checked' : '' }}>
                            木<input type="checkbox" name="day_of_week[]" class="form-check-input me-2" value="4" {{ in_array(4, $selected_day) ? 'checked' : '' }}>
                            金<input type="checkbox" name="day_of_week[]" class="form-check-input me-2" value="5" {{ in_array(5, $selected_day) ? 'checked' : '' }}>
                            土<input type="checkbox" name="day_of_week[]" class="form-check-input me-2" value="6" {{ in_array(6, $selected_day) ? 'checked' : '' }}>
                            日<input type="checkbox" name="day_of_week[]" class="form-check-input me-2" value="7" {{ in_array(7, $selected_day) ? 'checked' : '' }}>
                        </div>
                    </td>
                </tr>
                <tr>
                    <th class="text-end align-middle"><span class="text-danger">*</span>現在のユーザー</th>
                    <td class="align-middle">
                        <div class="col-12 col-sm-5">
                            @foreach ($regular_daily_work_user as $user)
                                @if ($user->regular_daily_work_id == $regular_daily_work->id)
                                    <span class="d-block">
                                        {{ $user->last_name }} {{ $user->first_name }} ({{ $user->workplace }})
                                    </span>
                                @endif
                            @endforeach
                        </div>
                    </td>
                </tr>
                <tr>
                    <th class="text-end align-middle"><span class="text-danger">*</span>対象者</th>
                    <td class="align-middle">
                        <div class="col-12 col-sm-5">
                            <div class="dropdown">
                                <button type="button" class="form-control dropdown-toggle" id="dropdownMenuButton-1" data-bs-toggle="dropdown" aria-expanded="false">勤務先別に選択</button>
                                <ul class="dropdown-menu overflow-auto" id="workplaceList" aria-labelledby="dropdownMenuButton-1" style="max-height: 200px;">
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
                        </div>
                    </td>
                </tr>
                <tr>
                    <th>
                        <div class="col-12 col-sm-5"></div>
                    </th>
                    <td>
                        <div class="col-12 col-sm-5">
                            <div class="dropdown">
                                <button type="button" class="form-control dropdown-toggle" id="dropdownMenuButton-2" data-bs-toggle="dropdown" aria-expanded="false">ユーザー別に選択</button>
                                <ul class="dropdown-menu overflow-auto" id="userList" aria-labelledby="dropdownMenuButton-2" style="max-height: 300px;">
                                    @foreach ($users as $val)
                                        <li class="dropdown-item">
                                            <label class="form-check-label">
                                                <input type="checkbox" name="users[]" class="form-check-input me-2" value="{{ $val->id }}"
                                                    @foreach ($narrowdown as $user)
                                                        @if ($user->id == $val->id)
                                                            checked
                                                        @endif
                                                    @endforeach
                                                >
                                                {{ $val->last_name }}{{ $val->first_name }}
                                            </label>
                                        </li>
                                    @endforeach
                                    <li class="dropdown-item text-center no_color">
                                        <button type="button" class="btn btn-outline-secondary btn-sm" id="clearCheck_user">全てのチェックを外す</button>
                                    </li>
                                </ul>
                            </div>
                        </div>
                    </td>
                </tr>
                <tr>
                    <th></th>
                    <td>
                        <div class="col-12 col-sm-5 text-end">
                            <button type="submit" name="regular_daily_work_edit" class="btn btn-primary mx-2">更新する</button>
                            <button type="button" class="btn btn-warning" data-bs-toggle="modal" data-bs-target="#confirmDeleteModal">削除する</button>
                        </div>
                    </td>
                </tr>
            </table>
        </form>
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
                    定期業務を削除しますか？
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">キャンセル</button>
                    <!-- 削除ボタン -->
                    <button type="submit" name="regular_daily_work_delete" class="btn btn-danger" form="deleteForm">削除する</button>
                </div>
            </div>
        </div>
    </div>
@endif
<script>
    // モーダルの削除ボタンがクリックされたときにフォームを送信
    document.addEventListener('DOMContentLoaded', function () {
        const deleteButton = document.getElementById('deleteButton');
        const deleteForm = document.getElementById('deleteForm');

        if (deleteButton && deleteForm) {
            deleteButton.addEventListener('click', function () {
                deleteForm.submit();
            });
        }
    });

</script>
<script>
// ドロップダウンリスト内の入力フォームやリスト項目をクリックしてもドロップダウンを閉じないようにする
document.addEventListener('DOMContentLoaded', function() {
    // 「勤務先別に選択」のリスト内クリックでドロップダウンが閉じないようにする
    document.querySelectorAll('#dropdownMenuButton-1, #dropdownMenuButton-1 ~ .dropdown-menu .dropdown-item').forEach(function(item) {
        item.addEventListener('click', function(event) {
            event.stopPropagation(); // クリックイベントの伝播を停止
        });
    });

    // 「ユーザー別に選択」のリスト内クリックでドロップダウンが閉じないようにする
    document.querySelectorAll('#dropdownMenuButton-2, #dropdownMenuButton-2 ~ .dropdown-menu .dropdown-item').forEach(function(item) {
        item.addEventListener('click', function(event) {
            event.stopPropagation(); // クリックイベントの伝播を停止
        });
    });
});
</script>
<script>
//勤務先別選択のリストとユーザー別選択のリストを同時に開かない
document.addEventListener('DOMContentLoaded', function(){
    var dropdownMenuButton_1 = document.getElementById('dropdownMenuButton-1');
    var dropdownMenuButton_2 = document.getElementById('dropdownMenuButton-2');

    var dropdown_1 = new bootstrap.Dropdown(dropdownMenuButton_1);
    var dropdown_2 = new bootstrap.Dropdown(dropdownMenuButton_2);

    dropdownMenuButton_1.addEventListener('click', function(){
        dropdown_2.hide();
    });

    dropdownMenuButton_2.addEventListener('click', function(){
        dropdown_1.hide();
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
var dropdownMenuButton_1 = document.getElementById('dropdownMenuButton-1');
var dropdownMenuButton_2 = document.getElementById('dropdownMenuButton-2');

function updateButton() {
    var workplaceCheck = document.querySelectorAll('#workplaceList input[type="checkbox"]:checked').length > 0;
    var userCheck = document.querySelectorAll('#userList input[type="checkbox"]:checked').length > 0;

    dropdownMenuButton_2.disabled = workplaceCheck;
    dropdownMenuButton_1.disabled = userCheck;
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