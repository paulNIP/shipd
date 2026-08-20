<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use App\Traits\PreventDemoModeChanges;

class SellerDeliveryConfig extends Model
{
    use PreventDemoModeChanges;

    protected $fillable = ['seller_id', 'payment_type', 'commission', 'salary'];

    public function seller()
    {
        return $this->belongsTo(User::class, 'seller_id');
    }

    /**
     * The pay terms in force for a seller: their own row when they have set one,
     * otherwise the platform-wide business settings, so an untouched seller
     * behaves exactly as before.
     */
    public static function resolve($seller_id)
    {
        $config = $seller_id ? static::where('seller_id', $seller_id)->first() : null;

        if ($config == null) {
            return [
                'payment_type' => get_setting('delivery_boy_payment_type'),
                'commission'   => (float) get_setting('delivery_boy_commission'),
                'salary'       => (float) get_setting('delivery_boy_salary'),
                'inherited'    => true,
            ];
        }

        return [
            'payment_type' => $config->payment_type,
            'commission'   => (float) $config->commission,
            'salary'       => (float) $config->salary,
            'inherited'    => false,
        ];
    }

    /**
     * The pay terms that apply to one delivery boy, via the seller they serve.
     */
    public static function for_delivery_boy($delivery_boy_user_id)
    {
        return static::resolve(DeliveryBoy::seller_id_of($delivery_boy_user_id));
    }
}
