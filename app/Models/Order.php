<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use App\Traits\PreventDemoModeChanges;

class Order extends Model
{
    use PreventDemoModeChanges;
    public function orderDetails()
    {
        return $this->hasMany(OrderDetail::class);
    }

    public function refund_requests()
    {
        return $this->hasMany(RefundRequest::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function shop()
    {
        return $this->hasOne(Shop::class, 'user_id', 'seller_id');
    }

    public function pickup_point()
    {
        return $this->belongsTo(PickupPoint::class);
    }

    public function carrier()
    {
        return $this->belongsTo(Carrier::class);
    }

    public function affiliate_log()
    {
        return $this->hasMany(AffiliateLog::class);
    }

    public function club_point()
    {
        return $this->hasMany(ClubPoint::class);
    }

    public function delivery_boy()
    {
        return $this->belongsTo(User::class, 'assign_delivery_boy', 'id');
    }

    /**
     * Orders a delivery boy is allowed to see and work on: assigned to them and
     * belonging to the one seller they are bound to. A delivery boy with no
     * seller binding handles nothing, so the scope matches no rows at all.
     */
    public function scopeForDeliveryBoy($query, $delivery_boy_user_id)
    {
        $seller_id = DeliveryBoy::seller_id_of($delivery_boy_user_id);

        if ($seller_id === null) {
            return $query->whereRaw('1 = 0');
        }

        return $query->where('assign_delivery_boy', $delivery_boy_user_id)
            ->where('seller_id', $seller_id);
    }

    public function proxy_cart_reference_id()
    {
        return $this->hasMany(ProxyPayment::class)->select('reference_id');
    }

    public function commissionHistory()
    {
        return $this->hasOne(CommissionHistory::class);
    }
}
