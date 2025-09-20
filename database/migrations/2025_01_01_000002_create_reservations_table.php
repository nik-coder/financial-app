<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up()
    {
        Schema::create('reservations', function (Blueprint $table) {
            $table->bigInteger('reservation_id')->primary();
            $table->bigInteger('property_id')->index();
            $table->string('property_name')->nullable();
            $table->string('guest_name')->nullable();
            $table->dateTime('reservation_date');
            $table->date('check_in');
            $table->date('check_out');
            $table->decimal('reservation_revenue', 10, 2);
            $table->timestamps();

            $table->foreign('property_id')->references('property_id')->on('properties')->onDelete('cascade');
        });
    }

    public function down()
    {
        Schema::dropIfExists('reservations');
    }
};