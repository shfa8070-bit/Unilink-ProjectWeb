<?php
ini_set('display_errors', '0');
error_reporting(0);
ob_start();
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
function ensureJoinedTable($conn) {
    $conn->query("CREATE TABLE IF NOT EXISTS `user_joined_groups` (
        `user_id` int(11) NOT NULL,
        `group_id` int(11) NOT NULL,
        `joined_at` timestamp NULL DEFAULT current_timestamp(),
        PRIMARY KEY (`user_id`, `group_id`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci");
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
    return $user && (in_array($user['role'] ?? '', ['leader', 'doctor'], true) ||
        (int)$user['id'] === (int)$group['owner_id']);
}
function publicGroup($group, $user) {
    $group['can_manage'] = (bool)canManage($user, $group);
    unset($group['invite_link'], $group['owner_id']);
    return $group;
}
function textField($data, $key) {
    return is_string($data[$key] ?? null) ? trim($data[$key]) : '';
}

$domains = [
    'جامعة الأمير سطام بن عبدالعزيز' => 'std.psau.edu.sa',
    'جامعة الملك سعود' => 'student.ksu.edu.sa',
    'جامعة الأميرة نورة بنت عبدالرحمن' => 'pnu.edu.sa'
];

ensureJoinedTable($conn);
$user = freshSessionUser($conn);
$method = $_SERVER['REQUEST_METHOD'];

try {
    if ($method === 'GET') {
        $actionGet = $_GET['action'] ?? '';
        if ($actionGet === 'my_groups') {
            if (!$user) {
                reply(['ok' => true, 'groups' => []]);
            }
            if (($user['role'] ?? '') === 'leader') {
                $stmt = $conn->prepare("SELECT * FROM groups_table ORDER BY id DESC");
                $stmt->execute();
                $rows = [];
                $res = $stmt->get_result();
                while ($row = $res->fetch_assoc()) $rows[] = publicGroup($row, $user);
                reply(['ok' => true, 'groups' => $rows]);
            }
            $uid = (int)$user['id'];
            $uname = trim($user['student_name'] ?? '');
            $stmt = $conn->prepare("SELECT DISTINCT g.* FROM groups_table g LEFT JOIN user_joined_groups j ON g.id = j.group_id WHERE j.user_id = ? OR g.owner_id = ? OR (? <> '' AND g.leader_name = ?) ORDER BY g.id DESC");
            $stmt->bind_param('iiss', $uid, $uid, $uname, $uname);
            $stmt->execute();
            $rows = [];
            $res = $stmt->get_result();
            while ($row = $res->fetch_assoc()) $rows[] = publicGroup($row, $user);
            reply(['ok' => true, 'groups' => $rows]);
        }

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

    $data = json_decode(file_get_contents('php://input'), true);
    if (!is_array($data)) fail('طلب غير صحيح');
    $action = $data['action'] ?? '';
    if ($action !== 'join' && $action !== 'send_otp' && !$user) fail('يجب تسجيل الدخول أولاً', 401);
    $id = (int)($data['id'] ?? 0);
    $userId = (int)$user['id'];

    if ($action === 'add' || $action === 'edit') {
        if ($action === 'edit' && !canManage($user, groupById($conn, $id))) fail('غير مصرح بالتعديل', 403);
        $uni = textField($data, 'university');
        $college = textField($data, 'college');
        $level = textField($data, 'level');
        $name = textField($data, 'group_name');
        $code = textField($data, 'course_code');
        $section = textField($data, 'section_number');
        $leader = textField($data, 'leader_name');
        $time = textField($data, 'meeting_time');
        $link = textField($data, 'invite_link');

        if (!ctype_alnum($code) || !ctype_digit($section)) {
            fail('تنبيه: رقم المادة يجب أن يحتوي على حروف وأرقام فقط، ورقم الشعبة أرقام فقط.');
        }
        if (!isset($domains[$uni]) || !$college || !in_array($level, ['1','2','3','4','5','6','7','8'], true) || !$name || !$code || !$section || !$leader || !$link) {
            fail('يرجى تعبئة جميع الحقول المطلوبة بما في ذلك رقم المادة ورقم الشعبة.');
        }
        if ($user['role'] !== 'leader' && $user['university'] !== $uni) {
            fail('يمكنك إضافة أو تعديل مجموعات جامعتك فقط.', 403);
        }

        if ($action === 'add') {
            $dupStmt = $conn->prepare('SELECT id FROM groups_table WHERE university = ? AND (course_code = ? OR section_number = ?)');
            $dupStmt->bind_param('sss', $uni, $code, $section);
        } else {
            $dupStmt = $conn->prepare('SELECT id FROM groups_table WHERE university = ? AND (course_code = ? OR section_number = ?) AND id <> ?');
            $dupStmt->bind_param('sssi', $uni, $code, $section, $id);
        }
        $dupStmt->execute();
        if ($dupStmt->get_result()->fetch_assoc()) {
            fail('تنبيه: لا يمكن إضافة أكثر من مجموعة بنفس رقم المادة أو رقم الشعبة داخل الجامعة نفسها حتى لا تتعارض المجموعات.');
        }

        $host = strtolower(parse_url($link, PHP_URL_HOST) ?? '');
        $path = parse_url($link, PHP_URL_PATH) ?? '';
        if (strlen($link) > 500 || !filter_var($link, FILTER_VALIDATE_URL) || parse_url($link, PHP_URL_SCHEME) !== 'https' || !in_array($host, ['chat.whatsapp.com','t.me','telegram.me'], true) || $path === '' || $path === '/') {
            fail('أدخل رابط دعوة HTTPS صحيحاً من واتساب أو تليجرام');
        }

        if ($action === 'add') {
            $stmt = $conn->prepare('$dupStmt = $conn->prepare("SELECT id FROM groups_table WHERE university = ? AND course_code = ? AND section_number = ? LIMIT 1");
if ($dupStmt) {
    $dupStmt->bind_param('sss', $university, $courseCode, $sectionNumber);
    $dupStmt->execute();
    $dupRes = $dupStmt->get_result();
    if ($dupRes && $dupRes->num_rows > 0) {
        groupReply(409, ['ok' => false, 'error' => 'يوجد مجموعة مسجلة مسبقاً بنفس رقم المادة ورقم الشعبة في هذه الجامعة']);
    }
}

INSERT INTO groups_table (university,college,level,group_name,course_code,section_number,leader_name,meeting_time,invite_link,owner_id) VALUES (?,?,?,?,?,?,?,?,?,?)');
            $stmt->bind_param('sssssssssi', $uni,$college,$level,$name,$code,$section,$leader,$time,$link,$userId);
            $stmt->execute();
            $newId = (int)$stmt->insert_id;
            $joinStmt = $conn->prepare('INSERT IGNORE INTO user_joined_groups (user_id, group_id) VALUES (?, ?)');
            $joinStmt->bind_param('ii', $userId, $newId);
            $joinStmt->execute();
            reply(['ok' => true, 'id' => $newId], 201);
        }

        $stmt = $conn->prepare('UPDATE groups_table SET university=?,college=?,level=?,group_name=?,course_code=?,section_number=?,leader_name=?,meeting_time=?,invite_link=? WHERE id=?');
        $stmt->bind_param('sssssssssi', $uni,$college,$level,$name,$code,$section,$leader,$time,$link,$id);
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

    if ($action === 'send_otp') {
        $group = groupById($conn, $id);
        $uniEmail = strtolower(textField($data, 'university_email'));
        if ($uniEmail === '' || !filter_var($uniEmail, FILTER_VALIDATE_EMAIL)) {
            fail('يرجى إدخال بريد جامعي صحيح.');
        }
        $otpCode = (string)random_int(100000, 999999);
        $_SESSION['group_join_otp'] = [
            'group_id' => $id,
            'email' => $uniEmail,
            'code' => $otpCode,
            'expires' => time() + 600
        ];
        reply(['ok' => true, 'demo_code' => $otpCode]);
    }

    if ($action === 'join') {
        $group = groupById($conn, $id);
        if (!$group['invite_link']) fail('لم يضف رابط دعوة لهذه المجموعة بعد');
        $uniEmail = strtolower(textField($data, 'university_email'));
        $otpInput = textField($data, 'otp');
        $otpSession = $_SESSION['group_join_otp'] ?? null;
        if (!$otpSession || (int)($otpSession['group_id'] ?? 0) !== $id || ($otpSession['email'] ?? '') !== $uniEmail || time() > (int)($otpSession['expires'] ?? 0)) {
            fail('يرجى إرسال رمز التحقق (OTP) أولاً.');
        }
        if ($otpInput === '' || !hash_equals((string)$otpSession['code'], $otpInput)) {
            fail('رمز التحقق (OTP) غير صحيح.');
        }
        unset($_SESSION['group_join_otp']);
        if (!$user) {
            if ($uniEmail === '' || !filter_var($uniEmail, FILTER_VALIDATE_EMAIL)) {
                fail('يرجى إدخال بريد جامعي صحيح للانضمام إلى المجموعة.');
            }
            if (!isset($_SESSION['guest_joined_groups'])) $_SESSION['guest_joined_groups'] = [];
            if (!in_array($id, $_SESSION['guest_joined_groups'], true)) {
                $_SESSION['guest_joined_groups'][] = $id;
            }
            reply(['ok' => true, 'invite_link' => $group['invite_link'], 'joined' => true]);
        }
        $joinStmt = $conn->prepare('INSERT IGNORE INTO user_joined_groups (user_id, group_id) VALUES (?, ?)');
        $joinStmt->bind_param('ii', $userId, $id);
        $joinStmt->execute();
        reply(['ok' => true, 'invite_link' => $group['invite_link'], 'joined' => true]);
    }

    fail('إجراء غير معروف');
} catch (Throwable $e) {
    if ($conn->errno === 1062) {
        fail('تنبيه: لا يمكن إضافة أكثر من مجموعة بنفس رقم المادة أو رقم الشعبة داخل الجامعة نفسها حتى لا تتعارض المجموعات.');
    }
    error_log($e->getMessage());
    fail('تعذر تنفيذ العملية في قاعدة البيانات', 500);
}
