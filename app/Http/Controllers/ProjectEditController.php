<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use App\Models\User;
use App\Models\Department;
use App\Models\Project;
use App\Models\ProjectStaff;
use App\Models\Category;
use App\Models\ProjectRunningBilling;
use App\Models\ProjectDeliveryLog;
use Carbon\Carbon;
use Illuminate\Support\Facades\Storage;

class ProjectEditController extends Controller
{
    public function index($projectId)
    {
        $last_name = Auth::user()->last_name;
        $first_name = Auth::user()->first_name;
        $user_name = $last_name . '&nbsp' . $first_name;
        $users = User::with('department')
            ->where(function ($query) {
                $query  ->whereNull('resignation_date')
                        ->orWhere('resignation_date', '>', Carbon::today());
                })
            ->whereNull('deleted_at')
            ->where('is_active', 1)
            ->get();
        $my_user = Auth::user();
        $categories = Category::all();
        $department = Department::all();
        $user_department = Department::find($my_user->department_id);

        $assignee = DB::table('projects')
            ->join('users', 'projects.assignee', '=', 'users.id')
            ->where('projects.id', $projectId)
            ->select(
                'users.id',
                'users.last_name',
                'users.first_name'
            )
            ->first();

        $select_assignee = DB::table('users')
            ->select(
                'users.id',
                'users.last_name',
                'users.first_name'
            )
            ->whereNull('deleted_at')
            ->whereNull('resignation_date')
            ->where('auth_project' , 1)
            ->where('is_active', 1)
            ->where('id', '!=', 6)
            ->get();

        $select_technology_users = ProjectStaff::where('role', 1)->where('project_id', $projectId)->get();
        $technology_users = User::where('department_id' , 2)
            ->where(function ($query) {
                $query  ->whereNull('resignation_date')
                        ->orWhere('resignation_date', '>', Carbon::today());
                })
            ->whereNull('deleted_at')
            ->where('is_active', 1)
            ->get();

        $project = Project::findOrFail($projectId);
        $own_reporter = Project::where('id', $projectId)->value('own_reporter');
        $customer_reporter = Project::where('id', $projectId)->value('customer_reporter');
        $accept = Project::where('id', $projectId)->value('accept');
        $project_staffs = ProjectStaff::with('user:id,last_name')->where('project_id',$projectId)->get();

        $select_categories = Category::whereHas('projects', function ($query) use ($projectId) {
            $query->where('project_id', $projectId);
        })->pluck('id')->toArray(); // 配列として取得

        $estimate_no = Project::where('estimate_no');
        $customer_no = Project::where('customer_no');
        $customer_name = Project::where('customer_name');
        $estimate_money = Project::where('estimate_money');
        $project_name = Project::where('project_name');
        $oredr_date = Project::where('oredr_date');
        $scheduled_delivery = Project::where('scheduled_delivery');
        $scheduled_billing = Project::where('scheduled_billing');
        $sales_check_date = Project::where('sales_check_date');
        $delivery_date = Project::where('delivery_date');
        $billing_date = Project::where('billing_date');
        $billing_amount = Project::where('billing_amount');
        $own_deadline = Project::where('own_deadline');
        $order_sheet_received = Project::where('order_sheet_received');
        $target_work_time = Project::where('target_work_time');
        $tech_start = Project::where('tech_start');
        $tech_end = Project::where('tech_end');
        $tech_check_date = Project::where('tech_check_date');
        $note = Project::where('note');
        $created_at = Project::where('created_at');
        $updated_at = Project::where('updated_at');

        $runningBillings = Project::with('runningBillings')->find($projectId);

        // ランニング請求データが1件以上あるか判定してビューに渡す
        $runningEnabled = $runningBillings->runningBillings->isNotEmpty();

        // 見積書PDF
        $filename1 = 'quotation_' . $project->id. '.pdf';
        $filename2 = '見積書_' . $project->estimate_no . '.pdf';
        $quotationFilePath = null;

        if (Storage::disk('public')->exists('upload/' . $filename1)) {
            $quotationFilePath = 'upload/' . $filename1;
        } elseif (Storage::disk('public')->exists('upload/' . $filename2)) {
            $quotationFilePath = 'upload/' . $filename2;
        }
        $quotation = $quotationFilePath ? (object)['file_path' => $quotationFilePath] : null;

        // 請求書PDF
        $invoiceFileName = '請求書_' . $project->estimate_no . '.pdf';
        $invoiceFilePath = Storage::disk('public')->exists('upload/' . $invoiceFileName)
            ? 'upload/' . $invoiceFileName
            : null;
        $invoice = $invoiceFilePath ? (object)['file_path' => $invoiceFilePath] : null;

        return view('pages.order.project_edit', compact(
            'users','select_technology_users','technology_users','department','project','project_staffs',
            'user_name','my_user','user_department','categories','estimate_no','customer_no','customer_name','estimate_money','select_categories',
            'project_name','oredr_date','scheduled_delivery','scheduled_billing','sales_check_date','delivery_date','billing_date','billing_amount','accept','own_deadline',
            'order_sheet_received','target_work_time','tech_start','tech_end','tech_check_date','note','own_reporter','customer_reporter','created_at','updated_at',
            'quotation','invoice','runningEnabled','assignee','select_assignee'
        ));

    }

    public function update(Request $request, $id)
    {
        //dd($id);
        //dd($request->all());

        try{
            DB::beginTransaction();
            $projects_table = Project::findOrFail($id);

            //案件情報（field１)
            if($request->has('field1_btn')){
                //入力チェック
                $request->validate([
                    'sales_charge' => ['required'],
                    'contract' => ['required'],
                    'note' => ['nullable'],
                ], [
                    'sales_charge.required' => '担当営業を選択してください。<br>',
                    'contract.required' => '成約状況を選択してください。<br>',
                ]);

                //ログ用
                $project = Project::findOrFail($id);
                $oldProjectName = $project->project_name;
                $oldEstimateMoney = $project->estimate_money;
                $oldAccept = $project->accept;
                $oldFirstOrReissue = $project->first_or_reissue;
                $oldAssignee = $project->assignee;

                //プロジェクトテーブルの更新
                $projects_table->update([
                    'accept' => $request->input('contract'),
                    'first_or_reissue' => $request->input('first_or_reissue'),
                    'assignee' => $request->input('sales_charge'),
                    'estimate_create_date' => $request->input('estimate_create_date') ?? NULL,
                    'note' => $request->input('note') ?? NULL,
                ]);

                $changes = [
                    'project_name' => [$oldProjectName, $project->project_name],
                    'estimate_money' => [$oldEstimateMoney, $project->estimate_money],
                    'accept' => [$oldAccept, $project->accept],
                    'first_or_reissue' => [$oldFirstOrReissue, $project->first_or_reissue],
                    'assignee' => [$oldAssignee, $project->assignee]
                ];

                foreach ($changes as $field => [$old, $new]) {
                    if ($old != $new) {
                        ProjectDeliveryLog::create([
                            'project_id' => $project->id,
                            "old_{$field}" => $old,
                            "new_{$field}" => $new,
                            'changed_by' => auth()->id(),
                            'changed_at' => now(),
                        ]);
                    }
                }

                // ===== 見積書削除処理 =====
                if ($request->has('delete_quotation_pdf') && $request->input('delete_quotation_pdf') == '1') {
                    $filename_1 = 'quotation_' . $project->id . '.pdf';
                    $filename_2 = '見積書_' . $project->estimate_no . '.pdf';
                    $filename = null;

                    if (Storage::disk('public')->exists('upload/' . $filename_1)) {
                        $filename = $filename_1;
                    } elseif (Storage::disk('public')->exists('upload/' . $filename_2)) {
                        $filename = $filename_2;
                    }

                    if ($filename) {
                        Storage::disk('public')->delete('upload/' . $filename);
                    }
                }

                // ===== 請求書削除処理 =====
                if ($request->has('delete_invoice_pdf') && $request->input('delete_invoice_pdf') == '1') {
                    $filename = '請求書_' . $project->estimate_no . '.pdf';

                    if (Storage::disk('public')->exists('upload/' . $filename)) {
                        Storage::disk('public')->delete('upload/' . $filename);
                    }
                }

                // ===== 見積書アップロード処理 =====
                if ($request->hasFile('quotation_pdf')) {
                    $project = \App\Models\Project::find($id);

                    $request->validate([
                        'quotation_pdf' => 'required|file|mimes:pdf|max:20480',
                    ], [
                        'quotation_pdf.required' => 'PDFファイルを選択してください。',
                        'quotation_pdf.file'     => '有効なファイルをアップロードしてください。',
                        'quotation_pdf.mimes'    => 'PDF形式のファイルをアップロードしてください。',
                        'quotation_pdf.max'      => 'PDFファイルは20MB以内に収めてください。',
                    ]);

                    $file = $request->file('quotation_pdf');
                    $filename = '見積書_' . $project->estimate_no . '.pdf'; // 上書き保存
                    $file->storeAs('upload', $filename, 'public');
                }

                // ===== 請求書アップロード処理 =====
                if ($request->hasFile('invoice_pdf')) {
                    $project = \App\Models\Project::find($id);

                    $request->validate([
                        'invoice_pdf' => 'required|file|mimes:pdf|max:20480',
                    ], [
                        'invoice_pdf.required' => 'PDFファイルを選択してください。',
                        'invoice_pdf.file'     => '有効なファイルをアップロードしてください。',
                        'invoice_pdf.mimes'    => 'PDF形式のファイルをアップロードしてください。',
                        'invoice_pdf.max'      => 'PDFファイルは20MB以内に収めてください。',
                    ]);

                    $file = $request->file('invoice_pdf');
                    $filename = '請求書_' . $project->estimate_no . '.pdf'; // 上書き保存
                    $file->storeAs('upload', $filename, 'public');
                }
            }

            //営業部 -受注登録（field２)
            if($request->has('field2_btn')){
                //入力チェック
                $request->validate([
                    'salesAmount' => ['required', 'numeric'],
                    'salesPercent' => ['required', 'numeric'],
                    'technologyAmount' => ['required', 'numeric'],
                    'technologyPercent' => ['required', 'numeric'],
                    'outsourcing_cost' => ['nullable', 'numeric', 'min:0'],
                    'other_expenses' => ['nullable', 'numeric', 'min:0'],
                    'deadline' => ['required'],
                    'note' => ['nullable'],
                ], [
                    'salesAmount.required' => '営業部の金額を入力してください。<br>',
                    'salesPercent.required' => '営業部の割合を入力してください。<br>',
                    'technologyAmount.required' => '技術部の金額を入力してください。<br>',
                    'technologyPercent.required' => '技術部の割合を入力してください。<br>',
                    'deadline.required' => '納期は必須項目です<br>',
                ]);

                //作業割合のチェック
                if ((intval(trim($request->input('salesPercent'))) + intval(trim($request->input('technologyPercent')))) != 100) {
                    DB::rollBack();
                    return redirect()->back()->withInput()->with('error', '作業割合の合計を100％にして下さい。');
                }
                if ((intval(trim($request->input('salesAmount'))) + intval(trim($request->input('technologyAmount')))) != intval(trim($request->input('estimateAmount')))) {
                    DB::rollBack();
                    return redirect()->back()->withInput()->with('error', '作業割合の合計金額と見積り金額が違います。');
                }

                //ログ用
                $project = Project::findOrFail($id);
                $oldScheduledDelivery = $project->scheduled_delivery;

                //プロジェクトテーブルの更新
                $projects_table->update([
                    'order_date' => $request->input('contractDay') ?? NULL,
                    'order_entry_date' => $request->input('order_entry_date') ?? NULL,
                    'sales_money' => $request->input(key: 'salesAmount'),
                    'sales_ratio' => $request->input('salesPercent'),
                    'tech_money' => $request->input('technologyAmount'),
                    'tech_ratio' => $request->input('technologyPercent'),
                    // 外注費とその他経費は保存するが、見積利益は保存しない
                    'outsourcing_cost' => $request->filled('outsourcing_cost') ? $request->input('outsourcing_cost') : null,
                    'other_expenses' => $request->filled('other_expenses') ? $request->input('other_expenses') : null,
                    'scheduled_delivery' => $request->input('deadline'),
                    'scheduled_billing' => $request->input('scheduled_billing') ?? NULL,
                    'note' => $request->input('note') ?? NULL,
                ]);

                if($oldScheduledDelivery !== null && $oldScheduledDelivery !== $project->scheduled_delivery){
                    ProjectDeliveryLog::create([
                        'project_id' => $project->id,
                        'old_scheduled_delivery' => $oldScheduledDelivery,
                        'new_scheduled_delivery' => $project->scheduled_delivery,
                        'changed_by' => auth()->id(),
                        'changed_at' => now(),
                    ]);
                }
            }

            //技術部 -受注後に入力（field３)
            if($request->has('field3_btn')){
                //入力チェック
                $request->validate([
                    'note' => ['nullable'],
                ]);

                //技術担当者の入力チェック
                $array_ratio = $request->input('ratio', []);
                $array_money = $request->input('money', []);
                if (!empty($array_ratio) && array_sum($array_ratio) != 0) {
                    if (array_sum($array_ratio) != 100) {
                        DB::rollBack();
                        return redirect()->back()->withInput()->with('error', '技術担当者の作業割合の合計が100％になるように入力してください。');
                    }
                }
                if (!empty($array_money) && array_sum($array_money) != 0) {
                    if (array_sum($array_money) != intval(trim($request->input('technologyAmount')))) {
                        DB::rollBack();
                        return redirect()->back()->withInput()->with('error', '技術部金額と技術担当者の合計金額が一致するように入力してください。');
                    }
                }

                $targetWorkTime = $request->input('target_work_time');

                if($targetWorkTime){
                    list($hours, $minutes) = explode(':', $targetWorkTime);

                    $targetWorkTimeInMinutes = ($hours * 60) + $minutes;
                }
                else{
                    $targetWorkTimeInMinutes = null;
                }

                //ログ用
                $project = Project::findOrFail($id);
                $oldOwnDeadline = $project->own_deadline;

                //プロジェクトテーブルの更新
                $projects_table->update([
                    'own_deadline' => $request->input('own_deadline') ?? NULL,
                    'order_sheet_received' => $request->input('order_sheet_received') ?? NULL,
                    'target_work_time' => $targetWorkTimeInMinutes,
                    'own_reporter' => $request->input('own_reporter'),
                    'customer_reporter' => $request->input('customer_reporter'),

                    'note' => $request->input('note') ?? NULL,
                ]);

                if($oldOwnDeadline !== null && $oldOwnDeadline !== $project->own_deadline){
                    ProjectDeliveryLog::create([
                        'project_id' => $project->id,
                        'old_own_deadline' => $oldOwnDeadline,
                        'new_own_deadline' => $project->own_deadline,
                        'changed_by' => auth()->id(),
                        'changed_at' => now(),
                    ]);
                }

                //カテゴリープロジェクトの更新
                if ($request->has('categories') && !empty($request->input('categories'))) {
                    $categories = $request->input('categories');

                    DB::table('category_project')->where('project_id', $id)->delete();
                    foreach ($categories as $category_id) {
                        DB::table('category_project')->insert([
                            'project_id'  => $id,
                            'category_id' => $category_id,
                        ]);
                    }
                } else{
                    //案件区分を未選択で送信した場合、外部キー制約を一時的に解除して 0 を挿入。挿入後外部キー成約を有効にする。
                    DB::statement('SET FOREIGN_KEY_CHECKS=0;');
                    DB::table('category_project')->where('project_id', $id)->delete();
                    DB::table('category_project')->insert([
                        'project_id'  => $id,
                        'category_id' => 0,
                    ]);
                    DB::statement('SET FOREIGN_KEY_CHECKS=1;');
                }

                function timeToMinutes($timeString){
                    list($hour, $minute) = explode(':', $timeString);
                    return ($hour * 60) + $minute;
                }

                //プロジェクトスタッフテーブルの更新（技術担当者の挿入）
                $tech_area_checkbox = $request->input('tech_area_checkbox');

                if($tech_area_checkbox === '999998'){
                    DB::table('project_staffs')->where('project_id', $id)->where('role', 1)->delete();
                    DB::table('project_staffs')->insert([
                        'project_id' => $id,
                        'role' => 1,
                        'user_id' => 999998,
                        'ratio' => NULL,
                        'money' => NULL,
                        'target_work_time' => NULL,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                } else {
                    DB::table('project_staffs')->where('project_id', $id)->where('role', 1)->delete();
                    $technology_charges = $request->input('technology_charge', []);
                    $ratios = $request->input('ratio', []);
                    $moneys = $request->input('money', []);
                    $times = $request->input('time', []);
                    $skip_999997 = false;
                    foreach ($technology_charges as $key => $technology_charge) {
                        if ($technology_charge === '999997') {
                            if ($skip_999997) {
                                continue;
                            }
                            $skip_999997 = true;
                        }
                        $user_id = ($technology_charge === '999999') ? 999999 : $technology_charge;
                        $target_work_times = isset($times[$key]) ? timeToMinutes($times[$key]) : NULL;
                        DB::table('project_staffs')->insert([
                            'project_id' => $id,
                            'role' => 1,
                            'user_id' => $user_id,
                            'ratio' => $ratios[$key] ?? NULL,
                            'money' => $moneys[$key] ?? NULL,
                            'target_work_time' => $target_work_times,
                            'created_at' => now(),
                            'updated_at' => now(),
                        ]);
                    }
                }
            }

            //技術部 -作業入力（field４)
            if($request->has('field4_btn')) {
                //入力チェック
                $request->validate([
                    'tech_start_input' => [
                        function($attribute, $value, $er) use ($request) {
                            //技術部作業なしがチェックされていない、かつ 作業開始日が入力されていない場合にエラー
                            if (!$request->has('tech_start_checkbox') && !$value) {
                                return $er('技術部作業なしにチェックをいれるか、<br>作業開始日を選択してください。<br>');
                            }
                        },
                    ],
                    'note' => ['nullable'],
                ]);

                //作業開始日を設定（if：技術部作業なしにチェックがある場合。　elseif：作業開始日で日付を選択している場合）
                $tech_start = null;
                if ($request->has('tech_start_checkbox')) {
                    $tech_start = '1000-01-01';
                } elseif ($request->has('tech_start_input') && $request->input('tech_start_input') !== '') {
                    $tech_start = $request->input('tech_start_input');
                }

                //プロジェクトテーブルの更新
                $state = $projects_table->tech_start === NULL ? 1 : $projects_table->state;
                $projects_table->update([
                    'tech_start' => $tech_start,
                    'tech_end' => $request->input('tech_end') ?? NULL,
                    'tech_check_date' => $request->input('tech_check_date') ?? NULL,
                    'state' => $state,
                    'note' => $request->input('note') ?? NULL,
                ]);
            }

            //営業部最終確認（field5)

            $project = Project::with(['runningBillings' => function($query) {
                $query->orderBy('billing_month', 'asc'); // billing_month の古い順
            }])->find($id);
            if ($request->has('field5_btn')) {
                // プロジェクトの基本情報を更新
                $project->update([
                    'sales_check_date' => $request->input('slaesCheck') ?? null,
                    'delivery_date'    => $request->input('deliveryDay') ?? null,
                    'billing_date'     => $request->input('billing_date') ?? null,
                    'billing_amount'   => $request->input('billing_amount') ?? null,
                    'note'             => $request->input('note') ?? null,
                ]);

                // ランニング請求が有効なときのみ処理
                if ($request->input('running_enabled') == '1') {
                    $amounts = $request->input('running_amounts', []);
                    $months = $request->input('running_months', []);
                    $submittedMonths = [];

                    foreach ($amounts as $index => $amount) {
                        $month = $months[$index] ?? null;

                        if (!empty($amount) && !empty($month)) {
                            try {
                                $billingDate = $this->parseRunningBillingMonth($month);
                            } catch (\Exception $e) {
                                return redirect()->back()->with('error', "日付の形式が正しくありません: {$month}");
                            }

                            //  請求月の重複を検出
                            if (in_array($billingDate, $submittedMonths)) {
                                return redirect()->back()->with('error', "請求月 '{$month}' が重複しています。");
                            }


                            $submittedMonths[] = $billingDate;

                            // 更新 or 作成
                            $existing = ProjectRunningBilling::where('project_id', $project->id)
                                ->where('billing_month', $billingDate)
                                ->first();

                            if ($existing) {
                                $existing->update([
                                    'amount' => $amount,
                                    'updated_at' => now(),
                                ]);
                            } else {
                                ProjectRunningBilling::create([
                                    'project_id'    => $project->id,
                                    'amount'        => $amount,
                                    'billing_month' => $billingDate,
                                    'created_at'    => now(),
                                    'updated_at'    => now(),
                                ]);
                            }
                        }
                    }

                    // 削除処理：画面に残っていない月（未送信の月）を削除
                    ProjectRunningBilling::where('project_id', $project->id)
                        ->whereNotIn('billing_month', $submittedMonths)
                        ->delete();
                }
            }


            // 完了処理（state = 3 ）
            if ($request->has('field5_complete')) {
                if (($projects_table->delivery_date && $projects_table->sales_check_date && $projects_table->billing_date  && $projects_table->billing_amount) || $projects_table->runningBillings()->exists()){
                    $projects_table->update([
                        'state' => 3,
                        'is_worry' => 0,
                        'completed_at'=> now(), 
                    ]);
                }
            }

            //備考（field６)
            if($request->has('field6_btn')){
                //プロジェクトテーブルの更新
                $projects_table->update([
                    'note' => $request->input('note') ,
                ]);
            }

                DB::commit();

                return redirect()->back()->with('success', 'データが保存されました');
        } catch (\Illuminate\Validation\ValidationException $e) {
            //バリデーションチェックでエラーがあった時の処理
            DB::rollBack();
            return redirect()->back()->withInput()->with('error', implode("\n", $e->validator->errors()->all()));
        } catch (\Exception $e) {
            //バリデーションチェック以外でエラーがあった時の処理
            \Log::error($e->getMessage());
            DB::rollBack();
            return redirect()->back()->withInput()->with('error', '入力内容を確認してください。');
        }
    }

    private function parseRunningBillingMonth(string $month): string
    {
        $normalizedMonth = mb_convert_kana(trim($month), 'as', 'UTF-8');
        $normalizedMonth = preg_replace('/\s+/u', '', $normalizedMonth);

        if (preg_match('/^(\d{4})\D*?(\d{1,2})(?:\D*?(\d{1,2}))?\D*$/u', $normalizedMonth, $matches) === 1) {
            $year = (int) $matches[1];
            $monthNumber = (int) $matches[2];

            return Carbon::createMidnightDate($year, $monthNumber, 1)->format('Y-m-d');
        }

        throw new \InvalidArgumentException("Invalid running billing month: {$month}");
    }

    public function destroy($id)
    {
        DB::beginTransaction();
        $project = Project::findOrFail($id);
            $project->accept =2;
            $project->save();

        try{
            $data = Project::findOrFail($id);
            $data->delete();

            ProjectStaff::where('project_id',$id)->delete();

            DB::commit();

            return redirect('/order/project/list')->with('success', '削除完了');
        }

        catch (\Exception $e) {
            DB::rollBack();

            return redirect()->back()->with('error', '削除失敗:' . $e->getMessage());
        }
    }
}
