<div class="modal fade" id="searchModal">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="searchModal">絞り込み検索</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>

            <div class="modal-body">
                <table class="table table-borderless">
                <tr>
					<th class="text-end align-middle w-40">状態</th>
					<td class="align-middle w-60">
                        <select class="form-control">
                            <option>下書き</option><option>承認待ち</option><option>承認済み</option>
                        </select>
                    </td>
				</tr>
                <tr>
					<th class="text-end align-middle w-40">勤務日</th>
					<td class="align-middle w-60"><input type="date" class="form-control"></td>
				</tr>
                <tr>
					<th class="text-end align-middle w-40">出勤</th>
					<td class="align-middle w-60"><input type="time" class="form-control"></td>
				</tr>
                <tr>
					<th class="text-end align-middle w-40">退勤</th>
					<td class="align-middle w-60"><input type="time" class="form-control"></td>
				</tr>
                <tr>
					<th class="text-end align-middle w-40">勤務時間</th>
					<td class="align-middle w-60"><input type="time" class="form-control"></td>
				</tr>
                <tr>
					<th class="text-end align-middle w-40">送信日</th>
					<td class="align-middle w-60"><input type="date" class="form-control"></td>
				</tr>
                <tr>
					<th class="text-end align-middle w-40">コメント</th>
					<td class="align-middle w-60"><textarea class="form-control"></textarea></td>
				</tr>
                </table>
            </div>

            <div class="modal-footer">
                <button type="button" class="btn btn-danger" data-bs-dismiss="modal">キャンセル</button>
                <button type="button" class="btn btn-primary">検索</button>
            </div>
        </div>
    </div>
</div>

<!-- 残業申請モーダル overtimeModal -->
<div class="modal fade" id="overtimeModal">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h1 class="modal-title fs-5" id="overtimeModal">残業を申し込む</h1>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>

            <div class="modal-body">
                <table class="table table-borderless">
                <tr>
					<th class="text-end align-middle w-40">日付</th>
					<td class="align-middle w-60"><input type="date" value="<?= date('Y-m-d') ?>" class="form-control"></td>
				</tr>
                <tr>
					<th class="text-end align-middle w-40">時間割</th>
					<td class="align-middle w-60"><p>営業時間　07:30-22:00</p></td>
				</tr>
                <tr>
					<th class="text-end align-middle w-40">開始時間</th>
					<td class="align-middle w-60"><input type="time" class="form-control" min="07:30" max="08:30"></td>
				</tr>
                <tr>
					<th class="text-end align-middle w-40">終了時間</th>
					<td class="align-middle w-60"><input type="time" class="form-control"></td>
				</tr>
                <tr>
					<th class="text-end align-middle w-40">理由</th>
					<td class="align-middle w-60"><textarea class="form-control"></textarea></td>
				</tr>
                </table>
            </div>

            <div class="modal-footer">
                <button type="button" class="btn btn-danger" data-bs-dismiss="modal">キャンセル</button>
                <button type="button" class="btn btn-primary">申し込み</button>
            </div>
        </div>
    </div>
</div>

<!-- 休暇申請モーダル leaveModal -->
<div class="modal fade" id="leaveModal">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h1 class="modal-title fs-5" id="leaveModal">休暇を申し込む</h1>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>

            <div class="modal-body">
                <table class="table table-borderless">
                <tr>
					<th class="text-end align-middle w-40">無給休暇など</th>
					<td class="align-middle w-60"><input type="checkbox"></td>
				</tr>
                <tr>
					<th class="text-end align-middle w-40">休暇</th>
					<td class="align-middle w-60">
                        <button type="button" class="btn btn-primary btn-sm">一日休暇</button>
                        <button type="button" class="btn btn-primary btn-sm">時間休暇</button>
                    </td>
				</tr>

                <tr id="leaveType_1">
					<th class="text-end align-middle w-40">休暇タイプ</th>
					<td class="align-middle w-60">
                        <select>
                            <option></option>
                            <option>有給休暇</option>
                            <option>BD有給休暇</option>
                            <option>Ref有給休暇</option>
                        </select>
                    </td>
				</tr>
                <tr id="leaveType_1">
					<th class="text-end align-middle w-40">日付</th>
					<td class="align-middle w-60">
                        <input type="radio" name="day" checked>日付を選択
                        <input type="radio" name="day">範囲を選択
                        <input type="date">
                    </td>
				</tr>

                <tr id="leaveType_2" class="collapse">
					<th class="text-end align-middle w-40">休暇タイプ</th>
					<td class="align-middle w-60">
                        <select>
                            <option></option>
                            <option>時間有給</option>
                        </select>
                    </td>
				</tr>
                <tr id="leaveType_2" class="collapse">
					<th class="text-end align-middle w-40">日付</th>
					<td class="align-middle w-60">
                        <input type="radio" name="day">日付を選択
                        <input type="radio" name="day">範囲を選択
                        <input type="date">
                    </td>
				</tr>

                <tr>
					<th class="text-end align-middle w-40">備考</th>
					<td class="align-middle w-60"><textarea class="form-control"></textarea></td>
				</tr>
                </table>
            </div>

            <div class="modal-footer">
                <button type="button" class="btn btn-danger" data-bs-dismiss="modal">キャンセル</button>
                <button type="button" class="btn btn-primary">申し込み</button>
            </div>
        </div>
    </div>
</div>