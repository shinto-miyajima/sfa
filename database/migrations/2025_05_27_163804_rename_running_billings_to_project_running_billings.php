<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;


return new class extends Migration {
    public function up(): void
    {
        Schema::rename('running_billings', 'project_running_billings');
    }

    public function down(): void
    {
        Schema::rename('project_running_billings', 'running_billings');
    }
};
