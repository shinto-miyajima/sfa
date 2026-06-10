{{-- CSS読み込み前でもモーダル本文が一瞬見えないよう、初期状態はインラインで非表示にする --}}
<div class="modal fade schedule_scroll" id="scheduleEditModal" style="display: none;">
    <div class="modal-dialog schedule_table_scroll" style="max-width: 1300px;">
        <div class="modal-content">
            <div class="modal-header d-flex justify-content-between align-items-center">
                <h5 class="modal-title fw-bold">スケジュールを編集</h5>
                <div>
                    <button type="button" class="btn btn-success mx-4" id="duplicateBtn">複製して新規登録</button>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
            </div>
            <div class="modal-body bg-white rounded-bottom py-4 fw-bold">
                <form method="post" action="{{ route('schedule_registration.store') }}" id="schedule_form">
                    @csrf
                    <input type="hidden" name="id" id="edit_id">
                    <input type="hidden" name="schedule_id" id="edit_schedule_id">
                    <div class="d-flex">
                        <!-- 左ブロック -->
                        <div class="flex-fill w-100">
                            <div class="d-flex align-items-center mb-3">
                                <label for="edit_schedule_title" class="ms-4" style="min-width: 80px;">タイトル<span style="color:red;">*</span></label>
                                <input type="text" name="schedule_title" value="{{ old('schedule_title', '') }}" id="edit_schedule_title" class="form-control w-75">
                            </div>
                            <hr class="schedule_hr mx-auto my-4">

                            <div class="d-flex align-items-center mb-3">
                                <label for="edit_schedule_content" class="ms-4" style="min-width: 80px;">内容</label>
                                <textarea name="schedule_content" id="edit_schedule_content" class="form-control w-75" rows="5">{{ old('schedule_content', '') }}</textarea>
                            </div>
                            <hr class="schedule_hr mx-auto my-4">

                            <!-- 繰り返し切替え -->
                            <div class="d-flex align-items-center mb-3">
                                <label for="edit_repeat_switch" class="ms-4" style="min-width: 80px;">繰り返し</label>
                                <input type="checkbox" name="repeat_switch" id="edit_repeat_switch" class="form-check-input" {{ old('repeat_switch') ? 'checked' : '' }}>
                            </div>

                            <!-- 繰り返しオフ -->
                            <div id="edit_schedule_collapse">
                                <div class="d-flex align-items-center mb-3">
                                    <label class="ms-4" style="min-width: 80px;">開始日<span style="color:red;">*</span></label>
                                    <input type="text" name="schedule_start_date" value="{{ old('schedule_start_date', '') }}" id="edit_schedule_start_date" class="form-control me-3 f-date" placeholder="開始日" style="width: 30%;"  autocomplete="off">
                                    <input type="text" name="schedule_start_time" value="{{ old('schedule_start_time', '') }}" id="edit_schedule_start_time" class="form-control me-3 f-time-schedule" placeholder="開始時間" style="width: 30%;"  autocomplete="off">
                                </div>

                                <div class="d-flex align-items-center mb-3">
                                    <label class="ms-4" style="min-width: 80px;">終了日<span style="color:red;">*</span></label>
                                    <input type="text" name="schedule_end_date" value="{{ old('schedule_end_date', '') }}" id="edit_schedule_end_date" class="form-control me-3 f-date" placeholder="終了日" style="width: 30%;"  autocomplete="off">
                                    <input type="text" name="schedule_end_time" value="{{ old('schedule_end_time', '') }}" id="edit_schedule_end_time" class="form-control me-3 f-time-schedule" placeholder="終了時間" style="width: 30%;"  autocomplete="off">
                                </div>
                            </div>

                            <!-- 繰り返しオン -->
                            <div id="edit_repeat_collapse" class="collapse">
                                <div class="d-flex align-items-center mb-3">
                                    <span class="ms-4" style="min-width: 80px;"></span>
                                    <label for="edit_repeat_type" style="min-width: 80px;">実行間隔</label>
                                    <select name="repeat_type" id="edit_repeat_type" class="form-select w-50">
                                        <option value="1" {{ old('repeat_type') == '1' ? 'selected' : '' }}>毎日</option>
                                        <option value="2" {{ old('repeat_type') == '2' ? 'selected' : '' }}>毎週</option>
                                        <option value="3" {{ old('repeat_type') == '3' ? 'selected' : '' }}>毎月</option>
                                        <option value="4" {{ old('repeat_type') == '4' ? 'selected' : '' }}>毎年</option>
                                    </select>
                                </div>

                                <div id="edit_week_collapse" class="collapse">
                                    <div class="d-flex align-items-center mb-3">
                                        <span class="ms-4" style="min-width: 80px;"></span>
                                        <span style="min-width: 80px;">曜日</span>
                                        <div class="d-flex flex-wrap gap-2">
                                            @php
                                                $week_check = old('week_check', $week_check ?? []);
                                            @endphp
                                            <label class="weekday_btn"><input type="checkbox" name="week_check[]" value="Mon" {{ in_array('Mon', $week_check) ? 'checked' : '' }}> <span>月</span></label>
                                            <label class="weekday_btn"><input type="checkbox" name="week_check[]" value="Tue" {{ in_array('Tue', $week_check) ? 'checked' : '' }}> <span>火</span></label>
                                            <label class="weekday_btn"><input type="checkbox" name="week_check[]" value="Wed" {{ in_array('Wed', $week_check) ? 'checked' : '' }}> <span>水</span></label>
                                            <label class="weekday_btn"><input type="checkbox" name="week_check[]" value="Thu" {{ in_array('Thu', $week_check) ? 'checked' : '' }}> <span>木</span></label>
                                            <label class="weekday_btn"><input type="checkbox" name="week_check[]" value="Fri" {{ in_array('Fri', $week_check) ? 'checked' : '' }}> <span>金</span></label>
                                            <label class="weekday_btn"><input type="checkbox" name="week_check[]" value="Sat" {{ in_array('Sat', $week_check) ? 'checked' : '' }}> <span>土</span></label>
                                            <label class="weekday_btn"><input type="checkbox" name="week_check[]" value="Sun" {{ in_array('Sun', $week_check) ? 'checked' : '' }}> <span>日</span></label>
                                        </div>
                                    </div>
                                </div>

                                <div class="d-flex align-items-center mb-3">
                                    <span class="ms-4" style="min-width: 80px;"></span>
                                    <label for="edit_repeat_start_date" style="min-width: 80px;">開始日<span style="color:red;">*</span></label>
                                    <input type="text" name="repeat_start_date" value="{{ old('repeat_start_date', '') }}" id="edit_repeat_start_date" class="form-control w-50 f-date" autocomplete="off">
                                </div>

                                <div class="d-flex align-items-center mb-3">
                                    <span class="ms-4" style="min-width: 80px;"></span>
                                    <label style="min-width: 80px;">時間</label>
                                    <label for="edit_repeat_start_time">開始：</label>
                                    <input type="text" name="repeat_start_time" value="{{ old('repeat_start_time', '') }}" id="edit_repeat_start_time" class="form-control w-15 f-time-schedule"  autocomplete="off">
                                    <label for="repeat_end_time" class="ms-4">終了：</label>
                                    <input type="text" name="repeat_end_time" value="{{ old('repeat_end_time', '') }}" id="edit_repeat_end_time" class="form-control w-15 f-time-schedule"  autocomplete="off">
                                </div>

                                <div class="d-flex align-items-center mb-3">
                                    <span class="ms-4" style="min-width: 80px;"></span>
                                    <label style="min-width: 80px;">終了日<span style="color:red;">*</span></label>
                                    <input type="radio" name="repeat_radio" value="0" id="edit_repeat_radio_1" class="form-check-input" {{ old('repeat_radio', '0') == '0' ? 'checked' : '' }}  autocomplete="off">
                                    <label for="edit_repeat_radio_1" class="ms-3">ない</label>
                                </div>
                                <div class="d-flex align-items-center mb-3">
                                    <span class="ms-4" style="min-width: 80px;"></span>
                                    <label style="min-width: 80px;"></label>
                                    <input type="radio" name="repeat_radio" value="1" id="edit_repeat_radio_2" class="form-check-input" {{ old('repeat_radio', '0') == '1' ? 'checked' : '' }}  autocomplete="off">
                                    <label for="edit_repeat_radio_2" class="ms-3">終了日</label>
                                    <input type="text" name="repeat_end_date" value="{{ old('repeat_end_date', '') }}" id="edit_repeat_end_date" class="form-control w-25 ms-4 f-date"  autocomplete="off">
                                </div>
                            </div>
                            <hr class="schedule_hr mx-auto my-4">

                            <div class="d-flex align-items-center mb-3">
                                <label class="ms-4" style="min-width: 80px;">色</label>
                                <label class="color_option me-2" style="background-color: #3f936aff;">
                                    <input type="radio" name="color_type" value="#3f936aff;" {{ old('color_type', '#3f936aff;') == '#3f936aff;' ? 'checked' : '' }} ><span class="color_check">✓</span>
                                </label>

                                <label class="color_option me-2" style="background-color: #ba3017;">
                                    <input type="radio" name="color_type" value="#ba3017;" {{ old('color_type', '#3f936aff;') == '#ba3017;' ? 'checked' : '' }} ><span class="color_check">✓</span>
                                </label>

                                <label class="color_option me-2" style="background-color: #314c9a;">
                                    <input type="radio" name="color_type" value="#314c9a;" {{ old('color_type', '#3f936aff;') == '#314c9a;' ? 'checked' : '' }} ><span class="color_check">✓</span>
                                </label>

                                <label class="color_option me-2" style="background-color: #e73fb3;">
                                    <input type="radio" name="color_type" value="#e73fb3;" {{ old('color_type', '#3f936aff;') == '#e73fb3;' ? 'checked' : '' }} ><span class="color_check">✓</span>
                                </label>

                                <label class="color_option me-2" style="background-color: #865234;">
                                    <input type="radio" name="color_type" value="#865234;" {{ old('color_type', '#3f936aff;') == '#865234;' ? 'checked' : '' }} ><span class="color_check">✓</span>
                                </label>
                            </div>
                            <hr class="schedule_hr mx-auto my-4">
                        </div>

                        <!-- 右ブロック -->
                        <div class="flex-fill w-100">
                            <div class="d-flex align-items-center mb-3">
                                <label class="ms-4" style="min-width: 80px;">ユーザー</label>
                                <input type="text" name="user_search" id="edit_user_search" class="form-control w-25 me-3 rounded-pill" placeholder="ユーザーを検索">
                                <select name="edit_user_department" class="form-select w-25 rounded-pill">
                                    <option value="">すべてのユーザー</option>
                                    <option value="1">BS営業部</option>
                                    <option value="2">SS技術部</option>
                                    <option value="3">その他</option>
                                </select>
                            </div>
                            <div class="d-flex align-items-start mb-3">
                                <span class="ms-4" style="min-width: 80px;"></span>
                                <div class="d-flex flex-column" style="width: 31%;">
                                    <input type="hidden" name="selected_user_ids" id="selected_user_ids" value="">
                                    <label for="edit_select_user" class="form-label small" style="margin-bottom: 2px;">選択されたユーザー:<span style="color:red;">*</span></label>
                                    <select name="select_user[]" id="edit_select_user" class="form-select" size="5" multiple>
                                        @php
                                            $selected_ids = old('select_user', $selected_user_ids ?? []);
                                        @endphp
                                        @foreach($users as $user)
                                            @if(in_array($user->id, old('select_user', $selected_user_ids ?? [])))
                                                <option value="{{ $user->id }}" selected>
                                                    {{ $user->last_name }} {{ $user->first_name }}
                                                </option>
                                            @endif
                                        @endforeach
                                    </select>
                                </div>
                                <div class="d-flex flex-column gap-2 ms-4 align-self-center">
                                    <button type="button" id="edit_all_right" class="btn btn-sm btn-outline-secondary fw-bold">>></button>
                                    <button type="button" id="edit_right" class="btn btn-sm btn-outline-secondary fw-bold">></button>
                                    <button type="button" id="edit_left" class="btn btn-sm btn-outline-secondary fw-bold"><</button>
                                    <button type="button" id="edit_all_left" class="btn btn-sm btn-outline-secondary fw-bold"><<</button>
                                </div>

                                <div class="d-flex flex-column ms-4" style="width: 31%;">
                                    <label for="edit_unselect_user" class="form-label small" style="margin-bottom: 2px;">選択されていないユーザー:</label>
                                    @if(!session('modal_reopen'))
                                        <select name="unselect_user[]" id="edit_unselect_user" class="form-select" size="5" multiple>
                                            @foreach($users as $user)
                                                <option value="{{ $user->id }}" data-department="{{ $user->department_id }}">
                                                    {{ $user->last_name }} {{ $user->first_name }}
                                                </option>
                                            @endforeach
                                        </select>
                                    @else
                                        <select name="unselect_user[]" id="edit_unselect_user" class="form-select" size="5" multiple>
                                            @php
                                                $selected_ids = old('select_user', $selected_user_ids ?? []);
                                                $unselected_ids = old('unselect_user');
                                            @endphp

                                            @foreach($users as $user)

                                                {{-- 送信後の戻りの場合 old() に従う --}}
                                                @if(session('modal_reopen') && is_array($unselected_ids))
                                                    @if(in_array($user->id, $unselected_ids))
                                                        <option value="{{ $user->id }}" data-department="{{ $user->department_id }}">
                                                            {{ $user->last_name }} {{ $user->first_name }}
                                                        </option>
                                                    @endif

                                                {{-- 通常は「選択済以外」を未選択に入れる --}}
                                                @else
                                                    @if(!in_array($user->id, $selected_ids))
                                                        <option value="{{ $user->id }}" data-department="{{ $user->department_id }}">
                                                            {{ $user->last_name }} {{ $user->first_name }}
                                                        </option>
                                                    @endif
                                                @endif
                                            @endforeach
                                        </select>
                                    @endif
                                </div>
                            </div>
                            <hr class="schedule_hr mx-auto my-4">

                            <div class="d-flex align-items-center mb-3">
                                <label for="place" class="ms-4" style="min-width: 80px;">場所</label>
                                <select name="place" id="edit_place" class="form-select w-75">
                                    <option value="0" {{ old('place') == '0' ? 'selected' : '' }}>指定なし</option>
                                    <option value="1" {{ old('place') == '1' ? 'selected' : '' }}>本社2F</option>
                                    <option value="2" {{ old('place') == '2' ? 'selected' : '' }}>本社会議室</option>
                                    <option value="3" {{ old('place') == '3' ? 'selected' : '' }}>Rickshaw Inn</option>
                                </select>
                            </div>
                            <hr class="schedule_hr mx-auto my-4">

                            <div class="d-flex align-items-center mb-3">
                                <label for="view_restriction" class="ms-4" style="min-width: 80px;">閲覧権限</label>
                                <select name="view_restriction" id="edit_view_restriction" class="form-select w-75">
                                    <option value="0" {{ old('view_restriction') == '0' ? 'selected' : '' }}>全て</option>
                                    <option value="{{ $login_userId }}" data-type="self" >選択されたユーザーのみ</option> {{-- 選択されたユーザーのみには設定した人のユーザーIDが入る。これを選択しているとき選択しているユーザーしか表示されない --}}
                                </select>
                            </div>
                            <hr class="schedule_hr mx-auto my-4">
                            <div>
                                <table class="w-100 bg-white">
                                    <tbody>
                                        <tr>
                                            <th class="text-center w-15">登録者</th>
                                            <td>：</td>
                                            <td class="py-2 w-80">
                                                <span id="modal-registrant"></span><br>
                                                <span class="" id="modal-created-at"></span>
                                            </td>
                                        </tr>
                                        <tr>
                                            <th class="text-center">更新者</th>
                                            <td>：</td>
                                            <td class="py-2">
                                                <span id="modal-updater"></span><br>
                                                <span class="" id="modal-updated-at"></span>
                                            </td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>
                            <hr class="schedule_hr mx-auto my-4">
                        </div>
                    </div>
                    <div class="schedule_btn_group">
                        <input type="hidden" name="submit" value="">
                        <button type="button" name="delete" class="schedule_delete btn btn-warning submit_btn">削除</button>
                        <button type="submit" name="edit" class="btn btn-primary submit_btn">更新</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
<!-- ↓↓ blade構文ありのスクリプト ↓↓ -->
<script src="https://code.jquery.com/jquery-3.7.1.min.js" ></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11" ></script>
<script>
    $(document).on('click', '.schedule-edit', function () {


        const registrant = $(this).data('registrant');
        const updater    = $(this).data('updater');
        const createdAt  = $(this).data('created-at');
        const updatedAt  = $(this).data('updated-at');
        console.log('registrant:', registrant);
        console.log('updater:', updater);
        console.log('createdAt:', createdAt);
        console.log('updatedAt:', updatedAt);

        $('#modal-registrant').text(registrant);
        $('#modal-created-at').text(createdAt);

        // 更新者も入れたい場合
        $('#modal-updater').text(updater);
        $('#modal-updated-at').text(updatedAt);
    });
</script>
<script>
    window.allUsers = @json($users->map(function($user) {
        return [
            'id' => $user->id,
            'name' => $user->last_name . ' ' . $user->first_name,
        ];
    }));
</script>
<script>
    const modal = document.getElementById('scheduleEditModal');

    modal.addEventListener('show.bs.modal', function (event) {
        if ({{ session('modal_reopen') ? 'true' : 'false' }}) return;

        const button = event.relatedTarget;
        const userIdsRaw = button.getAttribute('data-user-id') || '';
        const userNamesRaw = button.getAttribute('data-user-name') || '';

        const userIds = userIdsRaw.split(',').map(id => id.trim()).filter(id => id !== '');
        const userNames = userNamesRaw.split(',').map(name => name.trim());

        const selectUser = modal.querySelector('#edit_select_user');
        const unselectUser = modal.querySelector('#edit_unselect_user');

            // console.log('🟦 Debug: モーダル起動');
            // console.log('userIdsRaw =>', userIdsRaw);
            // console.log('userNamesRaw =>', userNamesRaw);
            // console.log('userIds =>', userIds);
            // console.log('userNames =>', userNames);

        selectUser.innerHTML = '';

        const hiddenInput = modal.querySelector('#selected_user_ids');

        userIds.forEach((id, index) => {
            const name = userNames[index] || '';

            // 選択ユーザーを select に追加
            const alreadyExists = Array.from(selectUser.options).some(opt => opt.value === id);
            if (!alreadyExists) {
                const option = document.createElement('option');
                option.value = id;
                option.textContent = name;
                option.selected = true;
                selectUser.appendChild(option);
            }

            // unselect から除外
            Array.from(unselectUser.options).forEach(opt => {
                if (opt.value === id) opt.remove();
            });
        });

        // hidden input に選択ユーザーIDを保存
        hiddenInput.value = userIds.join(',');

    });
</script>

<script>

    document.getElementById('duplicateBtn').addEventListener('click', function () {

        isDuplicateAction = true;

        let form = document.getElementById('schedule_form');
        let formData = new FormData(form);

        // 追加で選択ユーザーを含める
        const selectedUsers = document.getElementById('selected_user_ids').value
            .split(',')
            .filter(x => x !== '');


        console.log("【選択されているユーザーID】", selectedUsers);

        // 新規登録モーダル側フォーム
        let regForm = document.getElementById('edit_schedule_form');

        // --- 入力値コピー ---
        for (let [key, value] of formData.entries()) {

            if (key === "id" || key === "schedule_id" || key === "repeat_switch" || key === "week_check[]") continue;

            if (regForm.elements[key]) {
                regForm.elements[key].value = value;
            }
        }

        // 複製時は checkbox の value 代入だけではチェック状態が引き継がれないため、繰り返しON/OFFを明示的に同期
        const editRepeatSwitch = form.querySelector('#edit_repeat_switch');
        const regRepeatSwitch = regForm.querySelector('#repeat_switch');
        if (editRepeatSwitch && regRepeatSwitch) {
            regRepeatSwitch.checked = editRepeatSwitch.checked;
            regRepeatSwitch.dispatchEvent(new Event('change'));
        }

        // 複製元で選択中の曜日チェックを、新規登録モーダル側へ同じ状態で反映
        const selectedWeekValues = new Set(
            Array.from(form.querySelectorAll('input[name="week_check[]"]:checked')).map(el => el.value)
        );
        regForm.querySelectorAll('input[name="week_check[]"]').forEach(checkbox => {
            checkbox.checked = selectedWeekValues.has(checkbox.value);
        });

        // 実行間隔の表示状態（毎週の曜日欄）を同期
        const regRepeatType = regForm.querySelector('#repeat_type');
        if (regRepeatType) {
            regRepeatType.dispatchEvent(new Event('change'));
        }

        // --- select_user[] をセット ---
       const regSelect = document.getElementById('select_user');  // 新規モーダルのIDに合わせる
    const regUnselect = document.getElementById('unselect_user');


        // 初期化
        regSelect.innerHTML = "";
        regUnselect.innerHTML = "";

        console.log("【 users 配列 】", users);

        // 全ユーザーを元に再構築
        users.forEach(u => {
            let option = new Option(u.full_name, u.id);
            if (selectedUsers.includes(String(u.id))) {
                regSelect.append(option);
            } else {
                regUnselect.append(option);
            }
        });

        // 新規登録モーダルへ移動する直前にログ
        // console.log("【新規側 select_user 内】", [...regSelect.options].map(o => o.value));
        // console.log("【新規側 unselect_user 内】", [...regUnselect.options].map(o => o.value));

        $('#scheduleEditModal').modal('hide');

        // 編集モーダル閉じる → 完了後に登録モーダルを開く
        $('#scheduleEditModal').one('hidden.bs.modal', function () {
            $('#scheduleRegModal').modal('show');
        });
        

        
        });
</script>

<script>
    const users = @json($users->map(fn($u) => [
        'id' => $u->id,
        'full_name' => $u->last_name . ' ' . $u->first_name
    ]));
    // console.log("【Blade から渡された users】", users);
</script>
