<?php

namespace Database\Seeders;

final class JordanianTechnicianNames
{
    private const MALE_FIRST_NAMES = [
        'أحمد', 'محمد', 'ليث', 'عمر', 'يزن', 'حمزة', 'زيد', 'قيس', 'رامي', 'أنس',
        'إبراهيم', 'مروان', 'معاذ', 'باسل', 'سيف', 'مالك', 'فادي', 'علاء', 'علي', 'يوسف',
        'خالد', 'محمود', 'طارق', 'نادر', 'إياد',
    ];

    private const FEMALE_FIRST_NAMES = [
        'سارة', 'رنا', 'هبة', 'لينا', 'ديما', 'نادين', 'ريما', 'هيا', 'جنى', 'ميس',
        'نور', 'آية', 'فرح', 'لمى', 'شهد',
    ];

    private const FAMILY_NAMES = [
        'العبادي', 'الخطيب', 'الزعبي', 'الحوراني', 'المومني', 'النسور', 'العمري', 'المجالي',
        'البطاينة', 'الكركي', 'العجلوني', 'الصمادي', 'الرواشدة', 'الخصاونة', 'الفايز',
        'الدباس', 'الشرع', 'الحياري', 'الطراونة', 'الشوابكة',
    ];

    public static function all(): array
    {
        $male = self::forGender('male');
        $female = self::forGender('female');
        $technicians = [];

        for ($index = 0; $index < 30; $index++) {
            $technicians[] = $male[$index];
            $technicians[] = $female[$index];
        }

        return $technicians;
    }

    public static function forGender(string $gender): array
    {
        $firstNames = $gender === 'female' ? self::FEMALE_FIRST_NAMES : self::MALE_FIRST_NAMES;
        $names = [];

        foreach (self::FAMILY_NAMES as $familyName) {
            foreach ($firstNames as $firstName) {
                $names[] = [
                    'first_name' => $firstName,
                    'last_name' => $familyName,
                    'gender' => $gender,
                ];
            }
        }

        return $names;
    }
}
