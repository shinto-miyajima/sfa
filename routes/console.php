<?php

use Illuminate\Console\Scheduling\Schedule;

app()->booted(function () {
    app(Schedule::class)
        ->command('project-target:copy-monthly')
        ->monthlyOn(1, '00:10');

});
