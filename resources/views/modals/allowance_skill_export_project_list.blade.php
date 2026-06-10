@php
    $projects = collect($projects ?? collect());
    $selectedProjectIds = collect($selectedProjectIds ?? $projects->pluck('id')->all())
        ->map(static fn ($value) => (string) $value)
        ->all();
@endphp

@forelse($projects as $project)
    @php
        $isHighlighted = ($project->kubun ?? '-') !== '-';
    @endphp

    <div class="form-check mb-1">
        <input
            class="form-check-input skill-export-project-check"
            type="checkbox"
            name="project_ids[]"
            id="skill_export_project_{{ $project->id }}"
            value="{{ $project->id }}"
            @checked(in_array((string) $project->id, $selectedProjectIds, true))
        >
        <label
            class="form-check-label w-100 @if($isHighlighted) bg-danger-subtle border border-danger rounded px-1 @endif"
            for="skill_export_project_{{ $project->id }}"
        >
            <span class="d-flex justify-content-between gap-2">
                <span>{{ $project->project_name }}</span>
                <span class="text-muted text-nowrap">{{ $project->customer_name ?? '-' }}</span>
            </span>
        </label>
    </div>
@empty
    <div class="text-muted small">表示できる案件がありません。</div>
@endforelse
