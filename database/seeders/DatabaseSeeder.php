<?php

namespace Database\Seeders;

use App\Enums\CourseStatus;
use App\Enums\CourseType;
use App\Enums\EnrollmentStatus;
use App\Enums\Role;
use App\Models\College;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\SemesterProgramCourse;
use App\Models\Specialization;
use App\Models\Student;
use App\Models\Teacher;
use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $colleges = $this->seedColleges();
        $specializations = $this->seedSpecializations($colleges);

        foreach ($this->accounts() as $account) {
            $attributes = [
                'name' => $account['name'],
                'email' => $account['email'],
                'password' => $account['password'],
                'role' => $account['role'],
                'email_verified_at' => now(),
            ];

            if ($account['role'] === Role::Student) {
                $attributes['college_id'] = $colleges[$this->studentColleges()[$account['university_id']]]->id;
            }

            User::query()->updateOrCreate(
                ['university_id' => $account['university_id']],
                $attributes,
            );
        }

        $this->seedTeacherProfiles();
        $this->seedStudentProfiles();
        $this->seedCourses($specializations);
        $this->seedSemesterPrograms();
    }

    /**
     * @return array<string, College>
     */
    private function seedColleges(): array
    {
        $colleges = [];

        foreach (['كلية الهندسة المعلوماتية', 'كلية الهندسة المدنية', 'كلية إدارة الأعمال'] as $name) {
            $colleges[$name] = College::query()->updateOrCreate(['name' => $name]);
        }

        return $colleges;
    }

    /**
     * @param  array<string, College>  $colleges
     * @return array<string, Specialization>
     */
    private function seedSpecializations(array $colleges): array
    {
        $specializations = [];

        foreach ($this->specializations() as $specialization) {
            $specializations[$specialization['name']] = Specialization::query()->updateOrCreate(
                [
                    'college_id' => $colleges[$specialization['college']]->id,
                    'name' => $specialization['name'],
                ],
            );
        }

        return $specializations;
    }

    /**
     * @param  array<string, Specialization>  $specializations
     */
    private function seedCourses(array $specializations): void
    {
        $teacherByUniversityId = User::query()
            ->where('role', Role::Teacher)
            ->get()
            ->keyBy('university_id');

        $teacherProfiles = Teacher::query()->get()->keyBy('user_id');

        foreach ($this->courses() as $course) {
            $teacher = $teacherByUniversityId->get($course['teacher_university_id']);
            $profile = $teacher === null ? null : $teacherProfiles->get($teacher->id);

            if ($profile === null) {
                continue;
            }

            Course::query()->updateOrCreate(
                ['title' => $course['title']],
                [
                    'teacher_id' => $profile->id,
                    'specialization_id' => $specializations[$course['specialization']]->id,
                    'description' => $course['description'],
                    'image_url' => $course['image_url'],
                    'status' => $course['status'],
                    'type' => $course['type'],
                ],
            );
        }

        Course::query()
            ->whereNull('specialization_id')
            ->update(['specialization_id' => $specializations['هندسة البرمجيات']->id]);
    }

    private function seedSemesterPrograms(): void
    {
        $students = User::query()
            ->where('role', Role::Student)
            ->whereNotNull('college_id')
            ->get();

        $publishedCourses = Course::query()
            ->with('specialization')
            ->where('status', CourseStatus::Available)
            ->get();

        foreach ($students as $student) {
            foreach ($publishedCourses as $course) {
                if ($course->specialization->college_id !== $student->college_id) {
                    continue;
                }

                SemesterProgramCourse::query()->updateOrCreate(
                    [
                        'student_id' => $student->id,
                        'course_id' => $course->id,
                    ],
                    ['semester' => 1],
                );

                Enrollment::query()->firstOrCreate(
                    [
                        'user_id' => $student->id,
                        'course_id' => $course->id,
                    ],
                    ['status' => EnrollmentStatus::Studying],
                );
            }
        }
    }

    private function seedTeacherProfiles(): void
    {
        $phones = [
            '2001' => '0944002001',
            '2002' => '0944002002',
            '2003' => '0944002003',
            '2004' => '0944002004',
            '2005' => '0944002005',
            '2006' => '0944002006',
            '2007' => '0944002007',
            '2008' => '0944002008',
            '2009' => '0944002009',
            '2010' => '0944002010',
        ];

        foreach (User::query()->where('role', Role::Teacher)->get() as $teacher) {
            Teacher::query()->updateOrCreate(
                ['user_id' => $teacher->id],
                [
                    'name' => $teacher->name,
                    'email' => $teacher->email,
                    'phone' => $phones[$teacher->university_id] ?? null,
                    'photo' => null,
                ],
            );
        }
    }

    private function seedStudentProfiles(): void
    {
        foreach (User::query()->where('role', Role::Student)->get() as $student) {
            Student::query()->updateOrCreate(
                ['user_id' => $student->id],
                [
                    'name' => $student->name,
                    'email' => $student->email,
                    'college_id' => $student->college_id,
                ],
            );
        }
    }

    /**
     * @return list<array{university_id: string, name: string, email: string, password: string, role: Role}>
     */
    private function accounts(): array
    {
        return [
            ['university_id' => '1001', 'name' => 'سامي خوري', 'email' => 'admin@uniflow.test', 'password' => 'admin123', 'role' => Role::Admin],
            ['university_id' => '1002', 'name' => 'ليلى عبد النور', 'email' => 'layla.abdulnour@uniflow.test', 'password' => 'admin1002', 'role' => Role::Admin],
            ['university_id' => '1003', 'name' => 'كريم حداد', 'email' => 'karim.haddad@uniflow.test', 'password' => 'admin1003', 'role' => Role::Admin],
            ['university_id' => '1004', 'name' => 'نور الهدى صالح', 'email' => 'nour.saleh@uniflow.test', 'password' => 'admin1004', 'role' => Role::Admin],

            ['university_id' => '2001', 'name' => 'هاني منصور', 'email' => 'teacher@uniflow.test', 'password' => 'teacher123', 'role' => Role::Teacher],
            ['university_id' => '2002', 'name' => 'رنا قاسم', 'email' => 'rana.kassem@uniflow.test', 'password' => 'teacher2002', 'role' => Role::Teacher],
            ['university_id' => '2003', 'name' => 'وليد عدرة', 'email' => 'walid.adra@uniflow.test', 'password' => 'teacher2003', 'role' => Role::Teacher],
            ['university_id' => '2004', 'name' => 'ميساء بركات', 'email' => 'maisa.barakat@uniflow.test', 'password' => 'teacher2004', 'role' => Role::Teacher],
            ['university_id' => '2005', 'name' => 'طارق نجار', 'email' => 'tarek.najjar@uniflow.test', 'password' => 'teacher2005', 'role' => Role::Teacher],
            ['university_id' => '2006', 'name' => 'سمر ديب', 'email' => 'samar.deeb@uniflow.test', 'password' => 'teacher2006', 'role' => Role::Teacher],
            ['university_id' => '2007', 'name' => 'فادي كنعان', 'email' => 'fadi.kanaan@uniflow.test', 'password' => 'teacher2007', 'role' => Role::Teacher],
            ['university_id' => '2008', 'name' => 'هبة شحادة', 'email' => 'hiba.shahadeh@uniflow.test', 'password' => 'teacher2008', 'role' => Role::Teacher],
            ['university_id' => '2009', 'name' => 'مازن عيتاني', 'email' => 'mazen.aitani@uniflow.test', 'password' => 'teacher2009', 'role' => Role::Teacher],
            ['university_id' => '2010', 'name' => 'لينا فرنجية', 'email' => 'lina.frangieh@uniflow.test', 'password' => 'teacher2010', 'role' => Role::Teacher],

            ['university_id' => '3001', 'name' => 'أحمد الخطيب', 'email' => 'student@uniflow.test', 'password' => 'student123', 'role' => Role::Student],
            ['university_id' => '3002', 'name' => 'جنى سعيد', 'email' => 'jana.saeed@uniflow.test', 'password' => 'student3002', 'role' => Role::Student],
            ['university_id' => '3003', 'name' => 'يوسف مرعي', 'email' => 'youssef.merhi@uniflow.test', 'password' => 'student3003', 'role' => Role::Student],
            ['university_id' => '3004', 'name' => 'تالا خوري', 'email' => 'tala.khoury@uniflow.test', 'password' => 'student3004', 'role' => Role::Student],
            ['university_id' => '3005', 'name' => 'عمر شامية', 'email' => 'omar.shamiyeh@uniflow.test', 'password' => 'student3005', 'role' => Role::Student],
            ['university_id' => '3006', 'name' => 'ميراي نصور', 'email' => 'miray.nassour@uniflow.test', 'password' => 'student3006', 'role' => Role::Student],
            ['university_id' => '3007', 'name' => 'كرم بعلبكي', 'email' => 'karam.baalbaki@uniflow.test', 'password' => 'student3007', 'role' => Role::Student],
            ['university_id' => '3008', 'name' => 'سلمى عواد', 'email' => 'salma.awwad@uniflow.test', 'password' => 'student3008', 'role' => Role::Student],
            ['university_id' => '3009', 'name' => 'بشار قضماني', 'email' => 'bashar.kodmani@uniflow.test', 'password' => 'student3009', 'role' => Role::Student],
            ['university_id' => '3010', 'name' => 'ريتا معلوف', 'email' => 'rita.maalouf@uniflow.test', 'password' => 'student3010', 'role' => Role::Student],
        ];
    }

    /**
     * @return array<string, string>
     */
    private function studentColleges(): array
    {
        return [
            '3001' => 'كلية الهندسة المعلوماتية',
            '3002' => 'كلية الهندسة المعلوماتية',
            '3003' => 'كلية الهندسة المعلوماتية',
            '3004' => 'كلية الهندسة المعلوماتية',
            '3005' => 'كلية الهندسة المدنية',
            '3006' => 'كلية الهندسة المدنية',
            '3007' => 'كلية الهندسة المدنية',
            '3008' => 'كلية إدارة الأعمال',
            '3009' => 'كلية إدارة الأعمال',
            '3010' => 'كلية إدارة الأعمال',
        ];
    }

    /**
     * @return list<array{college: string, name: string}>
     */
    private function specializations(): array
    {
        return [
            ['college' => 'كلية الهندسة المعلوماتية', 'name' => 'هندسة البرمجيات'],
            ['college' => 'كلية الهندسة المعلوماتية', 'name' => 'الذكاء الاصطناعي'],
            ['college' => 'كلية الهندسة المعلوماتية', 'name' => 'شبكات الحاسوب'],
            ['college' => 'كلية الهندسة المدنية', 'name' => 'الهندسة الإنشائية'],
            ['college' => 'كلية إدارة الأعمال', 'name' => 'إدارة الأعمال'],
        ];
    }

    /**
     * @return list<array{title: string, description: string, image_url: string, teacher_university_id: string, specialization: string, status: CourseStatus, type: CourseType}>
     */
    private function courses(): array
    {
        return [
            ['title' => 'قواعد البيانات', 'description' => 'تصميم وإدارة قواعد البيانات.', 'image_url' => 'https://placehold.co/800x450?text=Databases', 'teacher_university_id' => '2001', 'specialization' => 'هندسة البرمجيات', 'status' => CourseStatus::Available, 'type' => CourseType::Theoretical],
            ['title' => 'البرمجة كائنية التوجه', 'description' => 'مبادئ OOP وتطبيقاتها.', 'image_url' => 'https://placehold.co/800x450?text=OOP', 'teacher_university_id' => '2001', 'specialization' => 'هندسة البرمجيات', 'status' => CourseStatus::Available, 'type' => CourseType::Practical],
            ['title' => 'شبكات الحاسوب', 'description' => 'أساسيات الشبكات والبروتوكولات.', 'image_url' => 'https://placehold.co/800x450?text=Networks', 'teacher_university_id' => '2002', 'specialization' => 'شبكات الحاسوب', 'status' => CourseStatus::Unavailable, 'type' => CourseType::Practical],
            ['title' => 'الذكاء الاصطناعي', 'description' => 'مقدمة في الذكاء الاصطناعي.', 'image_url' => 'https://placehold.co/800x450?text=AI', 'teacher_university_id' => '2003', 'specialization' => 'الذكاء الاصطناعي', 'status' => CourseStatus::Unavailable, 'type' => CourseType::Theoretical],
        ];
    }
}
