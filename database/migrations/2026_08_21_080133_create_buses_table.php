<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('buses', function (Blueprint $table) {
            $table->id('BusID');

            $table->string('BusPlateNo')->unique();
            $table->string('BusCampusLocation')->nullable();
            $table->unsignedInteger('Capacity');
            $table->string('BusStatus')->default('Active');

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('buses');
    }
};