<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateTotoDriverRatingsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('toto_driver_ratings', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('customer_id'); // User who gives the rating
            $table->unsignedBigInteger('driver_id'); // Driver being rated
            $table->unsignedBigInteger('booking_request_id'); // Related booking request
            $table->tinyInteger('rating')->unsigned(); // Rating between 1-5
            $table->text('review')->nullable(); // Optional review text
            $table->timestamps();

            // Foreign keys
            $table->foreign('customer_id')->references('id')->on('users')->onDelete('cascade');
            $table->foreign('driver_id')->references('id')->on('users')->onDelete('cascade'); // Assuming drivers are stored in users table
            $table->foreign('booking_request_id')->references('id')->on('booking_requests')->onDelete('cascade');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('toto_driver_ratings');
    }
}
