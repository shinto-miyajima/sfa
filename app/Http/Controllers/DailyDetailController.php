<?php

namespace App\Http\Controllers;

use Illuminate\Support\Facades\Auth;
use Illuminate\Http\Request;
use App\Models\User;
use App\Models\Daily;
use App\Models\DailyWorkContent;
use App\Models\LeaveType;
use App\Models\Comment;
use App\Models\Timestamp;

class DailyDetailController extends Controller
{
    public function index(Daily $daily)
    {
        $timecard = $daily->timecard;
        $timecard->load(['leave1_type', 'leave2_type']);
        $daily_works = $daily->daily_works->sortBy('start_at') ?? null;

        $content = [];
        if($daily_works){
            foreach($daily_works as $key => $work) {
                $content_id = $work->daily_work_content_id;
                $content[$key] = DailyWorkContent::find($content_id);
            }
        }

        $my_project = $daily->deadline_list ?? null;

        if($my_project){
            foreach($my_project as $key => $project){
                $own_reporter = User::find($project['own_reporter']);
                $customer_reporter = User::find($project['customer_reporter']);
                $my_project[$key]['own_reporter_name'] = $own_reporter->full_name ?? '';
                $my_project[$key]['customer_reporter_name'] = $customer_reporter->full_name ?? '';
            }
        }

        $worry_project = $daily->worry_project ?? array();

        $leave_schedule = $daily->leave_schedule ?? array();
        foreach($leave_schedule as $key => $leave) {
            $leave_type = LeaveType::find($leave['leave_type']);
            $leave_schedule[$key]['is_day'] = $leave_type->is_day;
        }

        $comments = Comment::where('daily_id', $daily->id)->whereNull('reply_to_id')->get();
        $replies = Comment::where('daily_id', $daily->id)->whereNotNull('reply_to_id')->get();

        // コメントの送り先のユーザーのみreadに入力する
        $unread_comment = Comment::where('daily_id', $daily->id)->whereNull('read')->get();
        if($unread_comment) {
            foreach($unread_comment as $comment) {
                if($comment->reply_to_id == null) {
                    $comment->read = $daily->user_id == Auth::id() ? now() : null;

                } else { // 返信のとき
                    $comment->read = $comment->reply_to_user == Auth::id() ? now() : null;
                }
                $comment->save();
            }
        }

        // 指定された日付の caocam打刻データを取得
        $selectedUser = User::find($daily->user_id) ?? User::find(Auth::id());
        $caocam_timestamp = null;
        if(!empty($selectedUser->caocam_name)){
            $caocam_timestamp = Timestamp::where('caocam_name', $selectedUser->caocam_name)
            ->whereDate('date', $daily->timecard->work_date)
            ->first();
        }
        
        return view('pages.daily.detail', compact(
            'daily',
            'timecard',
            'daily_works',
            'content',
            'my_project',
            'worry_project',
            'leave_schedule',
            'comments',
            'replies',
            'caocam_timestamp',
        ));
    }

    public function modal()
    {
        $data = json_decode(file_get_contents('php://input'), true);
        $daily_id = $data['id'];

        $daily = Daily::find($daily_id);
        $data['daily'] = $daily;
        $data['user'] = $daily->user;
        $data['department'] = $data['user']->department->department;

        $timecard = $daily->timecard;
        $data['work_date'] = $timecard->timecard_format['work_date'];
        $data['start'] = $timecard->timecard_format['start_at'];
        $data['end'] = $timecard->timecard_format['end_at'];
        $data['working_time'] = $timecard->timecard_calc['working_time'];
        $data['core_Time'] = $timecard->timecard_calc['core_time'];
        $data['flex_Time'] = $timecard->timecard_calc['flex_time'];

        $data['leave1_start'] = $timecard->timecard_format['leave1_start_at'];
        $data['leave1_end'] = $timecard->timecard_format['leave1_end_at'];
        $data['leave1_time'] = $timecard->timecard_calc['leave1_time'];
        $data['leave1_paid'] = $timecard->leave1_paid_name;
        $data['leave2_start'] = $timecard->timecard_format['leave2_start_at'];
        $data['leave2_end'] = $timecard->timecard_format['leave2_end_at'];
        $data['leave2_time'] = $timecard->timecard_calc['leave2_time'];
        $data['leave2_paid'] = $timecard->leave2_paid_name;

        $data['overtime1_start'] = $timecard->timecard_format['overtime1_start_at'];
        $data['overtime1_end'] = $timecard->timecard_format['overtime1_end_at'];
        $data['overtime2_start'] = $timecard->timecard_format['overtime2_start_at'];
        $data['overtime2_end'] = $timecard->timecard_format['overtime2_end_at'];
        $data['overtime_time'] = $timecard->timecard_calc['overtime_total'] != '-' ? $timecard->timecard_calc['overtime_total'] : null;

        $data['outside_time'] = $daily->worktime['outside'];
        $data['inside_time'] = $daily->worktime['inside'];
        
        $daily_works = $daily->daily_works->sortBy('start_at');
        if($daily_works) {
            foreach($daily_works as $work){
                $work['start_at'] = $work->work_data['start'];
                $work['end_at'] = $work->work_data['end'];
                $work['work_total'] = $work->work_data['work_total'];
                $work['project'] = $work->project ?? null;
                $work['content'] = $work->content;

                $data['daily_work'][] = $work;
            }
        }

        $data['nextday_schedule'] = $daily->nextday_schedule;
        $data['my_project'] = $daily->deadline_list;
        $data['worry_project'] = $daily->worry_project;
        $data['leave_schedule'] = $daily->leave_schedule;

        echo json_encode($data);
    }

    public function comment(Request $request)
    {
        // dd($request);
        $user_id = Auth::user()->id;

        $daily_id = $request->input('daily_id');
        $content = $request->input('comment');
        $reply_to_id = $request->input('reply_to_id');
        $reply_to_user = $request->input('reply_to_user') ?? null;

        $comment = new Comment();
        $comment->daily_id = $daily_id;
        $comment->user_id = $user_id;
        $comment->reply_to_id = $reply_to_id;
        $comment->reply_to_user = $reply_to_user;
        $comment->comment = $content;
        $comment->read = null;
        $comment->save();

        return redirect()->route('daily.detail', $daily_id);
    }

    public function delete(Comment $comment)
    {
        $replies = Comment::where('reply_to_id', $comment->id)->get();
        if($replies) {
            foreach($replies as $reply) {
                $reply->delete();
            }
        }

        $comment->delete();

        return redirect()->route('daily.detail', $comment->daily_id);
    }
}
