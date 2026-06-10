<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;
use Illuminate\Support\Facades\Log;

class CopyProjectTargetForNewMonth extends Command
{
    protected $signature = 'project-target:copy-monthly';
    protected $description = '前月の project_target を月初に自動コピーする';

    public function handle()
    {

        Log::info('project-target copy START', [
            'month' => now()->format('Y-m'),
        ]);

        DB::beginTransaction();

        try {
            $thisMonth = Carbon::now()->startOfMonth();
            $prevMonth = $thisMonth->copy()->subMonth();

            // 対象：前月のデータ
            $prevTargets = DB::table('project_target')
                ->whereDate('target_date', $prevMonth)
                ->whereNull('deleted_at')
                ->get();

            foreach ($prevTargets as $target) {

                // すでに当月データがあればスキップ
                $exists = DB::table('project_target')
                    ->where('user_id', $target->user_id)
                    ->where('target_type', $target->target_type)
                    ->whereDate('target_date', $thisMonth)
                    ->whereNull('deleted_at')
                    ->exists();

                if ($exists) {
                    continue;
                }

                DB::table('project_target')->insert([
                    'user_id'        => $target->user_id,
                    'target_type'    => $target->target_type,
                    'target_date'    => $thisMonth->format('Y-m-01'),
                    'target_count'   => $target->target_count,
                    'target_amount'  => $target->target_amount,
                    'created_at'     => now(),
                    'updated_at'     => now(),
                ]);

                Log::info('project-target copied', [
                    'user_id' => $target->user_id,
                    'type'    => $target->target_type,
                ]);
            }

            DB::commit();
            $this->info('project_target を前月コピーしました');

        } catch (\Throwable $e) {
            DB::rollBack();
            $this->error($e->getMessage());
        }
    }
}
