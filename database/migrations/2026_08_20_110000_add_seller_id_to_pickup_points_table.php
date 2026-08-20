<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddSellerIdToPickupPointsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * Pickup points can now belong to a seller. Existing rows keep a null
     * seller_id, which means they belong to the platform (in-house) exactly as
     * they did before.
     *
     * @return void
     */
    public function up()
    {
        if (!Schema::hasTable('pickup_points') || Schema::hasColumn('pickup_points', 'seller_id')) {
            return;
        }

        Schema::table('pickup_points', function (Blueprint $table) {
            $table->unsignedInteger('seller_id')->nullable()->after('staff_id')->index();
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        if (!Schema::hasTable('pickup_points') || !Schema::hasColumn('pickup_points', 'seller_id')) {
            return;
        }

        Schema::table('pickup_points', function (Blueprint $table) {
            $table->dropIndex(['seller_id']);
            $table->dropColumn('seller_id');
        });
    }
}
