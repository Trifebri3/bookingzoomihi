<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ZoomAccount extends Model
{
    protected $fillable = [
        'name',
        'account_email',
        'zoom_user_id',
        'default_meeting_id',
        'default_join_url',
        'default_passcode',
        'max_concurrent',
        'is_active',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'max_concurrent' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public function hosts()
    {
        return $this->hasMany(ZoomHost::class);
    }

    public function bookings()
    {
        return $this->hasMany(Booking::class);
    }
}
