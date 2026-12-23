<?php

namespace Database\Factories;

use App\Modules\School\Models\Subject;
use Illuminate\Database\Eloquent\Factories\Factory;

class SubjectFactory extends Factory
{
    protected $model = Subject::class;

    private static array $subjects = [
        ['name' => 'Mathématiques', 'name_ar' => 'رياضيات', 'code' => 'MATH'],
        ['name' => 'Français',      'name_ar' => 'فرنسية',  'code' => 'FR'],
        ['name' => 'Arabe',         'name_ar' => 'عربية',   'code' => 'AR'],
        ['name' => 'Sciences',      'name_ar' => 'علوم',    'code' => 'SCI'],
        ['name' => 'Histoire',      'name_ar' => 'تاريخ',   'code' => 'HIST'],
        ['name' => 'Géographie',    'name_ar' => 'جغرافيا', 'code' => 'GEO'],
        ['name' => 'Physique',      'name_ar' => 'فيزياء',  'code' => 'PHY'],
        ['name' => 'Informatique',  'name_ar' => 'إعلامية', 'code' => 'INFO'],
        ['name' => 'Anglais',       'name_ar' => 'إنجليزية','code' => 'EN'],
        ['name' => 'Education Islamique', 'name_ar' => 'تربية إسلامية', 'code' => 'EI'],
    ];

    public function definition(): array
    {
        $idx  = fake()->unique()->numberBetween(0, count(self::$subjects) - 1);
        $base = self::$subjects[$idx];

        return [
            'school_id' => null,
            'name'      => $base['name'],
            'name_ar'   => $base['name_ar'],
            'code'      => $base['code'],
        ];
    }
}
