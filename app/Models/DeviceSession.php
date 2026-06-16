<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DeviceSession extends Model
{
    use HasFactory;

    protected $fillable = [
        'device_id',
        'login_time',
        'logout_time',
        'session_duration',
        'status',
    ];

    protected $dates = ['login_time', 'logout_time'];

    public function device(): BelongsTo
    {
        return $this->belongsTo(Device::class);
    }
}
?>
