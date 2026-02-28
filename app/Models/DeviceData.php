<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class DeviceData extends Model
{
    use HasFactory;

    protected $fillable = [
        'device_id', 'fsr', 'lat', 'lng', 'speed', 'equipped', 'crash',
        'ax', 'ay', 'az', 'gx', 'gy', 'gz'
    ];
}