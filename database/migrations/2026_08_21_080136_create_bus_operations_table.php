<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('bus_operations', function (Blueprint $table) {
            $table->id('OperationID');

            $table->dateTime('StartTime')->nullable();
            $table->dateTime('EndTime')->nullable();

            $table->dateTime('Time')->nullable();

            $table->decimal('Heading', 8, 2)->nullable();

            $table->string('Stop')->nullable();

            $table->decimal('Latitude', 10, 7)->nullable();
            $table->decimal('Longitude', 10, 7)->nullable();

            $table->string('OperationStatus')->default('Active');

            $table->unsignedBigInteger('ScheduleID');

            // Filled only when the driver was assigned to the schedule
            $table->unsignedBigInteger('DriverScheduleID')->nullable();

            // The actual trip: who drove it and which bus was used
            $table->unsignedBigInteger('UserID')->nullable();
            $table->unsignedBigInteger('BusID')->nullable();

            $table->unsignedBigInteger('BusRouteID');

            $table->foreign('ScheduleID')
                ->references('ScheduleID')
                ->on('bus_schedules')
                ->onDelete('cascade');

            $table->foreign('DriverScheduleID')
                ->references('DriverScheduleID')
                ->on('driver_schedules')
                ->nullOnDelete();

            $table->foreign('UserID')
                ->references('UserID')
                ->on('users')
                ->nullOnDelete();

            $table->foreign('BusID')
                ->references('BusID')
                ->on('buses')
                ->nullOnDelete();

            $table->foreign('BusRouteID')
                ->references('BusRouteID')
                ->on('bus_routes')
                ->onDelete('cascade');

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('bus_operations');
    }
};