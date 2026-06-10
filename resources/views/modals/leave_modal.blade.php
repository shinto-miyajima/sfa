<script>
document.addEventListener('DOMContentLoaded', function () {
    const initialMode = @json(session('leave_mode')); // 'day' または 'hour'

    const dayRequestBtn = document.getElementById('day_request');
    const hourRequestBtn = document.getElementById('hour_request');

    // モード切り替え関数を直接定義
    function switchToDayLeave() {
        dayRequestBtn.classList.add('active', 'btn-success');
        hourRequestBtn.classList.remove('active', 'btn-success');
        document.getElementById('day_off').classList.remove('collapse');
        document.getElementById('time_off').classList.add('collapse');
    }

    function switchToHourLeave() {
        hourRequestBtn.classList.add('active', 'btn-success');
        dayRequestBtn.classList.remove('active', 'btn-success');
        document.getElementById('time_off').classList.remove('collapse');
        document.getElementById('day_off').classList.add('collapse');
    }

    if (initialMode === 'day') {
        switchToDayLeave();
    } else if (initialMode === 'hour') {
        switchToHourLeave();
    }

    // leave_type セレクトを表示し直す
    if (typeof updateLeaveTypeSelect === 'function') {
        updateLeaveTypeSelect();
    }
});
</script>

<div class="modal fade" id="leaveModal">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title fw-bold">休暇申請</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>

            <form method="post" action="{{ route('leave_request.store') }}">
                @csrf
                <input type="hidden" name="user_id" value="{{ $login_user->id }}">
                <input type="hidden" name="state" value="0">
                <input type="hidden" name="leave_type_id" id="leave_type_hidden">

                <div class="modal-body">
                    <table class="table table-borderless">
                    <tr>
                        <th class="text-end align-middle w-40">ユーザー名</th>
                        <td class="align-middle w-60">{{ $login_user->last_name }}{{ $login_user->first_name }}</td>
                    </tr>
                    <tr>
                        <th class="text-end align-middle w-40">無給休暇など</th>
                        <td class="align-middle w-60">
                            <input type="checkbox" name="paid_checkbox" id="paid_checkbox" class="form-check-input ms-1" {{ old('paid_checkbox', $old['paid_checkbox'] ?? false) ? 'checked' : '' }}>
                        </td>
                    </tr>
                    <tr>
                        <th class="text-end align-middle w-40">休暇</th>
                        <td class="align-middle w-60">
                            <input type="hidden" name="leave_types" id="leave_types" value="{{ old('leave_types', ($old['leave_types'] ?? 1)) == 1 ? 1 : 0 }}">
                            <button type="button" id="day_request" class="home-leave btn btn-success btn-sm border border-success mx-1 active" onclick="document.getElementById('leave_types').value = 1">一日休暇</button>
                            <button type="button" id="hour_request" class="home-leave btn btn-sm border border-success d-none" onclick="document.getElementById('leave_types').value = 0">時間休暇</button>
                            {{-- 2026/04より時間有給廃止のため,時間休暇（有給のみ）にd-none追加 --}}
                        </td>
                    </tr>

                    <!-- 1日休暇 -->
                    <tbody id="day_off">
                        <tr>
                            <th class="text-end align-middle w-40">休暇タイプ</th>
                            <td class="align-middle w-60">
                                <select name="leave_type_id" id="d_paid1" class="form-select">
                                    <option></option>
                                    @foreach ($leave_types as $val)
                                        @if ($val->is_day == 1 && $val->is_paid == 1)
                                            <option value="{{ $val->id }}" {{ (old('leave_type_id', $old['leave_type_id'] ?? '') == $val->id) ? 'selected' : '' }}>{{ $val->type }}</option>
                                        @endif
                                    @endforeach
                                </select>
                                <select name="leave_type_id" id="d_paid0" class="form-select collapse">
                                    <option></option>
                                    @foreach ($leave_types as $val)
                                        @if ($val->is_day == 1 && $val->is_paid == 0)
                                            <option value="{{ $val->id }}" {{ (old('leave_type_id', $old['leave_type_id'] ?? '') == $val->id) ? 'selected' : '' }}>{{ $val->type }}</option>
                                        @endif
                                    @endforeach
                                </select>
                            </td>
                        </tr>
                        <tr>
                            <th class="text-end align-middle w-40">日付</th>
                            <td class="align-middle w-60">
                                <input type="radio" name="day" value="day" id="day_select" class="mx-1" {{ old('day', $old['day'] ?? 'day') === 'day' ? 'checked' : '' }}>
                                <label for="day_select">日付を選択</label>

                                <input type="radio" name="day" value="range" id="range_select" class="ms-3 mx-1" {{ old('day', $old['day'] ?? '') === 'range' ? 'checked' : '' }}>
                                <label for="range_select">範囲を選択</label>
                            </td>
                        </tr>
                        <tr>
                            <th class="text-end align-middle w-40"></th>
                            <td class="align-middle w-60">
                                <input type="text" name="leave_date_day" value="{{ old('leave_date_day', $old['leave_date_day'] ?? '') }}" id="leave_date_day" class="form-control f-leave-date day_select_input" placeholder="例）2025/01/01">
                                <input type="text" name="leave_range_day" value="{{ old('leave_range_day', $old['leave_range_day'] ?? '') }}" id="leave_range_day" class="form-control f-leave-range range_select_input collapse" placeholder="例）2025/01/01 から 2025/01/02">
                            </td>
                        </tr>

                        <tr>
                            <th class="text-end align-middle w-40">備考</th>
                            <td class="align-middle w-60"><textarea name="day_note" id="day_note" class="form-control">{{ old('day_note', $old['day_note'] ?? '') }}</textarea></td>
                        </tr>
                    </tbody>

                    <!-- 時間休暇 -->
                    <tbody id="time_off" class="collapse">
                        <tr>
                            <th class="text-end align-middle w-40">休暇タイプ</th>
                            <td class="align-middle w-60">
                                <select name="leave_type_id" id="t_paid1" class="form-select">
                                    <option></option>
                                    @foreach ($leave_types as $val)
                                        @if ($val->is_day == 0 && $val->is_paid == 1)
                                            <option value="{{ $val->id }}" {{ (old('leave_type_id', $old['leave_type_id'] ?? '') == $val->id) ? 'selected' : '' }}> {{ $val->type }}</option>
                                        @endif
                                    @endforeach
                                </select>
                                <select name="leave_type_id" id="t_paid0" class="form-select collapse">
                                    <option></option>
                                    @foreach ($leave_types as $val)
                                        @if ($val->is_day == 0 && $val->is_paid == 0)
                                            <option value="{{ $val->id }}" {{ (old('leave_type_id', $old['leave_type_id'] ?? '') == $val->id) ? 'selected' : '' }}> {{ $val->type }}</option>
                                        @endif
                                    @endforeach
                                </select>
                            </td>
                        </tr>
                        <tr>
                            <th class="text-end align-middle w-40">取得日</th>
                            <td class="align-middle w-60">
                                <input type="text" name="leave_date_hour" id="leave_date_hour" value="{{ old('leave_date_hour', $old['leave_date_hour'] ?? '') }}" class="form-control f-leave-date">
                            </td>
                        </tr>
                        <tr>
                            <th class="text-end align-middle w-40">開始時間</th>
                            <td class="align-middle w-60">
                                <input type="text" name="leave_start" id="leave_start" class="form-control f-leave-time" value="{{ old('leave_start', $old['leave_start'] ?? '') }} placeholder="※キーボード入力可能　例)17:00">
                            </td>
                        </tr>
                        <tr>
                            <th class="text-end align-middle w-40">終了時間</th>
                            <td class="align-middle w-60">
                            <input type="text" name="leave_end" id="leave_end" class="form-control f-leave-time" value="{{ old('leave_end', $old['leave_end'] ?? '') }} placeholder="※キーボード入力可能　例)18:15">
                            </td>
                        </tr>

                        <tr>
                            <th class="text-end align-middle w-40">備考</th>
                            <td class="align-middle w-60"><textarea name="time_note" id="time_note" class="form-control">{{ old('time_note', $old['time_note'] ?? '') }}</textarea></td>
                        </tr>
                    </tbody>

                    </table>
                </div>

                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">キャンセル</button>
                    <button type="submit" class="btn btn-primary">申請する</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const day_request = document.getElementById('day_request');　//一日休暇ボタン
    const hour_request = document.getElementById('hour_request');　//時間休暇ボタン
    const paid_checkbox = document.getElementById('paid_checkbox');　//チェックボックス:無給休暇など
    const d_paid1 = document.getElementById('d_paid1');　//セレクト:一日有給休暇
    const d_paid0 = document.getElementById('d_paid0');　//セレクト:一日無給休暇
    const t_paid1 = document.getElementById('t_paid1');　//セレクト:時間有給休暇
    const t_paid0 = document.getElementById('t_paid0');　//セレクト:時間無給休暇
    const day_off = document.getElementById('day_off');　//一日休暇セクション
    const time_off = document.getElementById('time_off');　//時間休暇セクション
    const leaveTypeHidden = document.getElementById('leave_type_hidden');

    const daySelect = document.getElementById('day_select');　//ラジオボタン:日付を選択
    const rangeSelect = document.getElementById('range_select');　//ラジオボタン:範囲を選択
    const daySelectInput = document.querySelector('.day_select_input');　//入力:日付を選択
    const rangeSelectInput = document.querySelector('.range_select_input');　//入力:範囲を選択

    const leave_date_day = document.getElementById('leave_date_day'); //一日休暇セクション：日付を選択
    const leave_range_day = document.getElementById('leave_range_day'); //一日休暇セクション：日付範囲を選択
    const day_note = document.getElementById('day_note'); //一日休暇セクション：備考
    const leave_date_hour = document.getElementById('leave_date_hour'); //時間休暇セクション：日付を選択
    const leave_start = document.getElementById('leave_start'); //時間休暇セクション：開始時間
    const leave_end = document.getElementById('leave_end'); //時間休暇セクション：終了時間
    const time_note = document.getElementById('time_note'); //時間休暇セクション：備考

    const allSelects = [d_paid1, d_paid0, t_paid1, t_paid0];

    function toggleSelect(select, show) {
        select.classList.toggle('collapse', !show);
        select.disabled = !show;
    }

    function getVisibleSelect() {
        const isDay = day_request.classList.contains('active');
        const isPaid = paid_checkbox.checked;

        if (isDay) {
            return isPaid ? d_paid0 : d_paid1;
        } else {
            return isPaid ? t_paid0 : t_paid1;
        }
    }

    function updateLeaveTypeSelect() {
        allSelects.forEach(select => toggleSelect(select, false));
        const visibleSelect = getVisibleSelect();
        toggleSelect(visibleSelect, true);
        leaveTypeHidden.value = visibleSelect.value;

        //ラジオボタン:選択に応じた切替
        if (daySelect.checked) {
            daySelectInput.classList.remove('collapse');
            rangeSelectInput.classList.add('collapse');
        } else if (rangeSelect.checked) {
            daySelectInput.classList.add('collapse');
            rangeSelectInput.classList.remove('collapse');
        }
    }

    allSelects.forEach(select => {
        select.addEventListener('change', () => {
            if (!select.classList.contains('collapse')) {
                leaveTypeHidden.value = select.value;
            }
        });
    });

    //1日休暇と時間休暇の切替
    document.querySelectorAll('.home-leave').forEach(button => {
        button.addEventListener('click', function() {
            if(button === day_request) {
                day_request.classList.add('active', 'btn-success');
                hour_request.classList.remove('active', 'btn-success');
                day_off.classList.remove('collapse');
                time_off.classList.add('collapse');

                //切り替え時にデータをクリア
                t_paid1.value ="";
                t_paid0.value ="";
                leave_date_hour.value = "";
                leave_start.value = "";
                leave_end.value = "";
                time_note.value = "";

            } else {
                hour_request.classList.add('active', 'btn-success');
                day_request.classList.remove('active', 'btn-success');
                time_off.classList.remove('collapse');
                day_off.classList.add('collapse');

                //切り替え時にデータをクリア
                d_paid1.value ="";
                d_paid0.value ="";
                leave_date_day.value = "";
                leave_range_day.value = "";
                day_note.value = "";

            }
            updateLeaveTypeSelect();
        });
    });

    //チェックボックス切替//無給休暇の時のみ時間休暇が選択可能になるようにする。2026/04より時間有給廃止のため
    paid_checkbox.addEventListener('change', function () {

        const isPaid = this.checked;

        // ===== ここ追加 =====
        if (isPaid) {
            // 無給 → 時間休暇OK
            hour_request.classList.remove('d-none');
        } else {
            // 有給 → 時間休暇NG
            hour_request.classList.add('d-none');

            // 強制的に一日休暇へ戻す
            day_request.classList.add('active', 'btn-success');
            hour_request.classList.remove('active', 'btn-success');

            day_off.classList.remove('collapse');
            time_off.classList.add('collapse');
        }
        // ===== ここまで =====

        updateLeaveTypeSelect();
    });

    //ラジオボタン
    daySelect.addEventListener('change', updateLeaveTypeSelect);
    rangeSelect.addEventListener('change', updateLeaveTypeSelect);

    updateLeaveTypeSelect();
});

</script>


<div class="modal fade" id="leaveModalLabor">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title fw-bold" id="leaveModalLaborTitle">労務休暇申請</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>

            <form method="post" action="{{ route('labor.leave.registration') }}">
                @csrf
                <div class="modal-body">
                    <table class="table table-borderless">
                        <!-- ユーザー選択 -->
                        <tr>
                            <th class="text-end align-middle w-40">ユーザー名</th>
                            <td class="align-middle w-60">
                                <select name="user_id" class="form-control">
                                    @php
                                        $users = App\Models\User::all();
                                    @endphp
                                    @foreach ($users as $user)
                                        <option value="{{ $user->id }}" {{ $user->id == old('user_id', $login_user->id) ? 'selected' : '' }}>
                                            {{ $user->full_name }}
                                        </option>
                                    @endforeach
                                </select>
                            </td>
                        </tr>
                        <!-- 無給休暇 -->
                        <tr>
                            <th class="text-end align-middle w-40">無給休暇など</th>
                            <td class="align-middle w-60">
                                <input type="checkbox" id="paid_checkbox_tab2" class="form-check-input ms-1">
                            </td>
                        </tr>
                        <!-- 他のフィールドも元のモーダルに準じて記述 -->
                        <tr>
                            <th class="text-end align-middle w-40">休暇</th>
                            <td class="align-middle w-60">
                                <button type="button" id="day_request_tab2" class="btn btn-success btn-sm border border-success mx-1 active">一日休暇</button>
                                <button type="button" id="hour_request_tab2" class="btn btn-sm border border-success d-none">時間休暇</button>
                                {{-- 2026/04より時間有給廃止のため,時間休暇（有給のみ）にd-none追加 --}}
                            </td>
                        </tr>

                        <!-- 1日休暇 -->
                        <tbody id="day_off_tab2">
                            <tr>
                                <th class="text-end align-middle w-40">休暇タイプ</th>
                                <td class="align-middle w-60">
                                    <select name="leave_type_id" id="paid1_tab2" class="form-select">
                                        <option></option>
                                        @foreach ($leave_types as $val)
                                            @if ($val->is_day == 1 && $val->is_paid == 1)
                                                <option value="{{ $val->id }}">{{ $val->type }}</option>
                                            @endif
                                        @endforeach
                                    </select>
                                    <select name="leave_type_id" id="paid0_tab2" class="form-select collapse">
                                        <option value="" disabled selected></option>
                                        @foreach ($leave_types as $val)
                                            @if ($val->is_day == 1 && $val->is_paid == 0)
                                                <option value="{{ $val->id }}">{{ $val->type }}</option>
                                            @endif
                                        @endforeach
                                    </select>
                                </td>
                            </tr>
                            <tr>
                                <th class="text-end align-middle w-40">日付</th>
                                <td class="align-middle w-60">
                                    <input type="radio" name="day" value="day" id="day_select_tab2" class="mx-1" checked><label for="day_select_tab2">日付を選択</label>
                                    <input type="radio" name="day" value="range" id="range_select_tab2" class="ms-3 mx-1"><label for="range_select_tab2">範囲を選択</label>
                                </td>
                            </tr>
                            <tr>
                                <th class="text-end align-middle w-40"></th>
                                <td class="align-middle w-60">
                                    <input type="text" name="leave_date_day" class="form-control f-leave-date day_select_input_tab2" placeholder="例）2025/01/01" required>
                                    <input type="text" name="leave_range_day" class="form-control f-leave-range range_select_input_tab2 collapse" placeholder="例）2025/01/01 から 2025/01/02" required>
                                </td>
                            </tr>
                        </tbody>

                        <!-- 時間休暇 -->
                        <tbody id="time_off_tab2" class="collapse">
                            <tr>
                                <th class="text-end align-middle w-40">休暇タイプ</th>
                                <td class="align-middle w-60">
                                    <select id="time_paid1_tab2" class="form-select">
                                        <option value="" disabled selected></option>
                                        @foreach ($leave_types as $val)
                                            @if ($val->is_day == 0 && $val->is_paid == 1)
                                                <option value="{{ $val->id }}">{{ $val->type }}</option>
                                            @endif
                                        @endforeach
                                    </select>
                                    <select id="time_paid0_tab2" class="form-select collapse">
                                        <option value="" disabled selected></option>
                                        @foreach ($leave_types as $val)
                                            @if ($val->is_day == 0 && $val->is_paid == 0)
                                                <option value="{{ $val->id }}">{{ $val->type }}</option>
                                            @endif
                                        @endforeach
                                    </select>
                                </td>
                            </tr>
                            <tr>
                                <th class="text-end align-middle w-40">取得日</th>
                                <td class="align-middle w-60">
                                    <input type="text" name="leave_date_hour" class="form-control f-leave-date" >
                                </td>
                            </tr>
                            <tr>
                                <th class="text-end align-middle w-40">開始時間</th>
                                <td class="align-middle w-60">
                                    <input type="text" name="leave_start" class="form-control f-customTime_2" placeholder="※キーボード入力可能　例)17:00">
                                </td>
                            </tr>
                            <tr>
                                <th class="text-end align-middle w-40">終了時間</th>
                                <td class="align-middle w-60">
                                    <input type="text" name="leave_end" class="form-control f-customTime_2" placeholder="※キーボード入力可能　例)18:15">
                                </td>
                            </tr>
                        </tbody>

                        <tr>
                            <th class="text-end align-middle w-40">備考</th>
                            <td class="align-middle w-60"><textarea name="note" class="form-control"></textarea></td>
                        </tr>
                    </table>
                </div>

                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">キャンセル</button>
                    <button type="submit" class="btn btn-primary">登録する</button>
                </div>
            </form>
        </div>
    </div>
</div>
<script>
////////////////////////////////////////////////////////////

document.addEventListener('DOMContentLoaded', function () {
    const dayRequestBtnTab2 = document.getElementById('day_request_tab2');
    const hourRequestBtnTab2 = document.getElementById('hour_request_tab2');
    const dayOffSectionTab2 = document.getElementById('day_off_tab2');
    const timeOffSectionTab2 = document.getElementById('time_off_tab2');

    dayRequestBtnTab2.addEventListener('click', function () {
        dayRequestBtnTab2.classList.add('active', 'btn-success');
        hourRequestBtnTab2.classList.remove('active', 'btn-success');
        dayOffSectionTab2.classList.remove('collapse');
        timeOffSectionTab2.classList.add('collapse');
        toggleDisabled(dayOffSectionTab2, false);
        toggleDisabled(timeOffSectionTab2, true);
    });

    hourRequestBtnTab2.addEventListener('click', function () {
        hourRequestBtnTab2.classList.add('active', 'btn-success');
        dayRequestBtnTab2.classList.remove('active', 'btn-success');
        dayOffSectionTab2.classList.add('collapse');
        timeOffSectionTab2.classList.remove('collapse');
        toggleDisabled(dayOffSectionTab2,true );
        toggleDisabled(timeOffSectionTab2,false );
    });
    dayRequestBtnTab2.classList.add('active', 'btn-success');
    toggleDisabled(dayOffSectionTab2, false);
    toggleDisabled(timeOffSectionTab2, true);
});

///////////////////////////////////////////////////////////////--

document.addEventListener("DOMContentLoaded", function () {
    const paidCheckboxTab2 = document.getElementById("paid_checkbox_tab2");
    const paid0Select = document.getElementById("paid0_tab2");
    const paid1Select = document.getElementById("paid1_tab2");

    function toggleSelectBoxes() {
        if (paidCheckboxTab2.checked) {
            paid0Select.classList.remove("collapse");
            paid0Select.name = "leave_type_id"; // 有効にする
            paid1Select.classList.add("collapse");
            paid1Select.name = ""; // 無効化
        } else {
            paid1Select.classList.remove("collapse");
            paid1Select.name = "leave_type_id"; // 有効にする
            paid0Select.classList.add("collapse");
            paid0Select.name = ""; // 無効化
        }
    }

    // 初期状態
    toggleSelectBoxes();

    // チェックボックスが変わったときの処理
    paidCheckboxTab2.addEventListener("change", toggleSelectBoxes);
});

document.addEventListener("DOMContentLoaded", function () {
    const paidCheckboxTab2 = document.getElementById("paid_checkbox_tab2");
    const paid0Tab2 = document.getElementById("time_paid0_tab2");
    const paid1Tab2 = document.getElementById("time_paid1_tab2");

    function toggleSelectBoxes() {
        if (paidCheckboxTab2.checked) {
            paid0Tab2.classList.remove("collapse");
            paid0Tab2.name = "leave_type_id"; // 有効化
            paid1Tab2.classList.add("collapse");
            paid1Tab2.name = ""; // 無効化
        } else {
            paid1Tab2.classList.remove("collapse");
            paid1Tab2.name = "leave_type_id"; // 有効化
            paid0Tab2.classList.add("collapse");
            paid0Tab2.name = ""; // 無効化
        }
    }

    // 初期状態設定
    toggleSelectBoxes();

    // チェックボックス変更時の処理

    paidCheckboxTab2.addEventListener('change', function () {

        const isPaid = this.checked;

        // ★ ID修正
        const hourBtn = document.getElementById('hour_request_tab2');
        const dayBtn = document.getElementById('day_request_tab2');
        const dayOff = document.getElementById('day_off_tab2');
        const timeOff = document.getElementById('time_off_tab2');

        if (isPaid) {
            // 無給 → 時間休暇OK
            hourBtn.classList.remove('d-none');
        } else {
            // 有給 → 時間休暇NG
            hourBtn.classList.add('d-none');

            // 強制的に一日休暇へ戻す
            dayBtn.classList.add('active', 'btn-success');
            hourBtn.classList.remove('active', 'btn-success');

            dayOff.classList.remove('collapse');
            timeOff.classList.add('collapse');

            // 念のため無効化
            toggleDisabled(dayOff, false);
            toggleDisabled(timeOff, true);
        }

        toggleSelectBoxes();
    });
});


    // 関数: 要素全体のdisabled属性を切り替える
    function toggleDisabled(section, isDisabled) {
        section.querySelectorAll('input, select, textarea, button').forEach(el => {
            el.disabled = isDisabled;
        });
    }

    // 関数: 複数要素の表示・非表示を切り替える
    function toggleVisibility(elements, isHidden) {
        Array.from(elements).forEach(element => {
            if (isHidden) {
                element.classList.add('collapse');
            } else {
                element.classList.remove('collapse');
            }
        });
    }

    // 関数: 複数要素のdisabled属性を切り替える
    function toggleDisabledForElements(elements, isDisabled) {
        Array.from(elements).forEach(element => {
            element.disabled = isDisabled;
        });
    }
/////////////////////////////////////////////////////////////

document.addEventListener("DOMContentLoaded", function () {
    const dayRadio = document.getElementById("day_select_tab2");
    const rangeRadio = document.getElementById("range_select_tab2");
    const dayInput = document.querySelector(".day_select_input_tab2");
    const rangeInput = document.querySelector(".range_select_input_tab2");

    // 初期表示設定
    toggleInputs();

    // ラジオボタンの切り替えイベント
    dayRadio.addEventListener("change", toggleInputs);
    rangeRadio.addEventListener("change", toggleInputs);

    function toggleInputs() {
        if (dayRadio.checked) {
            dayInput.classList.remove("collapse");
            dayInput.required = true;
            rangeInput.classList.add("collapse");
            rangeInput.required = false;
            rangeInput.value = ""; // 選択解除時のリセット
        } else if (rangeRadio.checked) {
            rangeInput.classList.remove("collapse");
            rangeInput.required = true;
            dayInput.classList.add("collapse");
            dayInput.required = false;
            dayInput.value = ""; // 選択解除時のリセット
        }
    }
});


</script>

<!-- 承認待ち編集 -->
<!-- モーダル部分 -->
<div class="modal fade" id="editModal" tabindex="-1" aria-labelledby="editModalLabel" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
        <div class="modal-header">
            <h5 class="modal-title" id="editModalLabel">休暇申請編集</h5>
            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
        </div>
        <div class="modal-body">
            <form id="editForm">
            <!-- 時間有給用：日時 -->
            <div class="mb-3 temporary_time">
                <label for="editDate" class="form-label">日時</label>
                <input type="text" class="form-control f-date" id="editDate" name="leave_date" value="<?= date('Y-m-d') ?>">
            </div>
            <!-- 一日休暇用：開始日 -->
            <div class="mb-3 temporary_date">
                <label for="editStartDate" class="form-label">開始日時</label>
                <input type="text" class="form-control f-date" id="editStartDate" name="leave_start_date" value="<?= date('Y-m-d') ?>">
            </div>
            <!-- 時間有給用：開始時間 -->
            <div class="mb-3 temporary_time">
                <label for="editStartTime" class="form-label">開始日時</label>
                <input type="text" class="form-control f-time" id="editStartTime" name="leave_start_time">
            </div>
            <!-- 一日休暇用：終了日 -->
            <div class="mb-3 temporary_date">
                <label for="editEndDate" class="form-label">終了日時</label>
                <input type="text" class="form-control f-date" id="editEndDate" name="leave_end_date" value="<?= date('Y-m-d') ?>">
            </div>
            <!-- 時間有給用：終了時間 -->
            <div class="mb-3 temporary_time">
                <label for="editEndTime" class="form-label">終了日時</label>
                <input type="text" class="form-control f-time" id="editEndTime" name="leave_end_time">
            </div>
            <div class="mb-3">
                <label for="editNote" class="form-label">備考</label>
                <textarea class="form-control" id="editNote" name="note"></textarea>
            </div>
            <input type="hidden" id="editRequestId" name="id">
            </form>
        </div>
        <div class="modal-footer">
            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">閉じる</button>
            <button type="button" class="btn btn-primary saveChanges" data-action="leave">修正する</button>
        </div>
        </div>
    </div>
    </div>