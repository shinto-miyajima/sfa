<div class="modal fade" id="confirmTableModal">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header flex-column">
                <h1 class="modal-title fs-5">勤怠確定</h1> 
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                <p>勤怠確定させたい社員を選択して「確定」ボタンを押してください</p>
            </div>

            <div class="modal-body">
                <form action="{{ route('labor.timecard.confirm') }}" method="POST">
                    @csrf
                    <input type="hidden" name="month" value="{{ $selectedMonthForInput }}">
                    <ul class="list-group">
                        <li class="list-group-item list-group-item-action" onclick="toggleSelectAll()">
                            <input type="checkbox" id="selectAll">
                            <label for="selectAll">全員選択</label>
                        </li>
                        @foreach ($users as $user)
                            <li class="list-group-item list-group-item-action">
                                <input type="checkbox" name="user_ids[]" value="{{ $user->id }}" id="user_{{ $user->id }}">
                                <label for="user_{{ $user->id }}">{{ $user->full_name }}</label>
                            </li>
                        @endforeach
                    </ul>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">キャンセル</button>
                        <button type="submit" class="btn btn-primary">確定</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
<!-- CSV出力モーダル -->
<div class="modal fade" id="csvTableModal">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header flex-column">
                <h1 class="modal-title fs-5">勤怠実績表出力</h1> 
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                <p>出力したい社員を選択して「出力」ボタンを押してください</p>
            </div>

            <div class="modal-body">
                <form action="{{ route('labor.timecard.export_csv') }}" method="POST">
                    @csrf
                    <!-- 月選択を送信 -->
                    <input type="hidden" name="month" value="{{ $selectedMonthForInput }}">
                    @php
                        use Carbon\Carbon;
                        $currentMonth = Carbon::now()->format('Y-m-16'); // 2025-03 のような形式

                        // 今月の実績があるユーザーID一覧を取得
                        $exportedUsers = \DB::table('monthly_work_infos')
                            ->where('work_month', 'like', "{$currentMonth}%") // 今月のデータを取得
                            ->pluck('user_id') // user_idのみ取得
                            ->toArray(); // 配列化
                    @endphp

                    <div class="concern mb-3">
                        <div class="form-check form-switch concern-switch">
                            <input
                                class="form-check-input"
                                type="checkbox"
                                role="switch"
                                id="show_deemed_overtime"
                                name="show_deemed_overtime"
                                value="1"
                                checked
                            >
                            <label class="form-check-label ps-2" for="show_deemed_overtime">
                                みなし残業の計算を表示する
                            </label>
                        </div>

                    </div>
                    <ul class="list-group">
                        <label for="selectAll">
                            <li id="selectAll" class="list-group-item list-group-item-action">
                                <span>全員選択</span><i class="bi bi-check"></i>
                            </li>
                        </label>
                        @foreach ($users as $user)
                            @php
                                $isExported = in_array($user->id, $exportedUsers); // 出力済みか判定
                            @endphp
                            <li class="list-group-item list-group-item-action d-flex justify-content-between align-items-center">
                                <div>
                                    <input type="checkbox" name="user_ids[]" value="{{ $user->id }}" id="user_{{ $user->id }}">
                                    <label for="user_{{ $user->id }}">{{ $user->full_name }}</label>
                                </div>
                                @if ($isExported)
                                    <span class="badge bg-success">出力済み</span>
                                @endif
                            </li>
                        @endforeach
                    </ul>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">キャンセル</button>
                        <button type="submit" class="btn btn-primary">出力 <i class="bi bi-box-arrow-right"></i></button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<script>
    document.addEventListener("DOMContentLoaded", function () {
        const selectAllCheckbox = document.getElementById('selectAll');
        const userCheckboxes = document.querySelectorAll('input[name="user_ids[]"]');

        selectAllCheckbox.addEventListener('change', function () {
            userCheckboxes.forEach(checkbox => {
                checkbox.checked = selectAllCheckbox.checked;
            });
        });
    });
</script>
