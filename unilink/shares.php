<?php
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/session-user.php';
session_start();

function ensureSharesSeeded(mysqli $conn): void {
    $res = $conn->query("SELECT COUNT(*) AS cnt FROM shares_table");
    $row = $res ? $res->fetch_assoc() : null;
    if ($row && (int)$row['cnt'] >= 9) {
        return;
    }
    $conn->query("DELETE FROM shares_table");
    $seeds = [
        ['جامعة الأمير سطام بن عبدالعزيز', 'SE201', 'ملخص نماذج هندسة البرمجيات', 'ملخصات', 'ملخصات', 'ملخص شامل لمفاهيم هندسة البرمجيات ونماذج التطوير.', 'ملخص يغطي دورة حياة البرمجيات والاختبار.', 'psau-se-1.pdf', 'resources/psau-se-1.pdf'],
        ['جامعة الأمير سطام بن عبدالعزيز', 'CS382', 'نموذج اختبار برمجة الويب', 'نماذج اختبارات', 'نماذج اختبارات', 'نموذج اختبار تطبيقي في HTML وCSS وJavaScript.', 'أسئلة تدريبية في تطوير الويب.', 'psau-se-2.pdf', 'resources/psau-se-2.pdf'],
        ['جامعة الأمير سطام بن عبدالعزيز', 'CS102', 'ملخص قواعد البيانات', 'ملخصات', 'ملخصات', 'ملخص الجداول والعلاقات واستعلامات SQL.', 'مراجعة سريعة لقواعد البيانات.', 'psau-other-1.pdf', 'resources/psau-other-1.pdf'],
        ['جامعة الملك سعود', 'MED204', 'ملخص الوظائف الفسيولوجية', 'ملخصات', 'ملخصات', 'ملخص مراجعة لمقرر الفسيولوجيا الطبية.', 'ملخص الأجهزة الحيوية والوظائف.', 'ksu-med-2.pdf', 'resources/ksu-med-2.pdf'],
        ['جامعة الملك سعود', 'MED201', 'نموذج اختبار التشريح العام', 'نماذج اختبارات', 'نماذج اختبارات', 'نموذج اختبار تدريبي لمقرر التشريح.', 'أسئلة مراجعة للتشريح.', 'ksu-med-1.pdf', 'resources/ksu-med-1.pdf'],
        ['جامعة الملك سعود', 'STAT101', 'ملخص الإحصاء الحيوي', 'ملخصات', 'ملخصات', 'ملخص الاحتمالات والتوزيعات الإحصائية.', 'ملخص أساسيات الإحصاء.', 'ksu-other-1.pdf', 'resources/ksu-other-1.pdf'],
        ['جامعة الأميرة نورة بنت عبدالرحمن', 'ACC201', 'نموذج اختبار المحاسبة المالية', 'نماذج اختبارات', 'نماذج اختبارات', 'نموذج اختبار للقيود المحاسبية والقوائم المالية.', 'تدريبات المحاسبة المالية.', 'pnu-acc-1.pdf', 'resources/pnu-acc-1.pdf'],
        ['جامعة الأميرة نورة بنت عبدالرحمن', 'ACC302', 'ملخص محاسبة التكاليف', 'ملخصات', 'ملخصات', 'ملخص توزيع التكاليف وتحليل الانحرافات.', 'ملخص محاسبة التكاليف.', 'pnu-acc-2.pdf', 'resources/pnu-acc-2.pdf'],
        ['جامعة الأميرة نورة بنت عبدالرحمن', 'FIN210', 'نموذج اختبار أساسيات التمويل', 'نماذج اختبارات', 'نماذج اختبارات', 'نموذج اختبار في القيمة الزمنية للنقود وتقييم المشاريع.', 'أسئلة تدريبية في التمويل.', 'pnu-other-1.pdf', 'resources/pnu-other-1.pdf']
    ];
    $stmt = $conn->prepare("INSERT INTO shares_table (university, course_code, title, category, content_type, text_body, summary, file_name, file_path) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
    foreach ($seeds as $s) {
        $stmt->bind_param('sssssssss', $s[0], $s[1], $s[2], $s[3], $s[4], $s[5], $s[6], $s[7], $s[8]);
        $stmt->execute();
    }
}

function shareResponse($data, $status = 200) {
    http_response_code($status);
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

$allowedCategories = ['أخبار', 'ملخصات', 'نماذج اختبارات', 'كتاب المادة'];
$method = $_SERVER['REQUEST_METHOD'];

if ($method === 'GET') {
    $uni = trim($_GET['university'] ?? '');
    $course = trim($_GET['course_code'] ?? '');
    $cat = trim($_GET['category'] ?? '');
    $stmt = $conn->prepare("SELECT id, university, course_code, title, category, content_type, text_body, summary, file_name, file_path FROM shares_table WHERE (? = '' OR ? = 'كل الجامعات' OR university = ? OR university = 'كل الجامعات') AND (? = '' OR course_code = ?) AND (? = '' OR category = ? OR content_type = ?) ORDER BY id DESC");
    $stmt->bind_param('sssssss', $uni, $uni, $uni, $course, $course, $cat, $cat);
    $stmt->execute();
    shareResponse(['ok'=>true,'shares'=>$stmt->get_result()->fetch_all(MYSQLI_ASSOC)]);
}

if ($method !== 'POST') shareResponse(['ok'=>false,'error'=>'الطريقة غير مدعومة'],405);
$user = freshSessionUser($conn);
if (!$user) shareResponse(['ok'=>false,'error'=>'يجب تسجيل الدخول'],401);

$data = json_decode(file_get_contents('php://input'),true);
if (!is_array($data)) shareResponse(['ok'=>false,'error'=>'بيانات غير صحيحة'],400);

$action = $data['action'] ?? 'add';
if ($action === 'delete') {
    if (($user['role'] ?? '') !== 'leader' && ($user['role'] ?? '') !== 'doctor') {
        shareResponse(['ok'=>false,'error'=>'غير مصرح بالحذف'],403);
    }
    $id = (int)($data['id'] ?? 0);
    if ($id <= 0) shareResponse(['ok'=>false,'error'=>'المعرف غير صحيح'],400);
    $stmt = $conn->prepare('DELETE FROM shares_table WHERE id=?');
    $stmt->bind_param('i',$id);
    $stmt->execute();
    shareResponse(['ok'=>true]);
}

$uni = trim($data['university'] ?? '');
$course = trim($data['course_code'] ?? '');
$title = trim($data['title'] ?? '');
$category = trim($data['category'] ?? ($data['content_type'] ?? 'ملخصات'));
if (!in_array($category, $allowedCategories, true)) $category = 'ملخصات';
$type = trim($data['content_type'] ?? $category);
$text = trim($data['text_body'] ?? '');
$summary = trim($data['summary'] ?? '');
$name = trim($data['file_name'] ?? '');

$universities = ['جامعة الأمير سطام بن عبدالعزيز','جامعة الملك سعود','جامعة الأميرة نورة بنت عبدالرحمن','كل الجامعات'];
if (!in_array($uni,$universities,true) || $course === '' || $title === '' || $summary === '') {
    shareResponse(['ok'=>false,'error'=>'يرجى تعبئة الحقول المطلوبة'],400);
}
if (($user['role'] ?? '') !== 'leader' && $uni !== $user['university'] && $uni !== 'كل الجامعات') {
    shareResponse(['ok'=>false,'error'=>'يمكنك النشر لجامعتك فقط'],403);
}
if (mb_strlen($course)>80 || mb_strlen($title)>200) shareResponse(['ok'=>false,'error'=>'العنوان أو رمز المقرر طويل جداً'],400);

$path = '';
if ($type === 'نص' || $category === 'أخبار') {
    if ($text === '') $text = $summary;
    if ($name !== '') {
        $resDir = realpath(__DIR__ . '/resources');
        $candidate = realpath(__DIR__ . '/resources/' . basename($name));
        if ($resDir && $candidate && strpos($candidate, $resDir) === 0 && is_file($candidate)) {
            $name = basename($candidate);
            $path = 'resources/' . $name;
        } else {
            $name = '';
            $path = '';
        }
    }
} else {
    if ($name !== '') {
        $resDir = realpath(__DIR__ . '/resources');
        $candidate = realpath(__DIR__ . '/resources/' . basename($name));
        if ($resDir && $candidate && strpos($candidate, $resDir) === 0 && is_file($candidate)) {
            $name = basename($candidate);
            $path = 'resources/' . $name;
        }
    }
}

$stmt = $conn->prepare('INSERT INTO shares_table (university,course_code,title,category,content_type,text_body,summary,file_name,file_path) VALUES (?,?,?,?,?,?,?,?,?)');
$stmt->bind_param('sssssssss',$uni,$course,$title,$category,$type,$text,$summary,$name,$path);
$stmt->execute();
shareResponse(['ok'=>true,'id'=>$stmt->insert_id,'message'=>'تم نشر المصدر'],201);
