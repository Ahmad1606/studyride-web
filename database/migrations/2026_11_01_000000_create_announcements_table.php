<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('announcements', function (Blueprint $table) {
            $table->id('AnnouncementID');

            $table->string('Title', 120);
            $table->text('Message');

            // General | Service Update | Schedule Change | Route Change | Emergency
            $table->string('Category', 30)->default('General');

            // Normal | Important | Urgent
            $table->string('Priority', 10)->default('Normal');

            // all | student | bus_driver
            $table->string('Audience', 20)->default('all');

            // One specific driver (automatic assignment notices). Null = everyone in Audience.
            $table->foreignId('TargetUserID')
                ->nullable()
                ->constrained('users', 'UserID')
                ->cascadeOnDelete();

            // Manual | Automatic
            $table->string('Source', 10)->default('Manual');

            // e.g. bus_inactive, schedule_inactive, route_changed, driver_assigned
            $table->string('TriggerKey', 40)->nullable();

            // Draft | Published
            $table->string('Status', 10)->default('Draft');

            // Null PublishAt = shown as soon as it is published. Null ExpireAt = never expires.
            $table->dateTime('PublishAt')->nullable();
            $table->dateTime('ExpireAt')->nullable();

            $table->foreignId('BusID')
                ->nullable()
                ->constrained('buses', 'BusID')
                ->nullOnDelete();

            $table->foreignId('ScheduleID')
                ->nullable()
                ->constrained('bus_schedules', 'ScheduleID')
                ->nullOnDelete();

            // Admin who created it. Null for automatic announcements.
            $table->foreignId('CreatedBy')
                ->nullable()
                ->constrained('users', 'UserID')
                ->nullOnDelete();

            $table->timestamps();

            $table->index(['Status', 'PublishAt', 'ExpireAt']);
            $table->index(['Source', 'TriggerKey']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('announcements');
    }
};