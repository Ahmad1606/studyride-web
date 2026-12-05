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

            $table->unsignedBigInteger('BusID');

            $table->foreign('BusID')
                ->references('BusID')
                ->on('buses')
                ->onDelete('cascade');

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('bus_schedules');
    }
};