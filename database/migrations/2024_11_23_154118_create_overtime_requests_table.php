<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('overtime_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->comment('申請ユーザーid')->constrained()->onUpdate('cascade');
            $table->datetime('overtime_start_at')->comment('残業開始時間');
            $table->datetime('overtime_end_at')->comment('残業終了時間');
            $table->string('note', 300)->comment('理由・備考');
            $table->tinyInteger('state')->default(0)->comment('0: 申請中/1: 承認済み/2:無効');
            $table->foreignId('confirmed1_by')->nullable()->comment('承認者1')->references('id')->on('users')->onUpdate('cascade');
            $table->datetime('confirmed1_at')->nullable()->comment('承認日時1');
            $table->foreignId('confirmed2_by')->nullable()->comment('承認者2')->references('id')->on('users')->onUpdate('cascade');
            $table->datetime('confirmed2_at')->nullable()->comment('承認日時2');
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('leave_types', function (Blueprint $table) {
            $table->id();
            $table->string('type', 20)->comment('休暇名');
            $table->tinyInteger('is_paid')->comment('0:無給/1:有給');
            $table->tinyInteger('is_day')->comment('0:時間/1:一日');
            $table->timestamps();
        });

        Schema::create('leave_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->comment('申請ユーザーid')->constrained()->onUpdate('cascade');
            $table->foreignId('leave_type_id')->comment('休暇タイプid')->constrained()->onUpdate('cascade');
            $table->datetime('leave_start_at')->comment('休暇開始時間');
            $table->datetime('leave_end_at')->comment('休暇終了時間');
            $table->string('note', 300)->comment('理由・備考');
            $table->tinyInteger('state')->default(0)->comment('0: 申請中/1: 承認済み/2:無効');
            $table->foreignId('confirmed1_by')->nullable()->comment('承認者1')->references('id')->on('users')->onUpdate('cascade');
            $table->datetime('confirmed1_at')->nullable()->comment('承認日時1');
            $table->foreignId('confirmed2_by')->nullable()->comment('承認者2')->references('id')->on('users')->onUpdate('cascade');
            $table->datetime('confirmed2_at')->nullable()->comment('承認日時2');
            $table->timestamps();
            $table->softDeletes();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('overtime_requests');
        Schema::dropIfExists('leave_requests');
        Schema::dropIfExists('leave_types');
    }
};
