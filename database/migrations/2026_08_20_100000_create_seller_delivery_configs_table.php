<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateSellerDeliveryConfigsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * How a seller pays their own delivery boys. A seller with no row here
     * falls back to the platform-wide business settings.
     *
     * @return void
     */
    public function up()
    {
        if (Schema::hasTable('seller_delivery_configs')) {
            return;
        }

        Schema::create('seller_delivery_configs', function (Blueprint $table) {
            $table->id();
            $table->unsignedInteger('seller_id')->unique();
            $table->string('payment_type', 20)->default('commission');
            $table->double('commission', 20, 2)->default(0);
            $table->double('salary', 20, 2)->default(0);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('seller_delivery_configs');
    }
}
