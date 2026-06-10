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
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('name');
            $table->dropColumn('department');
            $table->string('last_name', 30)->comment('姓')->after('id');
            $table->string('first_name', 30)->comment('名')->after('last_name');
            $table->string('last_name_kana', 30)->comment('せい')->after('first_name');
            $table->string('first_name_kana', 30)->comment('めい')->after('last_name_kana');
            $table->string('username', 50)->comment('ユーザー名(ログイン情報)')->after('first_name_kana');
            $table->date('joining_date')->comment('入社日')->after('remember_token');
            $table->date('resignation_date')->nullable()->comment('退社日')->after('joining_date');
            $table->foreignId('workplace_id')->nullable()->comment('勤務先id')->after('resignation_date');
            $table->foreignId('department_id')->nullable()->comment('部署id')->after('workplace_id');
            $table->tinyInteger('user_type')->comment('ユーザータイプ 0:管理者/1:一般')->after('department_id');
            $table->tinyInteger('auth_labor')->default(0)->comment('労務管理者 0:無効/1:有効')->after('user_type');
            $table->tinyInteger('auth_project')->default(0)->comment('受注管理者 0:無効/1:有効')->after('auth_labor');
            $table->boolean('is_active')->default(1)->comment('ユーザー状態 0無効/1有効')->after('auth_project');
            $table->softDeletes();
        });

        Schema::create('workplaces', function (Blueprint $table) {
            $table->id();
            $table->string('workplace', 50)->comment('勤務先名');
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('departments', function (Blueprint $table) {
            $table->id();
            $table->string('department', 50)->comment('部署名');
            $table->string('alias', 50)->nullable()->comment('部署名略称');
            $table->foreignId('workplace_id')->comment('勤務先id');
            $table->timestamps();
            $table->softDeletes();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('name');
            $table->tinyInteger('department')->default(0)->comment('0:総務, 1:営業, 2:開発, 3:制作');
            $table->dropColumn('last_name');
            $table->dropColumn('first_name');
            $table->dropColumn('last_name_kana');
            $table->dropColumn('first_name_kana');
            $table->dropColumn('username');
            $table->dropColumn('joining_date');
            $table->dropColumn('resignation_date');
            $table->dropColumn('workplace_id');
            $table->dropColumn('department_id');
            $table->dropColumn('user_type');
            $table->dropColumn('auth_labor');
            $table->dropColumn('auth_project');
            $table->dropColumn('is_active');
            $table->dropColumn('deleted_at');
        });

        Schema::dropIfExists('workplaces');
        Schema::dropIfExists('departments');
    }
};
