<?php
echo "<h1>مرحباً! PHP يعمل بنجاح</h1>";
echo "<p>إصدار PHP: " . phpversion() . "</p>";
echo "<p>التاريخ والوقت: " . date('Y-m-d H:i:s') . "</p>";

// اختبار الاتصال بقاعدة البيانات
try {
    $pdo = new PDO('mysql:host=localhost', 'root', 'portfolio123');
    echo "<p style='color: green;'>✓ الاتصال بقاعدة البيانات MySQL نجح</p>";
} catch(PDOException $e) {
    echo "<p style='color: red;'>✗ خطأ في الاتصال بقاعدة البيانات: " . $e->getMessage() . "</p>";
}
?>

