<?php

namespace Database\Seeders;

use App\Models\Core\Department;
use Illuminate\Database\Seeder;

class DepartmentsSeeder extends Seeder
{
    public const DEPARTMENTS = [
        'WOOD' => ['ar' => 'نجارة', 'fr' => 'Menuiserie', 'en' => 'Woodworking'],
        'SEWING' => ['ar' => 'خياطة', 'fr' => 'Couture', 'en' => 'Sewing'],
        'CUTTING' => ['ar' => 'قص متنوع', 'fr' => 'Coupe diverse', 'en' => 'Miscellaneous cutting'],
        'UPHOLSTERY' => ['ar' => 'تنجيد', 'fr' => 'Tapisserie', 'en' => 'Upholstery'],
    ];

    /**
     * Adds the starting departments that are missing. An existing department is
     * never touched: it may have been renamed, switched off or already have work centers.
     */
    public function run(): void
    {
        foreach (self::DEPARTMENTS as $code => $names) {
            Department::firstOrCreate(['code' => $code], ['names' => $names, 'is_active' => true]);
        }
    }
}
