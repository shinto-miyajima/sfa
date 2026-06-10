<div class="dropdown bg-primary">
    <button class="btn btn-primary btn-sm dropdown-toggle" type="button" data-bs-toggle="dropdown" aria-expanded="false">
        絞り込み検索
    </button>
    <ul class="dropdown-menu dropdown-menu-end p-3" style="width: 300px;">
        <li class="mb-2">勤務日<input type="date" class="form-control"></li>
        <li class="mb-2">送信日時<input type="date" class="form-control"></li>
        <li class="mb-2">
            ユーザー
            <select class="form-select">
                <option>-</option>
                <option>ユーザー１</option>
                <option>ユーザー２</option>
                <option>ユーザー３</option>
                <option>ユーザー４</option>
            </select>
        </li>
        <li class="mb-2">
            部署
            <select class="form-select">
                <option>-</option>
                <option>BS営業部</option>
                <option>SS技術部</option>
            </select>
        </li>
        <li class="mb-2">
            <div>状態</div>
            <div class="form-check form-check-inline">
                <input type="checkbox" class="form-check-input" id="daily_state_check2">
                <label class="form-check-label" for="daily_state_check2">未承認</label>
            </div>
            <div class="form-check form-check-inline">
                <input type="checkbox" class="form-check-input" id="daily_state_check3">
                <label class="form-check-label" for="daily_state_check3">承認済み</label>
            </div>
        </li>
        <li><hr class="dropdown-divider"></li>
        <li class="d-flex justify-content-end">
            <button class="btn btn-secondary">クリア</button>
            <button class="btn btn-primary ms-3">検索</button>
        </li>
    </ul>
</div>