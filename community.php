<?php
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/session-user.php';
if (session_status() === PHP_SESSION_NONE) session_start();
header('Cache-Control: no-store');

function ensureCommunitySeeded(mysqli $conn): void {
    $res = $conn->query("SELECT COUNT(*) AS cnt FROM community_messages");
    $row = $res ? $res->fetch_assoc() : null;
    if ($row && (int)$row['cnt'] >= 9) {
        return;
    }
    $conn->query("DELETE FROM community_messages");
    $seeds = [
        ['د. خالد المنصور', 'doctor', 'جامعة الأمير سطام بن عبدالعزيز', 'أهلاً بكم في نقاش المجتمع، يمكنكم طرح استفساراتكم حول المقررات ومشاركة الملفات المفيدة.', null, null],
        ['فاطمة محمد', 'student', 'جامعة الأمير سطام بن عبدالعزيز', 'شكراً دكتور، هل يوجد نموذج اختبار إضافي لمقرر هندسة البرمجيات؟', null, null],
        ['د. خالد المنصور', 'doctor', 'جامعة الأمير سطام بن عبدالعزيز', 'تم رفع ملخص الوحدة الثالثة ونموذج تدريبي، بالتوفيق للجميع.', 'psau-se-1.pdf', 'resources/psau-se-1.pdf'],
        ['د. عبدالرحمن القحطاني', 'doctor', 'جامعة الملك سعود', 'حياكم الله طلاب وطالبات جامعة الملك سعود، تفضلوا بكتابة أسئلتكم حول مقررات هذا الفصل.', null, null],
        ['سارة العتيبي', 'student', 'جامعة الملك سعود', 'يعطيك العافية دكتور، هل موعد المحاضرة التعويضية ثابت يوم الأحد؟', null, null],
        ['د. عبدالرحمن القحطاني', 'doctor', 'جامعة الملك سعود', 'نعم الموعد ثابت، وهذه أوراق مراجعة لمقرر الفسيولوجيا الطبية.', 'ksu-med-1.pdf', 'resources/ksu-med-1.pdf'],
        ['د. نورة السبيعي', 'doctor', 'جامعة الأميرة نورة بنت عبدالرحمن', 'مرحباً بالجميع في مجتمع جامعة الأميرة نورة، يسعدنا تعاونكم وتبادل الفائدة العلمية.', null, null],
        ['نورة المحاول', 'student', 'جامعة الأميرة نورة بنت عبدالرحمن', 'شكراً دكتورة، هل يوجد ملف إرشادي للقيود المحاسبية قبل الاختبار؟', null, null],
        ['د. نورة السبيعي', 'doctor', 'جامعة الأميرة نورة بنت عبدالرحمن', 'تم إرفاق ملف إرشادي وتدريبات إضافية لمقرر المحاسبة المالية.', 'pnu-acc-1.pdf', 'resources/pnu-acc-1.pdf']
    ];
    $stmt = $conn->prepare("INSERT INTO community_messages (sender_name, sender_role, university, message_text, attachment_name, attachment_path) VALUES (?, ?, ?, ?, ?, ?)");
    foreach ($seeds as $s) {
        $stmt->bind_param('ssssss', $s[0], $s[1], $s[2], $s[3], $s[4], $s[5]);
        $stmt->execute();
    }
}

function commReply($data, $status = 200) {
    http_response_code($status);
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

$method = $_SERVER['REQUEST_METHOD'];

if ($method === 'GET') {
    $reqUni = trim($_GET['university'] ?? '');
    if ($reqUni !== '' && $reqUni !== 'كل الجامعات') {
        $stmt = $conn->prepare("SELECT id, sender_name, sender_role, university, message_text, attachment_name, attachment_path, created_at FROM community_messages WHERE university = ? ORDER BY id ASC LIMIT 200");
        $stmt->bind_param('s', $reqUni);
        $stmt->execute();
        $msgs = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    } else {
        $res = $conn->query("SELECT id, sender_name, sender_role, university, message_text, attachment_name, attachment_path, created_at FROM community_messages ORDER BY id ASC LIMIT 200");
        $msgs = $res->fetch_all(MYSQLI_ASSOC);
    }
    commReply(['ok' => true, 'messages' => $msgs]);
}

if ($method !== 'POST') commReply(['ok' => false, 'error' => 'الطريقة غير مدعومة'], 405);
$user = freshSessionUser($conn);
if (!$user) commReply(['ok' => false, 'error' => 'يجب تسجيل الدخول لإرسال رسالة في المجتمع'], 401);

$isMultipart = stripos($_SERVER['CONTENT_TYPE'] ?? '', 'multipart/form-data') === 0;
if ($isMultipart) {
    $data = $_POST;
} else {
    $decoded = json_decode(file_get_contents('php://input'), true);
    $data = is_array($decoded) ? $decoded : $_POST;
}

$action = $data['action'] ?? 'send';
if ($action === 'delete') {
    $msgId = (int)($data['id'] ?? 0);
    if ($msgId <= 0) commReply(['ok' => false, 'error' => 'المعرف غير صحيح'], 400);
    $chk = $conn->prepare("SELECT sender_id FROM community_messages WHERE id = ?");
    $chk->bind_param('i', $msgId);
    $chk->execute();
    $row = $chk->get_result()->fetch_assoc();
    if (!$row) commReply(['ok' => false, 'error' => 'الرسالة غير موجودة'], 404);
    if (($user['role'] ?? '') !== 'leader' && (int)$row['sender_id'] !== (int)$user['id']) {
        commReply(['ok' => false, 'error' => 'غير مصرح بحذف الرسالة'], 403);
    }
    $del = $conn->prepare("DELETE FROM community_messages WHERE id = ?");
    $del->bind_param('i', $msgId);
    $del->execute();
    commReply(['ok' => true]);
}

$text = trim($data['message_text'] ?? '');
$attName = '';
$attPath = '';

if (!empty($_FILES['attachment']) && $_FILES['attachment']['error'] === UPLOAD_ERR_OK) {
    $origName = basename($_FILES['attachment']['name']);
    $ext = strtolower(pathinfo($origName, PATHINFO_EXTENSION));
    $allowedExt = ['pdf', 'png', 'jpg', 'jpeg', 'webp', 'doc', 'docx', 'txt', 'zip'];
    $maxBytes = 8 * 1024 * 1024;
    if (!in_array($ext, $allowedExt, true)) {
        commReply(['ok' => false, 'error' => 'نوع الملف غير مسموح به'], 400);
    }
    if ($_FILES['attachment']['size'] > $maxBytes) {
        commReply(['ok' => false, 'error' => 'حجم الملف يتجاوز الحد المسموح (8MB)'], 400);
    }
    $uploadDir = __DIR__ . '/uploads/community';
    if (!is_dir($uploadDir)) mkdir($uploadDir, 0775, true);
    $safeFile = uniqid('msg_', true) . '.' . $ext;
    $target = $uploadDir . '/' . $safeFile;
    if (!move_uploaded_file($_FILES['attachment']['tmp_name'], $target)) {
        commReply(['ok' => false, 'error' => 'تعذر حفظ الملف المرفق'], 500);
    }
    $attName = $origName;
    $attPath = 'uploads/community/' . $safeFile;
}

if ($text === '' && $attPath === '') {
    commReply(['ok' => false, 'error' => 'اكتب رسالة أو أرفق ملفاً قبل الإرسال'], 400);
}
if ($text === '') {
    $text = 'مرفق: ' . $attName;
}

$senderId = (int)$user['id'];
$senderName = $user['student_name'];
$senderRole = $user['role'] ?: 'student';
$uni = $user['university'] ?: '';

$stmt = $conn->prepare("INSERT INTO community_messages (sender_id, sender_name, sender_role, university, message_text, attachment_name, attachment_path) VALUES (?, ?, ?, ?, ?, ?, ?)");
$stmt->bind_param('issssss', $senderId, $senderName, $senderRole, $uni, $text, $attName, $attPath);
$stmt->execute();

commReply(['ok' => true, 'id' => $stmt->insert_id], 201);
