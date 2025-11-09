<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddColumnsToTotoDriverRatingsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('toto_driver_ratings', function (Blueprint $table) {
            $table->string('customer_mobile', 15)->nullable()->after('customer_id');
            $table->string('driver_mobile', 15)->nullable()->after('driver_id');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('toto_driver_ratings', function (Blueprint $table) {
            $table->dropColumn(['customer_mobile', 'driver_mobile']);
        });
    }
}
