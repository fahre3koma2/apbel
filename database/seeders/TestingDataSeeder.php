<?php

namespace Database\Seeders;

use App\Models\Courses;
use App\Models\Schedules;
use App\Models\StudyPreferences;
use App\Models\Tasks;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class TestingDataSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        // 1. Create test user
        $user = User::firstOrCreate(
            ['email' => 'student@test.com'],
            [
                'id' => Str::uuid()->toString(),
                'name' => 'Student Test',
                'email' => 'student@test.com',
                'password' => bcrypt('password'),
                'email_verified_at' => now()
            ]
        );

        // 2. Create 5 courses
        $courses = [];
        $courseNames = [
            'Pemrograman Web Lanjut',
            'Kecerdasan Buatan',
            'Basis Data Lanjut',
            'Jaringan Komputer',
            'Matematika Diskrit'
        ];

        foreach ($courseNames as $i => $name) {
            $courses[] = Courses::firstOrCreate(
                [
                    'user_id' => $user->id,
                    'code' => substr($name, 0, 3) . '2024'
                ],
                [
                    'id' => Str::uuid()->toString(),
                    'user_id' => $user->id,
                    'name' => $name,
                    'code' => substr($name, 0, 3) . '2024',
                    'credit' => 3,
                    'semester' => 5,
                    'color' => ['#EF4444', '#10B981', '#3B82F6', '#8B5CF6', '#F59E0B'][$i],
                    'status' => 'active'
                ]
            );
        }

        // 3. Create class schedules
        foreach ($courses as $course) {
            Schedules::firstOrCreate(
                [
                    'course_id' => $course->id,
                    'day_of_week' => rand(1, 5)
                ],
                [
                    'id' => Str::uuid()->toString(),
                    'course_id' => $course->id,
                    'day_of_week' => rand(1, 5), // Senin-Jumat
                    'start_time' => '08:00:00',
                    'end_time' => '10:30:00',
                    'room' => 'Lab ' . rand(1, 5)
                ]
            );
        }

        // 4. Create 10 tasks with varying deadlines
        for ($i = 1; $i <= 10; $i++) {
            Tasks::create([
                'id' => Str::uuid()->toString(),
                'user_id' => $user->id,
                'course_id' => $courses[rand(0, 4)]->id,
                'title' => "Tugas $i: " . (class_exists('\Faker\Factory') ? \Faker\Factory::create()->sentence(3) : 'Complete assignment'),
                'deadline' => now()->addDays(rand(1, 14)),
                'estimated_hours' => rand(1, 5),
                'priority' => ['low', 'medium', 'high'][rand(0, 2)],
                'status_tasks' => ['pending', 'in_progress'][rand(0, 1)]
            ]);
        }

        // 5. Create study preferences
        StudyPreferences::firstOrCreate(
            ['user_id' => $user->id],
            [
                'id' => Str::uuid()->toString(),
                'user_id' => $user->id,
                'preferred_study_hours_per_day' => 4.0,
                'preferred_start_time' => '19:00:00',
                'preferred_end_time' => '22:00:00',
                'max_study_session_hours' => 2.0,
                'break_duration_minutes' => 15,
                'status' => 'active',
                'keterangan' => json_encode([
                    'session_duration_minutes' => 90,
                    'weekly_target_hours' => 20.0
                ])
            ]
        );

        echo "Test data created successfully!\n";
        echo "Login dengan: student@test.com / password\n";
    }
}
