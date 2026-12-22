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

            $table->string('UserEmail')->nullable()->unique();
            $table->string('UserName');
            $table->string('Password');

            $table->enum('UserRole', [
                'student',
                'bus_driver',
                'administrator'
            ]);

            $table->string('UserContact')->nullable();

            // False until the user finishes the first-time setup in the app
            // (students: name + phone; drivers: phone + own password).
            $table->boolean('IsSetupComplete')->default(false);

            // Active | Inactive (admin can deactivate an account)
            $table->string('AccountStatus')->default('Active');

            $table->string('UserMatricNo')->nullable()->unique();
            
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('users');
    }
};