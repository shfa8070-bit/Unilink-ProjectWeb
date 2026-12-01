<?php
function freshSessionUser($conn) {
    $id = (int)($_SESSION['user']['id'] ?? 0);
    if (!$id) return null;
    $stmt = $conn->prepare('SELECT id, student_name, university, major, email, role, verified FROM users WHERE id=?');
    $stmt->bind_param('i', $id);
    $stmt->execute();
    $user = $stmt->get_result()->fetch_assoc();
    if (!$user) { unset($_SESSION['user'], $_SESSION['group_otp']); return null; }
    if (isset($_SESSION['user']['university']) && $_SESSION['user']['university'] !== $user['university']) unset($_SESSION['group_otp']);
    $_SESSION['user'] = $user;
    return $user;
}
