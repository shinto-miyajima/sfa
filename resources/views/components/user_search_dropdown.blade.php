<div class="dropdown bg-primary no_close">
    <form method="GET" action="{{ route('admin.user_list') }}">
        <button class="btn btn-primary btn-sm dropdown-toggle" type="button" data-bs-toggle="dropdown" aria-expanded="false">
            絞り込み検索
        </button>
        <ul class="dropdown-menu dropdown-menu-end p-3" style="width: 300px;">
            <li class="mb-2">
                姓
                <input type="text" name="last_name" class="form-control">
            </li>
            <li class="mb-2">
                名
                <input type="text"  name="first_name" class="form-control">
            </li>
            <li class="mb-2">
                姓（ふりがな）
                <input type="text" name="last_name_kana" class="form-control">
            </li>
            <li class="mb-2">
                名（ふりがな）
                <input type="text"  name="first_name_kana" class="form-control">
            </li>
            <li class="mb-2">
                勤務先
                <input type="text"  name="workplace" class="form-control">
            </li>
            <li class="mb-2">
                所属部署
                <input type="text"  name="department" class="form-control">
            </li>
            <li class="mb-2">
                ユーザータイプ
                <select name="user_type" class="form-select">
                    <option></option>
                    <option value="0">管理者</option>
                    <option value="1">一般</option>
                </select>
            </li>
            <li class="mb-2">
                <div>管理者権限</div>
                <div class="form-check form-check-inline">
                    <input type="checkbox" name="auth_labor" value="1" class="form-check-input" id="auth_check1">
                    <label class="form-check-label" for="auth_check1">労務管理者</label>
                </div>
                <div class="form-check form-check-inline">
                    <input type="checkbox" name="auth_project" value="1" class="form-check-input" id="auth_check2">
                    <label class="form-check-label" for="auth_check2">受注管理者</label>
                </div>
            </li>
            <li class="mb-2">
                <div>ユーザーの状態</div>
                <div class="form-check form-check-inline">
                    <input type="radio" name="is_active" value="0" class="form-check-input" id="state_radio2">
                    <label class="form-check-label" for="state_radio2">無効ユーザー</label>
                </div>
                <div class="form-check form-check-inline">
                    <input type="radio" name="is_active" value="99" class="form-check-input" id="state_radio3">
                    <label class="form-check-label" for="state_radio3">すべてのユーザー</label>
                </div>
            </li>
            <li><hr class="dropdown-divider"></li>
            <li class="d-flex justify-content-end">
                <a href="{{ route('admin.user_list') }}" class="btn btn-secondary">クリア</a>
                <button type="submit" class="btn btn-primary ms-3">検索</button>
            </li>
        </ul>
    </form>
</div>

<script>
//ドロップダウンリスト内の入力フォーム以外をクリックしてもドロップダウンリストを閉じない
document.addEventListener('DOMContentLoaded', function() {
    document.querySelector('.no_close').addEventListener('click', function(event) {
        event.stopPropagation();
    });
});
</script>
