<?php
if (getenv('APP_ENV') !== 'testing' || getenv('DB_CONNECTION') !== 'sqlite' || basename(getenv('DB_DATABASE') ?: '') !== 'qa.sqlite' || ! getenv('QA_PASSWORD')) {
    throw new RuntimeException('Only a disposable QA SQLite database is allowed.');
}
require $argv[1].'/vendor/autoload.php';
$app=require $argv[1].'/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
use App\Models\{School, User, Student, ParentStudent, Course, Enrollment, Invoice, SchoolEvent, Task, Assessment, StudentMark, Notification};
if (School::exists() || User::exists()) throw new RuntimeException('QA fixture database must be empty.');
$school=School::create(['school_name'=>'QA Campus A','school_code'=>'QA-A','school_email'=>'campusa@example.test','owner_name'=>'QA Owner','status'=>'active','is_active'=>true]);
$foreign=School::create(['school_name'=>'QA Campus B','school_code'=>'QA-B','school_email'=>'campusb@example.test','owner_name'=>'QA Other','status'=>'active','is_active'=>true]);
$roles=['super_admin','school_admin','admin','principal','accountant','hr_manager','librarian','transport_manager','teacher','student','parent'];
$users=[];
foreach($roles as $role) $users[$role]=User::create(['school_id'=>$role==='super_admin'?null:$school->id,'full_name'=>"QA $role",'email'=>"$role@example.test",'password'=>bcrypt(getenv('QA_PASSWORD')),'role'=>$role,'is_active'=>true]);
$student=Student::create(['school_id'=>$school->id,'user_id'=>$users['student']->id,'student_number'=>'QA-ST1','full_name'=>'QA Child','email'=>$users['student']->email,'status'=>'Active']);
Student::create(['school_id'=>$foreign->id,'student_number'=>'QA-OTHER','full_name'=>'Foreign hidden pupil','email'=>'foreignpupil@example.test','status'=>'Active']);
ParentStudent::create(['school_id'=>$school->id,'parent_id'=>$users['parent']->id,'student_id'=>$student->id,'relationship'=>'guardian']);
$course=Course::create(['school_id'=>$school->id,'course_code'=>'QA-101','course_name'=>'QA Maths','instructor_id'=>$users['teacher']->id,'created_by'=>$users['teacher']->id,'status'=>'Active','capacity'=>20,'credits'=>1,'start_date'=>today(),'end_date'=>today()->addMonth()]);
Enrollment::create(['school_id'=>$school->id,'student_id'=>$student->id,'course_id'=>$course->id,'enrollment_date'=>today(),'status'=>'Enrolled']);
$invoice=Invoice::create(['school_id'=>$school->id,'student_id'=>$student->id,'invoice_number'=>'QA-INVOICE','title'=>'Test fees','amount'=>100,'status'=>'unpaid','issued_at'=>now(),'due_date'=>today()->addDays(3)]);
$assessment=Assessment::create(['school_id'=>$school->id,'course_id'=>$course->id,'title'=>'QA assessment','assessment_type'=>'assignment','max_marks'=>20,'created_by'=>$users['teacher']->id]);
StudentMark::create(['school_id'=>$school->id,'assessment_id'=>$assessment->id,'student_id'=>$student->id,'marks_obtained'=>18.5]);
Task::create(['school_id'=>$school->id,'user_id'=>$users['student']->id,'student_id'=>$student->id,'course_id'=>$course->id,'title'=>'QA complete this','status'=>'Pending','priority'=>'Medium','due_date'=>today()]);
SchoolEvent::create(['school_id'=>$school->id,'title'=>'QA public event','event_type'=>'Function','event_date'=>today()->addDay(),'status'=>'Upcoming','is_public'=>true]);
foreach($users as $role=>$user) if($role!=='super_admin') Notification::create(['school_id'=>$school->id,'user_id'=>$user->id,'title'=>'QA notification','message'=>'Synthetic fixture','icon'=>'fa-bell','color'=>'primary','is_read'=>false]);
