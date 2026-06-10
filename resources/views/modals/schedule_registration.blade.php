{{-- CSS読み込み前でもモーダル本文が一瞬見えないよう、初期状態はインラインで非表示にする --}}
<div class="modal fade schedule_scroll" id="scheduleRegModal" style="display: none;">
    <div class="modal-dialog schedule_table_scroll" style="max-width: 1300px;">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title fw-bold">スケジュールを追加</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body bg-white rounded-bottom py-4 fw-bold">
                <form method="post" action="{{ route('schedule_registration.store') }}" id="edit_schedule_form">
                    @csrf
                    <div class="d-flex">
                        <!-- 左ブロック -->
                        <div class="flex-fill w-100">

                            <div class="d-flex align-items-center mb-3">
                                <label for="schedule_title" class="ms-4" style="min-width: 80px;">タイトル<span style="color:red;">*</span></label>
                                <input type="text" name="schedule_title" value="{{ old('schedule_title', '') }}" id="schedule_title" class="form-control w-75">
                            </div>
                            <hr class="schedule_hr mx-auto my-4">

                            <div class="d-flex align-items-center mb-3">
                                <label for="schedule_content" class="ms-4" style="min-width: 80px;">内容</label>
                                <textarea name="schedule_content" id="schedule_content" class="form-control w-75" rows="5">{{ old('schedule_content', '') }}</textarea>
                            </div>
                            <hr class="schedule_hr mx-auto my-4">

                            <!-- 繰り返し切替え -->
                            <div class="d-flex align-items-center mb-3">
                                <label for="repeat_switch" class="ms-4" style="min-width: 80px;">繰り返し</label>
                                <input type="checkbox" name="repeat_switch" id="repeat_switch" class="form-check-input" {{ old('repeat_switch') ? 'checked' : '' }}>
                            </div>

                            <!-- 繰り返しオフ -->
                            <div id="schedule_collapse">
                                <div class="d-flex align-items-center mb-3">
                                    <label class="ms-4" style="min-width: 80px;">開始日<span style="color:red;">*</span></label>
                                    <input type="text" name="schedule_start_date" value="{{ old('schedule_start_date', '') }}" id="schedule_start_date" class="form-control me-3 f-date" placeholder="開始日" style="width: 30%;"  autocomplete="off" >
                                    <input type="text" name="schedule_start_time" value="{{ old('schedule_start_time', '') }}" id="schedule_start_time" class="form-control me-3 f-time-schedule" placeholder="開始時間" style="width: 30%;"  autocomplete="off">
                            </div>

                                <div class="d-flex align-items-center mb-3">
                                    <label class="ms-4" style="min-width: 80px;">終了日<span style="color:red;">*</span></label>
                                    <input type="text" name="schedule_end_date" value="{{ old('schedule_end_date', '') }}" id="schedule_end_date" class="form-control me-3 f-date" placeholder="終了日" style="width: 30%;"  autocomplete="off">
                                    <input type="text" name="schedule_end_time" value="{{ old('schedule_end_time', '') }}" id="schedule_end_time" class="form-control me-3 f-time-schedule" placeholder="終了時間" style="width: 30%;"  autocomplete="off">
                                </div>
                            </div>

                            <!-- 繰り返しオン -->
                            <div id="repeat_collapse" class="collapse">
                                <div class="d-flex align-items-center mb-3">
                                    <span class="ms-4" style="min-width: 80px;"></span>
                                    <label for="repeat_type" style="min-width: 80px;">実行間隔</label>
                                    <select name="repeat_type" id="repeat_type" class="form-select w-50">
                                        <option value="1" {{ old('repeat_type') == '1' ? 'selected' : '' }}>毎日</option>
                                        <option value="2" {{ old('repeat_type') == '2' ? 'selected' : '' }}>毎週</option>
                                        <option value="3" {{ old('repeat_type') == '3' ? 'selected' : '' }}>毎月</option>
                                        <option value="4" {{ old('repeat_type') == '4' ? 'selected' : '' }}>毎年</option>
                                    </select>
                                </div>

                                <div id="week_collapse" class="collapse">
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
                                    <label for="repeat_start_date" style="min-width: 80px;">開始日<span style="color:red;">*</span></label>
                                    <input type="text" name="repeat_start_date" value="{{ old('repeat_start_date', '') }}" id="repeat_start_date" class="form-control w-50 f-date" autocomplete="off">
                                </div>

                                <div class="d-flex align-items-center mb-3">
                                    <span class="ms-4" style="min-width: 80px;"></span>
                                    <label style="min-width: 80px;">時間</label>
                                    <label for="repeat_start_time">開始：</label>
                                    <input type="text" name="repeat_start_time" value="{{ old('repeat_start_time', '') }}" id="repeat_start_time" class="form-control w-15 f-time-schedule" autocomplete="off">
                                    <label for="repeat_end_time" class="ms-4">終了：</label>
                                    <input type="text" name="repeat_end_time" value="{{ old('repeat_end_time', '') }}" id="repeat_end_time" class="form-control w-15 f-time-schedule"  autocomplete="off">
                                </div>

                                <div class="d-flex align-items-center mb-3">
                                    <span class="ms-4" style="min-width: 80px;"></span>
                                    <label style="min-width: 80px;">終了日<span style="color:red;">*</span></label>
                                    <input type="radio" name="repeat_radio" value="0" id="repeat_radio_1" class="form-check-input" {{ old('repeat_radio', '0') == '0' ? 'checked' : '' }} autocomplete="off">
                                    <label for="repeat_radio_1" class="ms-3">ない</label>
                                </div>
                                <div class="d-flex align-items-center mb-3">
                                    <span class="ms-4" style="min-width: 80px;"></span>
                                    <label style="min-width: 80px;"></label>
                                    <input type="radio" name="repeat_radio" value="1" id="repeat_radio_2" class="form-check-input" {{ old('repeat_radio', '0') == '1' ? 'checked' : '' }}>
                                    <label for="repeat_radio_2" class="ms-3">終了日</label>
                                    <input type="text" name="repeat_end_date" value="{{ old('repeat_end_date', '') }}" id="repeat_end_date" class="form-control w-25 ms-4 f-date" autocomplete="off">
                                </div>
                            </div>
                            <hr class="schedule_hr mx-auto my-4">

                            <div class="d-flex align-items-center mb-3">
                                <label class="ms-4" style="min-width: 80px;">色</label>
                                <label class="color_option me-2" style="background-color: #3f936aff;">
                                    <input type="radio" name="color_type" value="#3f936aff;" {{ old('color_type', '#3f936aff;') == '#3f936aff;' ? 'checked' : '' }}><span class="color_check">✓</span>
                                </label>

                                <label class="color_option me-2" style="background-color: #ba3017;">
                                    <input type="radio" name="color_type" value="#ba3017;" {{ old('color_type', '#3f936aff;') == '#ba3017;' ? 'checked' : '' }}><span class="color_check">✓</span>
                                </label>

                                <label class="color_option me-2" style="background-color: #314c9a;">
                                    <input type="radio" name="color_type" value="#314c9a;" {{ old('color_type', '#3f936aff;') == '#314c9a;' ? 'checked' : '' }}><span class="color_check">✓</span>
                                </label>

                                <label class="color_option me-2" style="background-color: #e73fb3;">
                                    <input type="radio" name="color_type" value="#e73fb3;" {{ old('color_type', '#3f936aff;') == '#e73fb3;' ? 'checked' : '' }}><span class="color_check">✓</span>
                                </label>

                                <label class="color_option me-2" style="background-color: #865234;">
                                    <input type="radio" name="color_type" value="#865234;" {{ old('color_type', '#3f936aff;') == '#865234;' ? 'checked' : '' }}><span class="color_check">✓</span>
                                </label>
                            </div>
                            <hr class="schedule_hr mx-auto my-4">
                        </div>

                        <!-- 右ブロック -->
                        <div class="flex-fill w-100">
                            <div class="d-flex align-items-center mb-3">
                                <label class="ms-4" style="min-width: 80px;">ユーザー</label>
                                <input type="text" name="user_search" id="user_search" class="form-control w-25 me-3 rounded-pill" placeholder="ユーザーを検索">
                                <select name="user_department" class="form-select w-25 rounded-pill">
                                    <option value="">すべてのユーザー</option>
                                    <option value="1">BS営業部</option>
                                    <option value="2">SS技術部</option>
                                    <option value="3">その他</option>
                                </select>
                            </div>

                            <div class="d-flex align-items-start mb-3">
                                <span class="ms-4" style="min-width: 80px;"></span>
                                <div class="d-flex flex-column" style="width: 31%;">
                                    <label for="select_user" class="form-label small" style="margin-bottom: 2px;">選択されたユーザー:<span style="color:red;">*</span></label>
                                    <select name="select_user[]" id="select_user" class="form-select" size="5" multiple>
                                        @if(session('modal_reopen'))
                                            @php
                                                $old_select_user = old('select_user') ?? [];
                                            @endphp
                                            @foreach($old_select_user as $val)
                                                @php
                                                    $user = $users->firstWhere('id', intval($val));
                                                @endphp
                                                @if($user)
                                                    <option value="{{ $user->id }}">{{ $user->last_name }} {{ $user->first_name }}</option>
                                                @endif
                                            @endforeach
                                        @endif
                                    </select>
                                </div>

                                <div class="d-flex flex-column gap-2 ms-4 align-self-center">
                                    <button type="button" id="all_right" class="btn btn-sm btn-outline-secondary fw-bold">>></button>
                                    <button type="button" id="right" class="btn btn-sm btn-outline-secondary fw-bold">></button>
                                    <button type="button" id="left" class="btn btn-sm btn-outline-secondary fw-bold"><</button>
                                    <button type="button" id="all_left" class="btn btn-sm btn-outline-secondary fw-bold"><<</button>
                                </div>

                                <div class="d-flex flex-column ms-4" style="width: 31%;">
                                    <label for="unselect_user" class="form-label small" style="margin-bottom: 2px;">選択されていないユーザー:</label>
                                    @if(session('modal_reopen'))
                                        <select name="unselect_user[]" id="unselect_user" class="form-select" size="5" multiple>
                                            @php
                                                $old_unselect_user = old('unselect_user') ?? [];
                                            @endphp
                                            @foreach($old_unselect_user as $val)
                                                @php
                                                    $user = $users->firstWhere('id', intval($val));
                                                @endphp
                                                @if($user)
                                                    <option value="{{ $user->id }}" data-department="{{ $user->department_id }}">
                                                        {{ $user->last_name }} {{ $user->first_name }}
                                                    </option>
                                                @endif
                                            @endforeach
                                        </select>
                                    @else
                                        <select name="unselect_user[]" id="unselect_user" class="form-select" size="5" multiple>
                                            @foreach($users as $user)
                                                <option value="{{ $user->id }}" data-department="{{ $user->department_id }}">
                                                    {{ $user->last_name }} {{ $user->first_name }}
                                                </option>
                                            @endforeach
                                        </select>
                                    @endif
                                </div>
                            </div>
                            <hr class="schedule_hr mx-auto my-4">

                            <div class="d-flex align-items-center mb-3">
                                <label for="place" class="ms-4" style="min-width: 80px;">場所</label>
                                <select name="place" id="place" class="form-select w-75">
                                    <option value="0" {{ old('place') == '0' ? 'selected' : '' }}>指定なし</option>
                                    <option value="1" {{ old('place') == '1' ? 'selected' : '' }}>本社2F</option>
                                    <option value="2" {{ old('place') == '2' ? 'selected' : '' }}>本社会議室</option>
                                    <option value="3" {{ old('place') == '3' ? 'selected' : '' }}>Rickshaw Inn</option>
                                </select>
                            </div>
                            <hr class="schedule_hr mx-auto my-4">

                            <div class="d-flex align-items-center mb-3">
                                <label for="view_restriction" class="ms-4" style="min-width: 80px;">閲覧権限</label>
                                <select name="view_restriction" id="view_restriction" class="form-select w-75">
                                    <option value="0" {{ old('view_restriction') == '0' ? 'selected' : '' }}>全て</option>
                                    <option value="{{ $login_userId }}" {{ old('view_restriction') == $login_userId ? 'selected' : '' }}>選択されたユーザーのみ</option>
                                </select>
                            </div>
                            <hr class="schedule_hr mx-auto my-4">
                        </div>
                    </div>
                    <div class="schedule_btn_group">
                        <input type="hidden" name="submit" value="">
                        <button type="button" class="btn btn-secondary submit_btn" data-bs-dismiss="modal">キャンセル</button>
                        <button type="submit" name="new" class="btn btn-primary submit_btn">追加</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
<!-- ↓↓ blade構文ありのスクリプト ↓↓ -->
<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>

<script>
    document.addEventListener('DOMContentLoaded', function () {

        document.querySelectorAll('form').forEach(form => {
            form.addEventListener('submit', function () {

                // すべての送信ボタンを無効化
                form.querySelectorAll('.submit_btn').forEach(btn => {
                    btn.disabled = true;
                    btn.classList.add('disabled');
                    btn.style.pointerEvents = "none";
                });
            });
        });

    });
</script>
<script>
    //data属性 から取得した値を input にセット
    document.addEventListener('DOMContentLoaded', function () {
        document.querySelectorAll('.plus-btn').forEach(button => {
            button.addEventListener('click', function () {
                const full_date = this.dataset.date;
                const schedule_start_date = document.getElementById('schedule_start_date');
                const schedule_end_date = document.getElementById('schedule_end_date');
                const repeat_start_date = document.getElementById('repeat_start_date');
                const repeat_end_date = document.getElementById('repeat_end_date');

                // old() がない場合のデータ出力
                if (!schedule_start_date.value || !{{ session('modal_reopen') ? 'true' : 'false' }}) {
                    schedule_start_date.value = full_date;
                    schedule_end_date.value = full_date;
                }
                if (!repeat_start_date.value || !{{ session('modal_reopen') ? 'true' : 'false' }}) {
                    repeat_start_date.value = full_date;
                    repeat_end_date.value = full_date;
                }
            });
        });
    });
</script>
<script>
document.addEventListener('DOMContentLoaded', function () {
    const modal = document.getElementById('scheduleRegModal');

    modal.addEventListener('show.bs.modal', function (event) {

        const button = event.relatedTarget;

        // ＋ボタン以外から開いた場合は何もしない
        if (!button || !button.classList.contains('plus-btn')) {
            return;
        }

        const userId = button.getAttribute('data-user-id');
        const userName = button.getAttribute('data-user-name');

        const selectUser = modal.querySelector('#select_user');
        const unselectUser = modal.querySelector('#unselect_user');

        // 既に選択済みなら何もしない（重複防止）
        const alreadySelected = Array.from(selectUser.options)
            .some(opt => opt.value === userId);

        if (alreadySelected) return;

        // 選択ユーザーに追加
        const selectedOption = document.createElement('option');
        selectedOption.value = userId;
        selectedOption.textContent = userName;
        selectUser.appendChild(selectedOption);

        // 未選択側から削除
        Array.from(unselectUser.options).forEach(opt => {
            if (opt.value === userId) {
                opt.remove();
            }
        });
    });
});
</script>
