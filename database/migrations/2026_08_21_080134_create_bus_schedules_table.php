<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('bus_schedules', function (Blueprint $table) {
            $table->id('ScheduleID');

            $table->string('ScheduleName');
            $table->string('Day');

            $table->time('StartTime');
            $table->time('EndTime');

            $table->string('Status')->default('Active');

            // Planned bus (the plan). Null = no fixed bus, the driver
            // picks one at Start Trip.
            $table->unsignedBigInteger('BusID')->nullable();

            $table->foreign('BusID')
                ->references('BusID')
                ->on('buses')
                ->nullOnDelete();

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('bus_schedules');
    }
};
