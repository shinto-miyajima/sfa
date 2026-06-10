@php
    $users = $users ?? collect();
    $month = $month ?? now()->format('Y-m');
    $selectedUserIds = collect($selectedUserIds ?? (filled($selectedUserId ?? null) ? [(int) $selectedUserId] : []))
        ->map(fn ($value) => (int) $value)
        ->filter()
        ->values()
        ->all();
@endphp

<div class="modal fade" id="salesExportModal" tabindex="-1" aria-labelledby="salesExportModalLabel" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title fw-bold" id="salesExportModalLabel">営業実績手当出力</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="閉じる"></button>
            </div>
            <div class="modal-body">
                <form method="GET" action="{{ route('admin.allowance_sales.export') }}" id="salesExportForm">
                    <div class="d-flex flex-wrap align-items-center gap-3 mb-3">
                        <div class="d-flex align-items-center gap-2">
                            <label for="sales_export_month" class="fw-bold mb-0" style="min-width: 60px;">月選択</label>
                            <input
                                type="text"
                                name="month"
                                id="sales_export_month"
                                class="f-month-target form-control form-control-sm"
                                value="{{ $month }}"
                                style="width: 120px;"
                            >
                        </div>
                        <div class="text-muted fs-90">
                            ユーザーを未選択のまま出力すると、全ユーザー分を出力します。
                        </div>
                    </div>

                    <div class="d-flex flex-column flex-md-row align-items-stretch gap-2">

                        {{-- 左：選択済 --}}
                        <div class="flex-fill" style="min-width: 0;">
                            <label for="sales_select_user" class="form-label small mb-1">選択されたユーザー</label>
                            <select name="select_user[]" id="sales_select_user"
                                class="form-select form-select-sm"
                                size="8"
                                multiple
                                style="width: 100%;">
                                @foreach($selectedUserIds as $selectedUserIdValue)
                                    @php
                                        $selectedUser = $users->firstWhere('id', $selectedUserIdValue);
                                    @endphp
                                    @if($selectedUser)
                                        <option value="{{ $selectedUser->id }}" selected>
                                            {{ $selectedUser->last_name }} {{ $selectedUser->first_name }}
                                        </option>
                                    @endif
                                @endforeach
                            </select>
                        </div>

                        {{-- 中央：ボタン --}}
                        <div class="d-flex flex-md-column flex-row justify-content-center align-items-center gap-1 px-1">
                            <button type="button" id="sales_all_left" class="btn btn-sm btn-outline-secondary px-2">>></button>
                            <button type="button" id="sales_left" class="btn btn-sm btn-outline-secondary px-2">></button>
                            <button type="button" id="sales_right" class="btn btn-sm btn-outline-secondary px-2"><</button>
                            <button type="button" id="sales_all_right" class="btn btn-sm btn-outline-secondary px-2"><<</button>
                        </div>

                        {{-- 右：未選択 --}}
                        <div class="flex-fill" style="min-width: 0;">
                            <label for="sales_unselect_user" class="form-label small mb-1">選択されていないユーザー</label>
                            <select name="unselect_user[]" id="sales_unselect_user"
                                class="form-select form-select-sm"
                                size="8"
                                multiple
                                style="width: 100%;">
                                @foreach($users as $user)
                                    @if(!in_array($user->id, $selectedUserIds, true))
                                        <option value="{{ $user->id }}">
                                            {{ $user->last_name }} {{ $user->first_name }}
                                        </option>
                                    @endif
                                @endforeach
                            </select>
                        </div>

                    </div>

                    <div class="d-flex justify-content-end gap-2 mt-4">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">キャンセル</button>
                        <button type="submit" class="btn btn-success">出力</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<script>
function initAllowanceSalesExportModal() {
    const modal = document.getElementById('salesExportModal');
    if (!modal) {
        return;
    }

    const selectBox = modal.querySelector('#sales_select_user');
    const unselectBox = modal.querySelector('#sales_unselect_user');

    const moveSelected = (from, to, moveAll = false) => {
        const options = moveAll ? Array.from(from.options) : Array.from(from.selectedOptions);

        options.forEach((option) => {
            // 選択済みの枠に入る側は selected、未選択側に戻るときは未選択にする
            option.selected = (to === selectBox);
            to.appendChild(option);
        });
    };

    // カレンダーと同じように、片側を選んだら反対側の選択を解除する
    selectBox.addEventListener('click', function () {
        Array.from(unselectBox.options).forEach((option) => {
            option.selected = false;
        });
    });

    unselectBox.addEventListener('click', function () {
        Array.from(selectBox.options).forEach((option) => {
            option.selected = false;
        });
    });

    modal.querySelector('#sales_all_right')?.addEventListener('click', function () {
        moveSelected(unselectBox, selectBox, true);
    });

    modal.querySelector('#sales_right')?.addEventListener('click', function () {
        moveSelected(unselectBox, selectBox, false);
    });

    modal.querySelector('#sales_left')?.addEventListener('click', function () {
        moveSelected(selectBox, unselectBox, false);
    });

    modal.querySelector('#sales_all_left')?.addEventListener('click', function () {
        moveSelected(selectBox, unselectBox, true);
    });

    // 選択済みの枠に入っているユーザーは、そのまま出力対象として送信する
    modal.querySelector('#salesExportForm')?.addEventListener('submit', function () {
        Array.from(selectBox.options).forEach((option) => {
            option.selected = true;
        });
    });
}

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initAllowanceSalesExportModal);
} else {
    initAllowanceSalesExportModal();
}
</script>
