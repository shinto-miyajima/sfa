<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('project_target', function (Blueprint $table) {
            $table->id();

            $table->foreignId('user_id')
                ->constrained('users')
                ->comment('ユーザーID');

            $table->tinyInteger('target_type')
                ->comment('種別（1: 全体 / 2: 個人）');

            $table->date('target_date')
                ->comment('設定した月');

            $table->integer('target_count')
                ->nullable()
                ->comment('目標案件数');

            $table->integer('target_amount')
                ->nullable()
                ->comment('目標金額');

            // ↓ Laravelでは個別にコメントを付けることも可能
            $table->timestamps();

            $table->softDeletes()
                ->comment('削除日時');
        });
        
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn([
                'estimate_target_count',
                'estimate_target_amount',
            ]);
        });

    }

    public function down(): void
    {
        Schema::dropIfExists('project_target');

        Schema::table('users', function (Blueprint $table) {
            $table->integer('estimate_target_count')
                ->nullable()
                ->comment('見積目標案件数');

            $table->integer('estimate_target_amount')
                ->nullable()
                ->comment('見積目標金額');
        });
    }
};
