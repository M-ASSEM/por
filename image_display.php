<?php
require_once 'config.php';

// التحقق من وجود معرف الصورة
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    http_response_code(404);
    exit('Image not found');
}

$imageId = (int)$_GET['id'];

try {
    // جلب بيانات الصورة من قاعدة البيانات
    $stmt = $pdo->prepare("SELECT image_data, mime_type, title FROM images WHERE id = ? AND status = 'active'");
    $stmt->execute([$imageId]);
    $image = $stmt->fetch();
    
    if (!$image || !$image['image_data']) {
        http_response_code(404);
        exit('Image not found');
    }
    
    // تعيين headers المناسبة
    header('Content-Type: ' . $image['mime_type']);
    header('Content-Length: ' . strlen($image['image_data']));
    header('Cache-Control: public, max-age=31536000'); // تخزين مؤقت لسنة واحدة
    header('Expires: ' . gmdate('D, d M Y H:i:s', time() + 31536000) . ' GMT');
    
    // إضافة header للأمان
    header('Content-Disposition: inline; filename="' . htmlspecialchars($image['title']) . '"');
    
    // عرض بيانات الصورة
    echo $image['image_data'];
    
} catch (PDOException $e) {
    http_response_code(500);
    exit('Database error');
}
?>

