<?php
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/session-user.php';
if (session_status() === PHP_SESSION_NONE) session_start();
header('Cache-Control: no-store');

function annReply($data, $status = 200) {
    http_response_code($status);
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

function sendAnnouncementToUniversityEmails($conn, $announcementId, $title, $body, $university) {
    if ($university && $university !== 'كل الجامعات') {
        $stmt = $conn->prepare("SELECT email, university FROM users WHERE email <> '' AND university = ?");
        $stmt->bind_param('s', $university);
        $stmt->execute();
        $res = $stmt->get_result();
    } else {
        $res = $conn->query("SELECT email, university FROM users WHERE email <> ''");
    }

    $sentCount = 0;
    $logStmt = $conn->prepare("INSERT INTO announcement_email_logs (announcement_id, recipient_email, university, delivery_status) VALUES (?, ?, ?, ?)");
    while ($row = $res->fetch_assoc()) {
        $to = $row['email'];
        $uName = $row['university'] ?: $university;
        $subject = "إعلان جديد - UniLink: " . $title;
        $message = $title . "

" . $body . "

الجامعة: " . $uName;
        $headers = "Content-Type: text/plain; charset=UTF-8
From: noreply@unilink.edu.sa";
        $okMail = @mail($to, '=?UTF-8?B?' . base64_encode($subject) . '?=', $message, $headers);
        $statusStr = $okMail ? 'sent_or_queued' : 'logged_for_delivery';
        $logStmt->bind_param('isss', $announcementId, $to, $uName, $statusStr);
        $logStmt->execute();
        $sentCount++;
    }
    return $sentCount;
}

$method = $_SERVER['REQUEST_METHOD'];

if ($method === 'GET') {
    $reqUni = trim($_GET['university'] ?? '');
    if ($reqUni !== '' && $reqUni !== 'كل الجامعات') {
        $stmt = $conn->prepare("SELECT id, title, body, university, is_active, created_at FROM announcements WHERE is_active = 1 AND (university = ? OR university = 'كل الجامعات') ORDER BY id DESC");
        $stmt->bind_param('s', $reqUni);
        $stmt->execute();
        $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    } else {
        $rows = $conn->query("SELECT id, title, body, university, is_active, created_at FROM announcements WHERE is_active = 1 ORDER BY id DESC")->fetch_all(MYSQLI_ASSOC);
    }
    $logs = $conn->query("SELECT id, announcement_id, recipient_email, university, delivery_status, sent_at FROM announcement_email_logs ORDER BY id DESC LIMIT 50")->fetch_all(MYSQLI_ASSOC);
    annReply(['ok' => true, 'announcements' => $rows, 'email_logs' => $logs]);
}

if ($method !== 'POST') annReply(['ok' => false, 'error' => 'الطريقة غير مدعومة'], 405);
$user = freshSessionUser($conn);
if (!$user) annReply(['ok' => false, 'error' => 'يجب تسجيل الدخول'], 401);
if (!in_array($user['role'] ?? '', ['leader', 'doctor'], true)) {
    annReply(['ok' => false, 'error' => 'نشر الإعلانات متاح للمشرف والدكتور فقط'], 403);
}

$data = json_decode(file_get_contents('php://input'), true);
if (!is_array($data)) $data = $_POST;
$action = $data['action'] ?? 'add';

if ($action === 'delete') {
    $id = (int)($data['id'] ?? 0);
    if ($id <= 0) annReply(['ok' => false, 'error' => 'المعرف غير صحيح'], 400);
    $stmt = $conn->prepare("DELETE FROM announcements WHERE id = ?");
    $stmt->bind_param('i', $id);
    $stmt->execute();
    annReply(['ok' => true]);
}

$title = trim($data['title'] ?? '');
$body = trim($data['body'] ?? '');
$university = trim($data['university'] ?? 'كل الجامعات');
if ($title === '' || $body === '') annReply(['ok' => false, 'error' => 'يرجى إدخال عنوان ونص الإعلان'], 400);

$uid = (int)$user['id'];
$stmt = $conn->prepare("INSERT INTO announcements (title, body, university, is_active, created_by) VALUES (?, ?, ?, 1, ?)");
$stmt->bind_param('sssi', $title, $body, $university, $uid);
$stmt->execute();
$annId = $stmt->insert_id;

$notifiedCount = sendAnnouncementToUniversityEmails($conn, $annId, $title, $body, $university);
annReply(['ok' => true, 'id' => $annId, 'notified_emails' => $notifiedCount], 201);
