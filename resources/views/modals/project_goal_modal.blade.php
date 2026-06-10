<div class="modal fade" id="goalModal" tabindex="-1" aria-labelledby="goalModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">

            

            <div class="modal-header">
                <h5 class="modal-title" id="goalModalLabel">目標設定</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="閉じる"></button>
            </div>
            <ul class="nav nav-tabs mb-3" id="goalTab" role="tablist">
                
                <button
                    class="nav-link active"
                    id="personal-tab"
                    data-bs-toggle="tab"
                    data-bs-target="#personal"
                    type="button"
                    role="tab"
                >
                    個人目標
                </button>

                <button
                    class="nav-link"
                    id="overall-tab"
                    data-bs-toggle="tab"
                    data-bs-target="#overall"
                    type="button"
                    role="tab"
                >
                    全体目標
                </button>

            </ul>


            <div class="tab-content" id="goalTabContent">
                <div class="modal-body">
                    <div
                        class="tab-pane fade "
                        id="overall"
                        role="tabpanel"
                        aria-labelledby="overall-tab"
                    >   
                        <form action="{{ route('order.project.goal.updateAll') }}" method="POST">
                        @csrf
                            <div class="mb-3">
                                <p>※全体の見積枚数の目標は、チームリーダーが設定してください</p>
                                <table class="table table-borderless">
                                    
                                    <tr>
                                        <th class="text-end align-middle w-30">目標設定月</th>
                                        <td class="d-flex align-middle w-100">
                                            <input 
                                                type="month" 
                                                name="overall_target_month"
                                                class="form-control w-100 f-month"
                                                value=""
                                            >
                                        </td>
                                    </tr>
                                    <tr>
                                        <td class="w-50">
                                            <span class="fw-bold">全体案件数合計：</span><br>
                                            <span class="d-flex justify-content-between align-items-center"><input class="form-control text-end" type="text" name="overall_target_count" id="total_project_count">件</span>
                                        </td>
                                        <td class="w-50">
                                            <span class="fw-bold">全体見積金額合計：</span><br>
                                            <span class="d-flex justify-content-between align-items-center"><input class="form-control text-end" type="text" name="overall_target_amount" id="total_estimate_money"> 円</span>
                                        </td>
                                    </tr>
                                    <tr>
                                        <td colspan="2">
                                            <div class="d-flex align-items-start mb-3">
                                                <div class="d-flex flex-column w-40" >
                                                    <input type="hidden" name="selected_user_ids" id="selected_user_ids" value="">
                                                    <label for="edit_select_user" class="form-label small" style="margin-bottom: 2px;">選択されたユーザー:<span style="color:red;">*</span></label>
                                                    <select name="select_user[]" id="edit_select_user" class="form-select" size="5" multiple>
                                                        @php
                                                            $selected_ids = old('select_user', $selected_user_ids ?? []);
                                                            $project_users = DB::table('users')
                                                                ->where('users.is_active', 1)
                                                                ->where('auth_project', 1)
                                                                ->whereNull('users.deleted_at')
                                                                ->select('users.*')
                                                                ->distinct()
                                                                ->orderBy('users.id')
                                                                ->get();



                                                        @endphp
                                                        @foreach($project_users as $user)
                                                            @if(in_array($user->id, old('select_user', $selected_user_ids ?? [])))
                                                                <option value="{{ $user->id }}" selected>
                                                                    {{ $user->last_name }} {{ $user->first_name }}
                                                                </option>
                                                            @endif
                                                        @endforeach
                                                    </select>
                                                    <div id="targets_container"></div>
                                                </div>
                                                <div class="d-flex flex-column gap-2 ms-4 align-self-center">
                                                    <button type="button" id="edit_all_right" class="btn btn-sm btn-outline-secondary fw-bold">>></button>
                                                    <button type="button" id="edit_right" class="btn btn-sm btn-outline-secondary fw-bold">></button>
                                                    <button type="button" id="edit_left" class="btn btn-sm btn-outline-secondary fw-bold"><</button>
                                                    <button type="button" id="edit_all_left" class="btn btn-sm btn-outline-secondary fw-bold"><<</button>
                                                </div>

                                                <div class="d-flex flex-column ms-4 w-40">
                                                    <label for="edit_unselect_user" class="form-label small" style="margin-bottom: 2px;">選択されていないユーザー:</label>
                                                    @if(!session('modal_reopen'))
                                                        <select name="unselect_user[]" id="edit_unselect_user" class="form-select" size="5" multiple>
                                                            @foreach($project_users as $user)
                                                                <option value="{{ $user->id }}" data-department="{{ $user->department_id }}">
                                                                    {{ $user->last_name }} {{ $user->first_name }}
                                                                </option>
                                                            @endforeach
                                                        </select>
                                                    @else
                                                        <select name="unselect_user[]" id="edit_unselect_user" class="form-select" size="5" multiple>
                                                            @php
                                                                $selected_ids = old('select_user', $selected_user_ids ?? []);
                                                                $unselected_ids = old('unselect_user');
                                                            @endphp

                                                            @foreach($project_users as $user)

                                                                {{-- 送信後の戻りの場合 old() に従う --}}
                                                                @if(session('modal_reopen') && is_array($unselected_ids))
                                                                    @if(in_array($user->id, $unselected_ids))
                                                                        <option value="{{ $user->id }}" data-department="{{ $user->department_id }}">
                                                                            {{ $user->last_name }} {{ $user->first_name }}
                                                                        </option>
                                                                    @endif

                                                                {{-- 通常は「選択済以外」を未選択に入れる --}}
                                                                @else
                                                                    @if(!in_array($user->id, $selected_ids))
                                                                        <option value="{{ $user->id }}" data-department="{{ $user->department_id }}">
                                                                            {{ $user->last_name }} {{ $user->first_name }}
                                                                        </option>
                                                                    @endif
                                                                @endif
                                                            @endforeach
                                                        </select>
                                                    @endif
                                                </div>
                                            </div>
                                        </td>
                                    </tr>
                                    <tr>
                                        <th class="text-end align-middle w-30">目標案件枚数（1人あたり）</th>
                                        <td class="d-flex align-middle w-100">
                                            <span class="w-100 text-end" id="per_project_count">0</span>
                                            <span class="d-flex justify-content-between align-items-center px-2">枚</span>
                                        </td>
                                    </tr>
                                    <tr>
                                        <th class="text-end align-middle w-30">目標金額（1人あたり）</th>
                                        <td class="d-flex align-middle w-100">
                                            <span class="w-100 text-end" id="per_estimate_money">0</span>
                                            <span class="d-flex justify-content-between align-items-center px-2">円</span>
                                        </td>
                                    </tr>
                                </table>
                                <div class="d-flex justify-content-end p-3 gap-2">
                                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">キャンセル</button>
                                    <button type="submit" class="btn btn-primary">保存する</button>
                                </div>
                            </div>
                        </form>
                    </div>
                    <div
                        class="tab-pane fade show active"
                        id="personal"
                        role="tabpanel"
                        aria-labelledby="personal-tab"
                    >
                        <form action="{{ route('order.project.goal.update') }}" method="POST">
                        @csrf
                            <div class="mb-3">
                                <p>※個人の見積枚数の目標を設定してください</p>
                                <table class="table table-borderless">
                                    <tr>
                                        <th class="text-end align-middle w-30">ユーザー</th>
                                        <td class="d-flex align-middle w-100">
                                            <select name="user_id" class="form-select w-100">
                                                <option value="">選択してください</option>

                                                @foreach ($project_users as $user)
                                                    <option value="{{ $user->id }}"
                                                        @selected($user->id === auth()->id())
                                                    >
                                                        {{ $user->last_name }} {{ $user->first_name }}
                                                    </option>
                                                @endforeach
                                            </select>

                                        </td>
                                    </tr>
                                    <tr>
                                        <th class="text-end align-middle w-30">目標設定月</th>
                                        <td class="d-flex align-middle w-100">
                                            <input 
                                                type="text"
                                                name="target_date"
                                                class="form-control w-100 f-month"
                                                value="{{ now()->format('Y年m月') }}"
                                            >
                                            <input type="hidden" name="target_type" value="2">
                                        </td>
                                    </tr>

                                    <tr>
                                        <input type="hidden" id="prev_estimate_target_count" value="{{ $target->target_count ?? '' }}">
                                        <input type="hidden" id="prev_estimate_target_amount" value="{{ $target->target_amount ?? '' }}">
                                        <th class="text-end align-middle w-30">目標案件枚数（個人）</th>
                                        <td class="d-flex align-middle w-100">
                                            <input 
                                                type="number" 
                                                name="target_count"
                                                class="form-control w-100"
                                                value="{{ $target->target_count ?? '' }}"
                                            >
                                            <span class="d-flex justify-content-between align-items-center px-2">枚</span>
                                        </td>
                                    </tr>
                                    <tr>
                                        <th class="text-end align-middle w-30">目標金額（個人）</th>
                                        <td class="d-flex align-middle w-100">
                                            <input 
                                                type="number" 
                                                name="target_amount"
                                                class="form-control w-100"
                                                value="{{ $target->target_amount ?? '' }}"
                                            >
                                            <span class="d-flex justify-content-between align-items-center px-2">円</span>
                                        </td>
                                    </tr>
                                    <tr>
                                        <td class="w-50">
                                            <span class="fw-bold">営業部個人案件数合計：</span><br>
                                            <span class="p-3">
                                                <span id="total_target_count">{{ $total_target_count }}</span>
                                                <span class="px-2 fw-bold" id="total_diff_count"></span>件
                                            </span>
                                        </td>
                                        <td class="w-50">
                                            <span class="fw-bold">営業部個人見積金額合計：</span><br>
                                            <span class="p-3">
                                                <span id="total_target_amount">{{ number_format($total_target_amount) }}</span>
                                                <span class="px-2 fw-bold" id="total_diff_amount"></span>円
                                            </span>
                                        </td>
                                    </tr>
                                </table>
                            </div>
                            <div class="d-flex justify-content-end p-3 gap-2">
                                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">キャンセル</button>
                                <button type="submit" class="btn btn-primary">保存する</button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
<script>
document.addEventListener('DOMContentLoaded', function () {

    const select = document.getElementById('edit_select_user');
    const container = document.getElementById('targets_container');

    function rebuildTargets(perProject, perMoney) {
        container.innerHTML = '';

        Array.from(select.options).forEach(opt => {
            const userId = opt.value;
            container.insertAdjacentHTML('beforeend', `
                <input type="hidden" name="targets[${userId}][project_count]" value="${perProject}">
                <input type="hidden" name="targets[${userId}][amount]" value="${perMoney}">
            `);
        });
    }

    function calcPerUser() {
        const totalProject = Number(
            document.getElementById('total_project_count').value.replace(/,/g, '')
        ) || 0;

        const totalMoney = Number(
            document.getElementById('total_estimate_money').value.replace(/,/g, '')
        ) || 0;

        const users = Array.from(select.options);
        if (users.length === 0) {
            document.getElementById('per_project_count').textContent = 0;
            document.getElementById('per_estimate_money').textContent = 0;
            container.innerHTML = '';
            return;
        }

        const perProject = (totalProject / users.length).toFixed(1);
        const perMoney   = Math.round(totalMoney / users.length);

        document.getElementById('per_project_count').textContent = perProject;
        document.getElementById('per_estimate_money').textContent =
            perMoney.toLocaleString();

        rebuildTargets(perProject, perMoney);
    }

    window.calcPerUser = calcPerUser;

    // 入力時
    document.getElementById('total_project_count').addEventListener('input', calcPerUser);
    document.getElementById('total_estimate_money').addEventListener('input', calcPerUser);
    select.addEventListener('change', calcPerUser);

    // ボタン操作後
    ['edit_right', 'edit_left', 'edit_all_right', 'edit_all_left'].forEach(id => {
        const btn = document.getElementById(id);
        if (btn) {
            btn.addEventListener('click', () => {
                setTimeout(calcPerUser, 0);
            });
        }
    });

    // ★ 初期表示時にも必ず生成
    calcPerUser();
});
</script>

<script>
document.addEventListener('DOMContentLoaded', function () {

    const countInput  = document.querySelector('input[name="target_count"]');
    const amountInput = document.querySelector('input[name="target_amount"]');

    const totalCountEl  = document.getElementById('total_target_count');
    const totalAmountEl = document.getElementById('total_target_amount');

    // ★ 初期表示時の合計を必ず保持する（基準値）
    let initialTotalCount =
        Number(totalCountEl.textContent.replace(/,/g, '')) || 0;

    let initialTotalAmount =
        Number(totalAmountEl.textContent.replace(/,/g, '')) || 0;

    function updateTotalOnly() {
        // 以前の個人目標（hidden から毎回取得）
        const prevCount = Number(
            document.getElementById('prev_estimate_target_count').value
        ) || 0;

        const prevAmount = Number(
            document.getElementById('prev_estimate_target_amount').value
        ) || 0;

        // 現在入力中の個人目標
        const currentCount  = Number(countInput.value) || 0;
        const currentAmount = Number(amountInput.value) || 0;

        // ★ 必ず「初期合計」から再計算する
        const newTotalCount =
            initialTotalCount - prevCount + currentCount;

        const newTotalAmount =
            initialTotalAmount - prevAmount + currentAmount;

        // 表示更新（計算後の値のみ）
        totalCountEl.textContent = newTotalCount.toLocaleString();
        totalAmountEl.textContent = newTotalAmount.toLocaleString();
    }

    // 入力時に再計算
    countInput.addEventListener('input', updateTotalOnly);
    amountInput.addEventListener('input', updateTotalOnly);
    
    const modalEl = document.getElementById('goalModal'); // ← モーダルID
    if (modalEl) {
        modalEl.addEventListener('shown.bs.modal', function () {
            updateTotalOnly();
        });
    }

    // ===== fetch 等で合計が変わった場合に呼び出す用 =====
    // window.updateInitialTotal = function (count, amount) {
    //     initialTotalCount  = Number(count)  || 0;
    //     initialTotalAmount = Number(amount) || 0;
    //     updateTotalOnly();
    // };

});
</script>


</script>
<script>
function fetchProjectTarget() {
    const userId     = document.querySelector('[name="user_id"]').value;
    const monthValue = document.querySelector('[name="target_date"]').value;
    const targetType = document.querySelector('[name="target_type"]').value;

    let formattedMonth = '';

    const match = monthValue.match(/(\d{4})年(\d{1,2})月/);
    if (match) {
        const year = match[1];
        const month = match[2].padStart(2, '0');
        formattedMonth = `${year}-${month}-01`;
    }

    if (!userId || !formattedMonth) return;

    const targetDate = formattedMonth ;

    fetch(`/order/project/list/get?user_id=${userId}&target_type=${targetType}&target_date=${targetDate}`)
        .then(res => res.json())
        .then(data => {

            // ▼ input 要素を取得
            const countInput  = document.querySelector('[name="target_count"]');
            const amountInput = document.querySelector('[name="target_amount"]');

            // ▼ DBにデータがあればセット、無ければ空 or 0
            if (countInput) {
                countInput.value = data.target_count ?? '';
            }

            if (amountInput) {
                amountInput.value = data.target_amount ?? '';
            }

            // ▼ 以前の値（差分計算用）も更新したい場合
            const prevCount  = document.getElementById('prev_estimate_target_count');
            const prevAmount = document.getElementById('prev_estimate_target_amount');

            if (prevCount) {
                prevCount.value = data.target_count ?? '';
            }
            if (prevAmount) {
                prevAmount.value = data.target_amount ?? '';
            }
          // ===== 全ユーザー合計 =====
            const totalCountEl  = document.getElementById('total_target_count');
            const totalAmountEl = document.getElementById('total_target_amount');

            if (totalCountEl) {
                totalCountEl.textContent = data.total_count.toLocaleString();
            }

            if (totalAmountEl) {
                totalAmountEl.textContent = data.total_amount.toLocaleString();
            }
        });;
}

// 変更時に再取得
document.querySelector('[name="user_id"]').addEventListener('change', fetchProjectTarget);
document.querySelector('[name="target_date"]').addEventListener('change', fetchProjectTarget);

// 初期表示
fetchProjectTarget();
</script>

<script>
function fetchOverallTarget(modal) {

    const monthInput  = modal.querySelector('input[name="overall_target_month"]');
    const countInput  = modal.querySelector('#total_project_count');
    const amountInput = modal.querySelector('#total_estimate_money');

    const selectBox   = document.getElementById('edit_select_user');
    const unselectBox = document.getElementById('edit_unselect_user');

    if (!monthInput) return;

    // ▼ 月を正規化する関数
    function normalizeMonth(monthText) {
        if (!monthText) return '';

        const match = monthText.match(/(\d{4})年\s*(\d{1,2})月/);
        if (!match) return '';

        const year  = match[1];
        const month = match[2].padStart(2, '0');

        return `${year}-${month}-01`;
    }

    // ▼ 入力値を取得して変換
    const targetDate = normalizeMonth(monthInput.value);

    if (!targetDate) {
        countInput.value  = '';
        amountInput.value = '';
        return;
    }

    // ▼ API 呼び出し
    fetch(`{{ route('order.project.list.overall') }}?month=${targetDate}`)
        .then(res => res.json())
        .then(data => {

            if (!data) {
                countInput.value  = '';
                amountInput.value = '';
                return;
            }

            // ▼ 全体目標を反映
            countInput.value  = data.target_count ?? '';
            amountInput.value = data.target_amount ?? '';

            // ▼ ★ target_type = 1 のユーザーを自動選択
            if (Array.isArray(data.user_ids)) {

                // 一旦すべて未選択側へ戻す
                [...selectBox.options].forEach(opt => {
                    opt.selected = false;
                    unselectBox.appendChild(opt);
                });

                // DBに存在する user_id を選択済みにする
                data.user_ids.forEach(userId => {

                    const option = [...unselectBox.options]
                        .find(opt => opt.value == userId);

                    if (option) {
                        option.selected = true;
                        selectBox.appendChild(option);
                    }
                });

                // ▼ 人数割り・hidden再生成を再実行
                setTimeout(() => {
                    if (typeof window.calcPerUser === 'function') {
                        window.calcPerUser();
                    }
                }, 0);
            }
        })
        .catch(() => {
            countInput.value  = '';
            amountInput.value = '';
        });
}
</script>
<script>
document.addEventListener('shown.bs.modal', function (event) {

    const modal = event.target;
    const monthInput = modal.querySelector('input[name="overall_target_month"]');

    if (!monthInput) return;

    // ▼ 初期表示（個人目標の fetchProjectTarget() と同じ役割）
    fetchOverallTarget(modal);

    // ▼ 月変更時
    monthInput.addEventListener('change', function () {
        fetchOverallTarget(modal);
    });
});
</script>




