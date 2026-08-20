<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use App\Traits\PreventDemoModeChanges;
use App;

class PickupPoint extends Model
{
    use PreventDemoModeChanges;

    protected $with = ['pickup_point_translations'];

    public function getTranslation($field = '', $lang = false){
        $lang = $lang == false ? App::getLocale() : $lang;
        $pickup_point_translation = $this->pickup_point_translations->where('lang', $lang)->first();
        return $pickup_point_translation != null ? $pickup_point_translation->$field : $this->$field;
    }

    public function pickup_point_translations(){
      return $this->hasMany(PickupPointTranslation::class);
    }

    public function staff(){
    	return $this->belongsTo(Staff::class);
    }

    /**
     * The seller who owns this pickup point. Null means it belongs to the
     * platform itself, which is how every pre-existing point is treated.
     */
    public function seller(){
        return $this->belongsTo(User::class, 'seller_id');
    }

    public function scopeForSeller($query, $seller_id)
    {
        return $query->where('seller_id', $seller_id);
    }

    public function scopeOwnedByPlatform($query)
    {
        return $query->whereNull('seller_id');
    }

    public function scopeIsActive($query)
    {
        return $query->where('pick_up_status', '1');
    }
}
