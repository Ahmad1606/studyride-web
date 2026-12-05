<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('bus_check_ins', function (Blueprint $table) {
            $table->id('CheckInID');

            $table->string('CheckInStatus')->default('Checked In');
            $table->dateTime('CheckInTime')->useCurrent();

            $table->unsignedBigInteger('UserID');
            $table->unsignedBigInteger('OperationID');

            $table->foreign('UserID')
                ->references('UserID')
                ->on('users')
                ->onDelete('cascade');

            $table->foreign('OperationID')
                ->references('OperationID')
                ->on('bus_operations')
                ->onDelete('cascade');

            $table->timestamps();

            $table->unique([
                'UserID',
                'OperationID'
            ]);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('bus_check_ins');
    }
};