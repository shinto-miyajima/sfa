<?php

namespace App\Http\Controllers;

use Illuminate\Support\Facades\DB;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Project;
use App\Models\ProjectStaff;
use App\Models\User;
use Carbon\Carbon;
use Maatwebsite\Excel\Facades\Excel;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Auth;
class FileUploadController extends Controller
{
    //
    public function uploadCsv(Request $request)
    {
        $loginUserId = Auth::id();
        \Log::info('CSV Upload: start');

        // アップロードされたファイルの確認
        $file = $request->file('file');
        \Log::info('Uploaded file info', [
            'isValid' => $file?->isValid(),
            'originalName' => $file?->getClientOriginalName(),
            'mimeType' => $file?->getClientMimeType(),
        ]);
        $validator = Validator::make($request->all(), [
            'file' => 'required|file|mimetypes:text/csv,text/plain,application/vnd.ms-excel',
        ]);
        if ($validator->fails()) {
            \Log::info('CSV Upload: CSVファイルが正しくありません。');
            return response()->json(['status' => 'error', 'message' => 'CSVファイルが正しくありません。'], 422);
        }

        \Log::info('CSV Upload: ここからファイル処理');

        // CSVファイルの読み込み
        try {
            $file = $request->file('file');
            $data = Excel::toArray([], $file);

            if (empty($data)) {
                return response()->json(['status' => 'error', 'message' => 'CSVファイルにデータがありません。'], 400);
            }

            $processed = 0;   // データを何件処理したかをカウントする変数

            foreach ($data[0] as $key => $row){
                \Log::info('CSV Upload: ' . $key .'行目を処理');
                if($key === 0) continue;

            // 空行スキップ（1列目が空とか）
            if (empty(array_filter($row))) continue;
                $estimateNo = !empty($row[0]) ? ltrim($row[0], '0') : null;//先頭の0を消す
                $estimateCreateDate = !empty($row[1]) ? Carbon::parse($row[1]) : now();
                $customerNo = !empty($row[2]) ? $row[2] : null;
                $customerName = !empty($row[3]) ? $row[3] : "";
                $lastName = !empty($row[6]) ? $row[6] : "";
                $firstName = !empty($row[7]) ? $row[7] : "";
                $projectName = !empty($row[8]) ? $row[8] : "";
                $estimateMoney = $row[9] ?? 0;
                if (DB::table('projects')->where('estimate_no', $estimateNo)->value('accept') != NULL) {
                    $accept = DB::table('projects')->where('estimate_no', $estimateNo)->value('accept');
                } else {
                    $accept = ($row[10] ?? '') === '〇' ? 1 : NULL;
                }

                // 変数一覧
                $user = User::where('last_name', $lastName)-> where('first_name', $firstName)-> first(); //見積り担当者情報
                $user_id = User::where('last_name',$lastName)-> where('first_name',$firstName)-> value('id'); //見積り担当者のuser_id
                $project_id = Project::where('estimate_no', $estimateNo)-> value('id'); //案件id
                $created_user_id = DB::table('projects')-> where('estimate_no', $estimateNo)-> value('created_user_id'); //CSVをアップロードしたユーザー

                $before_estimateMoney = DB::table('projects')-> where('estimate_no', $estimateNo)-> value('estimate_money'); //更新前の見積金額
                $before_sales_ratio = DB::table('projects')-> where('estimate_no', $estimateNo)-> value('sales_ratio'); //更新前の営業部割合
                $before_tech_ratio = DB::table('projects')-> where('estimate_no', $estimateNo)-> value('tech_ratio'); //更新前の技術部割合

                // DB処理:更新
                if (Project::where('estimate_no', $estimateNo)->exists()) {
                    $project = Project::where('estimate_no', $estimateNo)->first();

                    if ($project) {
                        $project->update([
                            'assignee' => $user_id,
                            'customer_no' => $customerNo,
                            'customer_name' => $customerName,
                            'estimate_no' => $estimateNo,
                            'estimate_money' => $estimateMoney,
                            'estimate_create_date' => $estimateCreateDate,
                            'project_name' => $projectName,
                            'uploaded_by'=> $loginUserId,
                            'uploaded_at'=> now()
                        ]);
                    }

                    // 見積り金額変更 + 営業割合,技術割合 が入力済みの場合の処理
                    if ($before_estimateMoney != $estimateMoney && $before_sales_ratio != NULL && $before_tech_ratio != NULL) {

                        $sales_money = $estimateMoney * ($before_sales_ratio / 100);
                        $tech_money = $estimateMoney * ($before_tech_ratio / 100);

                        Project::where('estimate_no', $estimateNo)->update([
                            'sales_money' => $sales_money,
                            'tech_money' => $tech_money,
                        ]);

                        // 技術部の割合金額の更新
                        foreach (ProjectStaff::where('project_id', $project_id)-> where('role', 1)-> get() as $staff) {
                            $staff->update([
                                'money' => $tech_money * ($staff -> ratio / 100),
                            ]);
                        }
                    }
                }
                // DB処理:新規作成
                else {
                    Project::create([
                        'assignee' => $user_id,
                        'accept' => $accept,
                        'customer_no' => $customerNo,
                        'customer_name' => $customerName,
                        'estimate_no' => $estimateNo,
                        'estimate_money' => $estimateMoney,
                        'estimate_create_date' => $estimateCreateDate,
                        'project_name' => $projectName,
                        'created_user_id'=> $loginUserId,
                        'uploaded_by'=> $loginUserId,
                        'uploaded_at'=> now()
                    ]);
                }

                $processed++; // 処理した件数をカウント
            }
            // もし処理された件数が0件なら、エラーを返す
            if ($processed === 0) {
                return response()->json(['status' => 'error', 'message' => 'CSVファイルにデータがありません。'], 400);
            }

            \Log::info('CSV Upload: ここまでファイル処理');
            // 正常終了時のレスポンスを初期化
            return response()->json(['status' => 'success', 'message' => 'ファイル処理が成功しました']);
        }

        catch (\Exception $e) {
            \Log::error('Error processing the file: ' . $e->getMessage());
            \Log::error('Stack trace: ' . $e->getTraceAsString());
            return response()->json(['status' => 'error', 'message' => 'Error processing the file: ' . $e->getMessage()], 500);
        }
    }
}
