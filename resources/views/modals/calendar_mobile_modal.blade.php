
            <div class="toast-container position-fixed top-0 end-0">
                @if (session('error'))
                    <div id="liveToast" class="toast text-bg-danger show">
                        <div class="toast-body d-flex justify-content-between align-items-center">
                            <span>{!! session('error') !!}</span>
                            <button type="button" class="btn-close" data-bs-dismiss="toast" aria-label="Close"></button>
                        </div>
                    </div>
                @endif
            </div>

            <!-- 日ごとの予定一覧を表示するモーダル -->
            <div class="modal fade" id="dayScheduleModal" tabindex="-1" aria-labelledby="dayScheduleModalLabel" aria-hidden="true">
                <div class="modal-dialog modal-fullscreen">
                    <div class="modal-content">
                        <div class="header modal-header">
                            <h5 class="modal-title fw-bold" id="dayScheduleModalLabel">予定一覧</h5>
                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="閉じる"></button>
                        </div>
                        <div class="modal-body">
                            <div id="dayScheduleContent">
                                <!-- JavaScript で日ごとの予定を差し込む -->
                            </div>
                        </div>
                        <div class="modal-footer d-flex justify-content-between">
                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">閉じる</button>
                            <button type="button" class="btn btn-outline-primary d-flex align-items-center"
                                data-bs-toggle="modal" data-bs-target="#mobileRegModal">
                                <i class="bi bi-plus-circle"></i> 新規スケジュール登録
                            </button>
                        </div>
                    </div>
                </div>
            </div>
            {{-- 予定新規規登録モーダル --}}
            <div class="modal fade" id="mobileRegModal" tabindex="-1" aria-labelledby="mobileRegModalLabel" aria-hidden="true">
                <div class="modal-dialog modal-fullscreen modal-dialog-centered"> {{-- 幅や中央寄せを調整 --}}
                    <div class="modal-content">

                        <!-- モーダルヘッダー -->
                        <div class=" header modal-header">
                            <h5 class="modal-title fw-bold" id="mobileRegModalLabel">スケジュールを追加</h5>
                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="閉じる"></button>
                        </div>

                        <!-- モーダル本文 -->
                        <div class="modal-body bg-white py-4 fw-bold">
                            <form method="post" action="{{ route('calendar_mobile_registration.store') }}" id="edit_schedule_form">
                                @csrf
                            
                                <div class="w-100">
                                    {{-- 題名 --}}
                                    <div class="d-flex flex-column mb-3">
                                        <label for="schedule_title" style="min-width: 80px;">タイトル<span class="text-danger">*</span></label>
                                        <input type="text" name="schedule_title"  autocomplete="off" value="{{ old('schedule_title', '') }}" id="schedule_title" class="form-control">
                                    </div>

                                    <hr>
                                    {{-- 内容 --}}
                                    <div class="d-flex flex-column mb-3">
                                        <label for="schedule_content">内容</label>
                                        <textarea name="schedule_content" id="schedule_content"  autocomplete="off" class="form-control" rows="4">{{ old('schedule_content', '') }}</textarea>
                                    </div>

                                    <hr>

                                    <!-- 繰り返し切替え -->
                                    <div class="d-flex align-items-center mb-3">
                                        <label for="repeat_switch" class="ms-4" style="min-width: 80px;">繰り返し</label>
                                        <input type="checkbox" name="repeat_switch" id="repeat_switch" class="form-check-input" {{ old('repeat_switch') ? 'checked' : '' }}>
                                    </div>

                                    <!-- 繰り返しオフ -->
                                    <div id="schedule_collapse">
                                        <div class="d-flex align-items-center mb-3">
                                            <label class="ms-4" style="min-width: 80px;">開始日<span style="color:red;">*</span></label>
                                            <input type="text" name="schedule_start_date" value="{{ old('schedule_start_date', '') }}" id="schedule_start_date" class="form-control me-3 f-date-moblie" placeholder="開始日" style="width: 30%;"   autocomplete="off"   inputmode="none">
                                            <input type="text" name="schedule_start_time" value="{{ old('schedule_start_time', '') }}" id="schedule_start_time" class="form-control me-3 f-time-schedule" placeholder="開始時間" style="width: 30%;"    autocomplete="off"  inputmode="none">
                                    </div>

                                        <div class="d-flex align-items-center mb-3">
                                            <label class="ms-4" style="min-width: 80px;">終了日<span style="color:red;">*</span></label>
                                            <input type="text" name="schedule_end_date" value="{{ old('schedule_end_date', '') }}" id="schedule_end_date" class="form-control me-3 f-date-moblie" placeholder="終了日" style="width: 30%;"    autocomplete="off"  inputmode="none">
                                            <input type="text" name="schedule_end_time" value="{{ old('schedule_end_time', '') }}" id="schedule_end_time" class="form-control me-3 f-time-schedule" placeholder="終了時間" style="width: 30%;"   autocomplete="off"   inputmode="none">
                                        </div>
                                    </div>

                                    <!-- 繰り返しオン -->
                                    <div id="repeat_collapse" class="collapse">
                                        <div class="d-flex align-items-center mb-3">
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
                                            <label for="repeat_start_date" style="min-width: 80px;">開始日<span style="color:red;">*</span></label>
                                            <input type="text" name="repeat_start_date" value="{{ old('repeat_start_date', '') }}" id="repeat_start_date" class="form-control w-50 f-date" readonly  autocomplete="off">
                                        </div>

                                        <div class="d-flex align-items-start flex-column mb-3">
                                            <label style="min-width: 80px;">時間</label>
                                            <div class="d-flex align-items-center">
                                                <label for="repeat_start_time">開始：</label>
                                                <input type="text" name="repeat_start_time" value="{{ old('repeat_start_time', '') }}" id="repeat_start_time" class="form-control w-30 f-time-schedule"  autocomplete="off">
                                                <label for="repeat_end_time" class="ms-4">終了：</label>
                                                <input type="text" name="repeat_end_time" value="{{ old('repeat_end_time', '') }}" id="repeat_end_time" class="form-control w-30 f-time-schedule"  autocomplete="off">
                                            </div>
                                        </div>

                                        <div class="d-flex align-items-start flex-column mb-3">
                                            <label class="mb-2" style="min-width: 80px;">終了日<span style="color:red;">*</span></label>
                                            <div class="d-flex align-items-center">
                                                <input type="radio" name="repeat_radio" value="0" id="repeat_radio_1" class="form-check-input" {{ old('repeat_radio', '0') == '0' ? 'checked' : '' }}>
                                                <label for="repeat_radio_1" class="ms-3">ない</label>
                                            </div>
                                        </div>
                                        <div class="d-flex align-items-center mb-3">
                                            <input type="radio" name="repeat_radio" value="1" id="repeat_radio_2" class="form-check-input" {{ old('repeat_radio', '0') == '1' ? 'checked' : '' }}>
                                            <label for="repeat_radio_2" class="ms-3">終了日</label>
                                            <input type="text" name="repeat_end_date" value="{{ old('repeat_end_date', '') }}" id="repeat_end_date" class="form-control w-30 ms-4 f-date"  autocomplete="off">
                                        </div>
                                    </div>

                                    <hr>

                                    {{-- 色選択 --}}
                                    <div class="mb-3">
                                        <label class="me-3">色</label>
                                        @foreach(['#3f936aff;', '#ba3017;', '#314c9a;', '#e73fb3;', '#865234;'] as $color)
                                            <label class="color_option me-2" style="background-color: {{ $color }}">
                                                <input type="radio" name="color_type" value="{{ $color }}" {{ old('color_type', '#3f936aff;') == $color ? 'checked' : '' }}>
                                                <span class="color_check">✓</span>
                                            </label>
                                        @endforeach
                                    </div>

                                    <hr>

                                    {{-- ユーザー選択 --}}
                                    <div class="d-flex flex-column mb-3">
                                        <label>ユーザー</label>
                                        <div class="d-flex gap-2 mb-2">
                                            <input type="text" name="user_search" id="user_search" class="form-control" placeholder="ユーザーを検索">
                                            <select name="user_department" class="form-select">
                                                <option value="">すべてのユーザー</option>
                                                <option value="1">BS営業部</option>
                                                <option value="2">SS技術部</option>
                                                <option value="3">その他</option>
                                            </select>
                                        </div>

                                        <div class="d-flex gap-3">
                                            <div class="flex-fill">
                                            <label class="small">選択されたユーザー:</label>
                                            <select name="select_user[]" id="select_user" class="form-select" size="5" multiple>
                                                @php
                                                    $old_select_user = old('select_user') ?? [];
                                                    // ログインユーザーが選択済みリストに含まれていなければ追加
                                                    if (!in_array($login_userId, $old_select_user)) {
                                                        $old_select_user[] = $login_userId;
                                                    }
                                                @endphp
                                                @foreach($old_select_user as $val)
                                                    @php
                                                        $user = $users->firstWhere('id', intval($val));
                                                    @endphp
                                                    @if($user)
                                                        <option value="{{ $user->id }}">{{ $user->last_name }} {{ $user->first_name }}</option>
                                                    @endif
                                                @endforeach
                                            </select>
                                            </div>

                                            <div class="d-flex flex-column justify-content-center gap-2">
                                                <button type="button" id="all_right" class="btn btn-sm btn-outline-secondary">>></button>
                                                <button type="button" id="right" class="btn btn-sm btn-outline-secondary">></button>
                                                <button type="button" id="left" class="btn btn-sm btn-outline-secondary"><</button>
                                                <button type="button" id="all_left" class="btn btn-sm btn-outline-secondary"><<</button>
                                            </div>

                                            <div class="flex-fill">
                                                <label class="small">未選択ユーザー:</label>
                                                <select name="unselect_user[]" id="unselect_user" class="form-select" size="5" multiple>
                                                    @foreach($users as $user)
                                                        @if($user->id !== $login_userId)
                                                            <option value="{{ $user->id }}" data-department="{{ $user->department_id }}">
                                                                {{ $user->last_name }} {{ $user->first_name }}
                                                            </option>
                                                        @endif
                                                    @endforeach
                                                </select>

                                            </div>
                                        </div>
                                    </div>

                                    <hr>

                                    {{-- 場所 --}}
                                    <div class="mb-3">
                                        <label for="place">場所</label>
                                        <select name="place" id="place" class="form-select">
                                            <option value="0" {{ old('place') == '0' ? 'selected' : '' }}>指定なし</option>
                                            <option value="1" {{ old('place') == '1' ? 'selected' : '' }}>本社2F</option>
                                            <option value="2" {{ old('place') == '2' ? 'selected' : '' }}>本社会議室</option>
                                            <option value="3" {{ old('place') == '3' ? 'selected' : '' }}>Rickshaw Inn</option>
                                        </select>
                                    </div>

                                    <hr>

                                    {{-- 閲覧権限 --}}
                                    <div class="mb-3">
                                        <label for="view_restriction">閲覧権限</label>
                                        <select name="view_restriction" id="view_restriction" class="form-select">
                                            <option value="0" {{ old('view_restriction') == '0' ? 'selected' : '' }}>全て</option>
                                            <option value="{{ $login_userId }}" {{ old('view_restriction') == $login_userId ? 'selected' : '' }}>選択されたユーザーのみ</option>
                                        </select>
                                    </div>
                                </div>

                                <div class="schedule_btn_group mb-3 text-end">
                                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">キャンセル</button>
                                    <button type="submit" name="submit" value="new" class="btn btn-primary">追加</button>
                                </div>
                            </form>
                        </div>

                    </div>
                </div>
            </div>


            
            <!-- 予定編集モーダル -->
            <div class="modal fade" id="scheduleEditModal" tabindex="-1" aria-labelledby="scheduleEditModalLabel" aria-hidden="true">
                <div class="modal-dialog modal-fullscreen">
                    <div class="modal-content">
                        <div class="modal-header">
                            <h5 class="modal-title" id="scheduleEditModalLabel">予定を編集</h5>
                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="閉じる"></button>
                        </div>
                        <div class="modal-body ">
                            <form method="post" action="{{ route('calendar_mobile_registration.store') }}" id="schedule_form">
                                @csrf
                                <input type="hidden" name="id" id="edit_schedule_id">
                                <input type="hidden" name="schedule_id" id="edit_schedule_id">
                                <div class="d-flex">
                                    <!-- 左ブロック -->
                                    <div class="w-100">

                                        <div class="d-flex flex-column justify-content-center mb-3">
                                            <label for="edit_schedule_title" class="ms-2" style="min-width: 80px;">タイトル<span style="color:red;">*</span></label>
                                            <input type="text" name="schedule_title"  autocomplete="off" value="{{ old('schedule_title', '') }}" id="edit_schedule_title" class="form-control "  autocomplete="off">
                                        </div>
                                        <hr class="schedule_hr mx-auto my-4">

                                        <div class="d-flex flex-column justify-content-center mb-3">
                                            <label for="edit_schedule_content" class="ms-2" style="min-width: 80px;">内容</label>
                                            <textarea name="schedule_content"  autocomplete="off" id="edit_schedule_content" class="form-control " rows="5">{{ old('schedule_content', '') }}</textarea>
                                        </div>
                                        <hr class="schedule_hr mx-auto my-4">

                                        <!-- 繰り返し切替え -->
                                        <div class="d-flex align-items-center mb-3">
                                            <label for="edit_repeat_switch" class="ms-2" style="min-width: 80px;">繰り返し</label>
                                            <input type="checkbox" name="repeat_switch" id="edit_repeat_switch" class="form-check-input" {{ old('repeat_switch') ? 'checked' : '' }}>
                                        </div>

                                        <!-- 繰り返しオフ -->
                                        <div id="edit_schedule_collapse">
                                            <div class="d-flex flex-column justify-content-center mb-3">
                                                <label style="min-width: 80px;">開始日<span style="color:red;">*</span></label>
                                                <div class="d-flex align-items-center">
                                                    <input type="text" name="schedule_start_date"  autocomplete="off" value="{{ old('schedule_start_date', '') }}" id="edit_schedule_start_date" class="form-control me-3 f-date" placeholder="開始日" style="width: 50%;"   autocomplete="off">
                                                    <input type="text" name="schedule_start_time"  autocomplete="off" value="{{ old('schedule_start_time', '') }}" id="edit_schedule_start_time" class="form-control me-3 f-time-schedule" placeholder="開始時間" style="width: 50%;"  autocomplete="off">
                                                </div>
                                            </div>

                                            <div class="d-flex flex-column justify-content-center mb-3">
                                                <label style="min-width: 80px;">終了日<span style="color:red;">*</span></label>
                                                <div class="d-flex align-items-center">
                                                    <input type="text" name="schedule_end_date"  autocomplete="off" value="{{ old('schedule_end_date', '') }}" id="edit_schedule_end_date" class="form-control me-3 f-date" placeholder="終了日" style="width: 50%;"  autocomplete="off">
                                                    <input type="text" name="schedule_end_time"  autocomplete="off" value="{{ old('schedule_end_time', '') }}" id="edit_schedule_end_time" class="form-control me-3 f-time-schedule" placeholder="終了時間" style="width: 50%;"  autocomplete="off">
                                                </div>
                                            </div>
                                        </div>

                                        <!-- 繰り返しオン -->
                                        <div id="edit_repeat_collapse" class="collapse">
                                            <div class="d-flex flex-column justify-content-center mb-3 ms-2">
                                                <label for="edit_repeat_type" style="min-width: 80px;">実行間隔</label>
                                                <select name="repeat_type" id="edit_repeat_type" class="form-select w-50">
                                                    <option value="1" {{ old('repeat_type') == '1' ? 'selected' : '' }}>毎日</option>
                                                    <option value="2" {{ old('repeat_type') == '2' ? 'selected' : '' }}>毎週</option>
                                                    <option value="3" {{ old('repeat_type') == '3' ? 'selected' : '' }}>毎月</option>
                                                    <option value="4" {{ old('repeat_type') == '4' ? 'selected' : '' }}>毎年</option>
                                                </select>
                                            </div>

                                            <div id="edit_week_collapse" class="collapse">
                                                <div class="d-flex flex-column justify-content-center mb-3">
                                                    <span class="ms-2" style="min-width: 80px;"></span>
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

                                            <div class="d-flex flex-column justify-content-center mb-3 ms-2">
                                                <label for="edit_repeat_start_date" style="min-width: 80px;">開始日<span style="color:red;">*</span></label>
                                                <input type="text" name="repeat_start_date" value="{{ old('repeat_start_date', '') }}" id="edit_repeat_start_date" class="form-control w-50 f-date" autocomplete="off">
                                            </div>

                                            <div class="d-flex flex-column justify-content-center mb-3 ms-2">
                                                <label style="min-width: 80px;">時間</label>
                                                <div class="d-flex align-items-center">
                                                    <label for="edit_repeat_start_time">開始：</label>
                                                    <input type="text" name="repeat_start_time"  autocomplete="off" value="{{ old('repeat_start_time', '') }}" id="edit_repeat_start_time" class="form-control w-30 f-time-schedule">
                                                    <label for="repeat_end_time" class="ms-4">終了：</label>
                                                    <input type="text" name="repeat_end_time"  autocomplete="off" value="{{ old('repeat_end_time', '') }}" id="edit_repeat_end_time" class="form-control w-30 f-time-schedule">
                                                </div>
                                            </div>

                                            <div class="d-flex flex-column justify-content-center mb-3 ms-2">
                                                <label style="min-width: 80px;">終了日<span style="color:red;">*</span></label>
                                                <div class="d-flex justify-content-start pt-2">
                                                    <input type="radio" name="repeat_radio"  autocomplete="off" value="0" id="edit_repeat_radio_1" class="form-check-input" {{ old('repeat_radio', '0') == '0' ? 'checked' : '' }}>
                                                    <label for="edit_repeat_radio_1" class="ms-3">ない</label>
                                                </div>
                                            </div>
                                            <div class="d-flex justify-content-start mb-3 ms-2">
                                                <input type="radio" name="repeat_radio"  autocomplete="off" value="1" id="edit_repeat_radio_2" class="form-check-input" {{ old('repeat_radio', '0') == '1' ? 'checked' : '' }}>
                                                <label for="edit_repeat_radio_2" class="ms-3">終了日</label>
                                                <input type="text" name="repeat_end_date"   autocomplete="off" value="{{ old('repeat_end_date', '') }}" id="edit_repeat_end_date" class="form-control w-40 ms-4 f-date">
                                            </div>
                                        </div>
                                        <hr class="schedule_hr mx-auto my-4">

                                        <div class="d-flex align-items-center mb-3">
                                            <label class="ms-4" style="min-width: 80px;">色</label>
                                            <label class="color_option me-2" style="background-color: #3f936aff;">
                                                <input type="radio" name="color_type" value="#3f936aff;" {{ old('color_type', '#3f936aff;') == '#3f936aff;' ? 'checked' : '' }} id="edit_color_type"><span class="color_check">✓</span>
                                            </label>

                                            <label class="color_option me-2" style="background-color: #ba3017;">
                                                <input type="radio" name="color_type" value="#ba3017;" {{ old('color_type', '#3f936aff;') == '#ba3017;' ? 'checked' : '' }} id="edit_color_type"><span class="color_check">✓</span>
                                            </label>

                                            <label class="color_option me-2" style="background-color: #314c9a;">
                                                <input type="radio" name="color_type" value="#314c9a;" {{ old('color_type', '#3f936aff;') == '#314c9a;' ? 'checked' : '' }} id="edit_color_type"><span class="color_check">✓</span>
                                            </label>

                                            <label class="color_option me-2" style="background-color: #e73fb3;">
                                                <input type="radio" name="color_type" value="#e73fb3;" {{ old('color_type', '#3f936aff;') == '#e73fb3;' ? 'checked' : '' }} id="edit_color_type"><span class="color_check">✓</span>
                                            </label>

                                            <label class="color_option me-2" style="background-color: #865234;">
                                                <input type="radio" name="color_type" value="#865234;" {{ old('color_type', '#3f936aff;') == '#865234;' ? 'checked' : '' }} id="edit_color_type"><span class="color_check">✓</span>
                                            </label>
                                        </div>
                                        <hr class="schedule_hr mx-auto my-4">

                                        <div class="d-flex flex-column justify-content-center mb-3">
                                            <label style="min-width: 80px;">ユーザー</label>
                                            <div class="d-flex align-items-center">
                                                <input type="text" name="user_search" id="edit_user_search" class="form-control w-50 me-3 rounded-pill" placeholder="ユーザーを検索">
                                                <select name="edit_user_department" class="form-select w-50 rounded-pill">
                                                    <option value="">すべてのユーザー</option>
                                                    <option value="1">BS営業部</option>
                                                    <option value="2">SS技術部</option>
                                                    <option value="3">その他</option>
                                                </select>
                                            </div>
                                        </div>

                                        <div class="d-flex align-items-start mb-3">
                                            <div class="d-flex flex-column ms-2" style="width: 45%;">
                                                <label for="edit_select_user" class="form-label small" style="margin-bottom: 2px;">選択されたユーザー:<span style="color:red;">*</span></label>
                                                <select name="select_user[]" id="edit_select_user" class="form-select" size="5" multiple>
                                                    @if(!session('modal_reopen'))
                                                        <option></option>
                                                    @else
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

                                            <div class="d-flex flex-column gap-2 ms-2 align-self-center">
                                                <button type="button" id="edit_all_right" class="btn btn-sm btn-outline-secondary fw-bold">>></button>
                                                <button type="button" id="edit_right" class="btn btn-sm btn-outline-secondary fw-bold">></button>
                                                <button type="button" id="edit_left" class="btn btn-sm btn-outline-secondary fw-bold"><</button>
                                                <button type="button" id="edit_all_left" class="btn btn-sm btn-outline-secondary fw-bold"><<</button>
                                            </div>

                                            <div class="d-flex flex-column ms-2" style="width: 45%;">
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
                                                @endif
                                            </div>
                                        </div>
                                        <hr class="schedule_hr mx-auto my-4">

                                        <div class="d-flex flex-column justify-content-center mb-3">
                                            <label for="place" class="ms-2" style="min-width: 80px;">場所</label>
                                            <select name="place" id="edit_place" class="form-select ">
                                                <option value="0" {{ old('place') == '0' ? 'selected' : '' }}>指定なし</option>
                                                <option value="1" {{ old('place') == '1' ? 'selected' : '' }}>本社2F</option>
                                                <option value="2" {{ old('place') == '2' ? 'selected' : '' }}>本社会議室</option>
                                                <option value="3" {{ old('place') == '3' ? 'selected' : '' }}>Rickshaw Inn</option>
                                            </select>
                                        </div>
                                        <hr class="schedule_hr mx-auto my-4">

                                        <div class="d-flex flex-column justify-content-center mb-3">
                                            <label for="view_restriction" class="ms-2" style="min-width: 80px;">閲覧権限</label>
                                            <select name="view_restriction" id="edit_view_restriction" class="form-select">
                                                <option value="0" {{ old('view_restriction') == '0' ? 'selected' : '' }}>全て</option>
                                                <option value="{{ $login_userId }}" data-type="self" >選択されたユーザーのみ</option>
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
                                    <input type="hidden" name="submit">
                                    <button type="button" name="delete" class="schedule_delete btn btn-warning">削除</button>
                                    <button type="submit" name="edit"  class="btn btn-primary">更新</button>
                                    <script>
                                        $(document).on('submit', 'form', function(e) {
                                            console.log('form submitted');
                                        });
                                    </script>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
            <script>
                $(document).on('click', '.schedule-edit', function () {

            


                    const registrant = $(this).data('registrant');
                    const updater    = $(this).data('updater');
                    const createdAt  = $(this).data('created-at');
                    const updatedAt  = $(this).data('updated-at');

                    $('#modal-registrant').text(registrant);
                    $('#modal-created-at').text(createdAt);

                    // 更新者も入れたい場合
                    $('#modal-updater').text(updater);
                    $('#modal-updated-at').text(updatedAt);
                });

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

                    selectUser.innerHTML = '';

                    userIds.forEach((id, index) => {
                        const name = userNames[index] || '';

                        //選択されたユーザーを select_user に追加（重複防止）
                        const alreadyExists = Array.from(selectUser.options).some(opt => opt.value === id);
                        if (!alreadyExists) {
                            const option = document.createElement('option');
                            option.value = id;
                            option.textContent = name;
                            selectUser.appendChild(option);
                        }

                        //unselect_user から該当ユーザーを除外
                        Array.from(unselectUser.options).forEach(opt => {
                            if (opt.value === id) {
                                opt.remove();
                            }
                        });
                    });
                });

            </script>
        <script>
            document.addEventListener('DOMContentLoaded', () => {
                const dayCells = document.querySelectorAll('.calendar-day');
                const content = document.getElementById('dayScheduleContent');
                const title = document.getElementById('dayScheduleModalLabel');
                const mobileRegModal = document.getElementById('mobileRegModal');

                let selectedDate = null; // ← 選択された日付を保持

                // 日付セルをクリックしたときの処理
                dayCells.forEach(cell => {
                    cell.addEventListener('click', function () {
                        const date = this.dataset.date;
                        selectedDate = date; // ← 選択日を保持

                        // パースしたスケジュールを取得
                        let schedules = this.dataset.schedules ? JSON.parse(this.dataset.schedules) : [];

                        // モバイル月間フィルタの現在値を取得し、対応するスケジュールだけ残す
                        const userFilter = document.getElementById('user_filter_month');
                        if (userFilter) {
                            const selectedUser = (userFilter.value || '').toString().trim();
                            if (selectedUser) {
                                schedules = schedules.filter(s => {
                                    // user_id は配列またはカンマ区切り文字列になる可能性がある
                                    let ids = [];
                                    if (Array.isArray(s.user_id)) {
                                        ids = s.user_id;
                                    } else if (typeof s.user_id === 'string') {
                                        ids = s.user_id.split(',');
                                    }
                                    return ids.map(id => id.toString().trim()).includes(selectedUser);
                                });
                            }
                        }

                        title.textContent = `${date} の予定一覧`;

                        content.innerHTML = schedules.length > 0 
                            ? schedules.map(s => {
                                const repeatLabel = (() => {
                                    switch (Number(s.repeat_type)) {
                                        case 1: return '毎日';
                                        case 2: return '毎週';
                                        case 3: return '毎月';
                                        case 4: return '毎年';
                                        default: return '';
                                    }
                                })();

                                return `
                                    <div class="card p-2 my-2 mb-1 shadow-sm schedule-card"
                                        data-id="${s.schedule_id}"
                                        data-title="${s.schedule_title}"
                                        data-content="${s.schedule_content ?? ''}"
                                        data-start-date="${s.schedule_start_date }"
                                        data-start-time="${ s.schedule_start_time }"
                                        data-end-date="${ s.schedule_end_date }"
                                        data-end-time="${ s.schedule_end_time }"
                                        data-color="${s.color_type}"
                                        data-place="${s.place ?? ''}"
                                        data-view-restriction="${s.view_restriction ?? ''}"
                                        data-user-id="${ s.user_id ?? '' }"
                                        data-user-name="${ s.user_name ?? '' }"
                                        data-repeat="${s.repeat_type}"  
                                        data-repeat-start-date="${s.repeat_start_date ?? ''}"
                                        data-repeat-start-time="${s.repeat_start_time ?? ''}"
                                        data-repeat-end-date="${s.repeat_end_date ?? ''}"
                                        data-repeat-end-time="${s.repeat_end_time ?? ''}"
                                        data-repeat-weeks='${JSON.stringify(s.repeat_weeks ?? [])}'
                                        data-registrant="${s.registrant }"
                                        data-updater="${s.updater }"
                                        data-created-at="${s.created_at}"
                                        data-updated-at="${s.updated_at}"
                                        style="border-left: 3px solid ${s.color_type}; cursor: pointer;">
                                        <div class="d-flex justify-content-between align-items-center text-muted pe-2 fw-bold">
                                            ${(s.schedule_start_time || s.schedule_end_time)
                                                ? `<span>${s.schedule_start_time ? s.schedule_start_time.slice(0,5) : ''} 〜 ${s.schedule_end_time ? s.schedule_end_time.slice(0,5) : ''}</span>`
                                                : (s.repeat_start_time || s.repeat_end_time)
                                                    ? `<span>${s.repeat_start_time ? s.repeat_start_time.slice(0,5) : ''} 〜 ${s.repeat_end_time ? s.repeat_end_time.slice(0,5) : ''}</span>`
                                                    : `<span></span>`
                                            }
                                            ${s.repeat_type
                                                ? `<span class="small fw-bold d-flex align-items-center gap-1" style="color: ${s.color_type};">
                                                    <i class="bi bi-arrow-repeat fs-5"></i>
                                                    ${repeatLabel}
                                                </span>`
                                                : ''
                                            }
                                        </div>
                                        ${(s.schedule_start_time || s.schedule_end_time||s.repeat_start_time || s.repeat_end_time|| s.repeat_type)
                                            ?'<div class="border-top mt-2 pt-2"></div>'
                                            :''
                                        }
                                        <div class="fw-bold" style="color:${s.color_type}">${s.schedule_title}</div>
                                        <div class="py-1">${s.schedule_content ?? ''}</div>
                                        
                                        ${s.place == 1
                                            ? `<div class="text-secondary fw-medium text-truncate mt-1">
                                                <i class="bi bi-geo-alt-fill me-1" style="color: ${s.color_type};"></i>本社２階
                                            </div>`
                                            : s.place == 2
                                                ? `<div class="text-secondary fw-medium text-truncate mt-1">
                                                    <i class="bi bi-geo-alt-fill me-1" style="color: ${s.color_type};"></i>本社会議室
                                                </div>`
                                                : s.place == 3
                                                    ? `<div class="text-secondary fw-medium text-truncate mt-1">
                                                        <i class="bi bi-geo-alt-fill me-1" style="color: ${s.color_type};"></i>Rickshaw Inn
                                                    </div>`
                                                    : ''
                                        }
                                    </div>`;
                            }).join('')
                            : '<p class="text-muted">予定はありません</p>';

                        // モーダルを開く
                        const dayModalEl = document.getElementById('dayScheduleModal');
                        const dayModal = bootstrap.Modal.getOrCreateInstance(dayModalEl);
                        dayModal.show();
                    });
                });

                // 「新規スケジュール登録」ボタンが押されたとき
                mobileRegModal.addEventListener('show.bs.modal', function () {
                    if (selectedDate) {
                        // 選択された日付を開始・終了日に反映
                        document.getElementById('schedule_start_date').value = selectedDate;
                        document.getElementById('schedule_end_date').value = selectedDate;
                    }
                });
            });
            document.addEventListener('DOMContentLoaded', () => {
                function parseDateTime(dateTimeStr) {
                    if (!dateTimeStr) return null;
                    const parts = dateTimeStr.trim().split(' ');
                    if (parts.length < 2) return null;

                    const dateParts = parts[0].split('-'); // YYYY-MM-DD
                    const timeParts = parts[1].split(':'); // HH:mm
                    if (dateParts.length < 3 || timeParts.length < 2) return null;

                    const d = new Date(
                        parseInt(dateParts[0], 10),
                        parseInt(dateParts[1], 10) - 1,
                        parseInt(dateParts[2], 10),
                        parseInt(timeParts[0], 10),
                        parseInt(timeParts[1], 10)
                    );
                    return isNaN(d.getTime()) ? null : d;
                }

                function combineDateTime(dateStr, timeStr) {
                    if (!dateStr || !timeStr) return null;
                    return parseDateTime(`${dateStr.trim()} ${timeStr.trim()}`);
                }

                const content = document.getElementById('dayScheduleContent');
                if (!content) return;

                content.addEventListener('click', function (e) {
                    const card = e.target.closest('.schedule-card');
                    if (!card) return;

                    console.log('CLICK CARD FOUND:', card);
                    $('#dayScheduleModal').modal('hide');

                    // ✅ 日付フォーマット変換（表示用：YYYY-MM-DD → YYYY/MM/DD）
                    const formatDateForDisplay = (dateStr) => {
                        if (!dateStr) return '';
                        return dateStr.replace(/-/g, '/');
                    };

                    // --- 基本情報セット ---
                    document.getElementById('edit_schedule_id').value = card.dataset.id || '';
                    document.getElementById('edit_schedule_title').value = card.dataset.title || '';
                    document.getElementById('edit_schedule_content').value = card.dataset.content || '';
                    // --- 登録者・更新者情報セット ---
                    document.getElementById('modal-registrant').textContent = `${card.dataset.registrant || ''}`;
                    document.getElementById('modal-created-at').textContent = `${card.dataset.createdAt || ''}`;
                    document.getElementById('modal-updater').textContent = `${card.dataset.updater || ''}`;
                    document.getElementById('modal-updated-at').textContent = `${card.dataset.updatedAt || ''}`;

                    // --- 日付・時間（表示用にスラッシュ形式に変換） ---
                    const startDate = combineDateTime(card.dataset.startDate, card.dataset.startTime);
                    document.getElementById('edit_schedule_start_date').value = formatDateForDisplay(card.dataset.startDate) || '';
                    document.getElementById('edit_schedule_start_time').value = card.dataset.startTime || '';

                    const endDate = combineDateTime(card.dataset.endDate, card.dataset.endTime);
                    document.getElementById('edit_schedule_end_date').value = formatDateForDisplay(card.dataset.endDate) || '';
                    document.getElementById('edit_schedule_end_time').value = card.dataset.endTime || '';

                    // --- 繰り返し設定 ---
                    const repeat = card.dataset.repeat || '0';
                    const repeatSwitch = document.getElementById('edit_repeat_switch');
                    if (repeatSwitch) repeatSwitch.checked = repeat !== '0';

                    if (repeat !== '0') {
                        $('#edit_repeat_collapse').collapse('show');
                        $('#edit_schedule_collapse').hide();

                        const repeatType = document.getElementById('edit_repeat_type');
                        if (repeatType) repeatType.value = repeat;

                        const weekArray = (card.dataset.repeatWeeks || card.dataset.week || '').split(',').filter(Boolean);
                        document.querySelectorAll('input[name="week_check[]"]').forEach(input => {
                            input.checked = weekArray.includes(input.value);
                        });

                        document.getElementById('edit_repeat_start_date').value = formatDateForDisplay(card.dataset.repeatStartDate) || '';
                        document.getElementById('edit_repeat_start_time').value = card.dataset.repeatStartTime || '';
                        document.getElementById('edit_repeat_end_date').value = formatDateForDisplay(card.dataset.repeatEndDate) || '';
                        document.getElementById('edit_repeat_end_time').value = card.dataset.repeatEndTime || '';

                        const radioVal = card.dataset.repeatEndRadio || (card.dataset.repeatEndDate ? '1' : '0');
                        const radio1 = document.getElementById('edit_repeat_radio_1');
                        const radio2 = document.getElementById('edit_repeat_radio_2');
                        if (radio1 && radio2) {
                            radio1.checked = radioVal === '0';
                            radio2.checked = radioVal === '1';
                        }
                    } else {
                        $('#edit_repeat_collapse').collapse('hide');
                        $('#edit_schedule_collapse').show();
                    }

                    // --- 色設定 ---
                    const color = (card.dataset.color || '#3f936aff').replace(';', '');
                    document.querySelectorAll('input[name="color_type"]').forEach(input => {
                        input.checked = input.value.replace(';', '') === color;
                    });

                    // --- 場所 ---
                    if (document.getElementById('edit_place')) {
                        document.getElementById('edit_place').value = card.dataset.place || '';
                    }

                    // --- 閲覧権限 ---
                    if (document.getElementById('edit_view_restriction')) {
                        const viewRestriction = card.dataset.viewRestriction || '';

                        // 0 または空ならデフォルト
                        if (!viewRestriction || viewRestriction === "0") {
                            document.getElementById('edit_view_restriction').value = "0";
                        } else {
                            // data-type="self" の option を取得
                            const selfOption = document.querySelector('#edit_view_restriction option[data-type="self"]');
                            if (selfOption) {
                                selfOption.dataset.originalValue = selfOption.value; // 元値保存
                                selfOption.value = viewRestriction;                  // 過去データに合わせる
                            }

                            // セレクトに値をセット
                            document.getElementById('edit_view_restriction').value = viewRestriction;
                        }
                    }


                    // --- 選択済ユーザーの反映 ---
                    const selectedUserIds = (card.dataset.userId || '')
                        .split(',')
                        .map(id => id.trim())
                        .filter(id => id !== '')
                        .map(id => id.toString());

                    console.log('card.dataset.userId raw:', card.dataset.userId);
                    console.log('Parsed selectedUserIds:', selectedUserIds);
                    console.log('selectedUserIds array:', selectedUserIds);

                    const selectUser = document.getElementById('edit_select_user');
                    const unselectUser = document.getElementById('edit_unselect_user');

                    if (selectUser && unselectUser) {
                        // 選択済リストをクリア
                        selectUser.innerHTML = '';
                        console.log('Cleared selectUser list');

                        // 全ユーザーを unselectUser に戻す
                        const allOptions = [...unselectUser.options, ...selectUser.options];
                        console.log('All options before reset:', allOptions.map(o => `${o.value}:${o.text}`));

                        unselectUser.innerHTML = '';
                        allOptions.forEach(opt => unselectUser.appendChild(opt));
                        console.log('unselectUser after reset:', Array.from(unselectUser.options).map(o => `${o.value}:${o.text}`));

                        // 選択済ユーザーを右側リストに移動
                        Array.from(unselectUser.options).forEach(opt => {
                            const optValue = opt.value.trim();
                            const isSelected = selectedUserIds.includes(optValue);
                            console.log('Checking option:', optValue, 'selected?', isSelected);

                            if (isSelected) {
                                selectUser.appendChild(opt);
                                console.log('Moved user:', optValue, opt.text);
                            }
                        });

                        console.log('selectUser final options:', Array.from(selectUser.options).map(o => `${o.value}:${o.text}`));
                        console.log('unselectUser final options:', Array.from(unselectUser.options).map(o => `${o.value}:${o.text}`));
                    } else {
                        console.error('selectUser or unselectUser element not found');
                    }

                    // --- 編集モーダル表示 ---
                    $('#scheduleEditModal').modal('show');
                });
            });

        //削除確認（sweetalert)
        document.addEventListener('DOMContentLoaded', function () {
            document.querySelector('.schedule_delete').addEventListener('click', function (event) {
                event.preventDefault();

                const form = event.target.closest('form');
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

        // ✅ スケジュール送信前に日付フォーマットを YYYY-MM-DD に統一
        document.addEventListener('DOMContentLoaded', function () {
            const scheduleForm = document.getElementById('schedule_form');
            const editScheduleForm = document.getElementById('edit_schedule_form');

            const convertDateFormat = (form) => {
                const dateFields = [
                    'schedule_start_date',
                    'schedule_end_date',
                    'repeat_start_date',
                    'repeat_end_date'
                ];

                dateFields.forEach(fieldName => {
                    const field = form.querySelector(`input[name="${fieldName}"]`);
                    if (field && field.value) {
                        // スラッシュをハイフンに変換（2026/02/26 → 2026-02-26）
                        field.value = field.value.replace(/\//g, '-');
                    }
                });
            };

            // 編集フォーム送信時
            if (scheduleForm) {
                scheduleForm.addEventListener('submit', function (e) {
                    convertDateFormat(this);
                });
            }

            // 新規登録フォーム送信時
            if (editScheduleForm) {
                editScheduleForm.addEventListener('submit', function (e) {
                    convertDateFormat(this);
                });
            }
        });

        </script>