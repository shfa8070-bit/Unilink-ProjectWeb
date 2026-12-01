<?php
ini_set('display_errors', '0');
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/session-user.php';
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
header('Cache-Control: no-store');
$data = json_decode(file_get_contents('php://input'), true);
if (!is_array($data)) $data = $_POST;
$action = $data['action'] ?? ($_GET['action'] ?? '');
function respond($data, $status = 200) {
    http_response_code($status);
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}
if ($action === 'register') {
    $name = trim($data['student_name'] ?? '');
    $university = trim($data['university'] ?? '');
    $major = trim($data['major'] ?? '');
    $email = strtolower(trim($data['email'] ?? ''));
    $password = $data['password'] ?? '';
    if ($name === '' || $university === '' || $major === '' || $email === '' || $password === '') respond(['ok' => false, 'error' => 'يرجى تعبئة جميع الحقول'], 400);
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) respond(['ok' => false, 'error' => 'البريد الإلكتروني غير صحيح'], 400);
    if ($university === 'كل الجامعات') respond(['ok' => false, 'error' => 'يرجى اختيار جامعة محددة'], 400);
    $stmt = $conn->prepare('SELECT id FROM users WHERE email=?');
    $stmt->bind_param('s', $email);
    $stmt->execute();
    $stmt->store_result();
    if ($stmt->num_rows > 0) respond(['ok' => false, 'error' => 'البريد الإلكتروني مسجل مسبقاً'], 409);
    $stmt->close();
    $hash = password_hash($password, PASSWORD_DEFAULT);
    $stmt = $conn->prepare('INSERT INTO users (student_name, university, major, email, password_hash) VALUES (?,?,?,?,?)');
    $stmt->bind_param('sssss', $name, $university, $major, $email, $hash);
    $stmt->execute();
    respond(['ok' => true, 'message' => 'تم إنشاء الحساب بنجاح'], 201);
}
if ($action === 'login') {
    $email = strtolower(trim($data['email'] ?? ''));
    $password = $data['password'] ?? '';
    $stmt = $conn->prepare('SELECT id,student_name,university,major,email,password_hash,role,verified FROM users WHERE email=?');
    $stmt->bind_param('s', $email);
    $stmt->execute();
    $user = $stmt->get_result()->fetch_assoc();
    if (!$user || !password_verify($password, $user['password_hash'])) {
        respond(['ok' => false, 'error' => 'البريد الإلكتروني أو كلمة المرور غير صحيحة'], 401);
    }
    unset($user['password_hash']);
    session_regenerate_id(true);
    $_SESSION['user'] = $user;
    respond(['ok' => true, 'user' => $user]);
}
if ($action === 'me') {
    $user = freshSessionUser($conn);
    if (!$user) respond(['ok' => false, 'error' => 'يجب تسجيل الدخول'], 401);
    respond(['ok' => true, 'user' => $user]);
}
if ($action === 'logout') {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST' || stripos($_SERVER['CONTENT_TYPE'] ?? '', 'application/json') !== 0) respond(['ok' => false, 'error' => 'طلب غير صحيح'], 405);
    $_SESSION = [];
    session_destroy();
    respond(['ok' => true, 'message' => 'تم تسجيل الخروج']);
}
respond(['ok' => false, 'error' => 'إجراء غير معروف'], 400);
