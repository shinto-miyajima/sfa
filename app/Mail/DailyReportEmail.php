<?php

namespace App\Mail;

use App\Models\User;
use App\Models\Timecard;
use App\Models\Daily;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;
use Carbon\Carbon;

class DailyReportEmail extends Mailable
{
    use Queueable, SerializesModels;
    
    /**
     * 送信者
     * 
     * @var \App\Models\User
     */
    protected $user;

    /**
     * 送信日
     * 
     * @var \App\Models\Timecard
     */
    public $timecard;

    /**
     * 日報
     * 
     * @var \App\Models\Daily
     */
    public $daily;

    /**
     * 外出業務
     * 
     * @var \Illuminate\Support\Collection
     */
    public $daily_work_out;

    /**
     * 内勤業務
     * 
     * @var \Illuminate\Support\Collection
     */
    public $daily_work_in;


    /**
     * Create a new message instance.
     */
    public function __construct(User $user, Timecard $timecard, Daily $daily, \Illuminate\Support\Collection $daily_work_out, \Illuminate\Support\Collection $daily_work_in)
    {
        $this->timecard = $timecard;
        $this->user = $user;
        $this->daily = $daily;
        $this->daily_work_out = $daily_work_out ?? null;
        $this->daily_work_in = $daily_work_in ?? null;
    }

    /**
     * Get the message envelope.
     */
    public function envelope(): Envelope
    {
        $workDate = $this->timecard->work_date ? Carbon::parse($this->timecard->work_date)->format('Y/m/d') : '日付不明';
        // 勤務先や部署が未設定でもメール生成が止まらないようにする
        $workplace = $this->user->workplace?->alias ?? $this->user->workplace?->workplace ?? '未設定';
        $department = $this->user->department?->alias ?? '部署未設定';

        return new Envelope(
            subject: $workDate . " " . $department . "（". $workplace ."）：" . $this->user->full_name,
            from: $this->user->email,
        );
    }

    /**
     * Get the message content definition.
     */
    public function content(): Content
    {
        return new Content(
            view: 'email.daily_report',
            with: [
                'timecard' => $this->timecard,
                'user' =>  $this->user,
                'daily' => $this->daily,
                'daily_work_out' => $this->daily_work_out,
                'daily_wotk_in' => $this->daily_work_in,
            ],
        );
    }

    /**
     * Get the attachments for the message.
     *
     * @return array<int, \Illuminate\Mail\Mailables\Attachment>
     */
    public function attachments(): array
    {
        return [];
    }
}
