//スピナー関数
function loadSpinner() {
    const load_spinner = document.getElementById('load_spinner');
    if (load_spinner) {
        load_spinner.style.display = 'block';
    }
}

///////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
//部署・表示選択によるユーザーと予定の絞り込み
//localstorageに保存して週表示の切替え後も絞り込みを維持
const STATE_KEYS = {
    department: 'sched.selectedDepartment',
    schedule:   'sched.scheduleVisible',
    leave:      'sched.leaveVisible',
};

function saveState(key, value) {
    localStorage.setItem(key, String(value));
}

function loadState(key, fallback) {
    const v = localStorage.getItem(key);
    if (v === null) return fallback;
    if (v === 'true') return true;
    if (v === 'false') return false;
    return v;
}

function applyDepartmentFilter() {
    const selectedDepartment = loadState(STATE_KEYS.department, 'all');
    const rows = document.querySelectorAll('tr.user_row');
    rows.forEach(row => {
        const dept = row.dataset.department;
        row.style.display = (selectedDepartment === 'all' || selectedDepartment === dept) ? 'table-row' : 'none';
    });

    const sel = document.getElementById('department_filter');
    if (sel && sel.value !== selectedDepartment) sel.value = selectedDepartment;
}

function applyTagVisibility() {
    const scheduleVisible = loadState(STATE_KEYS.schedule, true);
    const leaveVisible    = loadState(STATE_KEYS.leave, true);

    const scheduleTags = document.querySelectorAll('.schedule_tag');
    const leaveTags    = document.querySelectorAll('.leave_tag');

    scheduleTags.forEach(el => {
        el.classList.toggle('show', scheduleVisible);
        el.classList.toggle('collapse', !scheduleVisible);
    });

    leaveTags.forEach(el => {
        el.classList.toggle('show', leaveVisible);
        el.classList.toggle('collapse', !leaveVisible);
    });

    const scheduleCheck = document.getElementById('schedule_check');
    const leaveCheck    = document.getElementById('leave_check');
    if (scheduleCheck) scheduleCheck.checked = !!scheduleVisible;
    if (leaveCheck)    leaveCheck.checked    = !!leaveVisible;
}

function reapplyAll() {
    applyDepartmentFilter();
    applyTagVisibility();
}

document.addEventListener('DOMContentLoaded', function () {
    const departmentFilter = document.getElementById('department_filter');
    const scheduleCheck    = document.getElementById('schedule_check');
    const leaveCheck       = document.getElementById('leave_check');

    reapplyAll();

    if (departmentFilter) {
        departmentFilter.addEventListener('change', function () {
            saveState(STATE_KEYS.department, this.value || 'all');
            applyDepartmentFilter();
        });
    }
    if (scheduleCheck) {
        scheduleCheck.addEventListener('change', function () {
            saveState(STATE_KEYS.schedule, this.checked);
            applyTagVisibility();
        });
    }
    if (leaveCheck) {
        leaveCheck.addEventListener('change', function () {
            saveState(STATE_KEYS.leave, this.checked);
            applyTagVisibility();
        });
    }

    const table = document.querySelector('table.schedule_table');
    if (table) {
        const observer = new MutationObserver(() => {
            reapplyAll();
        });
        observer.observe(table, { childList: true, subtree: true });
    }
});

//部署・表示の絞り込みクリア
document.addEventListener('DOMContentLoaded', function () {
    const department_filter = document.getElementById('department_filter');
    const schedule_check = document.getElementById('schedule_check');
    const leave_check = document.getElementById('leave_check');
    const clear_check = document.getElementById('clear_check');

    if (clear_check) {
        clear_check.addEventListener('click', function () {

            department_filter.value = 'all';
            schedule_check.checked = true;
            leave_check.checked = true;

            localStorage.setItem('sched.selectedDepartment', 'all');
            localStorage.setItem('sched.scheduleVisible', 'true');
            localStorage.setItem('sched.leaveVisible', 'true');

            applyDepartmentFilter();
            applyTagVisibility();
        });
    }
});

///////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
//週間カレンダーの週表示の切替え（前週・翌週・今週）
document.addEventListener("DOMContentLoaded", function() {
    const base_date_input = document.querySelector('input[name="base_date"]');
    const calendarForm = document.getElementById('calendarForm');

    flatpickr(base_date_input, {
        dateFormat: "Y-m-d",
        defaultDate: base_date_input.value
    });

    //日付をクリックするとフォーム送信
    base_date_input.addEventListener('change', function() {
        if (this.value) {
            loadSpinner();
            calendarForm.submit();
        }
    });

    //週の切り替え
    window.shiftDate = function(offset) {
        let currentDate = base_date_input.value ? new Date(base_date_input.value) : new Date();

        if (offset === 0) {
            currentDate = new Date(); //今週
        } else {
            currentDate.setDate(currentDate.getDate() + offset); //前週・翌週
        }

        const yyyy = currentDate.getFullYear();
        const mm = String(currentDate.getMonth() + 1).padStart(2, '0');
        const dd = String(currentDate.getDate()).padStart(2, '0');
        base_date_input.value = `${yyyy}-${mm}-${dd}`;

        base_date_input.dispatchEvent(new Event('change'));
    };
});

///////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
//予定登録モーダル内でのエンターを無効化
document.addEventListener("keydown", function(event) {
    const target = event.target;
    const schedule_form = document.getElementById("schedule_form");
    const edit_schedule_form = document.getElementById("edit_schedule_form");

    const valid_enter = ["schedule_content", "edit_schedule_content"];

    const isSchedule = schedule_form && schedule_form.contains(target);
    const isEdit = edit_schedule_form && edit_schedule_form.contains(target);

    if (event.key === "Enter" && (isSchedule || isEdit)) {
        if (!valid_enter.includes(target.id)) {
            event.preventDefault();
        }
    }
});

///////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
//モーダル閉じるボタンまたはキャンセルボタンクリックでリロード
document.addEventListener('DOMContentLoaded', function () {
    const scheduleRegModal = document.getElementById('scheduleRegModal');
    const scheduleEditModal = document.getElementById('scheduleEditModal');

    //モーダルのリロード用にスピナー関数に変更を加える
    function modalLoadSpinner() {

        // ★★★ 複製のために閉じた場合はリロード禁止 ★★★
        if (isDuplicateAction) {
            console.log("複製処理のため modalLoadSpinner をスキップ");
            isDuplicateAction = false; 
            return;
        }

        
        loadSpinner();
        setTimeout(() => {
            location.reload();
        }, 100);
    }

    //リロード（入力中データとセッションの削除のため）
    if (scheduleRegModal) {
        scheduleRegModal.addEventListener('hidden.bs.modal', modalLoadSpinner);
        //location.reload();
    }
    if (scheduleEditModal) {
        scheduleEditModal.addEventListener('hidden.bs.modal', modalLoadSpinner)
        //location.reload();
    }
});

///////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
//モーダル内（追加・更新・削除）ボタンのフォーム送信用【ボタンクリック後 hidden で送信】
document.querySelectorAll('button[type="submit"]').forEach(btn => {
    btn.addEventListener('click', function () {
        const form = this.closest('form');
        const submit_input = form.querySelector('input[name="submit"]');
        if (submit_input) {
            submit_input.value = this.name;
        }
    });
});

///////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
//スケジュール編集モーダルのデータ出力処理
document.addEventListener('DOMContentLoaded', function () {
    //予定の編集時にモーダルに登録データを出力
    const scheduleEditModal = document.getElementById('scheduleEditModal');
    if (!scheduleEditModal) return;

    scheduleEditModal.addEventListener('show.bs.modal', function (event) {
        const button = event.relatedTarget;

        //ボタンクリック時にデータを取得
        const edit_id = button.getAttribute('data-id');
        const edit_schedule_id = button.getAttribute('data-schedule-id');
        const edit_schedule_title = button.getAttribute('data-schedule-title');
        const edit_schedule_content = button.getAttribute('data-schedule-content');
        const edit_schedule_start_date = button.getAttribute('data-schedule-start-date');
        const edit_schedule_start_time = button.getAttribute('data-schedule-start-time');
        const edit_schedule_end_date = button.getAttribute('data-schedule-end-date');
        const edit_schedule_end_time = button.getAttribute('data-schedule-end-time');
        const edit_repeat_type = button.getAttribute('data-repeat-type');
        const edit_repeat_weeks = button.getAttribute('data-repeat-weeks');
        const edit_repeat_start_date = button.getAttribute('data-repeat-start-date');
        const edit_repeat_start_time = button.getAttribute('data-repeat-start-time');
        const edit_repeat_end_date = button.getAttribute('data-repeat-end-date');
        const edit_repeat_end_time = button.getAttribute('data-repeat-end-time');
        const edit_color_type = button.getAttribute('data-color-type');
        const edit_place = button.getAttribute('data-place');
        const edit_view_restriction = button.getAttribute('data-view-restriction');
        const edit_select_user = button.getAttribute('data-select-user');

        // H:i形式に時間を整形しなおす
        function formatTime(raw) {
            if (!raw || !raw.includes(':')) return '';
            const parts = raw.split(':');
            return `${parts[0].padStart(2, '0')}:${parts[1].padStart(2, '0')}`;
        }
        function setValue(id, value) {
            const el = document.getElementById(id);
            if (el) el.value = value;
        }

        //取得したデータを出力
        setValue('edit_id', edit_id);
        setValue('edit_schedule_id', edit_schedule_id);
        setValue('edit_schedule_title', edit_schedule_title);
        setValue('edit_schedule_content', edit_schedule_content);
        setValue('edit_schedule_start_date', edit_schedule_start_date);
        setValue('edit_schedule_start_time', formatTime(edit_schedule_start_time));
        setValue('edit_schedule_end_date', edit_schedule_end_date);
        setValue('edit_schedule_end_time', formatTime(edit_schedule_end_time));
        setValue('edit_repeat_type', edit_repeat_type);
        setValue('edit_repeat_weeks', edit_repeat_weeks);
        setValue('edit_repeat_start_date', edit_repeat_start_date);
        setValue('edit_repeat_start_time', formatTime(edit_repeat_start_time));
        setValue('edit_repeat_end_date', edit_repeat_end_date);
        setValue('edit_repeat_end_time', formatTime(edit_repeat_end_time));
        setValue('edit_color_type', edit_color_type);
        setValue('edit_place', edit_place);
        setValue('edit_view_restriction', edit_view_restriction);
        // 編集画面を開いた瞬間だけ、既存データに合わせて書き換える
        (function initializeRestriction() {

            // edit_view_restriction が 0 or 空 のときは書き換え不要
            if (!edit_view_restriction || edit_view_restriction === "0") {
                document.getElementById('edit_view_restriction').value = "0";
                return;
            }

            // data-type="self" の option を取得
            const selfOption = document.querySelector('#edit_view_restriction option[data-type="self"]');
            if (selfOption) {

                // 過去データが「選択されたユーザーID（例：2）」なら一時的に value を書き換える
                selfOption.dataset.originalValue = selfOption.value;  // 元のログインIDを保存
                selfOption.value = edit_view_restriction;             // 過去の担当者IDに合わせる
            }

            // セレクトに値をセット
            document.getElementById('edit_view_restriction').value = edit_view_restriction;

        })();


        //繰り返しありなら繰り返しチェックオンにする
        const edit_repeat_switch = document.getElementById('edit_repeat_switch');
        const edit_schedule_collapse = document.getElementById('edit_schedule_collapse');
        const edit_repeat_collapse = document.getElementById('edit_repeat_collapse');
        const EditRepeatStartDate = document.getElementById('edit_repeat_start_date');

        if (EditRepeatStartDate && EditRepeatStartDate.value.trim() !== '') {
            edit_repeat_switch.checked = true;
            edit_schedule_collapse.classList.add('collapse');
            edit_repeat_collapse.classList.add('show');
        }

        //実行間隔が「毎週」なら曜日選択を表示
        const EditRepeatType = document.getElementById('edit_repeat_type');
        const edit_week_collapse = document.getElementById('edit_week_collapse');
        const repeat_week_check = document.querySelectorAll('input[name="week_check[]"]');

        if (EditRepeatType.value === "2") {
            edit_week_collapse.classList.remove('collapse');
            repeat_week_check.forEach(cb => cb.disabled = false);
        }

        //実行間隔が「毎週」なら選択されている曜日をチェック状態にする
        const modalBody = scheduleEditModal;
        if (edit_repeat_weeks) {
            const week_checked = edit_repeat_weeks.split(',');
            week_checked.forEach(day => {
                const checkbox = modalBody.querySelector(`input[name="week_check[]"][value="${day.trim()}"]`);
                if (checkbox) checkbox.checked = true;
            });
        }

        //繰り返し終了日がある時はラジオボタン「終了日」をチェック
        const EditRepeatEndDate = document.getElementById('edit_repeat_end_date');
        const edit_repeat_radio_1 = document.getElementById('edit_repeat_radio_1');
        const edit_repeat_radio_2 = document.getElementById('edit_repeat_radio_2');

        if (EditRepeatEndDate && EditRepeatEndDate.value.trim() !== '') {
            edit_repeat_radio_2.checked = true;
            EditRepeatEndDate.disabled = false;
        } else {
            edit_repeat_radio_1.checked = true;
            EditRepeatEndDate.disabled = true;
        }

        //繰り返し終了日 「ない」と「終了日」の切替え
        function toggleRepeatEndDateDisabled() {
            EditRepeatEndDate.disabled = edit_repeat_radio_1.checked;
        }
        edit_repeat_radio_1.addEventListener('change', toggleRepeatEndDateDisabled);
        edit_repeat_radio_2.addEventListener('change', toggleRepeatEndDateDisabled);

        //登録されているカラー設定でラジオボタンをチェック状態にする
        const color_type_radio = scheduleEditModal.querySelectorAll('input[name="color_type"]');
        color_type_radio.forEach(radio => {
            radio.checked = (radio.value === edit_color_type);
        });

        const select_user_option = document.getElementById('edit_select_user');
        if (select_user_option && edit_select_user) {
            select_user_option.innerHTML = '';

            const selected_id = edit_select_user.split(',').map(id => id.trim()).filter(id => id !== '');
            selected_id.forEach(id => {
                const user = window.allUsers.find(u => String(u.id) === id);
                if (user) {
                    const option = document.createElement('option');
                    option.value = user.id;
                    option.textContent = user.name;
                    select_user_option.appendChild(option);
                }
            });
        }
    });
});

///////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
//繰り返し設定オンオフ切替え
document.addEventListener('DOMContentLoaded', function () {
    const repeat_switch = document.getElementById('repeat_switch');
    const schedule_collapse = document.getElementById('schedule_collapse');
    const repeat_collapse = document.getElementById('repeat_collapse');

    //エラーバック時のオンオフ状態に合わせて切替え
    if (repeat_switch.checked) {
        schedule_collapse.classList.add('collapse');
        repeat_collapse.classList.add('show');
    } else {
        schedule_collapse.classList.remove('collapse');
        repeat_collapse.classList.remove('show');
    }

    //チェック状態が変わったときの切替え
    repeat_switch.addEventListener('change', function () {
        if (this.checked) {
            schedule_collapse.classList.add('collapse');
            repeat_collapse.classList.add('show');
        } else {
            schedule_collapse.classList.remove('collapse');
            repeat_collapse.classList.remove('show');
        }
    });
});

//繰り返し設定オンオフ切替え（編集モーダル）
document.addEventListener('DOMContentLoaded', function () {
    const edit_repeat_switch = document.getElementById('edit_repeat_switch');
    const edit_schedule_collapse = document.getElementById('edit_schedule_collapse');
    const edit_repeat_collapse = document.getElementById('edit_repeat_collapse');

    //エラーバック時のオンオフ状態に合わせて切替え
    if (edit_repeat_switch.checked) {
        edit_schedule_collapse.classList.add('collapse');
        edit_repeat_collapse.classList.add('show');
    } else {
        edit_schedule_collapse.classList.remove('collapse');
        edit_repeat_collapse.classList.remove('show');
    }

    //チェック状態が変わったときの切替え
    edit_repeat_switch.addEventListener('change', function () {
        if (this.checked) {
            edit_schedule_collapse.classList.add('collapse');
            edit_repeat_collapse.classList.add('show');
        } else {
            edit_schedule_collapse.classList.remove('collapse');
            edit_repeat_collapse.classList.remove('show');
        }
    });
});

///////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
//繰り返しが 「毎週」 なら曜日設定を表示
document.addEventListener('DOMContentLoaded', function () {
    const repeat_type = document.getElementById('repeat_type');
    const week_collapse = document.getElementById('week_collapse');
    const week_check = document.querySelectorAll('input[name="week_check[]"]');

    //エラーバック時に「毎週」なら曜日設定を表示
    if (repeat_type.value === "2") {
        week_collapse.classList.remove('collapse');
        week_check.forEach(cb => cb.disabled = false);
    } else {
        week_collapse.classList.add('collapse');
        week_check.forEach(cb => cb.disabled = true);
    }

    //操作切替のたびに曜日設定の表示非表示の切替え
    repeat_type.addEventListener('change', function () {
        if (this.value === "2") {
            week_collapse.classList.remove('collapse');
            week_check.forEach(cb => cb.disabled = false);
        } else {
            week_collapse.classList.add('collapse');
            week_check.forEach(cb => cb.disabled = true);
        }
    });
});

//繰り返しが 「毎週」 なら曜日設定を表示（編集モーダル）
document.addEventListener('DOMContentLoaded', function () {
    const edit_repeat_type = document.getElementById('edit_repeat_type');
    const edit_week_collapse = document.getElementById('edit_week_collapse');
    const week_check = document.querySelectorAll('input[name="week_check[]"]');

    //エラーバック時に「毎週」なら曜日設定を表示
    if (edit_repeat_type.value === "2") {
        edit_week_collapse.classList.remove('collapse');
        week_check.forEach(cb => cb.disabled = false);
    } else {
        edit_week_collapse.classList.add('collapse');
        week_check.forEach(cb => cb.disabled = true);
    }

    //操作切替のたびに曜日設定の表示非表示の切替え
    edit_repeat_type.addEventListener('change', function () {
        if (this.value === "2") {
            edit_week_collapse.classList.remove('collapse');
            week_check.forEach(cb => cb.disabled = false);
        } else {
            edit_week_collapse.classList.add('collapse');
            week_check.forEach(cb => cb.disabled = true);
        }
    });
});

///////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
//繰り返し終了日が 「ない」 なら繰り返し終了日を入力不可
document.addEventListener('DOMContentLoaded', function () {
    const repeat_radio = document.querySelectorAll('input[name="repeat_radio"]');
    const repeat_end_date = document.getElementById('repeat_end_date');

    function toggleRepeatEndDate() {
        const selected = document.querySelector('input[name="repeat_radio"]:checked');
        const isEnabled = selected?.value === "1";
        if (repeat_end_date) repeat_end_date.disabled = !isEnabled;
    }

    //初期状態の反映（エラーバック時含む）
    toggleRepeatEndDate();

    //操作切替のたびに入力不可の切替え
    repeat_radio.forEach(radio => {
        radio.addEventListener('change', toggleRepeatEndDate);
    });
});

///////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
//select_user,unselect_userのオプション以外をクリックしたらオプション選択中を解除（見た目調整）
document.addEventListener('DOMContentLoaded', function () {
    const select_user = document.getElementById('select_user');
    const unselect_user = document.getElementById('unselect_user');

    //外部クリックで両方の選択解除
    document.addEventListener('click', function (e) {
        if (select_user.contains(e.target) || unselect_user.contains(e.target)) return;

        Array.from(select_user.options).forEach(opt => opt.selected = false);
        Array.from(unselect_user.options).forEach(opt => opt.selected = false);
    });

    //unselect_user をクリックしたら select_user の選択解除
    unselect_user.addEventListener('click', function () {
        Array.from(select_user.options).forEach(opt => opt.selected = false);
    });

    //select_user をクリックしたら unselect_user の選択解除
    select_user.addEventListener('click', function () {
        Array.from(unselect_user.options).forEach(opt => opt.selected = false);
    });
});

//select_user,unselect_userのオプション以外をクリックしたらオプション選択中を解除（見た目調整）（編集モーダル）
document.addEventListener('DOMContentLoaded', function () {
    const edit_select_user = document.getElementById('edit_select_user');
    const edit_unselect_user = document.getElementById('edit_unselect_user');

    //外部クリックで両方の選択解除
    document.addEventListener('click', function (e) {
        if (edit_select_user.contains(e.target) || edit_unselect_user.contains(e.target)) return;

        Array.from(edit_select_user.options).forEach(opt => opt.selected = false);
        Array.from(edit_unselect_user.options).forEach(opt => opt.selected = false);
    });

    //unselect_user をクリックしたら select_user の選択解除
    edit_unselect_user.addEventListener('click', function () {
        Array.from(edit_select_user.options).forEach(opt => opt.selected = false);
    });

    //select_user をクリックしたら unselect_user の選択解除
    edit_select_user.addEventListener('click', function () {
        Array.from(edit_unselect_user.options).forEach(opt => opt.selected = false);
    });
});

///////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
//「<,<<」「>,>>」ユーザー移動ボタンクリック時の option移動 + ユーザーの絞り込み処理
$(document).ready(function () {
    //移動関数(ユーザーの移動 + valueにユーザーidを付与)
    function move(from, to) {
        $("#" + from + " option:selected").each(function () {
            this.hidden = false;
            this.selected = true;
            $("#" + to).append(this);
        });
    }

    function moveAll(from, to) {
        $("#" + from + " option").each(function () {
            this.hidden = false;
            this.selected = true;
            $("#" + to).append(this);
        });
    }

    function moveAllVisible(from, to) {
        $("#" + from + " option").each(function () {
            if (!this.hidden) {
                this.hidden = false;
                this.selected = true;
                $("#" + to).append(this);
            }
        });
    }

    //ボタンイベント
    $("#right").on("click", function () {
        move("select_user", "unselect_user");
    });

    $("#left").on("click", function () {
        move("unselect_user", "select_user");
    });

    $("#all_right").on("click", function () {
        moveAll("select_user", "unselect_user");
    });

    $("#all_left").on("click", function () {
        moveAllVisible("unselect_user", "select_user");
    });

    $("form").on("submit", function(){
        $("#select_user option").prop("selected", true);
    });

    $("form").on("submit", function(){
        $("#unselect_user option").prop("selected", true);
    });

    //絞り込み処理（検索＋部署）
    const searchInput = document.getElementById('user_search');
    const departmentSelect = document.querySelector('[name="user_department"]');
    const unselectUser = document.getElementById('unselect_user');

    function filterUnselectUser() {
        const keyword = (searchInput?.value || '').trim().toLowerCase();
        const selectedDept = departmentSelect?.value ?? '';
        const noDeptFilter = selectedDept === '';

        Array.from(unselectUser.options).forEach(option => {
            const nameMatch = option.text.toLowerCase().includes(keyword);
            const deptMatch = noDeptFilter || option.dataset.department === selectedDept;
            option.hidden = !(nameMatch && deptMatch);
        });
    }

    searchInput?.addEventListener('input', filterUnselectUser);
    departmentSelect?.addEventListener('change', filterUnselectUser);

    //初期表示時
    filterUnselectUser();
});

//「<,<<」「>,>>」ユーザー移動ボタンクリック時の option移動 + ユーザーの絞り込み処理（編集モーダル）
$(document).ready(function () {
    //移動関数(ユーザーの移動 + valueにユーザーidを付与)
    function move(from, to) {
        $("#" + from + " option:selected").each(function () {
            this.hidden = false;
            this.selected = true;
            $("#" + to).append(this);
        });
    }

    function moveAll(from, to) {
        $("#" + from + " option").each(function () {
            this.hidden = false;
            this.selected = true;
            $("#" + to).append(this);
        });
    }

    function moveAllVisible(from, to) {
        $("#" + from + " option").each(function () {
            if (!this.hidden) {
                this.hidden = false;
                this.selected = true;
                $("#" + to).append(this);
            }
        });
    }

    //ボタンイベント
    $("#edit_right").on("click", function () {
        move("edit_select_user", "edit_unselect_user");
    });

    $("#edit_left").on("click", function () {
        move("edit_unselect_user", "edit_select_user");
    });

    $("#edit_all_right").on("click", function () {
        moveAll("edit_select_user", "edit_unselect_user");
    });

    $("#edit_all_left").on("click", function () {
        moveAllVisible("edit_unselect_user", "edit_select_user");
    });

    $("form").on("submit", function(){
        $("#edit_select_user option").prop("selected", true);
    });

    $("form").on("submit", function(){
        $("#edit_unselect_user option").prop("selected", true);
    });

    //絞り込み処理（検索＋部署）
    const edit_searchInput = document.getElementById('edit_user_search');
    const departmentSelect = document.querySelector('[name="edit_user_department"]');
    const edit_unselectUser = document.getElementById('edit_unselect_user');

    function filterEditUnselectUser() {
        const keyword = (edit_searchInput?.value || '').trim().toLowerCase();
        const selectedDept = departmentSelect?.value ?? '';
        const noDeptFilter = selectedDept === '';

        Array.from(edit_unselectUser.options).forEach(option => {
            const nameMatch = option.text.toLowerCase().includes(keyword);
            const deptMatch = noDeptFilter || option.dataset.department === selectedDept;
            option.hidden = !(nameMatch && deptMatch);
        });
    }

    edit_searchInput?.addEventListener('input', filterEditUnselectUser);
    departmentSelect?.addEventListener('change', filterEditUnselectUser);

    //初期表示時
    filterEditUnselectUser();
});

///////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
//2重送信の防止, 送信ボタンクリック⇒ success or error の完了まで次の送信ができない
document.addEventListener('DOMContentLoaded', function () {
    const schedule_form = document.getElementById('schedule_form');
    const schedule_form_submit = schedule_form.querySelector('button[type="submit"]');

    schedule_form.addEventListener('submit', function () {
        schedule_form_submit.disabled = true;
        schedule_form_submit.innerText = '送信中...'; //送信中の間の「送信ボタン」のテキストを変更
    });
});

///////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
//削除確認（sweetalert)
document.addEventListener('DOMContentLoaded', function () {
    document.querySelector('.schedule_delete').addEventListener('click', function (event) {
        event.preventDefault();

        const form = document.getElementById('schedule_form');
        const submitInput = form.querySelector('input[name="submit"]');

        Swal.fire({
            title: '本当に削除しますか？',
            text: 'この操作は元に戻せません！',
            icon: 'warning',
            showCancelButton: true,
            
            buttonsStyling: false,   // ← これで swal2-styled を無効化

            customClass: {
                confirmButton: 'my-swal-confirm',
                cancelButton: 'my-swal-cancel',
            },
            confirmButtonText: '削除する',
            cancelButtonText: 'キャンセル',
        }).then((result) => {
            if (result.isConfirmed) {
                submitInput.value = 'delete';
                form.requestSubmit();
            }
        });
    });
});

///////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
//月間カレンダー：月表示の切替え（前月・今月・翌月）
document.addEventListener("DOMContentLoaded", function() {
    const base_date_input = document.querySelector('input[name="base_date_month"]');
    const calendarForm = document.getElementById('calendarForm_month');

    flatpickr(base_date_input, {
        dateFormat: "Y-m-d",
        defaultDate: base_date_input.value
    });

    base_date_input.addEventListener('change', function() {
        if (this.value) {
            loadSpinner();
            calendarForm.submit();
        }
    });

    //月の切り替え
    window.shiftDateMonth = function(offset) {
        let currentDate = base_date_input.value ? new Date(base_date_input.value) : new Date();

        if (offset === 0) {
            currentDate = new Date(); //今月
        } else {
            currentDate.setMonth(currentDate.getMonth() + offset); //前月・翌月
        }

        const yyyy = currentDate.getFullYear();
        const mm = String(currentDate.getMonth() + 1).padStart(2, '0');
        base_date_input.value = `${yyyy}-${mm}-01`;
        base_date_input.dispatchEvent(new Event('change'));
    };
});

///////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
//月間カレンダー：部署／ユーザー／表示 の絞り込み制御
//状態を localStorage に保存し、週表示へ移動して戻っても選択状態を維持する
document.addEventListener('DOMContentLoaded', function () {
    // モバイル版では calendar_mobile.blade.php の JavaScript で制御するためスキップ
    // mobile_tab_monthly の存在でモバイル版と判定
    if (document.getElementById('mobile_tab_monthly')) {
        return;
    }

    // 月間タブの絞り込み制御。
    // 「部署フィルタ」「ユーザー選択」「表示ON/OFF」を管理し、
    // ユーザー変更時はフォーム再送信してサーバー側で1ユーザー分を再描画する。
    const deptSelect = document.getElementById('department_filter_month');
    const userSelect = document.getElementById('user_filter_month');
    const scheduleCheck = document.getElementById('schedule_check_month');
    const leaveCheck = document.getElementById('leave_check_month');
    const clearCheck = document.getElementById('clear_check_month');
    const modal = document.getElementById('scheduleRegModal');
    const monthUserInput = document.getElementById('month_user_id_input');
    const calendarForm = document.getElementById('calendarForm_month');

    if (!deptSelect || !userSelect || !scheduleCheck || !leaveCheck || !calendarForm) {
        return;
    }

    const initialUserId = userSelect.value;
    const serverRenderedUserId = monthUserInput ? monthUserInput.value : initialUserId;

    const STATE_KEYS = {
        department: 'calendar.selectedDepartment',
        user: 'calendar.selectedUser',
        schedule: 'calendar.scheduleVisible',
        leave: 'calendar.leaveVisible',
    };

    function saveState(key, value) {
        localStorage.setItem(key, String(value));
    }

    function loadState(key, fallback) {
        const v = localStorage.getItem(key);
        if (v === null) return fallback;
        if (v === 'true') return true;
        if (v === 'false') return false;
        return v;
    }

    const getSelectedUser = () => {
        const opt = userSelect.options[userSelect.selectedIndex];
        return {
            id: opt ? opt.value : '',
            name: opt ? (opt.dataset.userName || opt.text.trim()) : ''
        };
    };

    const updateHiddenUser = () => {
        // サーバー送信用 hidden (`month_user_id`) と
        // 画面の選択ユーザーを常に同期し、表示対象のズレを防ぐ。
        if (monthUserInput) {
            monthUserInput.value = userSelect.value || '';
        }
    };

    const syncScheduleDisplay = () => {
        // 月間の表示切替は再クエリせず、描画済みDOMの表示/非表示のみ切り替える。
        // フィルタ操作時の体感速度を優先し、不要な再描画を避ける。
        document.querySelectorAll('.schedule_list_month').forEach(list => {
            list.style.display = scheduleCheck.checked ? 'block' : 'none';
        });
        document.querySelectorAll('.leave_list_month').forEach(list => {
            list.style.display = leaveCheck.checked ? 'block' : 'none';
        });
    };

    const filterUsers = () => {
        const selectedDept = deptSelect.value || 'all';

        Array.from(userSelect.options).forEach(option => {
            const match = selectedDept === 'all' || option.dataset.department === selectedDept;
            option.hidden = !match;
        });

        const current = userSelect.options[userSelect.selectedIndex];
        if (!current || current.hidden) {
            const firstVisible = Array.from(userSelect.options).find(o => !o.hidden);
            if (firstVisible) {
                userSelect.value = firstVisible.value;
            }
        }

        updateHiddenUser();
    };

    const submitMonthForm = () => {
        // ユーザー変更はサーバー再取得で反映する。
        // フロント側で全件保持せず、バックエンドで対象ユーザー1名へ絞った結果を返す前提。
        updateHiddenUser();
        loadSpinner();
        calendarForm.submit();
    };

    const restoreFilterState = () => {
        const department = loadState(STATE_KEYS.department, 'all');
        const schedule = loadState(STATE_KEYS.schedule, true);
        const leave = loadState(STATE_KEYS.leave, true);

        deptSelect.value = department;

        Array.from(userSelect.options).forEach(option => {
            const match = department === 'all' || option.dataset.department === department;
            option.hidden = !match;
        });

        const serverOption = userSelect.querySelector(`option[value="${serverRenderedUserId}"]`);
        if (serverOption) {
            // 初期表示時にlocalStorageのユーザーへ自動再送信せず、サーバー描画済みユーザーと表示をそろえる
            if (serverOption.hidden) {
                deptSelect.value = 'all';
                saveState(STATE_KEYS.department, 'all');
                Array.from(userSelect.options).forEach(option => {
                    option.hidden = false;
                });
            }
            userSelect.value = serverRenderedUserId;
        }
        saveState(STATE_KEYS.user, userSelect.value);

        scheduleCheck.checked = !!schedule;
        leaveCheck.checked = !!leave;

        updateHiddenUser();
        syncScheduleDisplay();
    };

    if (modal) {
        modal.addEventListener('show.bs.modal', (e) => {
            const btn = e.relatedTarget;
            if (!btn) return;

            if (btn.classList.contains('plus-btn-month')) {
                const { id, name } = getSelectedUser();
                btn.dataset.userId = id;
                btn.dataset.userName = name;
            }

            const userInput = modal.querySelector('input[name="user_id"]');
            if (userInput) {
                userInput.value = btn.dataset.userId || '';
            }

            const dateInput = modal.querySelector('input[name="date"]');
            if (dateInput && btn.dataset.date) {
                dateInput.value = btn.dataset.date;
            }
        });
    }

    deptSelect.addEventListener('change', () => {
        saveState(STATE_KEYS.department, deptSelect.value);
        filterUsers();
        saveState(STATE_KEYS.user, userSelect.value);
        submitMonthForm();
    });

    userSelect.addEventListener('change', () => {
        saveState(STATE_KEYS.user, userSelect.value);
        submitMonthForm();
    });

    scheduleCheck.addEventListener('change', () => {
        saveState(STATE_KEYS.schedule, scheduleCheck.checked);
        syncScheduleDisplay();
    });

    leaveCheck.addEventListener('change', () => {
        saveState(STATE_KEYS.leave, leaveCheck.checked);
        syncScheduleDisplay();
    });

    if (clearCheck) {
        clearCheck.addEventListener('click', function () {
            deptSelect.value = 'all';
            userSelect.value = initialUserId;
            scheduleCheck.checked = true;
            leaveCheck.checked = true;

            Object.values(STATE_KEYS).forEach(key => localStorage.removeItem(key));
            saveState(STATE_KEYS.department, 'all');
            saveState(STATE_KEYS.user, userSelect.value);
            saveState(STATE_KEYS.schedule, true);
            saveState(STATE_KEYS.leave, true);

            filterUsers();
            submitMonthForm();
        });
    }

    restoreFilterState();
});
