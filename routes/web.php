<?php

use App\Http\Controllers\ProfileController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DailyController;
use App\Http\Controllers\DailyConfirmController;
use App\Http\Controllers\DailyDetailController;
use App\Http\Controllers\DailyEditController;
use App\Http\Controllers\DailySummaryController;
use App\Http\Controllers\TimeCardController;
use App\Http\Controllers\OvertimeController;
use App\Http\Controllers\LeaveController;
use App\Http\Controllers\ProjectListController;
use App\Http\Controllers\UserListController;
use App\Http\Controllers\MyPageController;
use App\Http\Controllers\SettingController;
use App\Http\Controllers\ProjectDetailController;
use App\Http\Controllers\ProjectEditController;
use App\Http\Controllers\SaleTallyController;
use App\Http\Controllers\SaleTallyRunningController;
use App\Http\Controllers\SaleTallyAllController;
use App\Http\Controllers\FileUploadController;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\OvertimeRequestController;
use App\Http\Controllers\OvertimeApprovalController;
use App\Http\Controllers\LeaveRequestController;
use App\Http\Controllers\LeaveApprovalController;
use App\Http\Controllers\SettingApprovalController;
use App\Http\Controllers\SettingEditController;
use App\Http\Controllers\LogoutController;
use App\Http\Controllers\CalendarController;
use App\Http\Controllers\CalendarMobileController;
use App\Http\Controllers\CalendarMobileRegistrationController;
use App\Http\Controllers\ScheduleRegistrationController;
use App\Http\Controllers\TimecardExportController;
use App\Http\Controllers\ProjectTotalExcelController;
use App\Http\Controllers\ProjectCreateController;
use App\Http\Controllers\AllowancePhoneController;
use App\Http\Controllers\AllowanceSalesController;
use App\Http\Controllers\AllowanceSkillController;

// ログイン
Route::get('/', function () {
    return view('auth.login');
});

//ログアウト
Route::post('logout', [LogoutController::class, 'destroy'])->name('logout');

// 認証済み
Route::middleware('auth')->group(function () {
    // ホーム画面
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    // 日報管理
    Route::prefix('daily')->name('daily.')->group(function () {
        // 日報（feature: report）
        Route::middleware('feature:report')->group(function () {
            Route::get('/list/{type?}', [DailyController::class, 'index'])->name('list');
            Route::get('/create', [DailyController::class, 'create'])->name('create');
            Route::post('/get_data', [DailyController::class, 'get_data'])->name('get_data');
            Route::get('/copy', [DailyController::class, 'copy'])->name('copy');
            Route::post('/confirm', [DailyConfirmController::class, 'index'])->name('confirm');
            Route::post('/store', [DailyController::class, 'store'])->name('store');
            Route::get('/detail/{daily}', [DailyDetailController::class, 'index'])->name('detail');
            Route::post('/detail', [DailyDetailController::class, 'modal'])->name('modal');
            Route::post('/comment', [DailyDetailController::class, 'comment'])->name('comment');
            Route::get('/comment_del/{comment}', [DailyDetailController::class, 'delete'])->name('comment.del');
            Route::post('/approval', [DailyController::class, 'approval'])->name('approval');
            Route::post('/approval_del', [LeaveApprovalController::class, 'delete'])->name('approval.del');
            Route::get('/edit/{daily}', [DailyEditController::class, 'edit'])->name('edit');
            Route::post('/update/{daily}', [DailyEditController::class, 'update'])->name('update');
            Route::get('/delete/{daily}', [DailyEditController::class, 'delete'])->name('delete');
        });

        // 週次・月次レポート（feature: analytics）
        Route::middleware('feature:analytics')->group(function () {
            Route::get('/summary/{type?}', [DailySummaryController::class, 'index'])->name('summary');
        });
    });

    // 労務管理（機能ごとにテナント制限）
    Route::prefix('labor')->name('labor.')->group(function () {
        // タイムカード
        Route::middleware('feature:timecard')->group(function () {
            Route::get('/timecard', [TimeCardController::class, 'index'])->name('timecard');
            Route::get('/timecard/{selectedDate}', [TimeCardController::class, 'show'])->name('timecard.show');
            Route::post('/timecard/confirm', [TimeCardController::class, 'confirm'])->name('timecard.confirm');
            Route::post('/timecard/store', [TimeCardController::class, 'store'])->name('timecard.store');
            Route::post('/timecard/export_csv', [TimecardExportController::class, 'exportToExcel'])->name('timecard.export_csv');
        });
        // 残業
        Route::middleware('feature:overtime')->group(function () {
            Route::get('/overtime', [OvertimeController::class, 'index'])->name('overtime');
            Route::post('/overtime/registration', [OvertimeController::class, 'registration'])->name('overtime.registration');
            Route::delete('/overtime/{id}', [OvertimeController::class, 'destroy'])->name('overtime.destroy');
            Route::post('/overtime', [OvertimeController::class, 'update'])->name('overtime.update');
        });
        // 休暇
        Route::middleware('feature:leave')->group(function () {
            Route::get('/leave', [LeaveController::class, 'index'])->name('leave');
            Route::delete('/leave/{id}', [LeaveController::class, 'destroy'])->name('leave.destroy');
            Route::post('/leave/registration', [LeaveController::class, 'registration'])->name('leave.registration');
            Route::post('/leave/info', [LeaveController::class, 'updateInfo'])->name('leave.info.update');
            Route::post('/leave', [LeaveController::class, 'update'])->name('leave.update');
        });
    });

    // 受注管理
    Route::prefix('order')->name('order.')->middleware('feature:project')->group(function () {
        Route::get('/project/list', [ProjectListController::class, 'index'])->name('project_list');
        Route::post('/project/list/save_worry', [ProjectListController::class, 'saveWorry'])->name('project_list_save_worry');
        Route::get('/project/list/{id}/export', [ProjectListController::class, 'export'])->name('project_list.export');
        Route::get('/project/month-excel', [ProjectTotalExcelController::class, 'exportMonthExcel'])->name('month_excel');
        Route::get('/project/day-excel', [ProjectTotalExcelController::class, 'exportDayExcel'])->name('day_excel');
        Route::post('/save-data', [ProjectCreateController::class, 'store'])->name('save.data');
        Route::get('/project/detail/{project}', [ProjectDetailController::class, 'show'])->name('project_detail');
        Route::get('/project/detail/{projectId}/work-data', [ProjectDetailController::class, 'fetchWorkData']);
        Route::put('/project/detail/{project}', [ProjectDetailController::class, 'update'])->name('project_detail_update');
        Route::get('/project/edit/{project}', [ProjectEditController::class, 'index'])->name('project_edit');
        Route::put('/project/edit/{project}', [ProjectEditController::class, 'update'])->name('project_edit_update');
        Route::delete('/project/edit/{project}', [ProjectEditController::class, 'destroy'])->name('project_edit_destroy');
        Route::get('/sale/tally', [SaleTallyController::class, 'index'])->name('sale_tally');
        Route::get('/sale/tally/running', [SaleTallyRunningController::class, 'index'])->name('sale_tally_running');
        Route::get('/sale/tally/all', [SaleTallyAllController::class, 'index'])->name('sale_tally_all');

        Route::post('/project/goal/update', [ProjectListController::class, 'updateGoal'])->name('project.goal.update');
        Route::post('/project/goal/updateAll', [ProjectListController::class, 'updateOverallGoal'])->name('project.goal.updateAll');

        Route::post('/upload-csv', [FileUploadController::class, 'uploadCsv'])->name('file_upload_modal');

        Route::get('/project/list/get', [ProjectListController::class, 'get']);
        Route::get('/project/list/overall', [ProjectListController::class, 'getOverallTarget'])->name('project.list.overall');
    });
    
    // システム管理
    Route::prefix('admin')->name('admin.')->group(function () {
        // 手当管理（feature: allowance）
        Route::middleware('feature:allowance')->group(function () {
            Route::get('/allowance', [AllowancePhoneController::class, 'index'])->name('allowance');
            Route::get('/allowance/export', [AllowancePhoneController::class, 'export'])->name('allowance.export');
            Route::get('/allowance_sales', [AllowanceSalesController::class, 'index'])->name('allowance_sales');
            Route::get('/allowance_sales/export', [AllowanceSalesController::class, 'export'])->name('allowance_sales.export');
            Route::get('/allowance_monthly_sales', [\App\Http\Controllers\AllowanceMonthlySalesController::class, 'index'])->name('allowance_monthly_sales');
            Route::get('/allowance_monthly_sales/export', [\App\Http\Controllers\AllowanceMonthlySalesController::class, 'export'])->name('allowance_monthly_sales.export');
            Route::get('/allowance_skill', [AllowanceSkillController::class, 'index'])->name('allowance_skill');
            Route::get('/allowance_skill/projects', [AllowanceSkillController::class, 'projects'])->name('allowance_skill.projects');
            Route::get('/allowance_skill/export', [AllowanceSkillController::class, 'export'])->name('allowance_skill.export');
        });
        // 設定（feature: settings）
        Route::middleware(['admin.only', 'feature:settings'])->group(function () {
            Route::get('/setting', [SettingController::class, 'index'])->name('setting');
            Route::get('/setting_edit', function () { return view('pages.admin.setting_edit'); })->name('setting_edit');
            Route::post('/setting_edit', [SettingEditController::class, 'store'])->name('setting_edit.store');
            Route::get('/setting_edit/{master}/{id}', [SettingEditController::class, 'edit'])->name('admin.setting_edit');
        });
        // ユーザー管理（feature: user）
        // ユーザーの作成・編集・削除は sysad_hub 側で一元管理する。SFA は参照（一覧）のみ。
        Route::middleware(['admin.only', 'feature:user'])->group(function () {
            Route::get('/user_list', [UserListController::class, 'index'])->name('user_list');
        });
        //マイページ
        Route::get('/my_page', [MyPageController::class, 'index'])->name('my_page');
        Route::post('/my_page', [MyPageController::class, 'store'])->name('my_page.store');
    });

    // スケジュール
    Route::prefix('schedule')->name('schedule.')->middleware('feature:schedule')->group(function () {
        Route::get('/calendar', [CalendarController::class, 'index'])->name('calendar');
        Route::get('/calendar_mobile', [CalendarMobileController::class, 'mobile'])->name('calendar_mobile');
        Route::get('/calendar_mobile_registration', [CalendarMobileRegistrationController::class, 'mobileRegistration'])
    ->name('calendar_mobile_registration');

    });

    Route::post('/calendar_mobile_registration', [ScheduleRegistrationController::class, 'store'])
    ->name('calendar_mobile_registration.store');

    // スケジュール登録（新規作成画面）
    Route::get('/schedule_registration', [ScheduleRegistrationController::class, 'create'])
        ->name('schedule_registration.create');
    Route::post('/schedule_registration', [ScheduleRegistrationController::class, 'store'])
        ->name('schedule_registration.store');
    // 残業申請・承認
    Route::post('/overtime_request', [OvertimeRequestController::class, 'store'])->name('overtime_request.store');
    Route::post('/overtime_approval', [OvertimeApprovalController::class, 'store'])->name('overtime_approval.store');
    // 有給申請・承認
    Route::post('/leave_request', [LeaveRequestController::class, 'store'])->name('leave_request.store');
    Route::post('/leave_approval', [LeaveApprovalController::class, 'store'])->name('leave_approval.store');
    // 承認権限設定
    Route::post('/setting_approval', [SettingApprovalController::class, 'store'])->name('setting_approval.store');
    Route::post('/settings/get-value', [SettingController::class, 'getValue']);
    // マスタ設定
    Route::post('/setting', [SettingController::class, 'store'])->name('setting.store');

    // マニュアル
    Route::get('/manual', function () {
        $path = storage_path('app/private/pdf/manual.pdf');
        if (!file_exists($path)) {
            abort(404);
        }
        return response()->file($path);
    });

    Route::get('/secure-download/upload/{filename}', function ($filename) {
    $path = storage_path('app/public/upload/' . $filename);

    if (!file_exists($path)) {
        abort(404);
    }

    return response()->file($path);
    })->middleware('auth'); // 認証ユーザー限定
});

require __DIR__.'/auth.php';
