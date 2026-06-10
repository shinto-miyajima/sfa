<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::statement("ALTER TABLE `timecards` MODIFY `leave1_paid` TINYINT(4) NULL COMMENT '1:時間有給 / 3:時間無給'");
        DB::statement("ALTER TABLE `timecards` MODIFY `leave2_paid` TINYINT(4) NULL COMMENT '1:時間有給 / 3:時間無給'");
    }

    public function down(): void
    {
        DB::statement("ALTER TABLE `timecards` MODIFY `leave1_paid` TINYINT(4) NULL COMMENT '0:時間有休/1:外出/2:遅刻/3:早退'");
        DB::statement("ALTER TABLE `timecards` MODIFY `leave2_paid` TINYINT(4) NULL COMMENT '0:時間有休/1:外出/2:遅刻/3:早退'");
    }
};
