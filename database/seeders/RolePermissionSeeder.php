<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Role;
use Spatie\Permission\Models\Permission;

class RolePermissionSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Create permissions
        $permissions = [
            // Academy permissions
            'academy.create',
            'academy.read',
            'academy.update',
            'academy.delete',
            
            // Teacher permissions
            'teacher.create',
            'teacher.read',
            'teacher.update',
            'teacher.delete',
            'teacher.assign_students',
            
            // Student permissions
            'student.create',
            'student.read',
            'student.update',
            'student.delete',
            'student.view_timetable',
            'student.view_attendance',
            
            // Lesson permissions
            'lesson.create',
            'lesson.read',
            'lesson.update',
            'lesson.delete',
            'lesson.assign_students',
            
            // Attendance permissions
            'attendance.create',
            'attendance.read',
            'attendance.update',
            'attendance.delete',
            
            // Subscription permissions
            'subscription.create',
            'subscription.read',
            'subscription.update',
            'subscription.delete',
            'subscription.manage_billing',
            
            // Report permissions
            'report.view_usage',
            'report.view_billing',
            'report.view_attendance',
            'report.view_students',
        ];

        foreach ($permissions as $permission) {
            Permission::firstOrCreate(['name' => $permission]);
        }

        // Create roles
        $superAdmin = Role::firstOrCreate(['name' => 'super_admin']);
        $superAdmin->givePermissionTo(Permission::all());

        $academyAdmin = Role::firstOrCreate(['name' => 'academy_admin']);
        $academyAdmin->givePermissionTo([
            'academy.read',
            'academy.update',
            'teacher.create',
            'teacher.read',
            'teacher.update',
            'teacher.delete',
            'teacher.assign_students',
            'student.create',
            'student.read',
            'student.update',
            'student.delete',
            'lesson.create',
            'lesson.read',
            'lesson.update',
            'lesson.delete',
            'lesson.assign_students',
            'attendance.create',
            'attendance.read',
            'attendance.update',
            'attendance.delete',
            'subscription.read',
            'report.view_usage',
            'report.view_billing',
            'report.view_attendance',
            'report.view_students',
        ]);

        $teacher = Role::firstOrCreate(['name' => 'teacher']);
        $teacher->givePermissionTo([
            'student.read',
            'student.view_timetable',
            'student.view_attendance',
            'lesson.create',
            'lesson.read',
            'lesson.update',
            'lesson.delete',
            'lesson.assign_students',
            'attendance.create',
            'attendance.read',
            'attendance.update',
        ]);

        $student = Role::firstOrCreate(['name' => 'student']);
        $student->givePermissionTo([
            'student.read',
            'student.update',
            'student.view_timetable',
            'student.view_attendance',
            'lesson.read',
        ]);
    }
}
