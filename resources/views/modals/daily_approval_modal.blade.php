<div class="modal fade" id="approvalModal" data-approval-url="{{ route('daily.approval') }}" data-daily-auth="{{ $login_user->daily_auth }}">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">日報の確認・承認</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>

            <div class="modal-body">
                <div class="d-flex justify-content-center daily_spinner">
                    <div class="spinner-border text-secondary m-3" role="status">
                        <span class="visually-hidden">Loading...</span>
                    </div>
                </div>

                <div class="daily_approval overflow-y-auto" style="max-height: 500px;">

                    <div class="d_approval_name"></div>
                    <p>本日の業務報告をいたします。</p>
                    
                    <div class="d_approval_work_date"></div>
                    <div class="d_approval_working_time"></div>
                    <div class="d_approval_core_time"></div>
                    <div class="d_approval_flex_time"></div>
                    <div class="d_approval_leave_time"></div>
                    <div class="d_approval_overtime_time"></div>
                    
                    <div>//////////////////////////////////////////////</div>
                    <div>◎◎◎　外出営業　累計時間　<span class="d_approval_outside_time"></span></div>
                    <div id="d_approval_outside_work"></div>

                    <div>//////////////////////////////////////////////</div>
                    <div>◇◇◇　内勤業務　累計時間　<span class="d_approval_inside_time"></span></div>
                    <div id="d_approval_inside_work"></div>

                    <div>//////////////////////////////////////////////</div>
                    <div>【翌営業日予定】</div>
                    <div id="d_approval_nextday_schedule"></div>

                    <div>//////////////////////////////////////////////</div>
                    <div>【納期一覧】</div>
                    <div id="d_approval_my_project"></div>

                    <div>//////////////////////////////////////////////</div>
                    <div>【懸念案件】</div>
                    <div id="d_approval_worry_project"></div>

                    <div>//////////////////////////////////////////////</div>
                    <div>【休暇取得予定日】</div>
                    <div id="d_approval_leave_schedule"></div>
                </div>

                <hr>
                <label class="form-label">コメント</label>
                <textarea class="form-control daily_comment"></textarea>
                <div class="comment_alert text-danger"></div>
            </div>

            <div class="modal-footer">
                <button type="button" class="btn btn-secondary m_comment" id="m_comment" name="m_approval" value="0">
                    <span class="daily_reject_text">コメントする</span>
                    <span class="daily_reject_spinner d-none">
                        <span class="spinner-border spinner-border-sm" role="status" aria-hidden="true"></span>
                        通信中...
                    </span>
                </button>
                <button type="button" class="btn btn-primary m_approval" id="m_approval" name="m_approval" value="1">
                    <span class="daily_approval_text">承認する</span>
                    <span class="daily_approval_spinner d-none">
                        <span class="spinner-border spinner-border-sm" role="status" aria-hidden="true"></span>
                        承認中...
                    </span>
                </button>
            </div>
        </div>
    </div>
</div>