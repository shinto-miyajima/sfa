<div class="modal fade" id="timeCardEditModal">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header flex-column">
                <div class="d-flex justify-content-between w-100">
                    <h1 class="modal-title fs-5" id="timeCardEditModall"><span id="modal-date"></span></h1>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="d-flex justify-content-between w-100">
                    <div class="d-flex align-items-end">
                        <div>{{ $selectedUser->full_name }}</div>
                        {{-- 日報の編集モーダルでも部署未設定で落ちないようにする --}}
                        <div class="px-3">{{ $selectedUser?->department?->alias ?? '未設定' }}</div>
                    </div>
                    <div class="daily_body" data-modal-url="{{ route('daily.modal') }}">
                        <button class="btn btn-primary btn-sm approval_modal d-none" data-bs-toggle="modal" data-bs-target="#approvalModal" data-daily-id="">
                            日報を承認する
                        </button>
                    </div>
                </div>
            </div>
            <script>
                const modal = document.getElementById('timeCardEditModal');
                modal.addEventListener('show.bs.modal', function (event) {
                    const button = event.relatedTarget;
                    const timecardId = button ? button.getAttribute('data-id') : '';
                    const editLink = document.getElementById('editLink');
                    const dailyId = button.getAttribute('data-daily-id');
                    modal.dataset.timecardId = timecardId;
                    const date = button.getAttribute('data-date');
                    const month = button.getAttribute('data-month');
                    const weekday = button.getAttribute('data-weekday');

                    // 日付情報を表示
                    const modalDate = modal.querySelector('#modal-date');
                    if (modalDate) {
                        modalDate.textContent = `${month}月${date}日 (${weekday})`;
                    }else {
                    console.warn('#modal-date が見つかりません。HTMLの構造を確認してください。');

                    }
                    if (dailyId) {
                        editLink.setAttribute('href', `/daily/detail/${dailyId}`);
                    }

                    const modalTimecardId = modal.querySelector('#modal-timecard-id');
                    modal.dataset.timecardId = timecardId || '';

                    // 日報承認ボタン APIが返ってくるまでは消しておく
                    const approvalBtn = document.querySelector('.approval_modal');
                    approvalBtn.classList.add('d-none');

                });

                modal.addEventListener('show.bs.modal', function () {
                    const timecardId = modal.dataset.timecardId;

                    const editButtons = modal.querySelectorAll('.time_card_correction');

                    editButtons.forEach(editButton => {
                        if (!timecardId) {
                            editButton.classList.add('d-none'); // 全てのボタンを非表示
                        } else {
                            editButton.classList.remove('d-none'); // 全てのボタンを表示
                        }
                    });
                });


                document.addEventListener('DOMContentLoaded', function () {
                    document.querySelectorAll('tr[data-bs-toggle="modal"]').forEach(row => {
                        row.addEventListener('click', function () {
                            const id = this.getAttribute('data-id');
                            const bgResttime = document.querySelector('.bg-resttime');
                            bgResttime.classList.remove('bg-warning');

                            function clearModalData() {
                                document.querySelector('#startTime').textContent = '-';
                                document.querySelector('#endTime').textContent = '-';
                                document.querySelector('#restStartTime').textContent = '-';
                                document.querySelector('#restEndTime').textContent = '-';
                                document.querySelector('#workingHours').textContent = '-';
                                document.querySelector('#overtimeTotal').textContent = '-';
                                document.querySelector('#nightWork').textContent = '-';
                                document.querySelector('#nightOvertime').textContent = '-';
                                document.querySelector('#approvalLaborUser').textContent = '-';
                                document.querySelector('#approvalLaborPosition').textContent = '-';
                                document.querySelector('#approvalLaborAt').textContent = '-';
                                document.querySelector('#approvalManagerUser').textContent = '-';
                                document.querySelector('#approvalManagerPosition').textContent = '-';
                                document.querySelector('#approvalManagerAt').textContent = '-';
                                document.querySelector('#approvalLaborStatus').textContent = '-';
                                document.querySelector('#approvalManagerStatus').textContent = '-';
                                document.querySelector('#approvalLaborStatus').className = '';
                                document.querySelector('#approvalManagerStatus').className = '';
                                document.querySelector('#note').textContent = '';
                            }
                            clearModalData();

                            const selectedDate = this.getAttribute('data-total');
                            const selectedUserId = this.getAttribute('data-user');

                            // console.log(`選択されたユーザーID: ${selectedUserId}, 日付: ${selectedDate}`);

                            document.getElementById('user_id').value = selectedUserId;　//取得したuser_idの値を備考のhiddenにセット
                            document.getElementById('work_date').value = selectedDate; //取得したwork_dateの値をhiddenにセット

                            fetch(`/labor/timecard/${selectedDate}?user_id=${selectedUserId}`)

                                .then(response => {
                                    if (!response.ok) {
                                        throw new Error(`HTTP error! status: ${response.status}`);
                                    }
                                    return response.json();
                                })
                                .then(data => {
                                    const overtimeSection = document.getElementById('overtime-section');

                                    // 残業データを表示
                                    if (data.overtime && data.overtime.length > 0) {
                                        overtimeSection.innerHTML = data.overtime.map((overtime, index) => `
                                            <div class="card p-3 m-3 border">
                                                <div class="d-md-flex justify-content-md-between fs-6">
                                                    <span class="badge overtime_color px-3 py-2">残業申請</span>
                                                </div>
                                                <div class="d-md-flex justify-content-md-between">
                                                    <div class="text-start">
                                                        <div class="fw-bold">
                                                            ${new Date(overtime.start_at).toLocaleDateString()} 
                                                            ${new Date(overtime.start_at).toLocaleTimeString(undefined, { hour: '2-digit', minute: '2-digit' })} 
                                                            ~ 
                                                            ${new Date(overtime.end_at).toLocaleDateString()} 
                                                            ${new Date(overtime.end_at).toLocaleTimeString(undefined, { hour: '2-digit', minute: '2-digit' })}
                                                        </div>
                                                        <div>${overtime.note ? `(${overtime.note})` : '(備考なし)'}</div>
                                                    </div>
                                                    <div class="d-flex align-items-end">
                                                        <button class="btn btn-outline-secondary btn-sm" type="button" data-bs-toggle="collapse" 
                                                            data-bs-target="#collapseExample${index}" 
                                                            aria-expanded="false" 
                                                            aria-controls="collapseExample${index}">
                                                            承認フロー▼
                                                        </button>
                                                    </div>
                                                </div>
                                                <div id="collapseExample${index}" class="collapse dropdown-content p-2 border bg-white">
                                                    <span>${overtime.confirmed1_by || '---'}</span>
                                                    <span>申請日：${new Date(overtime.confirmed1_at).toLocaleDateString()}</span>
                                                    <div>▼</div>
                                                    <span>${overtime.confirmed2_by || '---'}</span>
                                                    <span>申請日：${new Date(overtime.confirmed2_at).toLocaleDateString()}</span>
                                                </div>
                                            </div>
                                        `).join('');
                                    } else {
                                        overtimeSection.innerHTML = '<div class="card card-body m-3 border">残業はありません</div>';
                                    }

                                    const vacationSection = document.getElementById('vacation-section');
                                            // console.log('vacationデータ:', data.vacation);
                                    // 休暇データを表示
                                    if (data.vacation && data.vacation.length > 0) {
                                        vacationSection.innerHTML = data.vacation.map((vacation, index) => {
                                            const startAt = new Date(vacation.start_at);
                                            const endAt = new Date(vacation.end_at);

                                            const startDateStr = startAt.toLocaleDateString('ja-JP');
                                            const endDateStr = endAt.toLocaleDateString('ja-JP');
                                            const startTimeStr = startAt.toLocaleTimeString('ja-JP', { hour: '2-digit', minute: '2-digit' });
                                            const endTimeStr = endAt.toLocaleTimeString('ja-JP', { hour: '2-digit', minute: '2-digit' });

                                            let dateDisplay = '';

                                            if (vacation.is_day === 1) {
                                                dateDisplay = (startDateStr === endDateStr)
                                                    ? `${startDateStr}`
                                                    : `${startDateStr} ~ ${endDateStr}`;
                                            } else {
                                                dateDisplay = (startDateStr === endDateStr)
                                                    ? `${startDateStr} ${startTimeStr} ~ ${endTimeStr}`
                                                    : `${startDateStr} ${startTimeStr} ~ ${endDateStr} ${endTimeStr}`;
                                            }
                                           // バッジのクラスを設定
                                            let badgeClass = '';
                                            if (vacation.type === '特別有給休暇') {
                                                badgeClass = 'other_leave_color'; // グレー背景
                                            } else if (vacation.is_day === 1) {
                                                badgeClass = vacation.is_paid === 1 ? 'day_leave_color' : 'day_unpaid_color'; // 一日有給 / 一日無給
                                            } else {
                                                badgeClass = vacation.is_paid === 1 ? 'hourly_leave_color' : 'hourly_unpaid_color'; // 時間有給 / 時間無給
                                            }

                                            return `
                                                <div class="card p-3 m-3 border">
                                                    <div class="d-md-flex justify-content-md-between fs-6">
                                                        <div class="text-start">
                                                            <span class="badge ${badgeClass} px-3 py-2">
                                                                ${vacation.type ?? ''}
                                                            </span>
                                                        </div>
                                                    </div>
                                                    <div class="d-md-flex justify-content-md-between">
                                                        <div class="text-start">
                                                            <div>${dateDisplay}</div>
                                                            <div>${vacation.note ? `(${vacation.note})` : '(備考なし)'}</div>
                                                        </div>
                                                        <div class="d-flex align-items-end">
                                                            <button class="btn btn-outline-secondary btn-sm" type="button" data-bs-toggle="collapse"
                                                                data-bs-target="#collapseExampleVacation${index}"
                                                                aria-expanded="false"
                                                                aria-controls="collapseExampleVacation${index}">
                                                                承認フロー▼
                                                            </button>
                                                        </div>
                                                    </div>
                                                    <div id="collapseExampleVacation${index}" class="collapse dropdown-content p-2 border bg-white">
                                                        <span>${vacation.confirmed1_by || '---'}</span>
                                                        <span>申請日：${vacation.confirmed1_at ? new Date(vacation.confirmed1_at).toLocaleDateString() : '---'}</span>
                                                        <div>▼</div>
                                                        <span>${vacation.confirmed2_by || '---'}</span>
                                                        <span>申請日：${vacation.confirmed2_at ? new Date(vacation.confirmed2_at).toLocaleDateString() : '---'}</span>
                                                    </div>
                                                </div>
                                            `;
                                        }).join('');
                                    } else {
                                        vacationSection.innerHTML = '<div class="card card-body m-3 border">休暇はありません</div>';
                                    }


                                    const timeCard = data.timeCard;
                                    const approvalManagerStatus = document.getElementById('approvalManagerStatus');

                                    
                                    if (!timeCard) {
                                        //console.warn('timeCard データが存在しません');
                                        return; // またはエラーメッセージを表示して終了
                                    }

                                    if (timeCard.approval_manager_at) {
                                        approvalManagerStatus.textContent = '承認';
                                        approvalManagerStatus.className = 'badge text-bg-success';
                                    } else {
                                        approvalManagerStatus.textContent = '未承認';
                                        approvalManagerStatus.className = 'badge text-bg-secondary';
                                    }
                                    const approvalLaborStatus = document.getElementById('approvalLaborStatus');
                                    if (timeCard.approval_labor_at) {
                                        approvalLaborStatus.textContent = '承認';
                                        approvalLaborStatus.className = 'badge text-bg-success';
                                    } else {
                                        approvalLaborStatus.textContent = '未承認';
                                        approvalLaborStatus.className = 'badge text-bg-secondary';
                                    }


                                    document.querySelector('#startTime').textContent = formatTime(timeCard.start_at);
                                    document.querySelector('#endTime').textContent = formatTime(timeCard.end_at);
                                    document.querySelector('#restStartTime').textContent = formatTime(timeCard.rest_start_at);
                                    document.querySelector('#restEndTime').textContent = formatTime(timeCard.rest_end_at);
                                    document.querySelector('#workingHours').textContent = timeCard.working_time;
                                    document.querySelector('#overtimeTotal').textContent = timeCard.overtime_total;
                                    document.querySelector('#nightWork').textContent = timeCard.night_work;
                                    document.querySelector('#nightOvertime').textContent = timeCard.night_overtime;
                                    document.querySelector('#approvalLaborUser').textContent = timeCard.approval_labor_user;
                                    document.querySelector('#approvalManagerUser').textContent = timeCard.approval_manager_user;
                                    document.querySelector('#approvalLaborPosition').textContent = timeCard.approval_labor_position;
                                    document.querySelector('#approvalManagerPosition').textContent = timeCard.approval_manager_position;
                                    document.querySelector('#approvalLaborAt').textContent = formatDateTime(timeCard.approval_labor_at);
                                    document.querySelector('#approvalManagerAt').textContent = formatDateTime(timeCard.approval_manager_at);
                                    document.querySelector('#note').textContent = timeCard.note;
                                    document.querySelector('#timecard_id').value = timeCard.id;
                                    // console.log(timeCard);
                                    // document.querySelector('#approvalLaborUser').textContent = timeCard.approval_labor_by;
                                    // document.querySelector('#approvalManagerUser').textContent = timeCard.approval_manager_by;

                                    if((formatTime(timeCard.rest_start_at) != '12:00' || formatTime(timeCard.rest_end_at) != '13:00') && timeCard.rest_start_at != null && timeCard.rest_end_at != null) {
                                        bgResttime.classList.add('bg-warning');
                                    }


                                    // 日報承認ボタン
                                    const approvalBtn = document.querySelector('.approval_modal');
                                    if(data.daily_approval) {
                                        if(data.daily_approval.approval == 1) {
                                            approvalBtn.classList.remove('d-none');
                                            approvalBtn.dataset.dailyId = data.daily_approval.daily_id;
                                        } else {
                                            approvalBtn.classList.add('d-none');
                                        }
                                    } else {
                                        approvalBtn.classList.add('d-none');
                                    }

                                })
                                .catch(error => {
                                    console.error('エラー:', error);
                                });
                        });
                    });
                    function formatDateTime(dateTimeString) {
                        if (!dateTimeString) return '-'; // データがない場合のフォールバック

                        const date = new Date(dateTimeString);
                        const year = date.getFullYear();
                        const month = String(date.getMonth() + 1).padStart(2, '0');
                        const day = String(date.getDate()).padStart(2, '0');
                        const hours = String(date.getHours()).padStart(2, '0');
                        const minutes = String(date.getMinutes()).padStart(2, '0');

                        return `${year}/${month}/${day} ${hours}:${minutes}`;
                    }

                    function formatTime(datetime) {
                        if (!datetime) return '-';
                        const date = new Date(datetime);
                        const hours = date.getHours().toString().padStart(2, '0');
                        const minutes = date.getMinutes().toString().padStart(2, '0');
                        return `${hours}:${minutes}`;
                    }

                    function formatDuration(minutes) {
                        if (!minutes) return '0 時間 0 分';
                        const hours = Math.floor(minutes / 60);
                        const remainingMinutes = minutes % 60;
                        return `${hours} 時間 ${remainingMinutes} 分`;
                    }
                });

            </script>


            <div class="modal-body">
                <!-- 出勤時間 -->
                <table class="table  text-center align-middle">
                    <tbody>
                        <!-- 出勤時間 -->
                        <tr>
                            <td class="fw-bold">出勤時間 (IN):</td>
                            <td id="startTime" class="fs-5 fw-bold">-</td>
                            <td><i class="bi bi-check-circle-fill text-success"></i></td>
                        </tr>
                        <!-- 休憩時間 -->
                        <tr>
                            <td class="fw-bold">休憩時間 (REST):</td>
                            <td class="fs-5 fw-bold resttime">
                                <div class="bg-resttime">
                                    <span id="restStartTime"></span> - <span id="restEndTime"></span>
                                </div>
                            </td>
                            <td><i class="bi bi-check-circle-fill text-success"></i></td>

                        </tr>
                        <!-- 退勤時間 -->
                        <tr>
                            <td class="fw-bold">退勤時間 (OUT):</td>
                            <td id="endTime" class="fs-5 fw-bold">-</td>
                            <td><i class="bi bi-check-circle-fill text-success"></i></td>
                        </tr>
                    </tbody>
                </table>
                <div class="row text-center mb-4">
                        <div class="col">
                            <div class=" card bg-body-secondary border  border-primary">
                                <h6 class="fw-bold pt-3">稼働</h6>
                                <p id="workingHours" class="fs-5 fw-bold text-success">-</p>
                            </div>
                        </div>
                        <div class="col">
                            <div class=" card bg-body-secondary border  border-primary">
                                <h6 class="fw-bold pt-3">残業</h6>
                                <p id="overtimeTotal" class="fs-5 fw-bold text-info">-</p>
                            </div>
                        </div>
                        <div class="col">
                            <div class=" card bg-body-secondary border  border-primary">
                                <h6 class="fw-bold pt-3">深夜</h6>
                                <p id="nightWork" class="fs-5 fw-bold text-warning">-</p>
                            </div>
                        </div>
                        <div class="col">
                            <div class=" card bg-body-secondary border  border-primary">
                                <h6 class="fw-bold pt-3">深夜残業</h6>
                                <p id="nightOvertime" class="fs-5 fw-bold text-warning">-</p>
                            </div>
                        </div>
                    </div>
                    <hr>
                <!-- 残業情報 -->
                <div>
                    <h6 class="fw-bold mb-3">残業情報</h6>
                    <div id="overtime-section">
                        <!-- ここに残業情報が挿入されます -->
                    </div>
                </div>
                <!-- 休暇情報 -->
                <div>
                    <h6 class="fw-bold mb-3">休暇情報</h6>
                    <div id="vacation-section">
                        <!-- ここに休暇情報が挿入されます -->
                    </div>
                </div>
                <hr>
                <h6 class="fw-bold mb-3">日報確認状況</h6>
                <table class="table table-borderless">
                    <tbody>
                        <tr class="text-center">
                            <td class="fw-bold">総務</td>
                            <td id="approvalLaborStatus">-</td>
                            <td id="approvalLaborPosition">-</td>
                            <td id="approvalLaborUser">-</td>
                            <td id="approvalLaborAt">-</td>
                        </tr>
                        <tr class="text-center">
                            <td class="fw-bold">上長</td>
                            <td id="approvalManagerStatus">-</td>
                            <td id="approvalManagerPosition">-</td>
                            <td id="approvalManagerUser">-</td>
                            <td id="approvalManagerAt">-</td>
                        </tr>
                    </tbody>
                </table>
                <hr>
                <h6 class="fw-bold mb-3">備考</h6>
                <form method="post" action="{{ route('labor.timecard.store') }}">
                    @csrf
                    <input type="hidden" name="timecard_id" id="timecard_id">
                    <input type="hidden" name="user_id" id="user_id">
                    <input type="hidden" name="work_date" id="work_date">
                    <textarea name="note" id="note" class="form-control bg-white" rows="5" oninput="autoResize(this)">{{ old('note') }}</textarea>
                    <div class="text-end">
                        <button type="submit" class="btn btn-sm btn-primary mt-3">備考を保存</button>
                    </div>
                </form>
                <hr>
            </div>

            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">キャンセル</button>
                <a  href="#" id="editLink">
                    <button type="button" class="time_card_correction d-none btn btn-primary" data-bs-target="#timeCardEditModal" >詳細を開く</button>
                </a>
            </div>
        </div>
    </div>
</div>

<script>
    function autoResize(textarea) {
        //テキストエリアの高さを自動調整
        textarea.style.height = 'auto';
        textarea.style.height = textarea.scrollHeight + 'px';
    }
</script>

<script>
  function setTimecardId() {
    // 'this' はボタンを指すので、data-user 属性を取得
    const selectedUserId = this.getAttribute('data-user');
    
    // input#modal-timecard-id に selectedUserId をセット
    const timecardIdInput = document.querySelector('#modal-timecard-id');
    timecardIdInput.value = selectedUserId;
  }
</script>
