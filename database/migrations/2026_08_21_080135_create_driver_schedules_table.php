<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('driver_schedules', function (Blueprint $table) {
            $table->id('DriverScheduleID');

            $table->unsignedBigInteger('ScheduleID');
            $table->unsignedBigInteger('UserID');

            $table->foreign('ScheduleID')
                ->references('ScheduleID')
                ->on('bus_schedules')
                ->onDelete('cascade');

            $table->foreign('UserID')
                ->references('UserID')
                ->on('users')
                ->onDelete('cascade');

            $table->timestamps();

            $table->unique([
                'ScheduleID',
                'UserID'
            ]);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('driver_schedules');
    }
};