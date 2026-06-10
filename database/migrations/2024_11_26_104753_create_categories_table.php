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
        Schema::create('categories', function (Blueprint $table) {
            $table->id();
            $table->string('category', 30)->comment('案件区分名');
            $table->string('note')->nullable()->comment('区分の説明');
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('category_project', function (Blueprint $table) {
            $table->id();
            $table->foreignId('project_id')->comment('受注案件id')->constrained()->onUpdate('cascade')->onDelete('cascade');
            $table->foreignId('category_id')->comment('案件区分id')->constrained()->onUpdate('cascade');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('categories');
        Schema::dropIfExists('category_project');
    }
};
