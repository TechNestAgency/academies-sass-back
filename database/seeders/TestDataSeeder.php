<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use App\Models\Teacher;
use App\Models\Student;
use App\Models\Academy;
use App\Models\User;

class TestDataSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Get the first academy
        $academy = Academy::first();
        
        if (!$academy) {
            $this->command->error('No academy found. Please run the main seeders first.');
            return;
        }

        // Create test teachers
        $teachers = [
            [
                'academy_id' => $academy->id,
                'teacher_id' => 'TCH000001',
                'name' => 'أحمد المعلم',
                'email' => 'ahmed.teacher@academy1.com',
                'phone' => '+966501234567',
                'specialization' => 'الرياضيات',
                'bio' => 'معلم رياضيات محترف مع 10 سنوات من الخبرة',
                'qualifications' => ['بكالوريوس رياضيات', 'ماجستير تعليم'],
                'subjects' => ['رياضيات', 'جبر', 'هندسة'],
                'grade_levels' => ['ابتدائي', 'متوسط', 'ثانوي'],
                'teaching_levels' => ['مبتدئ', 'متوسط', 'متقدم'],
                'hourly_rate' => 50,
                'currency' => 'SAR',
                'is_active' => true,
            ],
            [
                'academy_id' => $academy->id,
                'teacher_id' => 'TCH000002',
                'name' => 'فاطمة الأستاذة',
                'email' => 'fatima.teacher@academy1.com',
                'phone' => '+966501234568',
                'specialization' => 'اللغة الإنجليزية',
                'bio' => 'معلمة لغة إنجليزية مع شهادات دولية',
                'qualifications' => ['بكالوريوس لغة إنجليزية', 'شهادة TEFL'],
                'subjects' => ['إنجليزية', 'قواعد', 'محادثة'],
                'grade_levels' => ['ابتدائي', 'متوسط', 'ثانوي'],
                'teaching_levels' => ['مبتدئ', 'متوسط', 'متقدم'],
                'hourly_rate' => 45,
                'currency' => 'SAR',
                'is_active' => true,
            ],
            [
                'academy_id' => $academy->id,
                'teacher_id' => 'TCH000003',
                'name' => 'محمد الأستاذ',
                'email' => 'mohamed.teacher@academy1.com',
                'phone' => '+966501234569',
                'specialization' => 'العلوم',
                'bio' => 'معلم علوم متخصص في الفيزياء والكيمياء',
                'qualifications' => ['بكالوريوس فيزياء', 'ماجستير كيمياء'],
                'subjects' => ['فيزياء', 'كيمياء', 'أحياء'],
                'grade_levels' => ['متوسط', 'ثانوي'],
                'teaching_levels' => ['متوسط', 'متقدم'],
                'hourly_rate' => 55,
                'currency' => 'SAR',
                'is_active' => true,
            ]
        ];

        foreach ($teachers as $teacherData) {
            Teacher::create($teacherData);
        }

        // Create test students
        $students = [
            [
                'academy_id' => $academy->id,
                'name' => 'سارة الطالبة',
                'email' => 'sara.student@academy1.com',
                'phone' => '+966501234570',
                'country' => 'السعودية',
                'currency' => 'SAR',
                'date_birth' => '2010-05-15',
                'level' => 'متوسط',
                'package_number' => 1,
                'hour_rate' => 40,
                'status' => 'active',
                'subscription_type' => 'monthly',
            ],
            [
                'academy_id' => $academy->id,
                'name' => 'علي الطالب',
                'email' => 'ali.student@academy1.com',
                'phone' => '+966501234571',
                'country' => 'السعودية',
                'currency' => 'SAR',
                'date_birth' => '2008-03-22',
                'level' => 'ثانوي',
                'package_number' => 2,
                'hour_rate' => 45,
                'status' => 'active',
                'subscription_type' => 'hourly',
            ],
            [
                'academy_id' => $academy->id,
                'name' => 'نور الطالبة',
                'email' => 'nour.student@academy1.com',
                'phone' => '+966501234572',
                'country' => 'السعودية',
                'currency' => 'SAR',
                'date_birth' => '2012-08-10',
                'level' => 'ابتدائي',
                'package_number' => 1,
                'hour_rate' => 35,
                'status' => 'active',
                'subscription_type' => 'monthly',
            ],
            [
                'academy_id' => $academy->id,
                'name' => 'خالد الطالب',
                'email' => 'khalid.student@academy1.com',
                'phone' => '+966501234573',
                'country' => 'السعودية',
                'currency' => 'SAR',
                'date_birth' => '2009-11-05',
                'level' => 'متوسط',
                'package_number' => 3,
                'hour_rate' => 50,
                'status' => 'active',
                'subscription_type' => 'hourly',
            ]
        ];

        foreach ($students as $studentData) {
            Student::create($studentData);
        }

        $this->command->info('Test data seeded successfully!');
        $this->command->info('Created:');
        $this->command->info('- ' . count($teachers) . ' teachers');
        $this->command->info('- ' . count($students) . ' students');
    }
}
