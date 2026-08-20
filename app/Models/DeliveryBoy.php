<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use App\Traits\PreventDemoModeChanges;

class DeliveryBoy extends Model
{
    use PreventDemoModeChanges;

    public function user(){
    	return $this->belongsTo(User::class);
    }

    /**
     * The seller this delivery boy works for. Sellers are users, and an order
     * names its seller through orders.seller_id, so the binding points at
     * users.id — an admin id here means the delivery boy serves in-house orders.
     */
    public function seller(){
        return $this->belongsTo(User::class, 'seller_id');
    }

    public function scopeForSeller($query, $seller_id)
    {
        return $query->where('seller_id', $seller_id);
    }

    /**
     * The seller a delivery boy user is bound to, or null when still unbound.
     */
    public static function seller_id_of($delivery_boy_user_id)
    {
        if (empty($delivery_boy_user_id)) {
            return null;
        }

        return static::where('user_id', $delivery_boy_user_id)->value('seller_id');
    }

    /**
     * Whether a delivery boy may act on an order: it has to be assigned to them
     * and it has to belong to the seller they are bound to.
     */
    public static function handles_order($delivery_boy_user_id, $order)
    {
        $seller_id = static::seller_id_of($delivery_boy_user_id);

        if ($seller_id === null || $order == null || $order->seller_id === null) {
            return false;
        }

        return (int) $order->seller_id === (int) $seller_id
            && (int) $order->assign_delivery_boy === (int) $delivery_boy_user_id;
    }

    /**
     * Whether a delivery boy may be put on an order in the first place. Same
     * seller rule as above, minus the assignment that is about to be made.
     */
    public static function may_be_assigned_to($delivery_boy_user_id, $order)
    {
        $seller_id = static::seller_id_of($delivery_boy_user_id);

        if ($seller_id === null || $order == null || $order->seller_id === null) {
            return false;
        }

        return (int) $order->seller_id === (int) $seller_id;
    }
}
