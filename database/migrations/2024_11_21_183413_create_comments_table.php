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
        Schema::create('comments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('daily_id')->comment('日報id')->constrained()->onDelete('cascade');
            $table->foreignId('user_id')->comment('コメント送信者')->constrained()->onUpdate('cascade');
            $table->foreignId('reply_to_id')->nullable()->comment('返信先コメントid');
            $table->string('comment', 300)->comment('コメント内容');
            $table->timestamps();
            $table->softDeletes();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('comments');
    }
};
