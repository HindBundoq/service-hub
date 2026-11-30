<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class JordanianTechnicianNamesSeeder extends Seeder
{
    public function run(): void
    {
        $vendors = User::query()->where('role', 'vendor')->orderBy('id')->get()
            ->filter(fn (User $vendor) => preg_match('/[A-Za-z]/', (string) $vendor->first_name)
                || preg_match('/[A-Za-z]/', (string) $vendor->last_name));

        $used = ['male' => 0, 'female' => 0];
        foreach ($vendors as $vendor) {
            $gender = in_array($vendor->gender, ['male', 'female'], true) ? $vendor->gender : 'male';
            $names = JordanianTechnicianNames::forGender($gender);
            $name = $names[$used[$gender] % count($names)];
            $used[$gender]++;

            $vendor->forceFill([
                'first_name' => $name['first_name'],
                'last_name' => $name['last_name'],
                'gender' => $gender,
            ])->save();
        }

        $this->command?->info("تم تحديث أسماء {$vendors->count()} فنيًا تجريبيًا بأسماء أردنية.");
    }
}
