<?php
declare(strict_types=1);
require_once __DIR__ . '/../app/bootstrap.php';
require_login();
$user = $_SESSION['user'];
$module = (string)($_GET['module'] ?? 'students');
$allowed = ['students','staff','classes','subjects','attendance','fees','payments','exams','results','announcements'];
if (!in_array($module,$allowed,true)) { http_response_code(404); exit('Module not found.'); }
if (!in_array($user['role'],['admin','teacher'],true) || ($user['role']==='teacher' && !in_array($module,['attendance','exams','results'],true))) { http_response_code(403); exit('You do not have permission to access this module.'); }
$db = db(); $error=''; $success='';
function field(string $key): string { return trim((string)($_POST[$key] ?? '')); }
if ($_SERVER['REQUEST_METHOD']==='POST') {
    verify_csrf();
    try {
        if ($module==='students' && $user['role']==='admin') {
            if (strlen(field('password')) < 12) throw new RuntimeException('Initial password must contain at least 12 characters.');
            $db->beginTransaction();
            $q=$db->prepare("INSERT INTO users(name,username,email,password_hash,role,status) VALUES(?,?,?,?,'student','active')");
            $q->execute([field('name'),field('username'),field('email')?:null,password_hash(field('password'),PASSWORD_DEFAULT)]);
            $uid=(int)$db->lastInsertId();
            $q=$db->prepare('INSERT INTO students(user_id,admission_no,class_id,date_of_birth,guardian_name,guardian_phone,address) VALUES(?,?,?,?,?,?,?)');
            $q->execute([$uid,field('admission_no'),field('class_id')?:null,field('date_of_birth')?:null,field('guardian_name')?:null,field('guardian_phone')?:null,field('address')?:null]);
            $db->commit(); $success='Student record and initial login created.';
        } elseif ($module==='staff' && $user['role']==='admin') {
            if (strlen(field('password')) < 12) throw new RuntimeException('Initial password must contain at least 12 characters.');
            $db->beginTransaction();
            $q=$db->prepare("INSERT INTO users(name,username,email,password_hash,role,status) VALUES(?,?,?,?,'teacher','active')");
            $q->execute([field('name'),field('username'),field('email')?:null,password_hash(bin2hex(random_bytes(16)),PASSWORD_DEFAULT)]);
            $uid=(int)$db->lastInsertId();
            $q=$db->prepare('INSERT INTO staff(user_id,employee_no,designation,phone) VALUES(?,?,?,?)');
            $q->execute([$uid,field('employee_no'),field('designation')?:null,field('phone')?:null]);
            $db->commit(); $success='Staff record and initial login created.';
        } elseif ($module==='classes' && $user['role']==='admin') {
            $q=$db->prepare('INSERT INTO classes(name,section,room) VALUES(?,?,?)'); $q->execute([field('name'),field('section')?:null,field('room')?:null]); $success='Class added.';
        } elseif ($module==='subjects' && $user['role']==='admin') {
            $q=$db->prepare('INSERT INTO subjects(name,code) VALUES(?,?)'); $q->execute([field('name'),field('code')?:null]); $success='Subject added.';
        } elseif ($module==='attendance') {
            $q=$db->prepare('INSERT INTO attendance(student_id,class_id,attendance_date,status,marked_by,remarks) VALUES(?,?,?,?,?,?) ON DUPLICATE KEY UPDATE status=VALUES(status),class_id=VALUES(class_id),marked_by=VALUES(marked_by),remarks=VALUES(remarks)');
            $q->execute([field('student_id'),field('class_id')?:null,field('attendance_date'),field('status'),$user['id'],field('remarks')?:null]); $success='Attendance saved.';
        } elseif ($module==='fees' && $user['role']==='admin') {
            $q=$db->prepare('INSERT INTO fee_invoices(student_id,invoice_no,amount,due_date,status) VALUES(?,?,?,?,"unpaid")');
            $q->execute([field('student_id'),field('invoice_no'),field('amount'),field('due_date')]); $success='Fee invoice created.';
        } elseif ($module==='payments' && $user['role']==='admin') {
            $db->beginTransaction();
            $invoiceId=(int)field('invoice_id');
            $q=$db->prepare('SELECT amount FROM fee_invoices WHERE id=? FOR UPDATE'); $q->execute([$invoiceId]); $invoice=$q->fetch();
            $q=$db->prepare('SELECT COALESCE(SUM(amount),0) FROM fee_payments WHERE invoice_id=?'); $q->execute([$invoiceId]); $alreadyPaid=(float)$q->fetchColumn();
            $payment=(float)field('amount');
            if (!$invoice || $payment<=0 || $payment>((float)$invoice['amount']-$alreadyPaid)) throw new RuntimeException('Payment must be greater than zero and cannot exceed the outstanding invoice balance.');
            $q=$db->prepare('INSERT INTO fee_payments(invoice_id,amount,paid_at,method,reference,received_by) VALUES(?,?,NOW(),?,?,?)');
            $q->execute([$invoiceId,$payment,field('method')?:null,field('reference')?:null,$user['id']]);
            $q=$db->prepare('SELECT COALESCE(SUM(amount),0) FROM fee_payments WHERE invoice_id=?'); $q->execute([$invoiceId]); $paid=(float)$q->fetchColumn();
            $status=$paid >= (float)$invoice['amount'] ? 'paid' : 'partial';
            $q=$db->prepare('UPDATE fee_invoices SET status=? WHERE id=?'); $q->execute([$status,$invoiceId]);
            $db->commit(); $success='Payment recorded and invoice status updated.';
        } elseif ($module==='exams') {
            if ($user['role']==='admin') {
                $q=$db->prepare('INSERT INTO exams(title,class_id,starts_on,ends_on) VALUES(?,?,?,?)');
                $q->execute([field('title'),field('class_id'),field('starts_on')?:null,field('ends_on')?:null]); $success='Exam created.';
            } else { throw new RuntimeException('Teachers can view exams; exam creation is administrator-only.'); }
        } elseif ($module==='results') {
            $marks=(float)field('marks_obtained'); $total=(float)field('total_marks');
            if ($total<=0 || $marks<0 || $marks>$total) throw new RuntimeException('Marks must be between zero and total marks.');
            $q=$db->prepare('INSERT INTO exam_results(exam_id,subject_id,student_id,marks_obtained,total_marks,grade,remarks) VALUES(?,?,?,?,?,?,?)');
            $q->execute([field('exam_id'),field('subject_id'),field('student_id'),$marks,$total,field('grade')?:null,field('remarks')?:null]); $success='Exam result saved.';
        } elseif ($module==='announcements' && $user['role']==='admin') {
            $q=$db->prepare('INSERT INTO announcements(title,body,audience,published_at,created_by) VALUES(?,?,?,?,?)');
            $q->execute([field('title'),field('body'),field('audience'),field('published')==='1'?date('Y-m-d H:i:s'):null,$user['id']]); $success='Announcement saved.';
        } else { throw new RuntimeException('This action is not permitted for your role.'); }
    } catch(Throwable $ex) { if($db->inTransaction()) $db->rollBack(); $error=$ex instanceof PDOException?'Could not save record. Check required fields and duplicate values.':$ex->getMessage(); }
}
$classes=$db->query('SELECT id,name,section FROM classes ORDER BY name,section')->fetchAll();
$students=$db->query('SELECT s.id,s.admission_no,u.name FROM students s JOIN users u ON u.id=s.user_id ORDER BY u.name')->fetchAll();
$invoices=$db->query('SELECT f.id,f.invoice_no,u.name AS student,f.amount FROM fee_invoices f JOIN students s ON s.id=f.student_id JOIN users u ON u.id=s.user_id WHERE f.status IN (\'unpaid\',\'partial\') ORDER BY f.id DESC')->fetchAll();
$exams=$db->query('SELECT id,title FROM exams ORDER BY id DESC')->fetchAll();
$subjects=$db->query('SELECT id,name FROM subjects ORDER BY name')->fetchAll();
$forms = [
'students'=>['title'=>'Students','desc'=>'Admissions and student records','fields'=>[['name','Full name','text',true],['username','Portal username','text',true],['email','Email','email',false],['password','Initial password (min 12 characters)','password',true],['admission_no','Admission number','text',true],['class_id','Class','select',false],['date_of_birth','Date of birth','date',false],['guardian_name','Guardian name','text',false],['guardian_phone','Guardian phone','text',false],['address','Address','text',false]]],
'staff'=>['title'=>'Staff & Teachers','desc'=>'Employee directory','fields'=>[['name','Full name','text',true],['username','Portal username','text',true],['email','Email','email',false],['password','Initial password (min 12 characters)','password',true],['employee_no','Employee number','text',true],['designation','Designation','text',false],['phone','Phone','text',false]]],
'classes'=>['title'=>'Classes','desc'=>'Class and section setup','fields'=>[['name','Class name','text',true],['section','Section','text',false],['room','Room','text',false]]],
'subjects'=>['title'=>'Subjects','desc'=>'Subject catalogue','fields'=>[['name','Subject name','text',true],['code','Subject code','text',false]]],
'attendance'=>['title'=>'Attendance','desc'=>'Daily student attendance','fields'=>[['student_id','Student','select_student',true],['class_id','Class','select',false],['attendance_date','Date','date',true],['status','Status','attendance',true],['remarks','Remarks','text',false]]],
'fees'=>['title'=>'Fee invoices','desc'=>'Create student fee invoices','fields'=>[['student_id','Student','select_student',true],['invoice_no','Invoice number','text',true],['amount','Amount','number',true],['due_date','Due date','date',true]]],
'payments'=>['title'=>'Fee payments','desc'=>'Record received payments and update invoice balances','fields'=>[['invoice_id','Invoice','select_invoice',true],['amount','Payment amount','number',true],['method','Payment method','text',false],['reference','Reference','text',false]]],
'exams'=>['title'=>'Exams','desc'=>'Assessment schedule','fields'=>[['title','Exam title','text',true],['class_id','Class','select',true],['starts_on','Start date','date',false],['ends_on','End date','date',false]]],
'results'=>['title'=>'Exam results','desc'=>'Record marks for students','fields'=>[['exam_id','Exam','select_exam',true],['subject_id','Subject','select_subject',true],['student_id','Student','select_student',true],['marks_obtained','Marks obtained','number',true],['total_marks','Total marks','number',true],['grade','Grade','text',false],['remarks','Remarks','text',false]]],
'announcements'=>['title'=>'Announcements','desc'=>'Publish school notices','fields'=>[['title','Title','text',true],['body','Message','textarea',true],['audience','Audience','audience',true],['published','Publish now','checkbox',false]]]
];
$meta=$forms[$module];
$queries=[
'students'=>"SELECT s.id,s.admission_no,u.name,u.username,c.name AS class_name,c.section FROM students s JOIN users u ON u.id=s.user_id LEFT JOIN classes c ON c.id=s.class_id ORDER BY s.id DESC LIMIT 100",
'staff'=>"SELECT s.id,s.employee_no,u.name,u.username,s.designation,s.phone FROM staff s JOIN users u ON u.id=s.user_id ORDER BY s.id DESC LIMIT 100",
'classes'=>"SELECT id,name,section,room FROM classes ORDER BY name,section",
'subjects'=>"SELECT id,name,code FROM subjects ORDER BY name",
'attendance'=>"SELECT a.attendance_date,u.name AS student,a.status,a.remarks FROM attendance a JOIN students s ON s.id=a.student_id JOIN users u ON u.id=s.user_id ORDER BY a.attendance_date DESC LIMIT 100",
'fees'=>"SELECT f.invoice_no,u.name AS student,f.amount,f.due_date,f.status FROM fee_invoices f JOIN students s ON s.id=f.student_id JOIN users u ON u.id=s.user_id ORDER BY f.id DESC LIMIT 100",
'payments'=>"SELECT p.id,f.invoice_no,u.name AS student,p.amount,p.paid_at,p.method,p.reference FROM fee_payments p JOIN fee_invoices f ON f.id=p.invoice_id JOIN students s ON s.id=f.student_id JOIN users u ON u.id=s.user_id ORDER BY p.id DESC LIMIT 100",
'exams'=>"SELECT e.title,c.name AS class_name,e.starts_on,e.ends_on FROM exams e JOIN classes c ON c.id=e.class_id ORDER BY e.id DESC LIMIT 100",
'results'=>"SELECT e.title AS exam,su.name AS subject,u.name AS student,r.marks_obtained,r.total_marks,r.grade,r.remarks FROM exam_results r JOIN exams e ON e.id=r.exam_id JOIN subjects su ON su.id=r.subject_id JOIN students st ON st.id=r.student_id JOIN users u ON u.id=st.user_id ORDER BY r.id DESC LIMIT 100",
'announcements'=>"SELECT title,audience,published_at,created_at FROM announcements ORDER BY id DESC LIMIT 100"
];
$rows=$db->query($queries[$module])->fetchAll();
?><!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title><?=e($meta['title'])?> | Eduloopers</title><link rel="stylesheet" href="assets/app.css"></head><body><header class="topbar"><a class="wordmark" href="dashboard.php"><span class="brand-mark small">E</span> Eduloopers</a><div class="user-menu"><span><?=e($user['name'])?></span><a href="dashboard.php">Dashboard</a><a href="logout.php">Sign out</a></div></header><main class="dashboard"><p class="eyebrow">SCHOOL MANAGEMENT</p><h1><?=e($meta['title'])?></h1><p class="muted"><?=e($meta['desc'])?></p><?php if($error):?><div class="alert"><?=e($error)?></div><?php endif;?><?php if($success):?><div class="notice"><?=e($success)?></div><?php endif;?><section class="tile" style="margin:24px 0"><h2>Add record</h2><form method="post" class="data-form"><input type="hidden" name="csrf" value="<?=e(csrf_token())?>"><?php foreach($meta['fields'] as [$key,$label,$type,$required]):?><label><?=e($label)?><?php if($type==='select'||$type==='select_student'||$type==='select_invoice'||$type==='select_exam'||$type==='select_subject'):?><select name="<?=e($key)?>" <?=$required?'required':''?>><option value="">Select…</option><?php $options=$type==='select'?$classes:($type==='select_student'?$students:($type==='select_invoice'?$invoices:($type==='select_exam'?$exams:$subjects))); foreach($options as $option):?><option value="<?=e((string)$option['id'])?>"><?php if($type==='select'):?><?=e($option['name'].(!empty($option['section'])?' - '.$option['section']:''))?><?php elseif($type==='select_student'):?><?=e($option['admission_no'].' - '.$option['name'])?><?php elseif($type==='select_invoice'):?><?=e($option['invoice_no'].' - '.$option['student'].' ('.$option['amount'].')')?><?php else:?><?=e($option['title']??$option['name'])?><?php endif;?></option><?php endforeach;?></select><?php elseif($type==='attendance'):?><select name="status" required><option value="present">Present</option><option value="absent">Absent</option><option value="late">Late</option><option value="leave">Leave</option></select><?php elseif($type==='audience'):?><select name="audience" required><option value="all">Everyone</option><option value="teacher">Teachers</option><option value="student">Students</option><option value="parent">Parents</option><option value="admin">Administrators</option></select><?php elseif($type==='textarea'):?><textarea name="<?=e($key)?>" required rows="3"></textarea><?php elseif($type==='checkbox'):?><input type="checkbox" name="<?=e($key)?>" value="1"><?php else:?><input type="<?=e($type)?>" name="<?=e($key)?>" <?=$required?'required':''?> <?= $type==='number'?'min="0.01" step="0.01"':''?>><?php endif;?></label><?php endforeach;?><button type="submit">Save record</button></form></section><section class="tile"><h2>Existing records</h2><div class="table-wrap"><table><thead><tr><?php foreach(array_keys($rows[0]??[]) as $col):?><th><?=e(ucwords(str_replace('_',' ',$col)))?></th><?php endforeach;?></tr></thead><tbody><?php foreach($rows as $row):?><tr><?php foreach($row as $value):?><td><?=e((string)($value??'—'))?></td><?php endforeach;?></tr><?php endforeach;?><?php if(!$rows):?><tr><td>No records yet.</td></tr><?php endif;?></tbody></table></div></section></main></body></html>