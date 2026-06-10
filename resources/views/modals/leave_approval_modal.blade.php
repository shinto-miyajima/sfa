<div class="modal fade" id="leaveApprovalModal">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h1 class="modal-title fw-bold fs-5">休暇承認</h1>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form method="post" action="{{ route('leave_approval.store') }}">
                @csrf
                <input type="hidden" name="id" id="leave-approval-id">
                <input type="hidden" name="confirmed" id="leave-approval-confirmed">
                <input type="hidden" name="auth_type_id" id="leave-approval-auth-type-id">
                <input type="hidden" name="active_tab" id="active_tab" value="tab-4">

                <div class="modal-body">
                    <table class="table table-borderless">
                    <tr>
                        <th class="text-end align-middle w-40">申請者</th>
                        <td class="align-middle w-60"><input type="text" id="leave-approval-name" class="form-control" readonly></td>
                    </tr>
                    <tr>
                        <th class="text-end align-middle w-40">所属部署</th>
                        <td class="align-middle w-60"><input type="text" id="leave-approval-department" class="form-control" readonly></td>
                    </tr>
                    <tr>
                        <th class="text-end align-middle w-40">取得内容</th>
                        <td class="align-middle w-60"><input type="text" id="leave-approval-leave-type" class="form-control" readonly></td>
                    </tr>
                    <tr>
                        <th class="text-end align-middle w-40">開始日時</th>
                        <td class="align-middle w-60"><input type="text" id="leave-approval-start-at" class="form-control" readonly></td>
                    </tr>
                    <tr>
                        <th class="text-end align-middle w-40">終了日時</th>
                        <td class="align-middle w-60"><input type="text" id="leave-approval-end-at" class="form-control" readonly></td>
                    </tr>
                    <tr>
                        <th class="text-end align-middle w-40">理由</th>
                        <td class="align-middle w-60"><textarea id="leave-approval-note" class="note form-control" readonly></textarea></td>
                    </tr>
                    </table>
                </div>
                <div class="modal-footer d-flex justify-content-end">
                    {{-- <button type="submit" name="state" value="2" class="btn btn-warning">承認を取り消す</button> --}}
                    <div>
                        <button type="button" class="btn btn-secondary mx-1" data-bs-dismiss="modal">キャンセル</button>
                        <button type="submit" class="btn btn-primary">承認する</button>
                    </div>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- 承認取消モーダル（共通） -->
<div class="modal fade" id="approvalCancelModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">

            <div class="modal-header">
                <h5 class="modal-title">承認取消の確認</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>

            <form method="POST" action="{{ route('daily.approval.del') }}">
                @csrf

                <div class="modal-body">

                    <p class="fw-bold">
                        本当に承認を取り消しますか？<br>
                        承認が取り消されると、再度承認が必要になります。
                    </p>

                    <input type="hidden" name="schedule_id" id="cancel_schedule_id">
                    <input type="hidden" name="request_type" id="cancel_request_type">
                    <input type="hidden" name="auth_type_id" id="cancel_auth_type_id">
                    <input type="hidden" name="active_tab" id="active_tab" value="tab-4">

                </div>

                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">戻る</button>
                    <button type="submit" class="btn btn-danger">承認を取り消す</button>
                </div>
            </form>

        </div>
    </div>
</div>
<script>
    const cancelModal = document.getElementById('approvalCancelModal');

    cancelModal.addEventListener('show.bs.modal', function (event) {
        const button = event.relatedTarget;

        const scheduleId = button.getAttribute('data-id');
        const requestType = button.getAttribute('data-request-type');
        const authTypeId = button.getAttribute('data-auth-type-id');

        // モーダル内部の input に値をセット
        document.getElementById('cancel_schedule_id').value = scheduleId;
        document.getElementById('cancel_request_type').value = requestType;
        document.getElementById('cancel_auth_type_id').value = authTypeId;
    });
</script>
