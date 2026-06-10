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
        Schema::create('auth_types', function (Blueprint $table) {
            $table->id();
            $table->string('auth', 30)->comment('承認権限名');
            $table->timestamps();
        });

        Schema::create('auth_type_user', function (Blueprint $table) {
            $table->id();
            $table->foreignId('auth_type_id')->comment('承認権限id');
            $table->foreignId('user_id')->comment('ユーザーid');
        });

        Schema::create('holidays', function (Blueprint $table) {
            $table->id();
            $table->string('holiday', 50)->comment('休日名');
            $table->date('start_date')->comment('休日開始日');
            $table->date('end_date')->comment('休日終了日');
            $table->timestamps();
            $table->softDeletes();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('auth_types');
        Schema::dropIfExists('auth_type_user');
        Schema::dropIfExists('holidays');
    }
};
