@php
    $projects = collect($projects ?? collect());
    // 16日以降は翌月を初期表示にする。
    $defaultMonth = now()->day >= 16
        ? now()->copy()->addMonthNoOverflow()->format('Y-m')
        : now()->format('Y-m');
    $month = $month ?? $defaultMonth;
    $selectedProjectIds = collect($selectedProjectIds ?? $projects->pluck('id')->all())
        ->map(static fn ($value) => (string) $value)
        ->all();
@endphp

<div class="modal fade" id="skillExportModal" tabindex="-1" aria-labelledby="skillExportModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title fw-bold" id="skillExportModalLabel">技術職能率手当出力</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="閉じる"></button>
            </div>
            <div class="modal-body">
                <form method="GET" action="{{ route('admin.allowance_skill.export') }}" id="skillExportForm">
                    <input type="hidden" name="active_tab" value="skill">
                    <div class="mb-3">
                        <label for="skill_export_month" class="form-label small mb-1">月選択</label>
                        <input
                            type="text"
                            name="month"
                            id="skill_export_month"
                            class="f-month-target form-control form-control-sm"
                            value="{{ $month }}"
                        >
                    </div>

                    <div class="mb-3">
                        <div class="d-flex align-items-center justify-content-between gap-2 flex-wrap mb-2">
                            <label class="form-label small mb-0">出力する案件</label>
                            <div class="d-flex align-items-center gap-3">
                                <div class="d-flex align-items-center gap-2 small text-muted">
                                    <span class="d-inline-block border border-danger bg-danger-subtle rounded" style="width: 18px; height: 14px;"></span>
                                    <span>支給条件に達成している案件</span>
                                </div>
                                <div class="form-check m-0 p-0 ps-3 d-flex align-items-center gap-1">
                                    <input class="form-check-input" type="checkbox" id="skill_export_select_all" checked>
                                    <label class="form-check-label small fw-medium" for="skill_export_select_all">全選択</label>
                                </div>
                            </div>
                        </div>

                        <div
                            class="border rounded p-2"
                            id="skill_export_project_list"
                            style="max-height: 260px; overflow-y: auto;"
                        >
                            @include('modals.allowance_skill_export_project_list', [
                                'projects' => $projects,
                                'selectedProjectIds' => $selectedProjectIds,
                            ])
                        </div>
                    </div>

                    <div class="d-flex justify-content-end gap-2 mt-4">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">キャンセル</button>
                        <button type="submit" class="btn btn-success">出力する</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const form = document.getElementById('skillExportForm');
    if (!form) {
        return;
    }

    const selectAll = form.querySelector('#skill_export_select_all');
    const monthInput = form.querySelector('#skill_export_month');
    const projectList = form.querySelector('#skill_export_project_list');
    const projectsUrl = @json(route('admin.allowance_skill.projects'));

    if (!selectAll || !monthInput || !projectList) {
        return;
    }

    const getProjectChecks = () => Array.from(form.querySelectorAll('.skill-export-project-check'));

    const syncSelectAll = () => {
        const projectChecks = getProjectChecks();
        if (projectChecks.length === 0) {
            selectAll.checked = false;
            selectAll.indeterminate = false;
            return;
        }

        const checkedCount = projectChecks.filter((checkbox) => checkbox.checked).length;
        selectAll.checked = checkedCount === projectChecks.length;
        selectAll.indeterminate = checkedCount > 0 && checkedCount < projectChecks.length;
    };

    const setAllProjectChecks = (checked) => {
        getProjectChecks().forEach((checkbox) => {
            checkbox.checked = checked;
        });
        selectAll.indeterminate = false;
        syncSelectAll();
    };

    form.addEventListener('change', (event) => {
        if (event.target === selectAll) {
            setAllProjectChecks(selectAll.checked);
            return;
        }

        if (event.target.classList.contains('skill-export-project-check')) {
            syncSelectAll();
        }
    });

    monthInput.addEventListener('change', async () => {
        const params = new URLSearchParams({
            month: monthInput.value,
        });

        projectList.style.opacity = '0.6';

        try {
            const response = await fetch(`${projectsUrl}?${params.toString()}`, {
                headers: {
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                },
            });

            if (!response.ok) {
                throw new Error(`HTTP ${response.status}`);
            }

            const data = await response.json();
            projectList.innerHTML = data.html ?? '';
            if (data.month) {
                monthInput.value = data.month;
            }
            syncSelectAll();
        } catch (error) {
            console.error(error);
            projectList.innerHTML = '<div class="text-danger small">案件一覧の更新に失敗しました。</div>';
            selectAll.checked = false;
            selectAll.indeterminate = false;
        } finally {
            projectList.style.opacity = '';
        }
    });

    syncSelectAll();
});
</script>
