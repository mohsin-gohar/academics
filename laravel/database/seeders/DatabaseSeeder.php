<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // The historical fixtures use shared demo credentials. Never seed
        // them on a deployed or staging environment.
        if (! app()->environment(['local', 'testing'])) {
            throw new \LogicException('Demo seeding is restricted to local and testing environments.');
        }
        $ownerPassword = getenv('ACADEMICS_FIXTURE_OWNER_PASSWORD');
        $rolePassword = getenv('ACADEMICS_FIXTURE_ROLE_PASSWORD');
        if (! is_string($ownerPassword) || ! is_string($rolePassword)
            || strlen($ownerPassword) < 16 || strlen($rolePassword) < 16
            || hash_equals($ownerPassword, $rolePassword)) {
            throw new \LogicException('Set distinct random local fixture passwords (at least 16 characters) before seeding.');
        }
        $now = now();
        $today = $now->toDateString();

        // 1. Platform Super Admin
        $superAdminEmail = 'owner@academics.app';
        if (! DB::table('users')->where('email', $superAdminEmail)->exists()) {
            DB::table('users')->insert([
                'school_id' => null,
                'full_name' => 'Platform Super Admin',
                'email' => $superAdminEmail,
                'password' => Hash::make($ownerPassword),
                'role' => 'super_admin',
                'is_active' => 1,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        $demoHash = Hash::make($rolePassword);

        $schoolsData = [
            [
                'name' => 'Beaconcrest Grammar School',
                'code' => 'BCGS-LHR',
                'email' => 'info@beaconcrest.edu.pk',
                'phone' => '+92 42 3576 4810',
                'address' => '84 Main Boulevard, Gulberg III, Lahore',
                'owner' => 'Dr. Kamran Siddiqui',
                'motto' => 'Leadership Through Character, Innovation & Academic Excellence',
                'primary' => '#14243B',
                'secondary' => '#168F8A',
                'plan' => 'enterprise',
                'price' => 500.00,
                'desc' => 'Beaconcrest Grammar School combines Cambridge-aligned academics, STEM research labs, and holistic character development for Grade 1–12 learners in Lahore.',
                'domain' => 'beaconcrest.edu.pk',
                'admin_name' => 'Dr. Kamran Siddiqui',
                'principal_name' => 'Mrs. Ayesha Farooq',
                'accountant_name' => 'Bilal Mahmood',
                'hr_name' => 'Sana Tariq',
                'librarian_name' => 'Nadeem Qureshi',
                'transport_name' => 'Rashid Latif',
                'teachers' => [
                    ['Prof. Usman Raza', 'usman.raza', 'Advanced Mathematics & Calculus', 'MATH-301', 'Mon/Wed/Fri 08:30 - 09:30', 'Room A-101'],
                    ['Dr. Hira Mansoor', 'hira.mansoor', 'Computer Science & AI Fundamentals', 'CS-402', 'Tue/Thu 09:30 - 11:00', 'Lab C-204'],
                    ['Tariq Jameel Khan', 'tariq.khan', 'Cambridge O-Level Physics', 'PHYS-305', 'Mon/Wed/Fri 10:00 - 11:00', 'Physics Lab 1'],
                    ['Nadia Rehman', 'nadia.rehman', 'English Literature & Composition', 'ENG-210', 'Tue/Thu 11:15 - 12:30', 'Room B-108'],
                    ['Dr. Salman Haider', 'salman.haider', 'Organic & Analytical Chemistry', 'CHEM-310', 'Mon/Wed 11:30 - 12:45', 'Chem Lab 2'],
                ],
                'students' => [
                    ['Zainab Ali', 'zainab.ali', 'Female', '2010-03-14', 'Model Town Block C, Lahore', 'Ali Hassan', 'ali.hassan'],
                    ['Hamza Tariq', 'hamza.tariq', 'Male', '2009-11-22', 'DHA Phase 5, Lahore', 'Tariq Aziz', 'tariq.aziz'],
                    ['Fatima Noor', 'fatima.noor', 'Female', '2010-07-08', 'Gulberg II, Lahore', 'Noor Muhammad', 'noor.muhammad'],
                    ['Areeba Shah', 'areeba.shah', 'Female', '2011-01-19', 'Johar Town G-3, Lahore', 'Syed Faisal Shah', 'faisal.shah'],
                    ['Daniyal Ahmed', 'daniyal.ahmed', 'Male', '2009-09-03', 'Cantt Cavalry Ground, Lahore', 'Ahmed Waqar', 'ahmed.waqar'],
                    ['Mahnoor Malik', 'mahnoor.malik', 'Female', '2010-05-27', 'Garden Town, Lahore', 'Malik Zubair', 'malik.zubair'],
                    ['Rayyan Hussain', 'rayyan.hussain', 'Male', '2011-04-12', 'Valencia Town, Lahore', 'Ali Hassan', 'ali.hassan'],
                    ['Laiba Sheikh', 'laiba.sheikh', 'Female', '2010-12-01', 'Bahria Town Sector C, Lahore', 'Tariq Aziz', 'tariq.aziz'],
                    ['Saad Abdullah', 'saad.abdullah', 'Male', '2009-08-15', 'Wapda Town, Lahore', 'Noor Muhammad', 'noor.muhammad'],
                    ['Hafsa Javed', 'hafsa.javed', 'Female', '2010-02-25', 'Faisal Town, Lahore', 'Syed Faisal Shah', 'faisal.shah'],
                    ['Ibrahim Khalid', 'ibrahim.khalid', 'Male', '2011-06-30', 'DHA Phase 6, Lahore', 'Ahmed Waqar', 'ahmed.waqar'],
                    ['Eman Zahra', 'eman.zahra', 'Female', '2010-10-11', 'Askari XI, Lahore', 'Malik Zubair', 'malik.zubair'],
                ],
            ],
            [
                'name' => 'Crescent Valley International Academy',
                'code' => 'CVIA-ISB',
                'email' => 'admissions@crescentvalley.edu.pk',
                'phone' => '+92 51 265 3900',
                'address' => 'Plot 19, Sector F-7/4, Margalla Avenue, Islamabad',
                'owner' => 'Sohail Anwar',
                'motto' => 'Empowering Global Thinkers for Tomorrow’s Challenges',
                'primary' => '#065f46',
                'secondary' => '#10b981',
                'plan' => 'enterprise',
                'price' => 500.00,
                'desc' => 'Located near the Margalla Hills, Crescent Valley International Academy offers IB & British curricula with modern robotics, debate, and sports facilities.',
                'domain' => 'crescentvalley.edu.pk',
                'admin_name' => 'Sohail Anwar',
                'principal_name' => 'Dr. Mariam Zafar',
                'accountant_name' => 'Kashif Mehmood',
                'hr_name' => 'Rabia Nisar',
                'librarian_name' => 'Imran Abbasi',
                'transport_name' => 'Sajjad Khattak',
                'teachers' => [
                    ['Dr. Adeel Qamar', 'adeel.qamar', 'Robotics & Embedded Systems', 'ROB-301', 'Mon/Wed 09:00 - 10:30', 'Innovation Lab'],
                    ['Sobia Kazmi', 'sobia.kazmi', 'Global Perspectives & Economics', 'ECON-205', 'Tue/Thu 08:30 - 09:45', 'Room M-12'],
                    ['Fawad Alamgir', 'fawad.alamgir', 'Pure & Applied Mathematics', 'MATH-401', 'Mon/Wed/Fri 10:45 - 11:45', 'Room M-04'],
                    ['Dr. Amna Gilani', 'amna.gilani', 'Environmental Biology', 'BIO-220', 'Tue/Thu 10:15 - 11:30', 'Bio Wing 2'],
                ],
                'students' => [
                    ['Mustafa Kamal', 'mustafa.kamal', 'Male', '2010-01-16', 'Sector F-8/3, Islamabad', 'Kamal Uddin', 'kamal.uddin'],
                    ['Zoya Sikandar', 'zoya.sikandar', 'Female', '2009-12-09', 'Sector E-7, Islamabad', 'Sikandar Hayat', 'sikandar.hayat'],
                    ['Taha Munir', 'taha.munir', 'Male', '2010-08-21', 'Sector G-10/2, Islamabad', 'Munir Abbasi', 'munir.abbasi'],
                    ['Anaya Pasha', 'anaya.pasha', 'Female', '2011-03-04', 'Sector F-6/1, Islamabad', 'Rizwan Pasha', 'rizwan.pasha'],
                    ['Huzaifa Yousaf', 'huzaifa.yousaf', 'Male', '2009-06-18', 'DHA Phase 2, Islamabad', 'Yousaf Raza', 'yousaf.raza'],
                    ['Meher Bano', 'meher.bano', 'Female', '2010-09-29', 'Sector I-8/4, Islamabad', 'Kamal Uddin', 'kamal.uddin'],
                    ['Arham Niazi', 'arham.niazi', 'Male', '2011-02-11', 'Bahria Enclave, Islamabad', 'Sikandar Hayat', 'sikandar.hayat'],
                    ['Aleena Saeed', 'aleena.saeed', 'Female', '2010-04-07', 'Sector F-10/3, Islamabad', 'Munir Abbasi', 'munir.abbasi'],
                    ['Omer Farooq', 'omer.farooq', 'Male', '2009-10-25', 'Sector F-11/1, Islamabad', 'Rizwan Pasha', 'rizwan.pasha'],
                    ['Syeda Momina', 'syeda.momina', 'Female', '2010-11-14', 'Sector G-11/3, Islamabad', 'Yousaf Raza', 'yousaf.raza'],
                ],
            ],
            [
                'name' => 'Karachi Scholars Collegiate',
                'code' => 'KSC-KHI',
                'email' => 'contact@karachischolars.edu.pk',
                'phone' => '+92 21 3583 7721',
                'address' => 'Block 4, Clifton, Shahrah-e-Firdousi, Karachi',
                'owner' => 'Farhan Habib',
                'motto' => 'Where Curiosity Meets Discipline and Achievement',
                'primary' => '#315EAA',
                'secondary' => '#f59e0b',
                'plan' => 'pro',
                'price' => 150.00,
                'desc' => 'Karachi Scholars Collegiate is a premier O & A Level institution in Clifton renowned for national science olympiad winners, commerce excellence, and arts.',
                'domain' => 'karachischolars.edu.pk',
                'admin_name' => 'Farhan Habib',
                'principal_name' => 'Shazia Dawood',
                'accountant_name' => 'Murtaza Chinoy',
                'hr_name' => 'Uzma Baig',
                'librarian_name' => 'Tariq Solangi',
                'transport_name' => 'Waseem Baloch',
                'teachers' => [
                    ['Zeeshan Lakhani', 'zeeshan.lakhani', 'Principles of Accounting & Finance', 'ACC-301', 'Mon/Wed/Fri 08:30 - 09:30', 'Commerce Block 1'],
                    ['Lubna Siddiqui', 'lubna.siddiqui', 'Software Engineering & Databases', 'CS-309', 'Tue/Thu 09:45 - 11:00', 'IT Suite 3'],
                    ['Kamran Jafri', 'kamran.jafri', 'A-Level Mechanics & Statistics', 'MATH-350', 'Mon/Wed 11:00 - 12:15', 'Room C-14'],
                    ['Samina Memon', 'samina.memon', 'World History & Pakistan Studies', 'HIST-201', 'Tue/Thu 11:30 - 12:45', 'Room A-09'],
                ],
                'students' => [
                    ['Ayan Merchant', 'ayan.merchant', 'Male', '2009-05-12', 'Clifton Block 7, Karachi', 'Salim Merchant', 'salim.merchant'],
                    ['Inaya Lakhani', 'inaya.lakhani', 'Female', '2010-08-03', 'DHA Phase 6, Karachi', 'Asif Lakhani', 'asif.lakhani'],
                    ['Rohail Zuberi', 'rohail.zuberi', 'Male', '2009-11-30', 'PECHS Block 2, Karachi', 'Naveed Zuberi', 'naveed.zuberi'],
                    ['Sara Dadabhoy', 'sara.dadabhoy', 'Female', '2010-02-17', 'KDA Scheme 1, Karachi', 'Karim Dadabhoy', 'karim.dadabhoy'],
                    ['Bilal Chhapra', 'bilal.chhapra', 'Male', '2011-01-09', 'Gulshan-e-Iqbal, Karachi', 'Salim Merchant', 'salim.merchant'],
                    ['Mirha Ansari', 'mirha.ansari', 'Female', '2010-06-23', 'North Nazimabad, Karachi', 'Asif Lakhani', 'asif.lakhani'],
                    ['Azlan Sheikh', 'azlan.sheikh', 'Male', '2009-09-14', 'DHA Phase 8, Karachi', 'Naveed Zuberi', 'naveed.zuberi'],
                    ['Hania Soomro', 'hania.soomro', 'Female', '2010-12-19', 'Bahadurabad, Karachi', 'Karim Dadabhoy', 'karim.dadabhoy'],
                    ['Yahya Qazi', 'yahya.qazi', 'Male', '2011-04-28', 'Clifton Block 5, Karachi', 'Salim Merchant', 'salim.merchant'],
                ],
            ],
            [
                'name' => 'Northbridge STEM High School',
                'code' => 'NSHS-PEW',
                'email' => 'office@northbridgestem.edu.pk',
                'phone' => '+92 91 584 2290',
                'address' => 'University Road, Phase 3 Hayatabad, Peshawar',
                'owner' => 'Engr. Haroon Afridi',
                'motto' => 'Advancing Science, Technology & Ethical Leadership',
                'primary' => '#1e3a8a',
                'secondary' => '#168F8A',
                'plan' => 'pro',
                'price' => 150.00,
                'desc' => 'Northbridge STEM High School pioneers project-based engineering, coding bootcamps, and pre-medical sciences for bright young scholars in Khyber Pakhtunkhwa.',
                'domain' => 'northbridgestem.edu.pk',
                'admin_name' => 'Engr. Haroon Afridi',
                'principal_name' => 'Dr. Gulalai Yousafzai',
                'accountant_name' => 'Waqas Khalil',
                'hr_name' => 'Shandana Khattak',
                'librarian_name' => 'Adnan Shinwari',
                'transport_name' => 'Fazal Rabbi',
                'teachers' => [
                    ['Engr. Babar Shinwari', 'babar.shinwari', 'Python Programming & Data Science', 'STEM-101', 'Mon/Wed/Fri 09:00 - 10:00', 'STEM Lab 1'],
                    ['Dr. Palwasha Khattak', 'palwasha.khattak', 'Molecular Biology & Genetics', 'STEM-204', 'Tue/Thu 09:30 - 10:45', 'BioTech Lab'],
                    ['Asfandyar Durrani', 'asfandyar.durrani', 'Modern Physics & Electronics', 'STEM-302', 'Mon/Wed 10:30 - 11:45', 'Electronics Lab'],
                ],
                'students' => [
                    ['Shehryar Orakzai', 'shehryar.orakzai', 'Male', '2009-07-14', 'Hayatabad Phase 4, Peshawar', 'Jehangir Orakzai', 'jehangir.orakzai'],
                    ['Malala Bangash', 'malala.bangash', 'Female', '2010-03-22', 'University Town, Peshawar', 'Dr. Tariq Bangash', 'tariq.bangash'],
                    ['Zarar Mohmand', 'zarar.mohmand', 'Male', '2010-10-05', 'Hayatabad Phase 1, Peshawar', 'Khalid Mohmand', 'khalid.mohmand'],
                    ['Spogmai Wazir', 'spogmai.wazir', 'Female', '2011-02-18', 'Peshawar Cantt, Peshawar', 'Anwar Wazir', 'anwar.wazir'],
                    ['Hamdan Kundi', 'hamdan.kundi', 'Male', '2009-12-27', 'Hayatabad Phase 6, Peshawar', 'Jehangir Orakzai', 'jehangir.orakzai'],
                    ['Marwa Khalil', 'marwa.khalil', 'Female', '2010-05-09', 'Warsak Road, Peshawar', 'Dr. Tariq Bangash', 'tariq.bangash'],
                    ['Talha Marwat', 'talha.marwat', 'Male', '2010-08-31', 'Regi Model Town, Peshawar', 'Khalid Mohmand', 'khalid.mohmand'],
                    ['Ayesha Jadun', 'ayesha.jadun', 'Female', '2011-01-15', 'Defence Officers Colony, Peshawar', 'Anwar Wazir', 'anwar.wazir'],
                ],
            ],
        ];

        $upsertUser = function (string $name, string $email, string $role, int $schoolId) use ($demoHash, $now): int {
            $email = strtolower(trim($email));
            $existing = DB::table('users')->where('email', $email)->value('id');
            if ($existing) {
                return (int) $existing;
            }
            return (int) DB::table('users')->insertGetId([
                'school_id' => $schoolId,
                'full_name' => $name,
                'email' => $email,
                'password' => $demoHash,
                'role' => $role,
                'is_active' => 1,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        };

        foreach ($schoolsData as $s) {
            if (DB::table('schools')->where('school_code', $s['code'])->exists()) {
                continue;
            }

            $schoolId = (int) DB::table('schools')->insertGetId([
                'school_name' => $s['name'],
                'school_code' => $s['code'],
                'subdomain' => null,
                'school_email' => $s['email'],
                'school_phone' => $s['phone'],
                'school_address' => $s['address'],
                'motto' => $s['motto'],
                'website' => null,
                'primary_color' => $s['primary'],
                'secondary_color' => $s['secondary'],
                'owner_name' => $s['owner'],
                'status' => 'active',
                'plan' => $s['plan'],
                'subscription_plan' => $s['plan'],
                'trial_ends_at' => null,
                'is_active' => 1,
                'created_at' => $now,
                'updated_at' => $now,
            ]);

            DB::table('school_settings')->insert([
                'school_id' => $schoolId,
                'public_page_title' => $s['name'] . ' — Official Campus Portal',
                'public_page_description' => $s['desc'],
                'allow_parent_auto_login' => 1,
                'session_timeout_minutes' => 30,
                'primary_color' => $s['primary'],
                'secondary_color' => $s['secondary'],
                'created_at' => $now,
                'updated_at' => $now,
            ]);

            DB::table('school_subscriptions')->insert([
                'school_id' => $schoolId,
                'plan' => $s['plan'],
                'price' => $s['price'],
                'billing_cycle' => 'yearly',
                'started_at' => $now->copy()->subDays(45),
                'expires_at' => $now->copy()->addDays(320),
                'status' => 'active',
                'payment_method' => 'Bank Transfer',
                'transaction_id' => 'SUB-' . $s['code'] . '-2026',
                'created_at' => $now,
                'updated_at' => $now,
            ]);

            $dom = $s['domain'];
            $adminId = $upsertUser($s['admin_name'], 'admin@' . $dom, 'school_admin', $schoolId);
            $principalId = $upsertUser($s['principal_name'], 'principal@' . $dom, 'principal', $schoolId);
            $accountantId = $upsertUser($s['accountant_name'], 'accounts@' . $dom, 'accountant', $schoolId);
            $hrId = $upsertUser($s['hr_name'], 'hr@' . $dom, 'hr_manager', $schoolId);
            $librarianId = $upsertUser($s['librarian_name'], 'library@' . $dom, 'librarian', $schoolId);
            $transportId = $upsertUser($s['transport_name'], 'transport@' . $dom, 'transport_manager', $schoolId);

            // HR Departments & Designations
            $deptAcad = (int) DB::table('departments')->insertGetId([
                'school_id' => $schoolId, 'name' => 'Academics & Sciences', 'code' => 'ACAD',
                'description' => 'Core teaching faculty', 'created_at' => $now, 'updated_at' => $now,
            ]);
            $deptAdmin = (int) DB::table('departments')->insertGetId([
                'school_id' => $schoolId, 'name' => 'Administration & Finance', 'code' => 'ADMIN',
                'description' => 'Campus operations and accounts', 'created_at' => $now, 'updated_at' => $now,
            ]);
            $desigTeacher = (int) DB::table('designations')->insertGetId([
                'school_id' => $schoolId, 'department_id' => $deptAcad, 'title' => 'Senior Subject Specialist',
                'created_at' => $now, 'updated_at' => $now,
            ]);
            DB::table('designations')->insert([
                'school_id' => $schoolId, 'department_id' => $deptAdmin, 'title' => 'Campus Operations Lead',
                'created_at' => $now, 'updated_at' => $now,
            ]);

            $periodId = (int) DB::table('payroll_periods')->insertGetId([
                'school_id' => $schoolId,
                'period_label' => $now->format('F Y') . ' Payroll',
                'start_date' => $now->copy()->startOfMonth()->toDateString(),
                'end_date' => $now->copy()->endOfMonth()->toDateString(),
                'status' => 'paid',
                'created_by' => $accountantId,
                'created_at' => $now,
                'updated_at' => $now,
            ]);

            $teacherIds = [];
            $courseIds = [];
            $daysPool = [['Monday', 'Wednesday', 'Friday'], ['Tuesday', 'Thursday']];

            foreach ($s['teachers'] as $tIdx => $t) {
                [$tName, $tSlug, $cName, $cCode, $cSched, $cRoom] = $t;
                $tUserId = $upsertUser($tName, $tSlug . '@' . $dom, 'teacher', $schoolId);
                $teacherIds[] = $tUserId;

                DB::table('employee_profiles')->insert([
                    'school_id' => $schoolId,
                    'user_id' => $tUserId,
                    'department_id' => $deptAcad,
                    'designation_id' => $desigTeacher,
                    'employee_number' => $s['code'] . '-EMP-' . str_pad((string) ($tIdx + 1), 3, '0', STR_PAD_LEFT),
                    'employment_type' => 'full_time',
                    'date_joined' => $now->copy()->subDays(300 + $tIdx * 60)->toDateString(),
                    'status' => 'active',
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);

                $basic = 95000 + ($tIdx * 12000);
                $gross = $basic + 37000;
                $tax = round($gross * 0.05, 2);

                DB::table('salary_structures')->insert([
                    'school_id' => $schoolId, 'user_id' => $tUserId, 'basic_salary' => $basic,
                    'housing_allowance' => 25000, 'transport_allowance' => 12000, 'other_allowance' => 0,
                    'tax_rate' => 5.00, 'is_active' => 1, 'created_at' => $now, 'updated_at' => $now,
                ]);

                DB::table('payroll_items')->insert([
                    'school_id' => $schoolId, 'period_id' => $periodId, 'user_id' => $tUserId,
                    'gross_salary' => $gross, 'deductions' => 0, 'tax_amount' => $tax,
                    'net_salary' => $gross - $tax, 'status' => 'paid', 'paid_at' => $now,
                    'payment_reference' => 'PAY-' . $s['code'] . '-' . ($tIdx + 1),
                    'created_at' => $now, 'updated_at' => $now,
                ]);

                $cId = (int) DB::table('courses')->insertGetId([
                    'school_id' => $schoolId, 'course_code' => $cCode, 'course_name' => $cName,
                    'description' => "Comprehensive syllabus and continuous practical assessments for {$cName}.",
                    'credits' => 4, 'instructor_id' => $tUserId, 'schedule' => $cSched,
                    'start_date' => $now->copy()->subDays(90)->toDateString(),
                    'end_date' => $now->copy()->addDays(180)->toDateString(),
                    'capacity' => 35, 'status' => 'Active', 'created_by' => $adminId,
                    'created_at' => $now, 'updated_at' => $now,
                ]);
                $courseIds[] = $cId;

                foreach ($daysPool[$tIdx % 2] as $dow) {
                    $stHour = 8 + ($tIdx % 5);
                    DB::table('timetables')->insert([
                        'school_id' => $schoolId, 'teacher_id' => $tUserId, 'course_id' => $cId,
                        'day_of_week' => $dow,
                        'start_time' => sprintf('%02d:30:00', $stHour),
                        'end_time' => sprintf('%02d:30:00', $stHour + 1),
                        'room' => $cRoom, 'status' => 'Active',
                        'created_at' => $now, 'updated_at' => $now,
                    ]);
                }
            }

            // Leave requests (Personal / Medical matching 000017 enum)
            DB::table('leave_requests')->insert([
                [
                    'school_id' => $schoolId, 'user_id' => $teacherIds[0], 'leave_type' => 'Personal',
                    'start_date' => $now->copy()->addDays(10)->toDateString(),
                    'end_date' => $now->copy()->addDays(11)->toDateString(),
                    'reason' => 'Attending regional academic curriculum workshop.',
                    'status' => 'Approved', 'approved_by' => $principalId,
                    'created_at' => $now, 'updated_at' => $now,
                ],
                [
                    'school_id' => $schoolId, 'user_id' => $teacherIds[1] ?? $teacherIds[0], 'leave_type' => 'Medical',
                    'start_date' => $now->copy()->addDays(4)->toDateString(),
                    'end_date' => $now->copy()->addDays(5)->toDateString(),
                    'reason' => 'Scheduled medical checkup.',
                    'status' => 'Pending', 'approved_by' => null,
                    'created_at' => $now, 'updated_at' => $now,
                ],
            ]);

            $tuitionAmt = $s['plan'] === 'enterprise' ? 28500 : 19500;
            $feeStructId = (int) DB::table('fee_structures')->insertGetId([
                'school_id' => $schoolId, 'title' => 'Monthly Tuition & STEM Lab Fee',
                'amount' => $tuitionAmt, 'frequency' => 'monthly',
                'description' => 'Monthly tuition, science lab access, and portal fee.',
                'is_active' => 1, 'created_by' => $accountantId,
                'created_at' => $now, 'updated_at' => $now,
            ]);

            $studentIds = [];
            $studentUserIds = [];
            $parentMap = [];

            foreach ($s['students'] as $stIdx => $st) {
                [$stName, $stSlug, $gender, $dob, $addr, $pName, $pSlug] = $st;
                $stEmail = $stSlug . '@student.' . $dom;
                $stUserId = $upsertUser($stName, $stEmail, 'student', $schoolId);
                $studentUserIds[] = $stUserId;

                $studentId = (int) DB::table('students')->insertGetId([
                    'user_id' => $stUserId,
                    'school_id' => $schoolId,
                    'student_number' => $s['code'] . '-2026-' . str_pad((string) ($stIdx + 101), 3, '0', STR_PAD_LEFT),
                    'full_name' => $stName,
                    'email' => $stEmail,
                    'phone' => '+92 300 ' . str_pad((string) (4200000 + $schoolId * 100 + $stIdx), 7, '0', STR_PAD_LEFT),
                    'date_of_birth' => $dob,
                    'gender' => $gender,
                    'address' => $addr,
                    'enrollment_date' => $now->copy()->subDays(120 + $stIdx * 4)->toDateString(),
                    'status' => 'Active',
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
                $studentIds[] = $studentId;

                $pEmail = $pSlug . '@parent.' . $dom;
                if (! isset($parentMap[$pEmail])) {
                    $parentMap[$pEmail] = $upsertUser($pName, $pEmail, 'parent', $schoolId);
                }
                DB::table('parent_student')->insert([
                    'school_id' => $schoolId, 'parent_id' => $parentMap[$pEmail], 'student_id' => $studentId,
                    'relationship' => 'Parent / Guardian', 'is_primary' => 1,
                    'created_at' => $now, 'updated_at' => $now,
                ]);

                $gradesPool = ['A+', 'A', 'A-', 'B+', 'A'];
                for ($cOff = 0; $cOff < min(3, count($courseIds)); $cOff++) {
                    DB::table('enrollments')->insert([
                        'school_id' => $schoolId,
                        'student_id' => $studentId,
                        'course_id' => $courseIds[($stIdx + $cOff) % count($courseIds)],
                        'enrollment_date' => $now->copy()->subDays(85)->toDateString(),
                        'status' => 'Enrolled',
                        'grade' => $gradesPool[($stIdx + $cOff) % count($gradesPool)],
                        'created_at' => $now,
                        'updated_at' => $now,
                    ]);
                }

                for ($dayBack = 0; $dayBack < 5; $dayBack++) {
                    $attStatus = (($stIdx + $dayBack) % 11 === 0) ? 'absent' : ((($stIdx + $dayBack) % 9 === 0) ? 'late' : 'present');
                    DB::table('attendance')->insert([
                        'school_id' => $schoolId,
                        'student_id' => $studentId,
                        'attendance_date' => $now->copy()->subDays($dayBack)->toDateString(),
                        'status' => $attStatus,
                        'remarks' => $attStatus === 'present' ? 'On time' : 'Noted by class teacher',
                        'marked_by' => $teacherIds[0],
                        'created_at' => $now,
                        'updated_at' => $now,
                    ]);
                }

                $invStatus = ($stIdx % 5 === 4) ? 'overdue' : (($stIdx % 4 === 3) ? 'unpaid' : 'paid');
                $invNo = 'INV-' . $s['code'] . '-2612-' . str_pad((string) ($stIdx + 1), 3, '0', STR_PAD_LEFT);
                $invId = (int) DB::table('invoices')->insertGetId([
                    'school_id' => $schoolId,
                    'student_id' => $studentId,
                    'fee_structure_id' => $feeStructId,
                    'invoice_number' => $invNo,
                    'title' => 'December 2026 Monthly Tuition Fee',
                    'amount' => $tuitionAmt,
                    'due_date' => $now->copy()->addDays($invStatus === 'overdue' ? -7 : 10)->toDateString(),
                    'status' => $invStatus,
                    'issued_at' => $now->copy()->subDays(15),
                    'paid_at' => $invStatus === 'paid' ? $now : null,
                    'payment_method' => $invStatus === 'paid' ? 'bank' : null,
                    'transaction_ref' => $invStatus === 'paid' ? 'BNK-' . $s['code'] . '-' . (1000 + $stIdx) : null,
                    'created_by' => $accountantId,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);

                if ($invStatus === 'paid') {
                    DB::table('payments')->insert([
                        'school_id' => $schoolId,
                        'invoice_id' => $invId,
                        'amount' => $tuitionAmt,
                        'payment_date' => $today,
                        'method' => 'bank',
                        'reference' => 'BNK-' . $s['code'] . '-' . (1000 + $stIdx),
                        'received_by' => $accountantId,
                        'notes' => 'Verified offline bank transfer receipt',
                        'created_at' => $now,
                        'updated_at' => $now,
                    ]);
                }
            }

            // Assessments & Student Marks
            foreach (array_slice($courseIds, 0, 3) as $aIdx => $cid) {
                $assessId = (int) DB::table('assessments')->insertGetId([
                    'school_id' => $schoolId,
                    'course_id' => $cid,
                    'title' => $aIdx === 0 ? 'Mid-Term Written Examination' : ($aIdx === 1 ? 'Practical Lab Research Project' : 'Monthly Concept Quiz #3'),
                    'assessment_type' => $aIdx === 0 ? 'exam' : ($aIdx === 1 ? 'project' : 'quiz'),
                    'max_marks' => 100.00,
                    'weight' => 1.00,
                    'due_date' => $now->copy()->subDays(5 + $aIdx * 3)->toDateString(),
                    'description' => 'Graded term assessment.',
                    'created_by' => $teacherIds[$aIdx % count($teacherIds)],
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);

                foreach ($studentIds as $mIdx => $sid) {
                    $score = min(99, 75 + (($mIdx * 7 + $aIdx * 5) % 24));
                    DB::table('student_marks')->insert([
                        'school_id' => $schoolId,
                        'assessment_id' => $assessId,
                        'student_id' => $sid,
                        'marks_obtained' => $score,
                        'remarks' => $score >= 90 ? 'Distinction' : 'Strong performance',
                        'graded_by' => $teacherIds[$aIdx % count($teacherIds)],
                        'graded_at' => $now,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ]);
                }
            }

            // Tasks
            $tasksSample = [
                ['Complete Calculus Problem Set #7', 'Solve differential equations exercises 1–18.', 'High', 'Completed', -3],
                ['Submit Python & AI Capstone Proposal', 'Prepare a 2-page project outline and dataset summary.', 'Urgent', 'In Progress', 4],
                ['Physics Oscillations Lab Report', 'Document pendulum readings and error analysis.', 'Medium', 'Completed', -5],
                ['Literature Critical Essay Draft', 'Write a 1,200-word thematic analysis.', 'Medium', 'Pending', 6],
                ['Prepare Science Olympiad Poster', 'Finalize research poster layout for exhibition.', 'High', 'In Progress', 8],
                ['Term Exam Revision Worksheet', 'Complete structured past-paper questions.', 'High', 'Pending', 9],
            ];
            foreach ($tasksSample as $tkIdx => [$tkTitle, $tkDesc, $tkPrio, $tkStat, $tkDue]) {
                DB::table('tasks')->insert([
                    'school_id' => $schoolId,
                    'user_id' => $studentUserIds[$tkIdx % count($studentUserIds)],
                    'student_id' => $studentIds[$tkIdx % count($studentIds)],
                    'course_id' => $courseIds[$tkIdx % count($courseIds)],
                    'title' => $tkTitle,
                    'description' => $tkDesc,
                    'priority' => $tkPrio,
                    'status' => $tkStat,
                    'due_date' => $now->copy()->addDays($tkDue)->toDateString(),
                    'completed_at' => $tkStat === 'Completed' ? $now : null,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }

            // Expenses
            DB::table('expenses')->insert([
                [
                    'school_id' => $schoolId, 'created_by' => $accountantId, 'approved_by' => $principalId,
                    'title' => 'STEM Robotics & Lab Consumables',
                    'description' => 'Microcontrollers, sensors, and chemistry glassware replenishment.',
                    'amount' => 68500.00, 'expense_date' => $now->copy()->subDays(8)->toDateString(),
                    'category' => 'Laboratory', 'payment_method' => 'bank',
                    'reference' => 'EXP-' . $s['code'] . '-01', 'status' => 'approved',
                    'created_at' => $now, 'updated_at' => $now,
                ],
                [
                    'school_id' => $schoolId, 'created_by' => $accountantId, 'approved_by' => null,
                    'title' => 'Campus Fiber Internet & Smart Classroom Maintenance',
                    'description' => 'Monthly enterprise connectivity and projector servicing.',
                    'amount' => 24000.00, 'expense_date' => $now->copy()->subDays(2)->toDateString(),
                    'category' => 'IT & Utilities', 'payment_method' => 'bank',
                    'reference' => 'EXP-' . $s['code'] . '-02', 'status' => 'pending',
                    'created_at' => $now, 'updated_at' => $now,
                ],
            ]);

            // Announcements (Priority capitalized: High / Normal)
            DB::table('announcements')->insert([
                [
                    'school_id' => $schoolId,
                    'title' => 'Admissions Open for Academic Session 2027',
                    'content' => 'Applications for Merit Scholarships and STEM/Cambridge streams are now open. Contact our admissions desk for campus tours and assessment dates.',
                    'target_roles' => 'all', 'priority' => 'High', 'is_active' => 1,
                    'start_date' => $now->copy()->subDays(4), 'end_date' => $now->copy()->addDays(90),
                    'created_by' => $adminId, 'created_at' => $now, 'updated_at' => $now,
                ],
                [
                    'school_id' => $schoolId,
                    'title' => 'Winter Term Examination Date Sheet Published',
                    'content' => 'Official date sheets and lab assessment schedules are now live on Student and Parent portals.',
                    'target_roles' => 'all', 'priority' => 'Normal', 'is_active' => 1,
                    'start_date' => $now->copy()->subDays(2), 'end_date' => $now->copy()->addDays(45),
                    'created_by' => $principalId, 'created_at' => $now, 'updated_at' => $now,
                ],
                [
                    'school_id' => $schoolId,
                    'title' => 'Parent-Teacher Academic Review Conference',
                    'content' => 'Parents are invited to review term progress reports and attendance analytics this Saturday from 9:00 AM to 1:30 PM.',
                    'target_roles' => 'all', 'priority' => 'High', 'is_active' => 1,
                    'start_date' => $now->copy()->subDay(), 'end_date' => $now->copy()->addDays(30),
                    'created_by' => $adminId, 'created_at' => $now, 'updated_at' => $now,
                ],
            ]);

            // Upcoming & Past Events
            $eventsList = [
                ['Annual STEM, Robotics & Science Exhibition', 'Function', 'Student showcase featuring autonomous robotics, renewable energy models, and coding demos.', 6, 0, 'Upcoming'],
                ['Parent-Teacher Progress Consultation Day', 'Meeting', 'One-on-one academic review sessions across junior and senior wings.', 11, 0, 'Upcoming'],
                ['Winter Mid-Year Examinations Begin', 'Exam', 'Written and practical assessments for Grades 6 through 12.', 17, 0, 'Upcoming'],
                ['Quaid-e-Azam Day & Winter Break', 'Holiday', 'Campus closed in observance of Quaid-e-Azam Day and winter recess.', 14, 1, 'Upcoming'],
                ['Inter-House Sports Gala & Athletics Finals', 'Function', 'Track and field finals and annual house trophy ceremony.', 32, 0, 'Upcoming'],
                ['Orientation & Welcome Assembly', 'Function', 'Opening academic assembly welcoming faculty, scholars, and families.', -24, 0, 'Completed'],
            ];
            foreach ($eventsList as [$evTitle, $evType, $evDesc, $evOffset, $isHol, $evStatus]) {
                $evDate = $now->copy()->addDays($evOffset)->toDateString();
                DB::table('school_events')->insert([
                    'school_id' => $schoolId, 'title' => $evTitle, 'event_type' => $evType,
                    'description' => $evDesc, 'event_date' => $evDate, 'end_date' => $evDate,
                    'is_holiday' => $isHol, 'status' => $evStatus, 'created_by' => $adminId,
                    'created_at' => $now, 'updated_at' => $now,
                ]);
            }

            // Library
            $catId = (int) DB::table('library_categories')->insertGetId([
                'school_id' => $schoolId, 'name' => 'Computer Science & STEM', 'created_at' => $now, 'updated_at' => $now,
            ]);
            $authId = (int) DB::table('library_authors')->insertGetId([
                'school_id' => $schoolId, 'name' => 'Thomas H. Cormen', 'created_at' => $now, 'updated_at' => $now,
            ]);
            $books = [
                ['Introduction to Algorithms (4th Edition)', '9780262046305', 'MIT Press', 2022],
                ['Cambridge International AS & A Level Physics', '9781108859035', 'Cambridge University Press', 2023],
                ['Clean Architecture in Modern Software', '9780134494166', 'Pearson', 2021],
            ];
            foreach ($books as $bIdx => [$bTitle, $isbn, $pub, $yr]) {
                $bookId = (int) DB::table('library_books')->insertGetId([
                    'school_id' => $schoolId, 'category_id' => $catId, 'author_id' => $authId,
                    'title' => $bTitle, 'isbn' => $isbn, 'publisher' => $pub, 'published_year' => $yr,
                    'created_at' => $now, 'updated_at' => $now,
                ]);
                $copyIssued = (int) DB::table('library_copies')->insertGetId([
                    'school_id' => $schoolId, 'book_id' => $bookId,
                    'copy_code' => $s['code'] . '-BK-' . ($bIdx + 1) . 'A', 'status' => 'issued',
                    'created_at' => $now, 'updated_at' => $now,
                ]);
                DB::table('library_copies')->insert([
                    'school_id' => $schoolId, 'book_id' => $bookId,
                    'copy_code' => $s['code'] . '-BK-' . ($bIdx + 1) . 'B', 'status' => 'available',
                    'created_at' => $now, 'updated_at' => $now,
                ]);
                DB::table('library_issues')->insert([
                    'school_id' => $schoolId, 'copy_id' => $copyIssued,
                    'member_user_id' => $studentUserIds[$bIdx % count($studentUserIds)],
                    'issued_by' => $librarianId, 'issued_at' => $now->copy()->subDays(4),
                    'due_date' => $now->copy()->addDays(10)->toDateString(), 'status' => 'active',
                    'fine_amount' => 0, 'fine_paid' => 0,
                ]);
            }

            // Transport
            $driverId = (int) DB::table('transport_drivers')->insertGetId([
                'school_id' => $schoolId, 'full_name' => 'Muhammad Akram', 'phone' => '+92 301 5544321',
                'license_no' => 'LIC-' . $s['code'] . '-01', 'license_expiry' => $now->copy()->addDays(500)->toDateString(),
                'status' => 'active', 'created_at' => $now, 'updated_at' => $now,
            ]);
            $vehicleId = (int) DB::table('transport_vehicles')->insertGetId([
                'school_id' => $schoolId, 'registration_no' => $s['code'] . '-BUS-01',
                'model' => 'Toyota Coaster 29-Seater AC', 'capacity' => 28, 'driver_id' => $driverId,
                'status' => 'active', 'insurance_expiry' => $now->copy()->addDays(300)->toDateString(),
                'created_at' => $now, 'updated_at' => $now,
            ]);
            $routeId = (int) DB::table('transport_routes')->insertGetId([
                'school_id' => $schoolId, 'route_name' => 'Route 1 — Central Campus Express',
                'start_point' => 'Sector A Main Boulevard', 'end_point' => $s['name'] . ' Gate 1',
                'vehicle_id' => $vehicleId, 'driver_id' => $driverId, 'fee_amount' => 6500.00,
                'created_at' => $now, 'updated_at' => $now,
            ]);
            $stopId = (int) DB::table('transport_stops')->insertGetId([
                'school_id' => $schoolId, 'route_id' => $routeId, 'stop_name' => 'Central Park Roundabout',
                'pickup_time' => '07:15:00', 'sequence_no' => 1,
            ]);
            foreach (array_slice($studentIds, 0, 4) as $trStId) {
                DB::table('transport_allocations')->insert([
                    'school_id' => $schoolId, 'student_id' => $trStId, 'route_id' => $routeId,
                    'stop_id' => $stopId, 'academic_session' => '2026-2027', 'status' => 'active',
                    'created_at' => $now, 'updated_at' => $now,
                ]);
            }

            // Messages & Notifications
            $firstParentId = reset($parentMap);
            if ($firstParentId) {
                DB::table('messages')->insert([
                    'school_id' => $schoolId, 'sender_id' => $teacherIds[0], 'receiver_id' => $firstParentId,
                    'content' => 'Assalam-o-Alaikum! Mid-term progress card and attendance summary have been updated on the portal.',
                    'type' => 'Teacher', 'read_status' => 0, 'created_at' => $now, 'updated_at' => $now,
                ]);
            }
            DB::table('notifications')->insert([
                'school_id' => $schoolId, 'user_id' => $adminId,
                'title' => 'Campus Portal Ready',
                'message' => $s['name'] . ' workspace is active with enrolled students, courses, and fee ledgers.',
                'icon' => 'fa-check-circle', 'color' => 'success', 'is_read' => 0,
                'created_at' => $now, 'updated_at' => $now,
            ]);
        }
    }
}
