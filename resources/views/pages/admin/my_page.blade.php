@extends('layouts.base')

@section('title', 'マイページ')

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

<!-- DB更新結果 -->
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

<div class="card shadow h-auto p-4 mb-3 d-flex justify-content-center">

    <h4 class="text-center text-primary fw-bold mb-2">ユーザー情報</h4>
    <table class="table table-borderless table-custom">
        <tr>
            <th class="text-end align-middle">名前</th>
            <td class="align-middle">
                <div class="col-12 col-sm-6">
                    <input type="text" value="{{ $login_user->fullname }}" class="form-control" disabled>
                </div>
            </td>
        </tr>
        <tr>
            <th class="text-end align-middle">ふりがな</th>
            <td class="align-middle">
                <div class="col-12 col-sm-6">
                    <input type="text" value="{{ $login_user->last_name_kana }}{{$login_user->first_name_kana }}" class="form-control" disabled>
                </div>
            </td>
        </tr>
        <tr>
            <th class="text-end align-middle">誕生日</th>
            <td class="align-middle">
                <div class="col-12 col-sm-6">
                    <input type="text" value="{{ $login_user->birth_date }}" class="form-control" disabled>
                </div>
            </td>
        </tr>
        <tr>
            <th class="text-end align-middle">ユーザーネーム</th>
            <td class="align-middle">
                <div class="col-12 col-sm-6">
                    <input type="text" value="{{ $login_user->username }}" class="form-control" disabled>
                </div>
            </td>
        </tr>
        <tr>
            <th class="text-end align-middle">メールアドレス</th>
            <td class="align-middle">
                <div class="col-12 col-sm-6">
                    <input type="text" value="{{ $login_user->email }}" class="form-control" disabled>
                </div>
            </td>
        </tr>
        <tr>
            <th class="text-end align-middle">入社日</th>
            <td class="align-middle">
                <div class="col-12 col-sm-6">
                    <input type="text" value="{{ $login_user->joining_date }}" class="form-control" disabled>
                </div>
            </td>
        </tr>
        <tr>
            <th class="text-end align-middle">勤務先</th>
            <td class="align-middle">
                <div class="col-12 col-sm-6">
                    <input type="text" value="{{ $user_data->workplace }}" class="form-control" disabled>
                </div>
            </td>
        </tr>
        <tr>
            <th class="text-end align-middle">部署</th>
            <td class="align-middle">
                <div class="col-12 col-sm-6">
                    <input type="text" value="{{ $user_data->department }}" class="form-control" disabled>
                </div>
            </td>
        </tr>
        <tr>
            <th class="text-end align-middle">役職</th>
            <td class="align-middle">
                <div class="col-12 col-sm-6">
                    <input type="text" value="{{ $user_data->position }}" class="form-control" disabled>
                </div>
            </td>
        </tr>
        <tr>
            <th class="text-end align-middle">ユーザータイプ　　</th>
            <td class="align-middle">
                <div class="col-12 col-sm-6">
                    <input type="text" value="{{ $login_user->user_type == 0 ? '管理者' : '一般'  }}" class="form-control" disabled>
                </div>
            </td>
        </tr>
    </table>

    <h4 class="text-center text-primary fw-bold mt-3 mb-2">パスワード変更</h4>
    <form method="post" action="{{ route('admin.my_page.store') }}" id="confirmForm">
    @csrf
        <input type="hidden" name="id" value="{{ $login_user->id }}">
        <table class="table table-borderless table-custom">
            <tr>
                <th class="text-end align-middle">新しいパスワード</th>
                <td class="align-middle">
                    <div class="col-12 col-sm-6">
                        <input type="password" name="new_password" class="form-control" placeholder="8文字以上 ※英数字のみ">
                    </div>
                </td>
            </tr>
            <tr>
                <th class="text-end align-middle">パスワード（確認）</th>
                <td class="align-middle">
                    <div class="col-12 col-sm-6">
                    <input type="password" name="confirm_password" class="form-control" placeholder="8文字以上 ※英数字のみ">
                    </div>
                </td>
            </tr>
            <tr>
                <th></th>
                <td>
                    <div class="col-12 col-sm-6 text-end">
                        <button type="button" class="btn btn-primary mx-2" id="confirmButton" data-bs-toggle="modal" data-bs-target="#confirmModal">変更する</button>
                    </div>
                </td>
            </tr>
        </table>
    </form>
</div>

<!-- パスワード更新確認モーダル -->
<div class="modal fade" id="confirmModal" tabindex="-1" aria-labelledby="confirmModalLabel" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="confirmModalLabel">パスワード変更の確認</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                パスワードを変更しますか？
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">キャンセル</button>
                <button type="submit" class="btn btn-danger" form="confirmForm">変更する</button>
            </div>
        </div>
    </div>
</div>
@endsection
