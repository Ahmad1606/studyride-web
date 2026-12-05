<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('bus_routes', function (Blueprint $table) {
            $table->id('BusRouteID');

            $table->unsignedInteger('RouteSequence');

            $table->unsignedBigInteger('ScheduleID');
            $table->unsignedBigInteger('RouteID');

            $table->foreign('ScheduleID')
                ->references('ScheduleID')
                ->on('bus_schedules')
                ->onDelete('cascade');

            $table->foreign('RouteID')
                ->references('RouteID')
                ->on('routes')
                ->onDelete('cascade');

            $table->timestamps();

            $table->unique([
                'ScheduleID',
                'RouteID',
                'RouteSequence'
            ]);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('bus_routes');
    }
};