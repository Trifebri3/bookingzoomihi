<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ZoomHost extends Model
{
    protected $fillable = [
        'zoom_account_id',
        'name',
        'email',
        'unit_name',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    public function account()
    {
        return $this->belongsTo(ZoomAccount::class, 'zoom_account_id');
    }

    public function bookings()
    {
        return $this->hasMany(Booking::class);
    }
}
