<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Property extends Model
{
    protected $primaryKey = 'property_id';
    public $incrementing = false;
    protected $fillable = ['property_id','property_name','reviews_count','average_review_score'];

    public function reservations()
    {
        return $this->hasMany(Reservation::class, 'property_id', 'property_id');
    }

    public function reviews()
    {
        return $this->hasMany(Review::class, 'property_id', 'property_id');
    }

    public function maintenanceBlocks()
    {
        return $this->hasMany(MaintenanceBlock::class, 'property_id', 'property_id');
    }
}