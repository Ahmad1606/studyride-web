<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\User>
 */
class UserFactory extends Factory
{
    /**
     * Define the model's default state.
     */
    public function definition(): array
    {
        $firstName = fake()->firstName();
        $lastName = fake()->lastName();

        return [
            'UserEmail' => strtolower($firstName . '.' . $lastName . '@student.umpsa.edu.my'),

            'UserName' => $firstName . ' ' . $lastName,

            'Password' => Hash::make('password123'),

            'UserRole' => 'student',

            'UserContact' => '01' . fake()->randomElement([
                '1', '2', '3', '4', '6', '7', '8', '9'
            ]) . '-' . fake()->numerify('#######'),

            'IsVerify' => fake()->boolean(70),

            'UserMatricNo' => 'CD' . fake()->unique()->numerify('#####'),

            'UserMatricCard' => 'matric_cards/' . fake()->unique()->numerify('CD#####') . '.jpg',
        ];
    }
}