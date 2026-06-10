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
        Schema::table('daily_works', function (Blueprint $table) {
            $table->dropForeign(['work_type_id']);
            $table->dropColumn('work_type_id');
        });

        Schema::dropIfExists('work_types');
        
        Schema::create('daily_work_contents', function (Blueprint $table) {
            $table->id();
            $table->string('daily_work_content', 50)->comment('業務内容');
            $table->tinyInteger('is_outside')->default(0)->comment('0:内勤/1:外勤');
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::table('daily_works', function (Blueprint $table) {
            $table->foreignId('daily_work_content_id')->comment('業務内容id')->after('work_class')->constrained()->onUpdate('cascade');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('daily_work_contents');

        Schema::create('work_types', function (Blueprint $table) {
            $table->id();
            $table->string('work_type', 50)->comment('業務内容');
            $table->tinyInteger('is_outside')->default(0)->comment('0:内勤/1:外勤');
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::table('daily_works', function (Blueprint $table) {
            $table->dropForeign(['daily_work_content_id']);
            $table->dropColumn('daily_work_content_id');
            $table->foreignId('work_type_id')->comment('業務内容id')->after('work_class')->constrained();
        });
    }
};
