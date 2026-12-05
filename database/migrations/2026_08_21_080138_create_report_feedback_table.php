<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('report_feedback', function (Blueprint $table) {
            $table->id('ReportFeedbackID');

            $table->text('Description');

            $table->string('ReportFeedbackType');

            $table->unsignedTinyInteger('Rating')->nullable();

            $table->time('CreatedTime')->useCurrent();
            $table->date('CreatedDate')->useCurrent();

            $table->unsignedBigInteger('UserID');
            $table->unsignedBigInteger('CheckInID')->nullable();
            $table->unsignedBigInteger('BusOperationID')->nullable();

            $table->foreign('UserID')
                ->references('UserID')
                ->on('users')
                ->onDelete('cascade');

            $table->foreign('CheckInID')
                ->references('CheckInID')
                ->on('bus_check_ins')
                ->onDelete('set null');

            $table->foreign('BusOperationID')
                ->references('OperationID')
                ->on('bus_operations')
                ->onDelete('set null');

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('report_feedback');
    }
};