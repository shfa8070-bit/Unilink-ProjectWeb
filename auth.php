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

$allowedRoles = ['student', 'doctor', 'leader'];

if ($action === 'register') {
    $name = trim($data['student_name'] ?? '');
    $university = trim($data['university'] ?? '');
    $major = trim($data['major'] ?? '');
    $email = strtolower(trim($data['email'] ?? ''));
    $password = $data['password'] ?? '';
    $role = trim($data['role'] ?? 'student');
    if (!in_array($role, $allowedRoles, true)) $role = 'student';
    if ($role === 'leader' && $university === '') $university = 'كل الجامعات';
    if ($role === 'leader' && $major === '') $major = 'مشرف';

    if ($name === '' || $email === '' || $password === '') respond(['ok' => false, 'error' => 'يرجى تعبئة جميع الحقول'], 400);
    if ($role !== 'leader' && ($university === '' || $major === '')) respond(['ok' => false, 'error' => 'يرجى تعبئة الجامعة والتخصص'], 400);
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) respond(['ok' => false, 'error' => 'البريد الإلكتروني غير صحيح'], 400);
    if ($university === 'كل الجامعات' && $role !== 'leader') respond(['ok' => false, 'error' => 'يرجى اختيار جامعة محددة'], 400);

    $stmt = $conn->prepare('SELECT id FROM users WHERE email=?');
    $stmt->bind_param('s', $email);
    $stmt->execute();
    $stmt->store_result();
    if ($stmt->num_rows > 0) respond(['ok' => false, 'error' => 'البريد الإلكتروني مسجل مسبقاً'], 409);
    $stmt->close();

    $hash = password_hash($password, PASSWORD_DEFAULT);
    $verified = 1;
    $stmt = $conn->prepare('INSERT INTO users (student_name, university, major, email, password_hash, role, verified) VALUES (?,?,?,?,?,?,?)');
    $stmt->bind_param('ssssssi', $name, $university, $major, $email, $hash, $role, $verified);
    $stmt->execute();
    respond(['ok' => true, 'message' => 'تم إنشاء الحساب بنجاح'], 201);
}

if ($action === 'login') {
    $email = strtolower(trim($data['email'] ?? ''));
    $password = $data['password'] ?? '';
    $selectedRole = trim($data['role'] ?? '');

    $stmt = $conn->prepare('SELECT id,student_name,university,major,email,password_hash,role,verified FROM users WHERE email=?');
    $stmt->bind_param('s', $email);
    $stmt->execute();
    $user = $stmt->get_result()->fetch_assoc();
    if (!$user || !password_verify($password, $user['password_hash'])) {
        respond(['ok' => false, 'error' => 'البريد الإلكتروني أو كلمة المرور غير صحيحة'], 401);
    }

    if ($selectedRole !== '' && in_array($selectedRole, $allowedRoles, true) && $user['role'] !== $selectedRole) {
        respond(['ok' => false, 'error' => 'التصنيف المختار لا يطابق تصنيف هذا الحساب'], 403);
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
