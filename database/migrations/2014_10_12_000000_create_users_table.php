<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('users', function (Blueprint $table) {
            $table->id('UserID');

            $table->string('UserEmail')->unique();
            $table->string('UserName');
            $table->string('Password');

            $table->enum('UserRole', [
                'student',
                'bus_driver',
                'administrator'
            ]);

            $table->string('UserContact')->nullable();

            $table->boolean('IsVerify')->default(false);

            $table->string('UserMatricNo')->nullable()->unique();
            $table->string('UserMatricCard')->nullable();

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('users');
    }
};