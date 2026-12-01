<?php
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/session-user.php';
session_start();
function shareResponse($data, $status = 200) {
    http_response_code($status);
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}
$method = $_SERVER['REQUEST_METHOD'];
if ($method === 'GET') {
    $uni = trim($_GET['university'] ?? '');
    $course = trim($_GET['course_code'] ?? '');
    $stmt = $conn->prepare("SELECT id, university, course_code, title, content_type, text_body, summary, file_name FROM shares_table WHERE (? = '' OR university = ?) AND (? = '' OR course_code = ?) ORDER BY id DESC");
    $stmt->bind_param('ssss', $uni, $uni, $course, $course);
    $stmt->execute();
    shareResponse(['ok'=>true,'shares'=>$stmt->get_result()->fetch_all(MYSQLI_ASSOC)]);
}
if ($method !== 'POST') shareResponse(['ok'=>false,'error'=>'الطريقة غير مدعومة'],405);
$user = freshSessionUser($conn);
if (!$user) shareResponse(['ok'=>false,'error'=>'يجب تسجيل الدخول'],401);
$data = json_decode(file_get_contents('php://input'),true);
if (!is_array($data)) shareResponse(['ok'=>false,'error'=>'بيانات غير صحيحة'],400);
$uni = trim($data['university'] ?? '');
$course = trim($data['course_code'] ?? '');
$title = trim($data['title'] ?? '');
$type = trim($data['content_type'] ?? '');
$text = trim($data['text_body'] ?? '');
$summary = trim($data['summary'] ?? '');
$name = trim($data['file_name'] ?? '');
$universities = ['جامعة الأمير سطام بن عبدالعزيز','جامعة الملك سعود','جامعة الأميرة نورة بنت عبدالرحمن','كل الجامعات'];
if (!in_array($uni,$universities,true) || $course === '' || $title === '' || $summary === '') {
    shareResponse(['ok'=>false,'error'=>'يرجى تعبئة الحقول المطلوبة'],400);
}
if (($user['role'] ?? '') !== 'leader' && $uni !== $user['university']) {
    shareResponse(['ok'=>false,'error'=>'يمكنك النشر لجامعتك فقط'],403);
}
if (mb_strlen($course)>80 || mb_strlen($title)>200) shareResponse(['ok'=>false,'error'=>'العنوان أو رمز المقرر طويل جداً'],400);
$path = '';
if ($type === 'نص') {
    if ($text === '') shareResponse(['ok'=>false,'error'=>'أدخل محتوى النص'],400);
    $name = '';
} elseif ($type === 'ملف') {
    $allowed = ['chapter4-html.pdf','chapter5-css.pdf','chapter8-php.pdf'];
    if (!in_array($name,$allowed,true) || !is_file(__DIR__.'/resources/'.$name)) {
        shareResponse(['ok'=>false,'error'=>'اختر ملفاً جاهزاً من القائمة'],400);
    }
    $path = 'resources/'.$name;
    $text = '';
} else {
    shareResponse(['ok'=>false,'error'=>'نوع المصدر غير مدعوم'],400);
}
$stmt = $conn->prepare('INSERT INTO shares_table (university,course_code,title,content_type,text_body,summary,file_name,file_path) VALUES (?,?,?,?,?,?,?,?)');
$stmt->bind_param('ssssssss',$uni,$course,$title,$type,$text,$summary,$name,$path);
$stmt->execute();
shareResponse(['ok'=>true,'id'=>$stmt->insert_id,'message'=>'تم نشر المصدر'],201);
