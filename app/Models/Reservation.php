<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Carbon\Carbon;

class Reservation extends Model
{
    protected $primaryKey = 'reservation_id';
    public $incrementing = false;
    protected $fillable = [
        'reservation_id','property_id','property_name','guest_name',
        'reservation_date','check_in','check_out','reservation_revenue'
    ];
    protected $dates = ['reservation_date','check_in','check_out'];

    public function property()
    {
        return $this->belongsTo(Property::class, 'property_id', 'property_id');
    }

    public function getNightsAttribute()
    {
        return Carbon::parse($this->check_in)->diffInDays(Carbon::parse($this->check_out));
    }
}