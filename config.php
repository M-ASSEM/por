<?php
// إعدادات قاعدة البيانات
define('DB_HOST', 'localhost');
define('DB_NAME', 'portfolio');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_CHARSET', 'utf8mb4');

// إعدادات الموقع
define('SITE_URL', 'https://80-ii7fx8mcrrdylw58oa9v6-3524b7db.manusvm.computer');
define('UPLOAD_PATH', '/var/www/portfolio/uploads/');
define('UPLOAD_URL', SITE_URL . '/uploads/');

// إعدادات الجلسة
define('SESSION_LIFETIME', 3600); // ساعة واحدة

// إعدادات الأمان
define('HASH_ALGO', 'sha256');
define('ENCRYPTION_KEY', 'your-secret-key-here');

// اتصال قاعدة البيانات
try {
    $pdo = new PDO(
        "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=" . DB_CHARSET,
        DB_USER,
        DB_PASS,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]
    );
} catch (PDOException $e) {
    die("خطأ في الاتصال بقاعدة البيانات: " . $e->getMessage());
}

// بدء الجلسة
session_start();

// دوال مساعدة
function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

function requireLogin() {
    if (!isLoggedIn()) {
        header('Location: login.php');
        exit;
    }
}

function getCurrentUser() {
    global $pdo;
    if (!isLoggedIn()) return null;
    
    $stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
    $stmt->execute([$_SESSION['user_id']]);
    return $stmt->fetch();
}

function sanitizeInput($input) {
    return htmlspecialchars(trim($input), ENT_QUOTES, 'UTF-8');
}

function uploadFile($file, $allowedTypes = ['jpg', 'jpeg', 'png', 'gif', 'webp']) {
    if (!isset($file['tmp_name']) || empty($file['tmp_name'])) {
        return ['success' => false, 'message' => 'لم يتم اختيار ملف'];
    }
    
    $fileInfo = pathinfo($file['name']);
    $extension = strtolower($fileInfo['extension']);
    
    if (!in_array($extension, $allowedTypes)) {
        return ['success' => false, 'message' => 'نوع الملف غير مسموح'];
    }
    
    // التحقق من حجم الملف (5MB كحد أقصى)
    $maxSize = 5 * 1024 * 1024; // 5MB
    if ($file['size'] > $maxSize) {
        return ['success' => false, 'message' => 'حجم الملف كبير جداً. الحد الأقصى 5MB'];
    }
    
    // قراءة بيانات الملف
    $imageData = file_get_contents($file['tmp_name']);
    if ($imageData === false) {
        return ['success' => false, 'message' => 'فشل في قراءة الملف'];
    }
    
    // التحقق من أن الملف صورة صحيحة
    $imageInfo = getimagesizefromstring($imageData);
    if ($imageInfo === false) {
        return ['success' => false, 'message' => 'الملف ليس صورة صحيحة'];
    }
    
    $fileName = uniqid() . '.' . $extension;
    
    return [
        'success' => true, 
        'filename' => $fileName,
        'image_data' => $imageData,
        'mime_type' => $imageInfo['mime'],
        'size' => $file['size']
    ];
}

// دالة جديدة لضغط الصور
function compressImage($imageData, $mimeType, $quality = 85) {
    $image = imagecreatefromstring($imageData);
    if ($image === false) {
        return $imageData; // إرجاع البيانات الأصلية في حالة الفشل
    }
    
    ob_start();
    
    switch ($mimeType) {
        case 'image/jpeg':
            imagejpeg($image, null, $quality);
            break;
        case 'image/png':
            imagepng($image, null, 9 - round(($quality / 100) * 9));
            break;
        case 'image/gif':
            imagegif($image, null);
            break;
        case 'image/webp':
            imagewebp($image, null, $quality);
            break;
        default:
            imagedestroy($image);
            return $imageData;
    }
    
    $compressedData = ob_get_contents();
    ob_end_clean();
    imagedestroy($image);
    
    return $compressedData ?: $imageData;
}

// وظائف إدارة الإعدادات
function getSetting($key, $default = '') {
    global $pdo;
    $stmt = $pdo->prepare("SELECT setting_value FROM site_settings WHERE setting_key = ?");
    $stmt->execute([$key]);
    $result = $stmt->fetch();
    return $result ? $result['setting_value'] : $default;
}

function updateSetting($key, $value) {
    global $pdo;
    $stmt = $pdo->prepare("INSERT INTO site_settings (setting_key, setting_value) VALUES (?, ?) ON DUPLICATE KEY UPDATE setting_value = ?, updated_at = CURRENT_TIMESTAMP");
    return $stmt->execute([$key, $value, $value]);
}

function getAllSettings() {
    global $pdo;
    $stmt = $pdo->query("SELECT setting_key, setting_value FROM site_settings");
    $settings = [];
    while ($row = $stmt->fetch()) {
        $settings[$row['setting_key']] = $row['setting_value'];
    }
    return $settings;
}
?>

