@extends('layouts.base')

@section('title', '休暇')

@section('main_button')
    @if($login_user->user_type == 0 || $login_user->auth_labor == 1)
        @if(app()->isProduction())
            <!-- 本番環境 -->
            <div class="d-flex">
                <!-- <div class="bg-warning-subtle d-flex align-items-center mb-3 mx-4 p-2 rounded">
                    <div>
                        <span class="fw-bold">※ 休暇機能は修正作業中です。管理/申請はCAOCAOM-AIで行ってください。</span>
                    </div>
                </div> -->
                <button class="btn btn-primary mb-3" data-bs-toggle="modal" data-bs-target="#leaveModalLabor">+休暇を登録</button>
            </div>
        @elseif(app()->isLocal())
            <!-- ローカル -->
            <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#leaveModalLabor">+休暇を登録</button>
        @endif
    @endif
@endsection

@section('content')
@include('modals.leave_modal')

<!-- DB登録結果 -->
<div class="toast-container position-fixed top-0 end-0 p-3">
    @if (session('success'))
        <div id="liveToast" class="toast text-bg-success fade show">
            <div class="toast-body d-flex justify-content-between align-items-center">
                <span>{!! session('success') !!}</span>
                <button type="button" class="btn-close" data-bs-dismiss="toast" aria-label="Close"></button>
            </div>
        </div>
    @elseif (session('error'))
        <div id="liveToast" class="toast text-bg-danger" role="alert" aria-live="assertive" aria-atomic="true">
            <div class="toast-body d-flex justify-content-between align-items-center">
                <span>{!! session('error') !!}</span>
                <button type="button" class="btn-close" data-bs-dismiss="toast" aria-label="Close"></button>
            </div>
            <div class="toast-progress">
                <div class="toast-progress-bar"></div>
            </div>
        </div>
    @endif
</div>

<div id="leavePage" class="card shadow my-3" data-user-type="{{ $login_user->user_type }}" data-default-active-tab="{{ $activeTab }}" style="height:750px;">
    @include('pages.labor.leave.tabs')

    <div class="tab-content" id="myTabContent">
        @include('pages.labor.leave.employee')
        @include('pages.labor.leave.leave_info')
        @include('pages.labor.leave.person')
        @include('pages.labor.leave.calendar')
        @include('pages.labor.leave.log')
    </div>
</div>
@endsection
