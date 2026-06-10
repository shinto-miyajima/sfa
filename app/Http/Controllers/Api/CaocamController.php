<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Timestamp;

class CaocamController extends Controller
{
    public function sync(Request $request)
    {
        try{
            $data = $request->all();
        
            $record = Timestamp::firstOrNew([
                'caocam_id' => $data['user_id'],
                'caocam_name' => $data['user_name'],
                'date' => $data['date'],
            ]);
        
            if ($data['action'] === 'delete') {
                if (isset($data['in_time'])) {
                    $record->in_time = null;
                }
                if (isset($data['out_time'])) {
                    $record->out_time = null;
                }
            } else {
                if (isset($data['in_time'])) {
                    $record->in_time = $data['in_time'];
                }
                if (isset($data['out_time'])) {
                    $record->out_time = $data['out_time'];
                }
            }
        
            $record->caocam_id = $data['user_id'];
            $record->caocam_name = $data['user_name'];
            
            $record->save();
        
            return response()->json(['status' => 'ok'], 200);
        } catch (\Exception $e) {
            return response()->json(['status' => 'error', 'message' => $e->getMessage()], 500);
        }
    }
}
