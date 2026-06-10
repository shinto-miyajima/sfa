<?php

namespace App\Models;

use App\Tenancy\BelongsToTenant;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Carbon\Carbon;

class OvertimeRequest extends Model
{
    use HasFactory, SoftDeletes, BelongsToTenant;

    
    protected $table = 'overtime_requests';
    protected $fillable = [
        'user_id',
        'overtime_start_at',
        'overtime_end_at',
        'note',
        'state',
        'confirmed1_by',
        'confirmed1_at',
        'confirmed2_by',
        'confirmed2_at',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }
    public function confirmed1User()
    {
        return $this->belongsTo(User::class, 'confirmed1_by');
    }
    
    public function confirmed2User()
    {
        return $this->belongsTo(User::class, 'confirmed2_by');
    }

    public function getOvertimeFormatAttribute()
    {
        $overtime_start = new Carbon($this->overtime_start_at);
        $overtime_end = new Carbon($this->overtime_end_at);
        $time = intVal($overtime_start->diffInHours($overtime_end));

        $start = Carbon::parse($overtime_start)->isoFormat('H:mm');
        $end = Carbon::parse($overtime_end)->isoFormat('H:mm');

        $array = [
            'start' => $start,
            'end' => $end,
            'time' => $time,
        ];

        return $array;
    }
}
