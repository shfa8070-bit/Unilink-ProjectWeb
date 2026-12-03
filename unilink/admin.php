<?php
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/session-user.php';
session_start();
header('Cache-Control: no-store');

function adminReply($data, $status=200) {
    http_response_code($status);
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}
function adminFail($message,$status=400) { adminReply(['ok'=>false,'error'=>$message],$status); }
function field($data,$key) { return is_string($data[$key] ?? null) ? trim($data[$key]) : ''; }

try {
    $user = freshSessionUser($conn);
    if (!$user) adminFail('يجب تسجيل الدخول',401);
    if ($user['role'] !== 'leader') adminFail('هذه الصفحة للمشرف فقط',403);

    $method = $_SERVER['REQUEST_METHOD'];
    if ($method === 'GET') {
        $users = $conn->query("SELECT id,student_name,university,major,email,role FROM users ORDER BY FIELD(role,'doctor','leader','student'), id DESC")->fetch_all(MYSQLI_ASSOC);
        $groups = $conn->query('SELECT id,university,college,level,group_name,course_code,section_number,leader_name,meeting_time FROM groups_table ORDER BY id DESC')->fetch_all(MYSQLI_ASSOC);
        $shares = $conn->query('SELECT id,university,course_code,title,category,content_type,summary,text_body,file_name FROM shares_table ORDER BY id DESC')->fetch_all(MYSQLI_ASSOC);
        $announcements = $conn->query('SELECT id,title,body,university,is_active,created_at FROM announcements ORDER BY id DESC')->fetch_all(MYSQLI_ASSOC);
        $emailLogs = $conn->query('SELECT id,announcement_id,recipient_email,university,delivery_status,sent_at FROM announcement_email_logs ORDER BY id DESC LIMIT 50')->fetch_all(MYSQLI_ASSOC);
        adminReply(['ok'=>true,'users'=>$users,'groups'=>$groups,'shares'=>$shares,'announcements'=>$announcements,'email_logs'=>$emailLogs]);
    }

    if ($method !== 'POST') adminFail('الطريقة غير مدعومة',405);
    if (stripos($_SERVER['CONTENT_TYPE'] ?? '', 'application/json') !== 0) adminFail('صيغة الطلب غير مدعومة',415);

    $data = json_decode(file_get_contents('php://input'),true);
    if (!is_array($data)) adminFail('طلب غير صحيح');
    $id = (int)($data['id'] ?? 0);
    $action = $data['action'] ?? '';
    $universities = ['جامعة الأمير سطام بن عبدالعزيز','جامعة الملك سعود','جامعة الأميرة نورة بنت عبدالرحمن','كل الجامعات'];
    $allowedRoles = ['student','doctor','leader'];

    if ($action === 'add_user') {
        $name = field($data,'student_name');
        $uni = field($data,'university');
        $major = field($data,'major');
        $email = strtolower(field($data,'email'));
        $role = field($data,'role');
        $password = $data['password'] ?? 'UniLink@2026';
        if (!in_array($role, $allowedRoles, true)) $role = 'doctor';
        if (!$name || !$email || !filter_var($email, FILTER_VALIDATE_EMAIL)) adminFail('تحقق من الاسم والبريد الإلكتروني');
        if ($role !== 'leader' && !in_array($uni, ['جامعة الأمير سطام بن عبدالعزيز','جامعة الملك سعود','جامعة الأميرة نورة بنت عبدالرحمن'], true)) {
            adminFail('اختر جامعة معتمدة');
        }
        $chk = $conn->prepare('SELECT id FROM users WHERE email=?');
        $chk->bind_param('s', $email);
        $chk->execute();
        if ($chk->get_result()->fetch_assoc()) adminFail('البريد مسجل مسبقاً', 409);

        $hash = password_hash($password, PASSWORD_DEFAULT);
        $verified = 1;
        $ins = $conn->prepare('INSERT INTO users (student_name,university,major,email,password_hash,role,verified) VALUES (?,?,?,?,?,?,?)');
        $ins->bind_param('ssssssi', $name, $uni, $major, $email, $hash, $role, $verified);
        $ins->execute();
        adminReply(['ok'=>true,'id'=>$ins->insert_id], 201);
    }

    if ($action === 'edit_student' || $action === 'edit_user' || $action === 'delete_student' || $action === 'delete_user') {
        if ($id <= 0) adminFail('المعرف غير صحيح');
        $stmt = $conn->prepare("SELECT id FROM users WHERE id=?");
        $stmt->bind_param('i',$id); $stmt->execute();
        if (!$stmt->get_result()->fetch_assoc()) adminFail('الحساب غير موجود',404);

        if ($action === 'edit_student' || $action === 'edit_user') {
            $name = field($data,'student_name');
            $uni = field($data,'university');
            $major = field($data,'major');
            $email = strtolower(field($data,'email'));
            $role = field($data,'role');
            if (!in_array($role, $allowedRoles, true)) $role = 'student';
            if (!$name || !filter_var($email,FILTER_VALIDATE_EMAIL) || mb_strlen($name)>150 || mb_strlen($email)>150) adminFail('تحقق من بيانات المستخدم');

            $stmt = $conn->prepare('SELECT id FROM users WHERE email=? AND id<>?');
            $stmt->bind_param('si',$email,$id); $stmt->execute();
            if ($stmt->get_result()->fetch_assoc()) adminFail('البريد مسجل مسبقاً',409);

            $stmt = $conn->prepare("UPDATE users SET student_name=?,university=?,major=?,email=?,role=? WHERE id=?");
            $stmt->bind_param('sssssi',$name,$uni,$major,$email,$role,$id); $stmt->execute();
            adminReply(['ok'=>true]);
        }

        $conn->begin_transaction();
        try {
            $stmt = $conn->prepare('UPDATE groups_table SET owner_id=NULL WHERE owner_id=?');
            $stmt->bind_param('i',$id); $stmt->execute();
            $stmt = $conn->prepare("DELETE FROM users WHERE id=?");
            $stmt->bind_param('i',$id); $stmt->execute();
            $conn->commit();
        } catch (Throwable $e) { $conn->rollback(); throw $e; }
        adminReply(['ok'=>true]);
    }

    if ($action === 'edit_share') {
        if ($id <= 0) adminFail('المعرف غير صحيح');
        $title = field($data,'title');
        $summary = field($data,'summary');
        $text = field($data,'text_body');
        $category = field($data,'category');
        $allowedCategories = ['أخبار', 'ملخص', 'ملخصات', 'نماذج اختبارات', 'كتاب المادة', 'غير ذلك'];
        if (!in_array($category, $allowedCategories, true)) $category = 'ملخصات';
        if (!$title || !$summary || mb_strlen($title)>200) adminFail('يرجى إدخال العنوان والملخص');

        $stmt = $conn->prepare('SELECT content_type FROM shares_table WHERE id=?');
        $stmt->bind_param('i',$id); $stmt->execute();
        $share = $stmt->get_result()->fetch_assoc();
        if (!$share) adminFail('المصدر غير موجود',404);
        $contentType = $share['content_type'] ?: ($text !== '' ? 'نص' : 'ملف');

        $stmt = $conn->prepare('UPDATE shares_table SET title=?,category=?,content_type=?,summary=?,text_body=? WHERE id=?');
        $stmt->bind_param('sssssi',$title,$category,$contentType,$summary,$text,$id); $stmt->execute();
        adminReply(['ok'=>true]);
    }

    if ($action === 'delete_share') {
        if ($id <= 0) adminFail('المعرف غير صحيح');
        $stmt = $conn->prepare('DELETE FROM shares_table WHERE id=?');
        $stmt->bind_param('i',$id); $stmt->execute();
        adminReply(['ok'=>true]);
    }

    adminFail('إجراء غير معروف');
} catch (Throwable $e) {
    error_log($e->getMessage());
    adminFail('تعذر تنفيذ العملية',500);
}
