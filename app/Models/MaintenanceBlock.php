<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MaintenanceBlock extends Model
{
    protected $primaryKey = 'maintenance_id';
    public $incrementing = false;
    protected $fillable = ['maintenance_id','property_id','property_name','start_date','end_date','blocked_days'];
    protected $dates = ['start_date','end_date'];

    public function property()
    {
        return $this->belongsTo(Property::class, 'property_id', 'property_id');
    }
}