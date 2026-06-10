<div class="modal fade" id="settingApprovalModal">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title fw-bold approval_header_title"></h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>

            <form method="post" action="{{ route('setting_approval.store') }}">
                @csrf
                <input type="hidden" name="approval_title" value="" class="approval_input_title">
                <input type="hidden" name="auth_type_id" value="" class="approval_input_auth">

                <div class="modal-body">
                    <table class="table table-borderless">
                        <tr>
                            <th class="text-end align-middle w-40">勤務先</th>
                            <td class="align-middle w-60">
                                <select name="workplace" id="workplace_select" class="form-select">
                                    <option disabled selected>勤務先を選択して下さい</option>
                                    @foreach($workplaces as $val)
                                        <option value="{{ $val->id }}">{{ $val->workplace }}</option>
                                    @endforeach
                                </select>
                            </td>
                        </tr>
                        <tr>
                            <th class="text-end align-middle w-40">部署</th>
                            <td class="align-middle w-60">
                                <select name="department" id="department_select" class="form-select">
                                    <option disabled selected>所属部署を選択して下さい</option>
                                    @foreach($departments as $val)
                                        <option value="{{ $val->id }}" data-workplace-id="{{ $val->workplace_id }}">{{ $val->department }}</option>
                                    @endforeach
                                </select>
                            </td>
                        </tr>
                        <tr>
                            <th class="text-end align-middle w-40">ユーザー</th>
                            <td class="align-middle w-60">
                                <select name="users[]" id="user_select" class="form-select" multiple>
                                    <option disabled selected>追加するユーザーを選択して下さい</option>
                                    @foreach($users as $val)
                                        <option value="{{ $val->id }},{{ $val->last_name }},{{ $val->first_name }}" data-workplace-id="{{ $val->workplace_id }}" data-department-id="{{ $val->department_id }}">{{ $val->last_name }}{{ $val->first_name }}</option>
                                    @endforeach
                                </select>
                            </td>
                        </tr>
                        <tr>
                            <th></th>
                            <td class="align-middle w-60">
                                ※ユーザー選択<br>Ctrlキーを押しながら複数選択可能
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
<script>
//選択した勤務先に応じて部署を絞り込む
//選択した勤務先と部署に応じてユーザーを絞り込む
document.addEventListener('DOMContentLoaded', function () {
    const workplaceSelect = document.getElementById('workplace_select');
    const departmentSelect = document.getElementById('department_select');
    const userSelect = document.getElementById('user_select');

    // 部署オプションを保存
    const departmentOptions = Array.from(departmentSelect.options);

    // ユーザーオプションを保存
    const userOptions = Array.from(userSelect.options);

    // 勤務先変更時に部署を絞り込む
    workplaceSelect.addEventListener('change', function () {
        const selectedWorkplaceId = this.value;

        // 部署オプションをクリア
        departmentSelect.innerHTML = '';

        // 選択された勤務先に一致する部署オプションを追加
        departmentOptions.forEach(option => {
            const workplaceId = option.getAttribute('data-workplace-id');
            if (workplaceId === selectedWorkplaceId) {
                departmentSelect.appendChild(option);
            }
        });

        // 初期オプションを追加
        const defaultOption = document.createElement('option');
        defaultOption.disabled = true;
        defaultOption.selected = true;
        defaultOption.textContent = '所属部署を選択して下さい';
        departmentSelect.prepend(defaultOption);

        // 部署が絞り込まれたらユーザーのリストも再絞り込み
        filterUsers();
    });

    // 部署変更時や勤務先変更時にユーザーを絞り込む
    departmentSelect.addEventListener('change', filterUsers);

    function filterUsers() {
        const selectedWorkplaceId = workplaceSelect.value;
        const selectedDepartmentId = departmentSelect.value;

        // ユーザーオプションをクリア
        userSelect.innerHTML = '';

        // 選択された勤務先と部署に一致するユーザーオプションを追加
        userOptions.forEach(option => {
            const userWorkplaceId = option.getAttribute('data-workplace-id');
            const userDepartmentId = option.getAttribute('data-department-id');

            if (
                (!selectedWorkplaceId || userWorkplaceId === selectedWorkplaceId) &&
                (!selectedDepartmentId || userDepartmentId === selectedDepartmentId)
            ) {
                userSelect.appendChild(option);
            }
        });

        // 初期オプションを追加
        const defaultOption = document.createElement('option');
        defaultOption.disabled = true;
        defaultOption.selected = true;
        defaultOption.textContent = '追加するユーザーを選択して下さい';
        userSelect.prepend(defaultOption);
    }
});
</script>