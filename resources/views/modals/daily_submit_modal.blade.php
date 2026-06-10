<div class="modal fade" id="dailyModal" tabindex="-1" aria-labelledby="exampleModalLabel">
  <div class="modal-dialog modal-dialog-scrollable modal-lg">
    <div class="modal-content">
      <div class="modal-header">
        <h1 class="modal-title fs-5" id="exampleModalLabel">下記の内容で送信します。よろしいですか？</h1>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <div class="modal-body">
        <div class="d-flex justify-content-center daily_spinner">
          <div class="spinner-border text-secondary m-3" role="status">
            <span class="visually-hidden">Loading...</span>
          </div>
        </div>
        
        <div class="daily_confirm_error"></div>

        <div class="alert alert-danger d-none validate_alert">
        </div>

        <div class="daily_confirm">
          <div>{{ $login_user->department->department }}&nbsp&nbsp{{ $login_user->full_name }}です。</div>
          <p>本日の業務報告をいたします。</p>
          <div class="m_work_date"></div>
          <div class="m_working_time"></div>
          <div class="m_core_time"></div>
          <div class="m_flex_time"></div>
          <div class="m_leave_time"></div>
          <div class="m_overtime_time"></div>
          
          <div>//////////////////////////////////////////////</div>
          <div>◎◎◎　外出営業　累計時間　<span class="m_outside_time"></span></div>
          <div id="m_outside_work"></div>

          <div>//////////////////////////////////////////////</div>
          <div>◇◇◇　内勤業務　累計時間　<span class="m_inside_time"></span></div>
          <div id="m_inside_work"></div>

          <div>//////////////////////////////////////////////</div>
          <div>【翌営業日予定】</div>
          <div id="m_nextday_schedule"></div>

          <div>//////////////////////////////////////////////</div>
          <div>【納期一覧】</div>
          <div id="m_my_project"></div>

          <div>//////////////////////////////////////////////</div>
          <div>【懸念案件】</div>
          <div id="m_worry_project"></div>

          <div>//////////////////////////////////////////////</div>
          <div>【休暇取得予定日】</div>
          <div id="m_leave_schedule"></div>
        </div>
    
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-secondary cancel_btn" data-bs-dismiss="modal">キャンセル</button>
        <button type="button" class="btn btn-primary" id='d_submit'>
          <span class="d_submit_text">日報を送信</span>
          <span class="d_submit_spinner d-none">
            <span class="spinner-border spinner-border-sm" role="status" aria-hidden="true"></span>
            送信中...
          </span>
        </button>
      </div>
    </div>
  </div>
</div>