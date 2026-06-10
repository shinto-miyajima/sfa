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
        Schema::create('positions', function (Blueprint $table) {
            $table->id();
            $table->string('position', 20)->comment('役職名');
            $table->timestamps();
        });

        Schema::table('users', function (Blueprint $table) {
            $table->date('birth_date')->nullable()->comment('生年月日')->after('first_name_kana');
            $table->foreignId('position_id')->nullable()->comment('役職id')->after('department_id')->constrained()->onUpdate('cascade');;
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('positions');

        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('birth_date');
            $table->dropColumn('position_id');
        });
    }
};
