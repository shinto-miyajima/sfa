<div class="modal fade" id="overtimeModal">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title fw-bold" id="overtimeModal">残業申請</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form method="post" action="{{ route('overtime_request.store') }}">
                @csrf
                <input type="hidden" name="user_id" value="{{ $login_user->id }}">
                <input type="hidden" name="state" value="0">

                <div class="modal-body">
                    <table class="table table-borderless">
                    <tr>
                        <th class="text-end align-middle w-40">ユーザー名</th>
                        <td class="align-middle w-60">{{ $login_user->last_name }}{{ $login_user->first_name }}</td>
                    </tr>
                    <tr>
                        <th class="text-end align-middle w-40">申請日</th>
                        <td class="align-middle w-60">
                            <input type="text" name="overtime_date" class="form-control f-date" value="{{ old('overtime_date') }}">
                        </td>
                    </tr>
                    <tr>
                        <th class="text-end align-middle w-40">開始時間</th>
                        <td class="align-middle w-60">
                            <input type="text" name="overtime_start" class="form-control f-time" value="{{ old('overtime_start') }}">
                        </td>
                    </tr>
                    <tr>
                        <th class="text-end align-middle w-40">終了時間</th>
                        <td class="align-middle w-60">
                            <input type="text" name="overtime_end" class="form-control f-time" value="{{ old('overtime_end') }}">
                        </td>
                    </tr>
                    <tr>
                        <th class="text-end align-middle w-40">理由</th>
                        <td class="align-middle w-60"><textarea name="note" class="note form-control">{{ old('note') }}</textarea></td>
                    </tr>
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

<!-- 残業登録 -->
<div class="modal fade" id="overtimeRegModal">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <div>
                    <h1 class="modal-title fs-5" id="overtimeRegModal">残業管理者登録</h1>
                    <div>※承認を飛ばして登録する</div>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>

            <form method="POST" action="{{ route('labor.overtime.registration') }}">
                @csrf
                <!-- フォームの内容 -->
                <div class="modal-body">
                    <table class="table table-borderless">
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
                        <tr>
                            <th class="text-end align-middle w-40">日付</th>
                            <td class="align-middle w-60">
                                <input type="date" name="overtime_start_at" value="<?= date('Y-m-d') ?>" class="form-control f-date">
                            </td>
                        </tr>
                        <tr>
                            <th class="text-end align-middle w-40">開始時間</th>
                            <td class="align-middle w-60">
                                <input type="time" name="overtime_start_time" class="form-control f-time">
                            </td>
                        </tr>
                        <tr>
                            <th class="text-end align-middle w-40">終了時間</th>
                            <td class="align-middle w-60">
                                <input type="time" name="overtime_end_time" class="form-control f-time">
                            </td>
                        </tr>
                        <tr>
                            <th class="text-end align-middle w-40">理由</th>
                            <td class="align-middle w-60">
                                <textarea name="note" class="form-control"></textarea>
                            </td>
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


<!-- 承認待ち編集 -->
<script>
document.addEventListener('DOMContentLoaded', function () {
    const editModal = document.getElementById('editModal');

    if (editModal) {
        editModal.addEventListener('show.bs.modal', function (event) {
            const button = event.relatedTarget;

            if (button) {
                const requestId = button.getAttribute('data-id');
                const start = button.getAttribute('data-start');
                const end = button.getAttribute('data-end');
                const note = button.getAttribute('data-note');

                if (start) {
                    const startDateTime = new Date(start);
                    document.getElementById('editStartDate').value = startDateTime.toISOString().slice(0, 10); // 日付部分
                    document.getElementById('editStartTime').value = startDateTime.toTimeString().slice(0, 5); // 時刻部分
                }

                if (end) {
                    const endDateTime = new Date(end);
                    document.getElementById('editEndTime').value = endDateTime.toTimeString().slice(0, 5);
                }

                document.getElementById('editNote').value = note || '';
                document.getElementById('editRequestId').value = requestId;
            }
        });
    }
});
</script>
<div class="modal fade" id="editModal" tabindex="-1" aria-labelledby="editModalLabel" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="editModalLabel">残業申請編集</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <form id="editForm">
                <div class="modal-body">
                    <table class="table table-borderless">
                    <tr>
                        <th class="text-end align-middle w-40">日付</th>
                        <td class="align-middle w-60">
                            <input type="date" name="overtime_edit_start_at" id="editStartDate" value="<?= date('Y-m-d') ?>" class="form-control f-date">
                        </td>
                    </tr>
                    <tr>
                        <th class="text-end align-middle w-40">開始時間</th>
                        <td class="align-middle w-60">
                            <input type="time" name="overtime_edit_start_time" id="editStartTime" class="form-control f-time">
                        </td>
                    </tr>
                    <tr>
                        <th class="text-end align-middle w-40">終了時間</th>
                        <td class="align-middle w-60">
                            <input type="time" name="overtime_edit_end_time" id="editEndTime" class="form-control f-time">
                        </td>
                    </tr>

                        <tr>
                            <th class="text-end align-middle w-40">理由</th>
                            <td class="align-middle w-60">
                                <textarea name="note" id="editNote" class="form-control"></textarea>
                            </td>
                        </tr>
                        <input type="hidden" id="editRequestId" name="id">
                    </table>
                </div>
                </form>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">閉じる</button>
                <button type="button" class="btn btn-primary saveChanges"data-action="overtime">修正する</button>
            </div>
        </div>
    </div>
</div>