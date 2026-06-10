<div class="modal fade" id="overtimeApprovalModal">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h1 class="modal-title fw-bold fs-5">残業承認</h1>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form method="post" action="{{ route('overtime_approval.store') }}">
                @csrf
                <input type="hidden" name="id" id="overtime-approval-id">
                <input type="hidden" name="confirmed" id="overtime-approval-confirmed">
                <input type="hidden" name="auth_type_id" id="overtime-approval-auth-type-id">
                <input type="hidden" name="active_tab" id="active_tab" value="tab-4">

                <div class="modal-body">
                    <table class="table table-borderless">
                    <tr>
                        <th class="text-end align-middle w-40">申請者</th>
                        <td class="align-middle w-60"><input type="text" id="overtime-approval-name" class="form-control" readonly></td>
                    </tr>
                    <tr>
                        <th class="text-end align-middle w-40">所属部署</th>
                        <td class="align-middle w-60"><input type="text" id="overtime-approval-department" class="form-control" readonly></td>
                    </tr>
                    <tr>
                        <th class="text-end align-middle w-40">開始日時</th>
                        <td class="align-middle w-60"><input type="text" id="overtime-approval-start-at" class="form-control" readonly></td>
                    </tr>
                    <tr>
                        <th class="text-end align-middle w-40">終了日時</th>
                        <td class="align-middle w-60"><input type="text" id="overtime-approval-end-at" class="form-control" readonly></td>
                    </tr>
                    <tr>
                        <th class="text-end align-middle w-40">理由</th>
                        <td class="align-middle w-60"><textarea id="overtime-approval-note" class="note form-control" readonly></textarea></td>
                    </tr>
                    </table>
                </div>
                <div class="modal-footer d-flex justify-content-end">
                    <!-- <button type="submit" name="state" value="2" class="btn btn-warning">承認を取り消す</button> -->
                    <div>
                        <button type="button" class="btn btn-secondary mx-1" data-bs-dismiss="modal">キャンセル</button>
                        <button type="submit" class="btn btn-primary">承認する</button>
                    </div>
                </div>
            </form>
        </div>
    </div>
</div>