<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up()
    {
        Schema::create('maintenance_blocks', function (Blueprint $table) {
            $table->bigInteger('maintenance_id')->primary();
            $table->bigInteger('property_id')->index();
            $table->string('property_name')->nullable();
            $table->date('start_date');
            $table->date('end_date');
            $table->integer('blocked_days')->nullable();
            $table->timestamps();

            $table->foreign('property_id')->references('property_id')->on('properties')->onDelete('cascade');
        });
    }

    public function down()
    {
        Schema::dropIfExists('maintenance_blocks');
    }
};