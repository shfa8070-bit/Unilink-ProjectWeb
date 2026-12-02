<?php // بداية كود PHP
function freshSessionUser($conn) { // دالة لجلب بيانات المستخدم المحدّثة مباشرة من قاعدة البيانات والتحقق من جلسته
    $id = (int)($_SESSION['user']['id'] ?? 0); // استخراج معرّف المستخدم من الجلسة وتحويله لعدد صحيح
    if (!$id) return null; // إرجاع null إذا لم يكن هناك معرّف مستخدم في الجلسة
    $stmt = $conn->prepare('SELECT id, student_name, university, major, email, role, verified FROM users WHERE id=?'); // تحضير استعلام SQL آمن لجلب بيانات المستخدم من جدول users
    $stmt->bind_param('i', $id); // ربط معرّف المستخدم بالاستعلام
    $stmt->execute(); // تنفيذ الاستعلام
    $user = $stmt->get_result()->fetch_assoc(); // جلب صف بيانات المستخدم كمصفوفة ترابطية
    if (!$user) { unset($_SESSION['user'], $_SESSION['group_otp']); return null; } // مسح بيانات الجلسة ورمز التحقق وإرجاع null إذا لم يعد المستخدم موجوداً
    if (isset($_SESSION['user']['university']) && $_SESSION['user']['university'] !== $user['university']) unset($_SESSION['group_otp']); // مسح رمز التحقق المؤقت إذا تغيّرت جامعة المستخدم
    $_SESSION['user'] = $user; // تحديث بيانات المستخدم المخزنة في الجلسة بالبيانات الحديثة
    return $user; // إرجاع مصفوفة بيانات المستخدم
} // نهاية دالة freshSessionUser
