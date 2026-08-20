<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddSellerIdToDeliveryBoysTable extends Migration
{
    /**
     * Run the migrations.
     *
     * A delivery boy serves exactly one seller. The column stays nullable so the
     * migration can run against existing installs, but a null binding means the
     * delivery boy is not yet attached to a seller and therefore handles no
     * orders at all — see Order::scopeForDeliveryBoy().
     *
     * @return void
     */
    public function up()
    {
        if (!Schema::hasTable('delivery_boys') || Schema::hasColumn('delivery_boys', 'seller_id')) {
            return;
        }

        Schema::table('delivery_boys', function (Blueprint $table) {
            $table->unsignedInteger('seller_id')->nullable()->after('user_id')->index();
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        if (!Schema::hasTable('delivery_boys') || !Schema::hasColumn('delivery_boys', 'seller_id')) {
            return;
        }

        Schema::table('delivery_boys', function (Blueprint $table) {
            $table->dropIndex(['seller_id']);
            $table->dropColumn('seller_id');
        });
    }
}
