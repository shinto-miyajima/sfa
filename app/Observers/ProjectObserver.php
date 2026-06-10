<?php

namespace App\Observers;

// use App\Models\Project;
// use App\Models\UpdateLog;
// use Illuminate\Support\Facades\Auth;

class ProjectObserver
{
    /**
     * Handle the Project "created" event.
     */
    public function created(Project $project): void
    {
        //
    }

    /**
     * Handle the Project "updated" event.
     */
    public function updated(Project $project): void
    {
        //
    }

    //プロジェクトテーブルの変更ログ
    // public function updating(Project $project): void
    // {
    //     if ($project->isDirty('scheduled_delivery')){
    //         UpdateLog::create([
    //             'table_name' => 'projects',
    //             'record_id' => $project->id,
    //             'before_data' => json_encode([
    //                 'project_name' => $project->getOriginal('project_name'),
    //                 'scheduled_delivery' => $project->getOriginal('scheduled_delivery'),
    //             ], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT),
    //             'after_data' => json_encode([
    //                 'project_name' => $project->project_name,
    //                 'scheduled_delivery' => $project->scheduled_delivery,
    //             ], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT),
    //             'updated_by' => Auth::id(),
    //         ]);
    //     }
    // }

    /**
     * Handle the Project "deleted" event.
     */
    public function deleted(Project $project): void
    {
        //
    }

    /**
     * Handle the Project "restored" event.
     */
    public function restored(Project $project): void
    {
        //
    }

    /**
     * Handle the Project "force deleted" event.
     */
    public function forceDeleted(Project $project): void
    {
        //
    }
}
