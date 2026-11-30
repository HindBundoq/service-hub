<?php

namespace Database\Factories;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;




class UserFactory extends Factory
{
    private const FIRST_NAMES = [
        'male' => ['أحمد', 'محمد', 'ليث', 'عمر', 'يزن', 'حمزة', 'زيد', 'قيس', 'رامي', 'أنس', 'إبراهيم', 'مروان'],
        'female' => ['سارة', 'رنا', 'هبة', 'لينا', 'ديما', 'نادين', 'ريما', 'هيا', 'جنى', 'ميس', 'نور', 'آية'],
    ];

    private const LAST_NAMES = [
        'العبادي', 'الخطيب', 'الزعبي', 'الحوراني', 'المومني', 'النسور',
        'العمري', 'المجالي', 'البطاينة', 'الكركي', 'العجلوني', 'الصمادي',
        'الرواشدة', 'الخصاونة', 'الفايز', 'الدباس', 'الشرع', 'الحياري',
    ];

    protected static ?string $password;

    public function definition(): array
    {
        $gender = fake()->randomElement(['female', 'male']);

        return [
            'first_name' => fake()->randomElement(self::FIRST_NAMES[$gender]),
            'last_name' => fake()->randomElement(self::LAST_NAMES),
            'email' => fake()->unique()->safeEmail(),
            'password' => static::$password ??= Hash::make('password'),
            'phone' => fake()->numerify('07########'),
            'location' => fake()->randomElement(['عمّان', 'الزرقاء', 'إربد', 'مادبا']),
            'gender' => $gender,
            'role' => 'customer',
            'status' => 'active',
        ];
    }

    public function vendor(): static
    {
        return $this->state(['role' => 'vendor']);
    }

    public function admin(): static
    {
        return $this->state(['role' => 'admin']);
    }
}
