import './bootstrap';
import Alpine from 'alpinejs';
window.Alpine = Alpine;
Alpine.start();

import flatpickr from "flatpickr";
import monthSelectPlugin from 'flatpickr/dist/plugins/monthSelect/index';
import weekSelectPlugin from 'flatpickr/dist/plugins/weekSelect/weekSelect.js';
import "flatpickr/dist/l10n/ja";
import 'flatpickr/dist/flatpickr.min.css';
import 'flatpickr/dist/themes/material_red.css';

import { Tooltip, Toast, Popover } from 'bootstrap';  // BootstrapのJS

import Swal from 'sweetalert2';
//flatpickr
$(function() {

    const dateOption = {
        dateFormat: "Y-m-d",
        locale: "ja",
        allowInput: true,
    };
    const dateMoblieOption = {
        dateFormat: "Y-m-d",
        locale: "ja",
        allowInput: false,
    };

    const workdateOption = {
        dateFormat: "Y-m-d",
        locale: "ja",
        maxDate: "today",
    };

    const timeOption = {
        dateFormat: "H:i",
        locale: "ja",
        enableTime: true,
        noCalendar: true,
        time_24hr: true,
        minuteIncrement: 15,
    };

    const customTimeOption = {
        dateFormat: "H:i",
        locale: "ja",
        enableTime: true,
        noCalendar: true,
        time_24hr: true,
        minuteIncrement: 15,
        maxTime: "08:00",
        minTime: "03:00",
    };

    const customTimeOption_2 = {
        dateFormat: "H:i",
        locale: "ja",
        enableTime: true,
        noCalendar: true,
        time_24hr: true,
        allowInput: true,
        minuteIncrement: 1,
        maxTime: "22:00",
        minTime: "09:00",
    };

    const rangeOption = {
        dateFormat: "Y-m-d",
        mode: "range",
        locale: "ja",
    };

    const rangeProjectOption = {
        mode: "range",
        dateFormat: "Y-m-d",
        locale: "ja",
        onClose: function(selectedDates) {
            if (selectedDates.length === 2) {

                // ★ flatpickrの formatDate を使う（UTCズレなし）
                const start = this.formatDate(selectedDates[0], "Y-m-d");
                const end   = this.formatDate(selectedDates[1], "Y-m-d");

                document.getElementById("month_tally_start").value = start;
                document.getElementById("month_tally_end").value = end;

                document.getElementById("tallyMonthSearch").submit();
            }
        }
    };

    const monthOption = {
        locale: "ja",
        plugins: [
            new monthSelectPlugin({
                shorthand: true,
				dateFormat: "Y年m月",
            })
        ],
    }
        const monthTargetOption = {
        locale: "ja",
        altInput: true,
        plugins: [
            new monthSelectPlugin({
                shorthand: true,
                dateFormat: "Y-m",
                altFormat: "Y年m月",
            })
        ],
    }

    const scheduleMonthOption = {
        locale: "ja",
        plugins: [
            new monthSelectPlugin({
                shorthand: true,
				dateFormat: "Y-m-01",
            })
        ],
    }

    flatpickr("#yearPicker", {
    dateFormat: "Y",
    plugins: [new monthSelectPlugin({shorthand: true, dateFormat: "Y"})],
    onReady: function(selectedDates, dateStr, instance) {
        // 年のみ表示のためにカスタム実装が必要
    }
});

    // 週次レポート用　週選択 
    // 常時表示
    const weekSummaryInline = {
        plugins : [
            new weekSelectPlugin({})
        ],
        onChange : [function(){
            const weekInput = document.querySelector('input.d-inline-week');
            weekInput.value = this.weekStartDay.toLocaleDateString() + '～' + this.weekEndDay.toLocaleDateString();
            document.querySelector('#summary_form').submit();
        }],
        onReady : [ function(){
            const weekInput = document.querySelector('input.d-inline-week');
            weekInput.value = this.weekStartDay.toLocaleDateString() + '～' + this.weekEndDay.toLocaleDateString();
        }],
        locale: "ja",
        maxDate: "today",
        inline: true,
    }
    // 選択して表示
    const weekSummary = {
        plugins : [
            new weekSelectPlugin({})
        ],
        onChange : [function(){
            const weekInput = document.querySelector('input.d-week');
            weekInput.value = this.weekStartDay.toLocaleDateString() + '～' + this.weekEndDay.toLocaleDateString();
            document.querySelector('#summary_form').submit();
        }],
        onReady : [ function(){
            const weekInput = document.querySelector('input.d-week');
            weekInput.value = this.weekStartDay.toLocaleDateString() + '～' + this.weekEndDay.toLocaleDateString();
        }],
        locale: "ja",
        maxDate: "today",
    }
    const weekCalenderSummary = {
        plugins : [new weekSelectPlugin({})],
        locale: "ja",
    };

    // 月次レポート用　月選択
    // 常時表示
    const monthSummaryInline = {
        plugins: [
            new monthSelectPlugin({
                dateFormat: "Y/m/d",
            })
        ],
        onChange : [function(){
            const monthInput = document.querySelector('input.d-inline-month');
            const firstDay = new Date(monthInput.value);
            const lastDay = new Date(monthInput.value);
            lastDay.setMonth(lastDay.getMonth()+1, 0);
            monthInput.value = firstDay.toLocaleDateString() + '～' + lastDay.toLocaleDateString();
            document.querySelector('#summary_form').submit();
        }],
        onReady : [ function(){
            const monthInput = document.querySelector('input.d-inline-month');
            const firstDay = new Date(monthInput.value);
            const lastDay = new Date(monthInput.value);
            lastDay.setMonth(lastDay.getMonth()+1, 0);
            monthInput.value = firstDay.toLocaleDateString() + '～' + lastDay.toLocaleDateString();
        }],
        locale: "ja",
        maxDate: "today",
        inline: true,
    }
    // 選択して表示
    const monthSummary = {
        plugins: [
            new monthSelectPlugin({
                dateFormat: "Y/m/d",
            })
        ],
        onChange : [function(){
            const monthInput = document.querySelector('input.d-month');
            const firstDay = new Date(monthInput.value);
            const lastDay = new Date(monthInput.value);
            lastDay.setMonth(lastDay.getMonth()+1, 0);
            monthInput.value = firstDay.toLocaleDateString() + '～' + lastDay.toLocaleDateString();
            document.querySelector('#summary_form').submit();
        }],
        onReady : [function(){
            const monthInput = document.querySelector('input.d-month');
            const firstDay = new Date(monthInput.value);
            const lastDay = new Date(monthInput.value);
            lastDay.setMonth(lastDay.getMonth()+1, 0);
            monthInput.value = firstDay.toLocaleDateString() + '～' + lastDay.toLocaleDateString();
        }],
        locale: "ja",
        maxDate: "today",
    }

    //休暇　選択
    const leaveDateOption = {
        dateFormat: "Y-m-d",
        locale: "ja",
        disable: [
            // 土日（0: 日曜日、6: 土曜日）を無効にする
            function(date) {
                return date.getDay() === 0 || date.getDay() === 6;
            }
        ]
    };

    const leaveTimeOption = {
        dateFormat: "H:i",
        locale: "ja",
        enableTime: true,
        noCalendar: true,
        time_24hr: true,
        allowInput: true,
        minuteIncrement: 15,
        minTime: "08:45", // 最小時間 8:00
        maxTime: "21:45"  // 最大時間 22:00
    };
    const leaveRangeOption = {
        dateFormat: "Y-m-d",
        mode: "range",
        locale: "ja",
        disable: [
            // 土日（0: 日曜日、6: 土曜日）を無効にする
            function(date) {
                return date.getDay() === 0 || date.getDay() === 6;
            }
        ]
    };

//休暇2　選択
    const leaveDateOption_2 = {
        dateFormat: "Y-m-d",
        locale: "ja",
        disable: [
            // 土日（0: 日曜日、6: 土曜日）を無効にする
            function(date) {
                return date.getDay() === 0 || date.getDay() === 6;
            }
        ]
    };

    const leaveTimeOption_2 = {
        dateFormat: "H:i",
        locale: "ja",
        enableTime: true,
        noCalendar: true,
        time_24hr: true,
        minuteIncrement: 30,
        minTime: "09:15", // 最小時間 8:00
        maxTime: "21:45"  // 最大時間 22:00
    };
    const leaveRangeOption_2 = {
        dateFormat: "Y-m-d",
        mode: "range",
        locale: "ja",
        disable: [
            // 土日（0: 日曜日、6: 土曜日）を無効にする
            function(date) {
                return date.getDay() === 0 || date.getDay() === 6;
            }
        ]
    };

    const scheduleTimeOption = {
        dateFormat: "H:i",
        locale: "ja",
        allowInput: true,
        enableTime: true,
        noCalendar: true,
        time_24hr: true,
        minuteIncrement: 1,
        onReady: function(selectedDates, dateStr, instance) {
            const timeInputs = instance.calendarContainer.querySelectorAll('.flatpickr-time .numInputWrapper input');
            const hourInput = timeInputs[0];
            const minuteInput = timeInputs[1];

            minuteInput.addEventListener('wheel', function (e) {
                e.preventDefault();
                const currentMinute = parseInt(this.value, 10);
                const currentHour = parseInt(hourInput.value, 10);
                const stepDown = e.deltaY > 0;

                if (stepDown && currentMinute === 0) {
                    this.value = 59;
                    hourInput.value = (currentHour - 1 + 24) % 24;
                } else if (!stepDown && currentMinute === 59) {
                    this.value = 0;
                    hourInput.value = (currentHour + 1) % 24;
                } else {
                    this.stepUp(stepDown ? -1 : 1);
                }

                this.dispatchEvent(new Event('input', { bubbles: true }));
                this.dispatchEvent(new Event('change', { bubbles: true }));
                hourInput.dispatchEvent(new Event('input', { bubbles: true }));
                hourInput.dispatchEvent(new Event('change', { bubbles: true }));
            });

            // 時のホイール操作
            hourInput.addEventListener('wheel', function (e) {
                e.preventDefault();
                const currentHour = parseInt(this.value, 10);
                const stepDown = e.deltaY > 0;

                const newHour = stepDown
                    ? (currentHour - 1 + 24) % 24
                    : (currentHour + 1) % 24;

                this.value = newHour;

                this.dispatchEvent(new Event('input', { bubbles: true }));
                this.dispatchEvent(new Event('change', { bubbles: true }));
            });
        }
    };

    const birthOption = {
        dateFormat: "Y-m-d",
        locale: "ja",
        maxDate: "today",
        enableTime: false,
    };

    const datetime = {
        locale: "ja",
        dateFormat: 'Y-m-d H:i',
        enableTime: true,
        time_24hr: true,
    };

    //日付
    flatpickr('.f-date', dateOption);

    //日付(スマホ)
    flatpickr('.f-date-moblie', dateMoblieOption);

    // 日報の日付選択
    flatpickr('.f-workdate', workdateOption);

    //時間
    flatpickr('.f-time', timeOption);

    //カスタム時間
    flatpickr('.f-customTime', customTimeOption);

    //カスタム時間
    flatpickr('.f-customTime_2', customTimeOption_2);

    //日付範囲
    flatpickr('.f-range', rangeOption);
    //プロジェクト集計　日付範囲
    flatpickr('.f-project-range', rangeProjectOption);

    //月選択
    flatpickr('.f-month', monthOption);

    //月手当選択
    flatpickr('.f-month-target', monthTargetOption);
    


    //日報 週次レポート
    flatpickr('.d-inline-week', weekSummaryInline);
    flatpickr('.d-week', weekSummary);
    

    //日報 月次レポート
    flatpickr('.d-inline-month', monthSummaryInline);
    flatpickr('.d-month', monthSummary);

    //休暇　休暇登録
    flatpickr('.f-leave-date', leaveDateOption);
    flatpickr('.f-leave-time', leaveTimeOption);
    flatpickr('.f-leave-range', leaveRangeOption);

    flatpickr('.f-leave-date_2', leaveDateOption_2);
    flatpickr('.f-leave-time_2', leaveTimeOption_2);
    flatpickr('.f-leave-range_2', leaveRangeOption_2);

    //生年月日選択
    flatpickr('.f-birth', birthOption);

    //日付と時間選択
    flatpickr('.f-datetime', datetime);

    //スケジュール
    flatpickr('.f-time-schedule', scheduleTimeOption);
    flatpickr('.f-calender-week', weekCalenderSummary);
    flatpickr('.f-schedule_month', scheduleMonthOption);
});

//サイドバー開閉,レスポンシブ時サイドバー
document.addEventListener('DOMContentLoaded', function () {
    const sidebarBtn = document.querySelector('.toggle-sidebar-btn');
    const sidebar = document.getElementById('sidebar'); // usual_sidebar
    const responsiveSidebar = document.querySelector('.responsive_sidebar');
    const body = document.body;

    if (!sidebarBtn || !sidebar || !body) return;

    // PC表示時に本文開始位置をサイドバー幅へ追従させるための状態同期
    const syncSidebarLayoutState = () => {
        if (window.innerWidth <= 768) return;
        body.classList.toggle('sidebar-expanded', !sidebar.classList.contains('sidebar-collapsed'));
    };

    syncSidebarLayoutState();

    sidebarBtn.addEventListener('click', function () {
        if (window.innerWidth <= 768) {
            // スマホ・タブレット表示（responsive）
            const isOpen = responsiveSidebar ? responsiveSidebar.classList.toggle('open') : false;

            // responsive_sidebar を表示中は sidebar を非表示に
            if (isOpen) {
                sidebar.style.display = 'none';
                // トグルボタンを隠すことでクリック干渉を防ぐ
                sidebarBtn.style.display = 'none';
            } else {
                sidebar.style.display = 'block';
                sidebarBtn.style.display = 'flex';
            }
        } else {
            // PC表示（usual sidebar 開閉）
            sidebar.classList.toggle('sidebar-collapsed');

            if (sidebar.classList.contains('sidebar-collapsed')) {
                sidebar.style.width = '70px';
                // flex layout handles contents size automatically
                //contents.style.width = 'calc(100% - 70px)';
            } else {
                sidebar.style.width = '250px';
                //contents.style.width = 'calc(100% - 250px)';
            }
            syncSidebarLayoutState();
        }
    });

    // レスポンシブサイドバー内リンクで閉じる
    if (responsiveSidebar) {
        responsiveSidebar.querySelectorAll('a.nav-link').forEach(link => {
            link.addEventListener('click', () => {
                if (responsiveSidebar.classList.contains('open')) {
                    responsiveSidebar.classList.remove('open');
                    sidebar.style.display = 'block';
                    sidebarBtn.style.display = 'flex';
                }
            });
        });
    }
});




//タブ切替時の背景色の変更
document.addEventListener('DOMContentLoaded', function () {
    const firstButton = document.querySelector('.main_nav.active');
    if (firstButton) {
        firstButton.classList.add('bg-white');
    }
});

document.querySelectorAll('.main_nav').forEach(function(button) {
    button.addEventListener('click', function () {
        document.querySelectorAll('.main_nav').forEach(function(btn) {
            btn.classList.remove('bg-white');
        });
        button.classList.add('bg-white');
    });
});

// toastを自動削除


    document.addEventListener('DOMContentLoaded', function () {
        const liveToast = document.getElementById('liveToast');

        if (liveToast) {
            // delayとautohideを指定して初期化
            const toast = new bootstrap.Toast(liveToast, {
                autohide: true,
                delay: 5000 // ← 5秒表示
            });

            toast.show();

            // プログレスバーのアニメーション
            const progressBar = liveToast.querySelector('.toast-progress-bar');
            if (progressBar) {
                progressBar.style.animation = 'toastProgressShrink 5s linear forwards';
            }
        }
    });





/* 労務管理　*/
// タイムカード画面
const timecardCollapse = document.querySelector('.timecard-collapse');

if(timecardCollapse) {
    const timecardCollapseIcon = document.querySelector('.timecard-collapse-icon');
    const timecardCollapseMsg = document.querySelector('.timecard-collapse-msg');

    timecardCollapse.addEventListener('click', function() {
        timecardCollapseIcon.classList.toggle('icon_rotate180');

        if(timecardCollapseIcon.classList.contains('icon_rotate180')) {
            timecardCollapseMsg.textContent = '表示する';
        } else {
            timecardCollapseMsg.textContent = '折りたたむ';
        }
    });
}

/*
  *resources\views\pages\labor\overtime.blade.php
*/
document.querySelectorAll('.approval_del_overtime').forEach(function (el) {
    el.addEventListener('click', function (event) {
        event.stopImmediatePropagation();
        const requestOvertimeId = el.getAttribute('data-id');
        const csrfToken = document.querySelector('meta[name="csrf-token"]');
        if (csrfToken && requestOvertimeId) {
            confirmAndDelete(`/labor/overtime/${requestOvertimeId}`, csrfToken.getAttribute('content'), '残業申請が削除されました。', requestOvertimeId);
        } else {
            console.error('削除に必要なデータが不足しています。');
        }
    });
});

// 下記共通
function confirmAndDelete(url, csrfToken, successMessage) {
    Swal.fire({
        title: '本当に削除しますか？',
        text: 'この操作は元に戻せません！',
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#d33',
        cancelButtonColor: '#3085d6',
        confirmButtonText: '削除する',
        cancelButtonText: 'キャンセル',
    }).then((result) => {
        if (result.isConfirmed) {
            fetch(url, {
                method: 'DELETE',
                headers: {
                    'X-CSRF-TOKEN': csrfToken,
                    'Content-Type': 'application/json',
                },
            })
            .then(response => {
                if (!response.ok) {
                    throw new Error(`HTTP error! status: ${response.status}`);
                }
                return response.json();
            })
            .then(data => {
                Swal.fire(
                    '削除成功',
                    successMessage,
                    'success'
                ).then(() => {
                    location.reload();
                });
            })
            .catch(error => {
                console.error('エラー:', error);
                Swal.fire(
                    '削除失敗',
                    '削除中にエラーが発生しました。',
                    'error'
                );
            });
        }
    });

}
document.addEventListener('DOMContentLoaded', function () {
    const userInfoDiv = document.getElementById('user-info');

    if (!userInfoDiv) {
        return; // この先の処理はスキップ
    }
    const isAdmin = userInfoDiv.dataset.admin === 'true';

    const tabs = document.querySelectorAll('.retention_tab');
    const activeTabInput = document.getElementById('active_tab_input');

    // 権限に応じたデフォルトタブ
    const defaultTab = isAdmin ? 'monthly_view' : 'overtime_view';

    // 現在のURLからクエリパラメータを取得
    const urlParams = new URLSearchParams(window.location.search);
    let activeTab = urlParams.get('active_tab');

    // 現在のURLを取得
    const currentUrl = window.location.href;

    // `/labor/overtime`ページにアクセスしている場合のみ条件を適用
    if (currentUrl.includes('/labor/overtime')) {
        // URLパラメータがない場合はデフォルトタブを設定
        if (!activeTab) {
            activeTab = defaultTab;
            const newUrl = new URL(window.location.href);
            newUrl.searchParams.set('active_tab', activeTab);
            window.history.replaceState(null, '', newUrl.toString());
        }

        // アクティブなタブコンテンツを表示
        const tabContent = document.querySelector(`#${activeTab}`);
        if (tabContent) {
            tabContent.classList.add('active', 'show');
        } else {
            console.error('指定されたタブコンテンツが見つかりません:', activeTab);
        }

        // アクティブなタブボタンを適用
        const tabToActivate = document.querySelector(`[data-bs-target="#${activeTab}"]`);
        if (tabToActivate) {
            tabToActivate.classList.add('active');
            tabToActivate.setAttribute('aria-selected', 'true');

            const bootstrapTab = new bootstrap.Tab(tabToActivate);
            bootstrapTab.show();
        } else {
            console.error('指定されたタブボタンが見つかりません:', activeTab);
        }

        // タブクリック時のURL更新
        tabs.forEach(tab => {
            tab.addEventListener('click', function (event) {
                const targetId = event.target.getAttribute('data-bs-target').replace('#', '');

                // 全てのタブから active クラスを削除
                tabs.forEach(t => {
                    t.classList.remove('active');
                    t.setAttribute('aria-selected', 'false');
                });

                // クリックしたタブを active にする
                event.target.classList.add('active');
                event.target.setAttribute('aria-selected', 'true');

                if (activeTabInput) {
                    activeTabInput.value = targetId;
                }
                const newUrl = new URL(window.location.href);
                newUrl.searchParams.set('active_tab', targetId);
                window.history.replaceState(null, '', newUrl.toString());
            });
        });
    }
});
/*
  *resources\views\pages\labor\overtime_modal.blade.php
*/
// leaveと共通
// 削除
document.querySelectorAll('.approval_del').forEach(function (el) {
    el.addEventListener('click', function (event) {
        event.stopImmediatePropagation();
        const requestLeaveId = el.getAttribute('data-id');
        const csrfToken = document.querySelector('meta[name="csrf-token"]');
        if (csrfToken && requestLeaveId) {
            confirmAndDelete(`/labor/leave/${requestLeaveId}`, csrfToken.getAttribute('content'), '休暇申請が削除されました。', requestLeaveId);
        } else {
            console.error('削除に必要なデータが不足しています。');
        }
    });
});
document.addEventListener('DOMContentLoaded', function () {
    // 各入力要素の取得
    const editDate = document.getElementById('editDate');              // 時間有給用の日付
    const editStartDate = document.getElementById('editStartDate');    // 一日休暇用の開始日
    const editEndDate = document.getElementById('editEndDate');        // 一日休暇用の終了日
    const editStartTime = document.getElementById('editStartTime');    // 時間有給用の開始時間
    const editEndTime = document.getElementById('editEndTime');        // 時間有給用の終了時間
    const editNote = document.getElementById('editNote');
    const editRequestId = document.getElementById('editRequestId');

    // グループごとの入力フォーム取得
    const temporaryDateDivs = document.querySelectorAll('.temporary_date');
    const temporaryTimeDivs = document.querySelectorAll('.temporary_time');

    // ボタンクリック時の処理に変更
    document.querySelectorAll('button[data-bs-toggle="modal"]').forEach(button => {
        button.addEventListener('click', function () {
            // data属性から値を取得
            const requestId = this.getAttribute('data-id');
            const start = this.getAttribute('data-start'); // 例: "2025-02-18 09:00:00"
            const end = this.getAttribute('data-end');     // 例: "2025-02-18 18:00:00"
            const note = this.getAttribute('data-note');
            const isDay = this.getAttribute('data-is_day');  // 1: 一日休暇 / 0: 時間有給

            // console.log("requestId:", requestId);
            // console.log("start:", start);
            // console.log("end:", end);
            // console.log("note:", note);
            // console.log("is_day:", isDay);

            // start と end が取得できなければ中断
            if (!start || !end) {
                // console.error("start または end のデータが不足しています。");
                return;
            }

            // 日付と時間を分割
            const startParts = start.split(" ");
            const endParts = end.split(" ");
            const startDateOnly = startParts[0];
            const startTimeOnly = startParts[1] ? startParts[1].slice(0, 5) : "";
            const endDateOnly = endParts[0];
            const endTimeOnly = endParts[1] ? endParts[1].slice(0, 5) : "";

            // フォームに値をセット
            editRequestId.value = requestId;
            editNote.value = note;

            // 全グループを一旦非表示
            temporaryDateDivs.forEach(div => div.style.display = 'none');
            temporaryTimeDivs.forEach(div => div.style.display = 'none');

            // is_day の値に応じて、表示するグループを切り替え
            if (parseInt(isDay) === 1) {
                // 一日休暇の場合：開始・終了の日付入力のみ表示
                editStartDate.value = startDateOnly;
                editEndDate.value = endDateOnly;
                temporaryDateDivs.forEach(div => div.style.display = 'block');
            } else {
                // 時間有給の場合：日時と開始・終了の時間入力のみ表示
                editDate.value = startDateOnly;
                editStartTime.value = startTimeOnly;
                editEndTime.value = endTimeOnly;
                temporaryTimeDivs.forEach(div => div.style.display = 'block');
            }
        });
    });
    // イベント委譲で保存ボタンを検出
    document.body.addEventListener('click', function (event) {
        if (event.target && event.target.classList.contains('saveChanges')) {
            const action = event.target.getAttribute('data-action'); // ボタンのアクションを取得
            const form = document.getElementById('editForm');
            const formData = new FormData(form)

            let url = '';
            if (action === 'overtime') {
                url = '/labor/overtime';
            } else if (action === 'leave') {
                url = '/labor/leave';
            }

            // フォームデータをAjaxで送信
            fetch(url, {
                method: 'POST',
                body: formData,
                headers: {
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content')
                }
            })
                .then(response => response.json())
                .then(data => {
                    // console.log("レスポンス: ", data);
                    if (data.success) {
                        Swal.fire({
                            title: '更新完了',
                            text: '更新が完了しました！',
                            icon: 'success',
                            confirmButtonText: 'OK'
                        }).then(() => {
                            location.reload();
                        });
                    } else {
                        Swal.fire({
                            title: 'エラー',
                            text: 'エラーが発生しました。',
                            icon: 'error',
                            confirmButtonText: 'OK'
                        });
                    }
                })
                .catch(error => {
                    console.error('エラー:', error);
                    Swal.fire({
                        title: 'エラー',
                        text: '通信エラーが発生しました。',
                        icon: 'error',
                        confirmButtonText: 'OK'
                    });
                });
        }
    });
});




/*
  *resources\views\pages\labor\leave.blade.php
*/
document.addEventListener('DOMContentLoaded', function () {
    const leavePage = document.getElementById('leavePage');
    if (!leavePage) return;

    const select = leavePage.querySelector('select[name="user_id"]');
    if (select) {
        // ユーザー選択時に保存
        select.addEventListener('change', function() {
            localStorage.setItem('selectedUserId', this.value);
        });

        // モーダル表示時に前回のユーザーを選択状態にする
        const selectedUserId = localStorage.getItem('selectedUserId');
        if (selectedUserId) {
            select.value = selectedUserId;
        }
    }

    const tabs = leavePage.querySelectorAll('.retention_tab');
    const tabIds = Array.from(tabs)
        .map(tab => tab.getAttribute('data-bs-target')?.replace('#', ''))
        .filter(Boolean);

    const userType = Number(leavePage.dataset.userType || 1);
    const defaultTab = leavePage.dataset.defaultActiveTab || (userType === 1 ? 'leave' : 'employee');

    if (!window.location.href.includes('/labor/leave')) return;

    const getFormTabId = (form) => {
        const pane = form.closest('.retention_pane');
        return pane?.id && tabIds.includes(pane.id) ? pane.id : null;
    };

    const setActiveTabInputs = (targetId) => {
        leavePage.querySelectorAll('form').forEach(form => {
            let hiddenInput = form.querySelector('input[name="active_tab"]');
            if (!hiddenInput) {
                hiddenInput = document.createElement('input');
                hiddenInput.type = 'hidden';
                hiddenInput.name = 'active_tab';
                form.appendChild(hiddenInput);
            }
            hiddenInput.value = getFormTabId(form) || targetId;
        });
    };

    const getCurrentActiveTab = () => {
        const currentActiveTab = leavePage.querySelector('.retention_tab.active');
        return currentActiveTab?.getAttribute('data-bs-target')?.replace('#', '');
    };

    const requestedTab = new URLSearchParams(window.location.search).get('active_tab');
    let activeTab = tabIds.includes(requestedTab)
        ? requestedTab
        : (getCurrentActiveTab() || (tabIds.includes(defaultTab) ? defaultTab : tabIds[0]));

    if (requestedTab && tabIds.includes(requestedTab)) {
        leavePage.querySelectorAll('.retention_pane').forEach(content => {
            content.classList.remove('active', 'show');
        });

        const tabContent = document.getElementById(activeTab);
        if (tabContent) {
            tabContent.classList.add('active', 'show');
        } else {
            console.error('指定されたタブコンテンツが見つかりません:', activeTab);
        }

        const tabToActivate = Array.from(tabs).find(tab => tab.getAttribute('data-bs-target') === `#${activeTab}`);
        if (tabToActivate) {
            const bootstrapTab = new bootstrap.Tab(tabToActivate);
            bootstrapTab.show();
        } else {
            console.error('指定されたタブボタンが見つかりません:', activeTab);
        }
    }

    setActiveTabInputs(activeTab);

    tabs.forEach(tab => {
        tab.addEventListener('click', function () {
            const targetId = tab.getAttribute('data-bs-target')?.replace('#', '');
            if (!targetId) return;

            const newUrl = new URL(window.location.href);
            newUrl.searchParams.set('active_tab', targetId);
            window.history.replaceState(null, '', newUrl.toString());

            activeTab = targetId;
            setActiveTabInputs(targetId);
        });
    });

    leavePage.querySelectorAll('form').forEach(form => {
        form.addEventListener('submit', function () {
            const formActiveTab = getFormTabId(form) || getCurrentActiveTab() || activeTab;
            let hiddenInput = form.querySelector('input[name="active_tab"]');
            if (!hiddenInput) {
                hiddenInput = document.createElement('input');
                hiddenInput.type = 'hidden';
                hiddenInput.name = 'active_tab';
                form.appendChild(hiddenInput);
            }
            hiddenInput.value = formActiveTab;
        });
    });
});

/*
  *resources/views/project_list.blade.php
*/

document.addEventListener('DOMContentLoaded', function() {

    const dropdown = document.getElementById('dropdownid');
    const KeywordInput = document.getElementById('input_searchid');

     if (!dropdown || !KeywordInput) {
        return; // 処理を中断
     }
        function toggleKeywordInput(){
            const stateValues = ['0','1','2','3'];
            if(stateValues.includes(dropdown.value)){
                KeywordInput.disabled = true;
                KeywordInput.value = '';
            }
            else{
                KeywordInput.disabled = false;
            }
        }
        toggleKeywordInput();

        dropdown.addEventListener('change',toggleKeywordInput);

    /*
    *resources/views/modal/sorting_modal.blade.php
    */

    const sortingModal = document.getElementById('sorting');
    if(sortingModal){
        sortingModal.addEventListener('shown.bs.modal',function() {
            initializeSortingFunctions();
        });
    }
    else {
        console.error('モーダルが見つかりません');
    }

    /*
    *resources/views/modal/project_detail.blade.php
    */
    document.addEventListener("DOMContentLoaded", function () {
        const userYears = {};

        // 各ユーザーの年を取得
        document.querySelectorAll(".currentYear").forEach(el => {
            const userId = el.dataset.userId;
            userYears[userId] = parseInt(el.textContent, 10);
        });

        // prevYearボタンの処理
        document.querySelectorAll(".prevYear").forEach(button => {
            button.addEventListener("click", function () {
                const userId = this.dataset.userId;
                userYears[userId]--;
                updateYearDisplay(userId);
                updateUserData(userId, userYears[userId]);
            });
        });

        // nextYearボタンの処理
        document.querySelectorAll(".nextYear").forEach(button => {
            button.addEventListener("click", function () {
                const userId = this.dataset.userId;
                userYears[userId]++;
                updateYearDisplay(userId);
                updateUserData(userId, userYears[userId]);
            });
        });

        // 年を表示
        function updateYearDisplay(userId) {
            document.querySelector(`.currentYear[data-user-id="${userId}"]`).textContent = userYears[userId];
        }

        // ユーザーデータを更新
        function updateUserData(userId, year) {
            fetch(`/fetch-work-data?user_id=${userId}&year=${year}`)
                .then(response => response.json())
                .then(data => {
                    // 累計作業時間を更新
                    document.querySelector(`.totalWorkHours[data-user-id="${userId}"]`).textContent = `${data.totalWorkHours}時間`;

                    // 月別作業時間を更新
                    document.querySelectorAll(`.monthlyHours[data-user-id="${userId}"]`).forEach(td => {
                        const month = td.dataset.month;
                        td.textContent = `${data.monthlyWorkHours[month] || '-'}時間`;
                    });
                })
                .catch(error => console.error("データ取得エラー:", error));
        }
    });
});

/* dashboard：休暇承認モーダルへのデータ出力 */
document.addEventListener('DOMContentLoaded', function () {
    const leaveApprovalModal = document.getElementById('leaveApprovalModal');

    if (!leaveApprovalModal) {
        return; // モーダルがない場合はこれ以上処理しない
    }
    leaveApprovalModal.addEventListener('show.bs.modal', function (event) {
        const button = event.relatedTarget;

        //ボタンクリック時にデータを取得
        const lastName = button.getAttribute('data-last-name');
        const firstName = button.getAttribute('data-first-name');
        const department = button.getAttribute('data-department');
        const leaveType = button.getAttribute('data-type');
        const startAt = button.getAttribute('data-start-at');
        const endAt = button.getAttribute('data-end-at');
        const note = button.getAttribute('data-note');
        const id = button.getAttribute('data-id');
        const confirmed = button.getAttribute('data-confirmed');
        const authTypeId = button.getAttribute('data-auth-type-id');

        const fullName = `${lastName} ${firstName}`;

        //モーダルの入力フィールドに取得したデータを出力
        document.getElementById('leave-approval-name').value = fullName;
        document.getElementById('leave-approval-department').value = department;
        document.getElementById('leave-approval-leave-type').value = leaveType;
        document.getElementById('leave-approval-start-at').value = startAt;
        document.getElementById('leave-approval-end-at').value = endAt;
        document.getElementById('leave-approval-note').value = note || '';
        document.getElementById('leave-approval-id').value = id;
        document.getElementById('leave-approval-confirmed').value = confirmed;
        document.getElementById('leave-approval-auth-type-id').value = authTypeId;
    });
});

/* dashboard：残業承認モーダルへのデータ出力 */
document.addEventListener('DOMContentLoaded', function () {
    const overtimeApprovalModal = document.getElementById('overtimeApprovalModal');

    if (!overtimeApprovalModal) {
        return; // モーダルがない場合はこれ以上処理しない
    }
    overtimeApprovalModal.addEventListener('show.bs.modal', function (event) {
        const button = event.relatedTarget;

        //ボタンクリック時にデータを取得
        const lastName = button.getAttribute('data-last-name');
        const firstName = button.getAttribute('data-first-name');
        const department = button.getAttribute('data-department');
        const startAt = button.getAttribute('data-start-at');
        const endAt = button.getAttribute('data-end-at');
        const note = button.getAttribute('data-note');
        const id = button.getAttribute('data-id');
        const confirmed = button.getAttribute('data-confirmed');
        const authTypeId = button.getAttribute('data-auth-type-id');

        const fullName = `${lastName} ${firstName}`;

        //モーダルの入力フィールドに取得したデータを出力
        document.getElementById('overtime-approval-name').value = fullName;
        document.getElementById('overtime-approval-department').value = department;
        document.getElementById('overtime-approval-start-at').value = startAt;
        document.getElementById('overtime-approval-end-at').value = endAt;
        document.getElementById('overtime-approval-note').value = note || '';
        document.getElementById('overtime-approval-id').value = id;
        document.getElementById('overtime-approval-confirmed').value = confirmed;
        document.getElementById('overtime-approval-auth-type-id').value = authTypeId;
    });
});

/* setting：承認設定ユーザー削除 */
document.addEventListener('DOMContentLoaded', function() {
    document.querySelectorAll('.setting_delete').forEach(button => {
        button.addEventListener('click', function() {

            //削除マークをクリックした時に値を取得
            const data_id = this.getAttribute('data-id');
            const auth_type_id = this.getAttribute('data-auth-type-id');
            const last_name = this.getAttribute('data-last-name');
            const first_name = this.getAttribute('data-first-name');
            const approval_title = this.getAttribute('data-approval-title');

            //取得した値をinput hiddenにセットする
            document.getElementById('data_id').value = data_id;
            document.getElementById('auth_type_id').value = auth_type_id;
            document.getElementById('last_name').value = last_name;
            document.getElementById('first_name').value = first_name;
            document.getElementById('approval_title').value = approval_title;

            //フォームを送信
            document.getElementById('deleteButton').addEventListener('click', function () {
                document.getElementById('deleteForm').submit();
            });

        });
    });
});

/* setting：承認設定ユーザー追加 */
document.querySelectorAll('.approval_add').forEach(button => {
    button.addEventListener('click', function () {
        const value = this.getAttribute('data-value');
        const approvalTitle = this.getAttribute('data-approval-title');
        const modalTarget = this.getAttribute('data-bs-target');

        fetch('/settings/get-value', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
            },
            body: JSON.stringify({ value: value })
        })
        .then(response => {
            if (!response.ok) {
                throw new Error(`HTTPエラー: ${response.status}`);
            }
            return response.json();
        })
        .then(data => {
            const modal = document.querySelector(modalTarget);
            if (modal) {
                //モーダルヘッダーのタイトル
                const approvalHeaderTitle = modal.querySelector('.approval_header_title');
                if (approvalHeaderTitle) {
                    approvalHeaderTitle.textContent = approvalTitle;
                }

                //モーダル内の input タイトル
                const approvalInputTitle = modal.querySelector('.approval_input_title');
                if (approvalInputTitle) {
                    approvalInputTitle.value = approvalTitle;
                }

                //モーダル内の input 承認ID
                const approvalInputAuth = modal.querySelector('.approval_input_auth');
                if (approvalInputAuth) {
                    approvalInputAuth.value = data.value;
                }
            }
        })
        .catch(error => {
            console.error('エラー:', error);
        });
    });
});
document.addEventListener("DOMContentLoaded", function () {
    const addInputBtn = document.getElementById("addInput");

    if (addInputBtn) {
        // 追加ボタンのクリックイベント
        addInputBtn.addEventListener("click", function () {
            let newRow = document.createElement("tr");
            newRow.classList.add("department-row");
            newRow.innerHTML = `
                <th></th>
                <td class="align-middle">
                    <div class="col-12 col-sm-5 position-relative">
                        <input type="text" name="workplace_department[]" value="" class="form-control">
                        <i class="bi bi-x-circle fs-5 position-absolute remove-input" style="right: 10px; top: 50%; transform: translateY(-50%); cursor: pointer;"></i>
                    </div>
                </td>
            `;

            let addButtonRow = addInputBtn.closest("tr");
            addButtonRow.parentNode.insertBefore(newRow, addButtonRow);
        });
    }

    // 削除ボタンのクリックイベント（動的に追加された要素にも適用）
    document.addEventListener("click", function (event) {
        if (event.target.classList.contains("remove-input")) {
            let row = event.target.closest("tr");
            if (row) {
                row.remove();
            }
        }
    });
});

// Tooltipの初期化
document.addEventListener('DOMContentLoaded', function() {
    let tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'));
    tooltipTriggerList.map(function(tooltipTriggerEl) {
        return new Tooltip(tooltipTriggerEl);
    });
});
document.addEventListener('DOMContentLoaded', function () {
    const checkbox = document.getElementById('running_btn');
    const runningCategoryCheckbox = document.getElementById('category_4');
    const normalBillingGroup = document.getElementById('normalBillingGroup');
    const runningBillingGroup = document.getElementById('runningBillingGroup');
    const addRunningBtn = document.getElementById('addRunning');
    const runningContainer = document.getElementById('runningContainer');
    const runningTemplateWrapper = document.getElementById('runningTemplate');
    const runningTemplate = runningTemplateWrapper ? runningTemplateWrapper.firstElementChild : null;

    if (!checkbox || !normalBillingGroup || !runningBillingGroup || !addRunningBtn || !runningContainer || !runningTemplate) {
        return;
    }

    function toggleBillingInputs() {
        if (checkbox.checked) {
            normalBillingGroup.style.display = 'none';
            runningBillingGroup.style.display = 'block';
        } else {
            normalBillingGroup.style.display = 'flex';
            runningBillingGroup.style.display = 'none';
        }
    }

    function syncRunningCategoryToBilling() {
        if (!runningCategoryCheckbox || checkbox.disabled || !runningCategoryCheckbox.checked) {
            return;
        }

        checkbox.checked = true;
    }

    syncRunningCategoryToBilling();
    toggleBillingInputs();
    checkbox.addEventListener('change', toggleBillingInputs);
    runningCategoryCheckbox?.addEventListener('change', function () {
        syncRunningCategoryToBilling();
        toggleBillingInputs();
    });

    addRunningBtn.addEventListener('click', function () {
        const clone = runningTemplate.cloneNode(true);

        clone.querySelectorAll('input').forEach(input => input.value = '');

        clone.querySelectorAll('label').forEach(label => {
            label.style.display = 'none';
        });

        clone.querySelectorAll('.f-month').forEach(input => {
            if (input._flatpickr) {
                input._flatpickr.destroy();
            }
            flatpickr(input, {
                locale: "ja",
                plugins: [
                    new monthSelectPlugin({
                        shorthand: true,
                        dateFormat: "Y年m月",
                    })
                ],
            });
        });

        runningContainer.appendChild(clone);
    });

    runningContainer.addEventListener('click', function (e) {
        const removeBtn = e.target.closest('.removeRunning');
        if (removeBtn) {
            removeBtn.closest('.running-group').remove();
        }
    });
});
