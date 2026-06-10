<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        DB::connection()->getPdo()->exec('ALTER TABLE project_delivery_logs MODIFY old_own_deadline DATE NULL;');
        DB::connection()->getPdo()->exec('ALTER TABLE project_delivery_logs MODIFY new_own_deadline DATE NULL;');
    }

    public function down()
    {
        DB::connection()->getPdo()->exec('ALTER TABLE project_delivery_logs MODIFY old_own_deadline INT(11) NULL;');
        DB::connection()->getPdo()->exec('ALTER TABLE project_delivery_logs MODIFY new_own_deadline INT(11) NULL;');
    }
};