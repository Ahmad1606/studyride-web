<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/*
|--------------------------------------------------------------------------
| Plan vs Actual
|--------------------------------------------------------------------------
| bus_schedules  = the plan (planned bus is now optional)
| bus_operations = what actually happened (actual driver + actual bus)
|
| Nullability changes use plain ALTER TABLE so doctrine/dbal is not needed.
|--------------------------------------------------------------------------
*/

return new class extends Migration
{
    public function up(): void
    {
        /*
        |--------------------------------------------------------------
        | 1. bus_schedules.BusID -> nullable, ON DELETE SET NULL
        |--------------------------------------------------------------
        */

        Schema::table('bus_schedules', function (Blueprint $table) {
            $table->dropForeign(['BusID']);
        });

        DB::statement('ALTER TABLE bus_schedules MODIFY BusID BIGINT UNSIGNED NULL');

        Schema::table('bus_schedules', function (Blueprint $table) {
            $table->foreign('BusID')
                ->references('BusID')
                ->on('buses')
                ->nullOnDelete();
        });


        /*
        |--------------------------------------------------------------
        | 2. bus_operations.DriverScheduleID -> nullable, ON DELETE SET NULL
        |    (empty when the driver was not assigned to the schedule)
        |--------------------------------------------------------------
        */

        Schema::table('bus_operations', function (Blueprint $table) {
            $table->dropForeign(['DriverScheduleID']);
        });

        DB::statement('ALTER TABLE bus_operations MODIFY DriverScheduleID BIGINT UNSIGNED NULL');

        Schema::table('bus_operations', function (Blueprint $table) {
            $table->foreign('DriverScheduleID')
                ->references('DriverScheduleID')
                ->on('driver_schedules')
                ->nullOnDelete();
        });


        /*
        |--------------------------------------------------------------
        | 3. bus_operations: actual driver (UserID) and actual bus (BusID)
        |--------------------------------------------------------------
        */

        Schema::table('bus_operations', function (Blueprint $table) {
            $table->unsignedBigInteger('UserID')->nullable()->after('DriverScheduleID');
            $table->unsignedBigInteger('BusID')->nullable()->after('UserID');

            $table->foreign('UserID')
                ->references('UserID')
                ->on('users')
                ->nullOnDelete();

            $table->foreign('BusID')
                ->references('BusID')
                ->on('buses')
                ->nullOnDelete();
        });


        /*
        |--------------------------------------------------------------
        | 4. Backfill existing trips
        |--------------------------------------------------------------
        */

        DB::statement('
            UPDATE bus_operations o
            INNER JOIN driver_schedules ds
                ON ds.DriverScheduleID = o.DriverScheduleID
            SET o.UserID = ds.UserID
            WHERE o.UserID IS NULL
        ');

        DB::statement('
            UPDATE bus_operations o
            INNER JOIN bus_schedules s
                ON s.ScheduleID = o.ScheduleID
            SET o.BusID = s.BusID
            WHERE o.BusID IS NULL
        ');
    }


    public function down(): void
    {
        /*
        |--------------------------------------------------------------
        | Remove actual driver / bus columns
        |--------------------------------------------------------------
        */

        Schema::table('bus_operations', function (Blueprint $table) {
            $table->dropForeign(['UserID']);
            $table->dropForeign(['BusID']);
            $table->dropColumn(['UserID', 'BusID']);
        });


        /*
        |--------------------------------------------------------------
        | DriverScheduleID back to NOT NULL + CASCADE
        | (only made NOT NULL again if no trip is missing it)
        |--------------------------------------------------------------
        */

        Schema::table('bus_operations', function (Blueprint $table) {
            $table->dropForeign(['DriverScheduleID']);
        });

        if (! DB::table('bus_operations')->whereNull('DriverScheduleID')->exists()) {
            DB::statement('ALTER TABLE bus_operations MODIFY DriverScheduleID BIGINT UNSIGNED NOT NULL');
        }

        Schema::table('bus_operations', function (Blueprint $table) {
            $table->foreign('DriverScheduleID')
                ->references('DriverScheduleID')
                ->on('driver_schedules')
                ->onDelete('cascade');
        });


        /*
        |--------------------------------------------------------------
        | bus_schedules.BusID back to NOT NULL + CASCADE
        | (only made NOT NULL again if every schedule has a bus)
        |--------------------------------------------------------------
        */

        Schema::table('bus_schedules', function (Blueprint $table) {
            $table->dropForeign(['BusID']);
        });

        if (! DB::table('bus_schedules')->whereNull('BusID')->exists()) {
            DB::statement('ALTER TABLE bus_schedules MODIFY BusID BIGINT UNSIGNED NOT NULL');
        }

        Schema::table('bus_schedules', function (Blueprint $table) {
            $table->foreign('BusID')
                ->references('BusID')
                ->on('buses')
                ->onDelete('cascade');
        });
    }
};