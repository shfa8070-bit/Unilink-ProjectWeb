<?php
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/session-user.php';
session_start();
header('Cache-Control: no-store');

function reply($data, $status = 200) {
    http_response_code($status);
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}
function fail($message, $status = 400) {
    reply(['ok' => false, 'error' => $message], $status);
}
function groupById($conn, $id) {
    $stmt = $conn->prepare('SELECT * FROM groups_table WHERE id = ?');
    $stmt->bind_param('i', $id);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    if (!$row) fail('المجموعة غير موجودة', 404);
    return $row;
}
function canManage($user, $group) {
    return $user && ($user['role'] === 'leader' ||
        (int)$user['id'] === (int)$group['owner_id']);
}
function publicGroup($group, $user) {
    $group['can_manage'] = (bool)canManage($user, $group);
    unset($group['invite_link'], $group['owner_id']);
    return $group;
}
function isVerified($conn, $userId, $university) {
    $stmt = $conn->prepare('SELECT user_id FROM university_verifications WHERE user_id = ? AND university = ?');
    $stmt->bind_param('is', $userId, $university);
    $stmt->execute();
    return (bool)$stmt->get_result()->fetch_assoc();
}
function textField($data, $key) {
    return is_string($data[$key] ?? null) ? trim($data[$key]) : '';
}

$domains = [
    'جامعة الأمير سطام بن عبدالعزيز' => 'std.psau.edu.sa',
    'جامعة الملك سعود' => 'student.ksu.edu.sa',
    'جامعة الأميرة نورة بنت عبدالرحمن' => 'pnu.edu.sa'
];
$user = freshSessionUser($conn);
$method = $_SERVER['REQUEST_METHOD'];
try {
    if ($method === 'GET') {
        $id = (int)($_GET['id'] ?? 0);
        if ($id > 0) {
            $group = groupById($conn, $id);
            $result = publicGroup($group, $user);
            if (($_GET['action'] ?? '') === 'edit') {
                if (!canManage($user, $group)) fail('غير مصرح بالتعديل', 403);
                $result['invite_link'] = $group['invite_link'];
            }
            reply(['ok' => true, 'group' => $result]);
        }
        $uni = trim($_GET['university'] ?? '');
        $level = trim($_GET['level'] ?? '');
        $stmt = $conn->prepare("SELECT * FROM groups_table WHERE (? = '' OR university = ?) AND (? = '' OR level = ?) ORDER BY id DESC");
        $stmt->bind_param('ssss', $uni, $uni, $level, $level);
        $stmt->execute();
        $rows = [];
        $res = $stmt->get_result();
        while ($row = $res->fetch_assoc()) $rows[] = publicGroup($row, $user);
        reply(['ok' => true, 'groups' => $rows]);
    }
    if ($method !== 'POST') fail('الطريقة غير مدعومة', 405);
    if (stripos($_SERVER['CONTENT_TYPE'] ?? '', 'application/json') !== 0) fail('صيغة الطلب غير مدعومة', 415);
    if (!$user) fail('يجب تسجيل الدخول أولاً', 401);
    $data = json_decode(file_get_contents('php://input'), true);
    if (!is_array($data)) fail('طلب غير صحيح');
    $action = $data['action'] ?? '';
    $id = (int)($data['id'] ?? 0);
    $userId = (int)$user['id'];

    if ($action === 'add' || $action === 'edit') {
        if ($action === 'edit' && !canManage($user, groupById($conn, $id))) fail('غير مصرح بالتعديل', 403);
        $uni = textField($data, 'university');
        $college = textField($data, 'college');
        $level = textField($data, 'level');
        $name = textField($data, 'group_name');
        $code = textField($data, 'course_code');
        $leader = textField($data, 'leader_name');
        $time = textField($data, 'meeting_time');
        $link = textField($data, 'invite_link');
        if (!isset($domains[$uni]) || !$college || !in_array($level, ['1','2','3','4','5','6','7','8'], true) || !$name || !$code || !$leader || !$link) fail('يرجى تعبئة جميع الحقول');
        if ($user['role'] !== 'leader' && $user['university'] !== $uni) fail('يمكنك إضافة أو تعديل مجموعات جامعتك فقط', 403);
        $host = strtolower(parse_url($link, PHP_URL_HOST) ?? '');
        $path = parse_url($link, PHP_URL_PATH) ?? '';
        if (strlen($link) > 500 || !filter_var($link, FILTER_VALIDATE_URL) || parse_url($link, PHP_URL_SCHEME) !== 'https' || !in_array($host, ['chat.whatsapp.com','t.me','telegram.me'], true) || $path === '' || $path === '/') fail('أدخل رابط دعوة HTTPS صحيحاً من واتساب أو تليجرام');
        if ($action === 'add') {
            $stmt = $conn->prepare('INSERT INTO groups_table (university,college,level,group_name,course_code,leader_name,meeting_time,invite_link,owner_id) VALUES (?,?,?,?,?,?,?,?,?)');
            $stmt->bind_param('ssssssssi', $uni,$college,$level,$name,$code,$leader,$time,$link,$userId);
            $stmt->execute();
            reply(['ok' => true, 'id' => $stmt->insert_id], 201);
        }
        $stmt = $conn->prepare('UPDATE groups_table SET university=?,college=?,level=?,group_name=?,course_code=?,leader_name=?,meeting_time=?,invite_link=? WHERE id=?');
        $stmt->bind_param('ssssssssi', $uni,$college,$level,$name,$code,$leader,$time,$link,$id);
        $stmt->execute();
        reply(['ok' => true, 'id' => $id]);
    }
    if ($action === 'delete') {
        if (!canManage($user, groupById($conn, $id))) fail('غير مصرح بالحذف', 403);
        $stmt = $conn->prepare('DELETE FROM groups_table WHERE id = ?');
        $stmt->bind_param('i', $id);
        $stmt->execute();
        reply(['ok' => true]);
    }
    if (in_array($action, ['join','send_otp','verify_otp'], true)) {
        $group = groupById($conn, $id);
        $uni = $group['university'];
        if (!isset($domains[$uni])) fail('التحقق غير متاح لهذه الجامعة');
        if (!$group['invite_link']) fail('لم يضف رابط دعوة لهذه المجموعة بعد');
        if ($action === 'join') {
            if (!isVerified($conn, $userId, $uni)) reply(['ok' => true, 'needs_verification' => true]);
            reply(['ok' => true, 'invite_link' => $group['invite_link']]);
        }
        if ($action === 'send_otp') {
            $email = strtolower(textField($data, 'email'));
            $domain = substr(strrchr($email, '@') ?: '', 1);
            if (!filter_var($email, FILTER_VALIDATE_EMAIL) || $domain !== $domains[$uni]) fail('أدخل بريداً جامعياً ينتهي بـ @' . $domains[$uni]);
            $otp = (string)random_int(100000,999999);
            $_SESSION['group_otp'] = ['user_id'=>$userId,'university'=>$uni,'email'=>$email,'code'=>$otp];
            reply(['ok'=>true,'demo_code'=>$otp]);
        }
        $pending = $_SESSION['group_otp'] ?? null;
        $otp = textField($data, 'otp');
        if (!$pending || $pending['user_id'] !== $userId || $pending['university'] !== $uni || !hash_equals($pending['code'], $otp)) fail('رمز التحقق غير صحيح');
        $email = $pending['email'];
        $stmt = $conn->prepare('INSERT INTO university_verifications (user_id, university, university_email) VALUES (?,?,?) ON DUPLICATE KEY UPDATE university_email=VALUES(university_email)');
        $stmt->bind_param('iss',$userId,$uni,$email);
        $stmt->execute();
        unset($_SESSION['group_otp']);
        reply(['ok'=>true,'message'=>'تم التحقق التجريبي']);
    }
    fail('إجراء غير معروف');
} catch (Throwable $e) {
    error_log($e->getMessage());
    fail('تعذر تنفيذ العملية في قاعدة البيانات',500);
}
