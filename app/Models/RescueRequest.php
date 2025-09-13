<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class RescueRequest extends Model
{
    use HasFactory;

    protected $fillable = [
        'rescue_code',
        'assigned_rescuer',
        'user_id',
        'status',
        'building_id',
        'floor_id',
        'room_id',
        'description',
        'mobility_status',
        'injuries',
        'urgency_level',
        'additional_info',
        'firstName',
        'lastName'
    ];

    protected $casts = [
        'created_at' => 'datetime',
        'updated_at' => 'datetime'
    ];

    public function building()
    {
        return $this->belongsTo(Building::class);
    }

    public function floor()
    {
        return $this->belongsTo(Floor::class);
    }

    public function room()
    {
        return $this->belongsTo(Room::class);
    }

    public function requester()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function rescuer()
    {
        return $this->belongsTo(User::class, 'assigned_rescuer');
    }
}
