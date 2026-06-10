<?php

namespace App\Models;

use App\Tenancy\BelongsToTenant;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Carbon\Carbon;

class Holiday extends Model
{
    use HasFactory, SoftDeletes, BelongsToTenant;
    
    protected $guarded = [
        'created_at',
        'updated_at',
        'deleted_at'
    ];

    public function getAllDateAttribute()
    {
        $name = $this->holiday;
        $start_date = Carbon::parse($this->start_date);
        $end_date = Carbon::parse($this->end_date);

        $all_date = array();
        $i = 1;
        while($start_date <= $end_date) {
            $all_date[$i]['date'] = $start_date->toDateString();
            $all_date[$i]['name'] = $name . $i;
            $start_date->addDay();
            $i++;
        }

        return $all_date;
    }

}
