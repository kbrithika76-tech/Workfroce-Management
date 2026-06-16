<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Device extends Model
{
    use HasFactory;

    protected $fillable = [
        'device_id',
        'device_name',
        'ip_address',
        'status',
        'last_seen_at',
        'device_token',
    ];

    protected $dates = ['last_seen_at'];

    public function events()
    {
        return $this->hasMany(DeviceEvent::class);
    }

    public function sessions()
    {
        return $this->hasMany(DeviceSession::class);
    }
}
?>
