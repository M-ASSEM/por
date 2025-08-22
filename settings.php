<?php
require_once '../config.php';
requireLogin();

$user = getCurrentUser();
$message = '';
$messageType = '';

// معالجة تحديث الإعدادات
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['update_profile'])) {
        // تحديث الملف الشخصي
        $siteName = sanitizeInput($_POST['site_name'] ?? '');
        $siteDescription = sanitizeInput($_POST['site_description'] ?? '');
        $ownerName = sanitizeInput($_POST['owner_name'] ?? '');
        $ownerTitle = sanitizeInput($_POST['owner_title'] ?? '');
        
        $success = true;
        
        // تحديث الإعدادات النصية
        $success &= updateSetting('site_name', $siteName);
        $success &= updateSetting('site_description', $siteDescription);
        $success &= updateSetting('owner_name', $ownerName);
        $success &= updateSetting('owner_title', $ownerTitle);
        
        // معالجة رفع الصورة الشخصية
        if (isset($_FILES['owner_image']) && $_FILES['owner_image']['error'] === 0) {
            $uploadResult = uploadFile($_FILES['owner_image']);
            if ($uploadResult['success']) {
                $success &= updateSetting('owner_image', $uploadResult['filename']);
            } else {
                $message = $uploadResult['message'];
                $messageType = 'danger';
                $success = false;
            }
        }
        
        if ($success && empty($message)) {
            $message = 'تم تحديث الملف الشخصي بنجاح';
            $messageType = 'success';
        } elseif (empty($message)) {
            $message = 'حدث خطأ أثناء تحديث الملف الشخصي';
            $messageType = 'danger';
        }
    }
    
    if (isset($_POST['update_footer'])) {
        // تحديث بيانات الفوتر
        $footerEmail = sanitizeInput($_POST['footer_email'] ?? '');
        $footerPhone = sanitizeInput($_POST['footer_phone'] ?? '');
        $footerAddress = sanitizeInput($_POST['footer_address'] ?? '');
        $footerCopyright = sanitizeInput($_POST['footer_copyright'] ?? '');
        
        $success = true;
        $success &= updateSetting('footer_email', $footerEmail);
        $success &= updateSetting('footer_phone', $footerPhone);
        $success &= updateSetting('footer_address', $footerAddress);
        $success &= updateSetting('footer_copyright', $footerCopyright);
        
        if ($success) {
            $message = 'تم تحديث بيانات الفوتر بنجاح';
            $messageType = 'success';
        } else {
            $message = 'حدث خطأ أثناء تحديث بيانات الفوتر';
            $messageType = 'danger';
        }
    }
    
    if (isset($_POST['update_social'])) {
        // تحديث روابط التواصل الاجتماعي
        $socialFacebook = sanitizeInput($_POST['social_facebook'] ?? '');
        $socialTwitter = sanitizeInput($_POST['social_twitter'] ?? '');
        $socialLinkedin = sanitizeInput($_POST['social_linkedin'] ?? '');
        $socialInstagram = sanitizeInput($_POST['social_instagram'] ?? '');
        
        $success = true;
        $success &= updateSetting('social_facebook', $socialFacebook);
        $success &= updateSetting('social_twitter', $socialTwitter);
        $success &= updateSetting('social_linkedin', $socialLinkedin);
        $success &= updateSetting('social_instagram', $socialInstagram);
        
        if ($success) {
            $message = 'تم تحديث روابط التواصل الاجتماعي بنجاح';
            $messageType = 'success';
        } else {
            $message = 'حدث خطأ أثناء تحديث روابط التواصل الاجتماعي';
            $messageType = 'danger';
        }
    }
}

// جلب الإعدادات الحالية
$settings = getAllSettings();
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>إعدادات الموقع - البورتفوليو الاحترافي</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        body {
            background-color: #f8f9fa;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        .sidebar {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            color: white;
        }
        .sidebar .nav-link {
            color: rgba(255, 255, 255, 0.8);
            border-radius: 10px;
            margin: 5px 0;
            transition: all 0.3s ease;
        }
        .sidebar .nav-link:hover,
        .sidebar .nav-link.active {
            background: rgba(255, 255, 255, 0.2);
            color: white;
            transform: translateX(-5px);
        }
        .main-content {
            padding: 20px;
        }
        .card {
            border-radius: 15px;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.1);
            border: none;
            margin-bottom: 25px;
        }
        .btn {
            border-radius: 10px;
        }
        .form-control {
            border-radius: 10px;
        }
        .profile-image-preview {
            width: 150px;
            height: 150px;
            border-radius: 50%;
            object-fit: cover;
            border: 4px solid #dee2e6;
            margin-bottom: 15px;
        }
        .upload-area {
            border: 2px dashed #dee2e6;
            border-radius: 10px;
            padding: 20px;
            text-align: center;
            transition: all 0.3s ease;
        }
        .upload-area:hover {
            border-color: #007bff;
            background-color: #f8f9ff;
        }
        .nav-tabs .nav-link {
            border-radius: 10px 10px 0 0;
            border: none;
            background: transparent;
            color: #6c757d;
            font-weight: 500;
        }
        .nav-tabs .nav-link.active {
            background: white;
            color: #007bff;
            border: 1px solid #dee2e6;
            border-bottom: 1px solid white;
        }
        .tab-content {
            background: white;
            border-radius: 0 15px 15px 15px;
            padding: 25px;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.1);
        }
    </style>
</head>
<body>
    <div class="container-fluid">
        <div class="row">
            <!-- Sidebar -->
            <div class="col-md-3 col-lg-2 sidebar p-3">
                <div class="text-center mb-4">
                    <i class="fas fa-briefcase fa-3x mb-2"></i>
                    <h5>البورتفوليو الاحترافي</h5>
                </div>
                
                <nav class="nav flex-column">
                    <a class="nav-link" href="dashboard.php">
                        <i class="fas fa-tachometer-alt me-2"></i>لوحة التحكم
                    </a>
                    <a class="nav-link" href="news.php">
                        <i class="fas fa-newspaper me-2"></i>إدارة الأخبار
                    </a>
                    <a class="nav-link" href="certificates.php">
                        <i class="fas fa-certificate me-2"></i>إدارة الشهادات
                    </a>
                    <a class="nav-link" href="images.php">
                        <i class="fas fa-images me-2"></i>إدارة الصور
                    </a>
                    <a class="nav-link" href="themes.php">
                        <i class="fas fa-palette me-2"></i>إدارة الثيمز
                    </a>
                    <a class="nav-link active" href="settings.php">
                        <i class="fas fa-cog me-2"></i>إعدادات الموقع
                    </a>
                    <hr class="my-3">
                    <a class="nav-link" href="../index.php" target="_blank">
                        <i class="fas fa-external-link-alt me-2"></i>عرض الموقع
                    </a>
                    <a class="nav-link" href="logout.php">
                        <i class="fas fa-sign-out-alt me-2"></i>تسجيل الخروج
                    </a>
                </nav>
            </div>
            
            <!-- Main Content -->
            <div class="col-md-9 col-lg-10 main-content">
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <h2><i class="fas fa-cog me-2"></i>إعدادات الموقع</h2>
                </div>
                
                <?php if ($message): ?>
                    <div class="alert alert-<?php echo $messageType; ?> alert-dismissible fade show">
                        <?php echo $message; ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>
                
                <!-- Tabs Navigation -->
                <ul class="nav nav-tabs" id="settingsTabs" role="tablist">
                    <li class="nav-item" role="presentation">
                        <button class="nav-link active" id="profile-tab" data-bs-toggle="tab" data-bs-target="#profile" type="button" role="tab">
                            <i class="fas fa-user me-2"></i>الملف الشخصي
                        </button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link" id="footer-tab" data-bs-toggle="tab" data-bs-target="#footer" type="button" role="tab">
                            <i class="fas fa-info-circle me-2"></i>بيانات الفوتر
                        </button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link" id="social-tab" data-bs-toggle="tab" data-bs-target="#social" type="button" role="tab">
                            <i class="fas fa-share-alt me-2"></i>التواصل الاجتماعي
                        </button>
                    </li>
                </ul>
                
                <!-- Tabs Content -->
                <div class="tab-content" id="settingsTabsContent">
                    <!-- الملف الشخصي -->
                    <div class="tab-pane fade show active" id="profile" role="tabpanel">
                        <form method="POST" enctype="multipart/form-data">
                            <div class="row">
                                <div class="col-md-4 text-center">
                                    <h5 class="mb-3">الصورة الشخصية</h5>
                                    
                                    <?php if (!empty($settings['owner_image'])): ?>
                                        <img src="../uploads/<?php echo htmlspecialchars($settings['owner_image']); ?>" 
                                             class="profile-image-preview" alt="الصورة الشخصية">
                                    <?php else: ?>
                                        <div class="profile-image-preview d-flex align-items-center justify-content-center bg-light">
                                            <i class="fas fa-user fa-4x text-muted"></i>
                                        </div>
                                    <?php endif; ?>
                                    
                                    <div class="upload-area">
                                        <i class="fas fa-cloud-upload-alt fa-2x text-muted mb-2"></i>
                                        <p class="mb-2">اختر صورة جديدة</p>
                                        <input type="file" class="form-control" name="owner_image" accept="image/*">
                                        <small class="text-muted">JPG, PNG, GIF - حد أقصى 5MB</small>
                                    </div>
                                </div>
                                
                                <div class="col-md-8">
                                    <h5 class="mb-3">المعلومات الأساسية</h5>
                                    
                                    <div class="row">
                                        <div class="col-md-6 mb-3">
                                            <label for="site_name" class="form-label">اسم الموقع</label>
                                            <input type="text" class="form-control" id="site_name" name="site_name" 
                                                   value="<?php echo htmlspecialchars($settings['site_name'] ?? ''); ?>" required>
                                        </div>
                                        <div class="col-md-6 mb-3">
                                            <label for="owner_name" class="form-label">اسمك الشخصي</label>
                                            <input type="text" class="form-control" id="owner_name" name="owner_name" 
                                                   value="<?php echo htmlspecialchars($settings['owner_name'] ?? ''); ?>" required>
                                        </div>
                                    </div>
                                    
                                    <div class="mb-3">
                                        <label for="owner_title" class="form-label">المسمى الوظيفي</label>
                                        <input type="text" class="form-control" id="owner_title" name="owner_title" 
                                               value="<?php echo htmlspecialchars($settings['owner_title'] ?? ''); ?>" 
                                               placeholder="مثال: مطور ومصمم مواقع">
                                    </div>
                                    
                                    <div class="mb-3">
                                        <label for="site_description" class="form-label">وصف الموقع</label>
                                        <textarea class="form-control" id="site_description" name="site_description" rows="3" 
                                                  placeholder="وصف مختصر عن موقعك وخدماتك"><?php echo htmlspecialchars($settings['site_description'] ?? ''); ?></textarea>
                                    </div>
                                    
                                    <button type="submit" name="update_profile" class="btn btn-primary">
                                        <i class="fas fa-save me-2"></i>حفظ الملف الشخصي
                                    </button>
                                </div>
                            </div>
                        </form>
                    </div>
                    
                    <!-- بيانات الفوتر -->
                    <div class="tab-pane fade" id="footer" role="tabpanel">
                        <form method="POST">
                            <h5 class="mb-3">معلومات التواصل</h5>
                            
                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label for="footer_email" class="form-label">البريد الإلكتروني</label>
                                    <div class="input-group">
                                        <span class="input-group-text"><i class="fas fa-envelope"></i></span>
                                        <input type="email" class="form-control" id="footer_email" name="footer_email" 
                                               value="<?php echo htmlspecialchars($settings['footer_email'] ?? ''); ?>">
                                    </div>
                                </div>
                                
                                <div class="col-md-6 mb-3">
                                    <label for="footer_phone" class="form-label">رقم الهاتف</label>
                                    <div class="input-group">
                                        <span class="input-group-text"><i class="fas fa-phone"></i></span>
                                        <input type="text" class="form-control" id="footer_phone" name="footer_phone" 
                                               value="<?php echo htmlspecialchars($settings['footer_phone'] ?? ''); ?>">
                                    </div>
                                </div>
                            </div>
                            
                            <div class="mb-3">
                                <label for="footer_address" class="form-label">العنوان</label>
                                <div class="input-group">
                                    <span class="input-group-text"><i class="fas fa-map-marker-alt"></i></span>
                                    <input type="text" class="form-control" id="footer_address" name="footer_address" 
                                           value="<?php echo htmlspecialchars($settings['footer_address'] ?? ''); ?>">
                                </div>
                            </div>
                            
                            <div class="mb-3">
                                <label for="footer_copyright" class="form-label">نص حقوق الطبع والنشر</label>
                                <input type="text" class="form-control" id="footer_copyright" name="footer_copyright" 
                                       value="<?php echo htmlspecialchars($settings['footer_copyright'] ?? ''); ?>" 
                                       placeholder="جميع الحقوق محفوظة">
                            </div>
                            
                            <button type="submit" name="update_footer" class="btn btn-primary">
                                <i class="fas fa-save me-2"></i>حفظ بيانات الفوتر
                            </button>
                        </form>
                    </div>
                    
                    <!-- التواصل الاجتماعي -->
                    <div class="tab-pane fade" id="social" role="tabpanel">
                        <form method="POST">
                            <h5 class="mb-3">روابط التواصل الاجتماعي</h5>
                            <p class="text-muted mb-4">أضف روابط حساباتك على مواقع التواصل الاجتماعي (اختياري)</p>
                            
                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label for="social_facebook" class="form-label">فيسبوك</label>
                                    <div class="input-group">
                                        <span class="input-group-text"><i class="fab fa-facebook text-primary"></i></span>
                                        <input type="url" class="form-control" id="social_facebook" name="social_facebook" 
                                               value="<?php echo htmlspecialchars($settings['social_facebook'] ?? ''); ?>" 
                                               placeholder="https://facebook.com/username">
                                    </div>
                                </div>
                                
                                <div class="col-md-6 mb-3">
                                    <label for="social_twitter" class="form-label">تويتر</label>
                                    <div class="input-group">
                                        <span class="input-group-text"><i class="fab fa-twitter text-info"></i></span>
                                        <input type="url" class="form-control" id="social_twitter" name="social_twitter" 
                                               value="<?php echo htmlspecialchars($settings['social_twitter'] ?? ''); ?>" 
                                               placeholder="https://twitter.com/username">
                                    </div>
                                </div>
                            </div>
                            
                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label for="social_linkedin" class="form-label">لينكد إن</label>
                                    <div class="input-group">
                                        <span class="input-group-text"><i class="fab fa-linkedin text-primary"></i></span>
                                        <input type="url" class="form-control" id="social_linkedin" name="social_linkedin" 
                                               value="<?php echo htmlspecialchars($settings['social_linkedin'] ?? ''); ?>" 
                                               placeholder="https://linkedin.com/in/username">
                                    </div>
                                </div>
                                
                                <div class="col-md-6 mb-3">
                                    <label for="social_instagram" class="form-label">إنستغرام</label>
                                    <div class="input-group">
                                        <span class="input-group-text"><i class="fab fa-instagram text-danger"></i></span>
                                        <input type="url" class="form-control" id="social_instagram" name="social_instagram" 
                                               value="<?php echo htmlspecialchars($settings['social_instagram'] ?? ''); ?>" 
                                               placeholder="https://instagram.com/username">
                                    </div>
                                </div>
                            </div>
                            
                            <button type="submit" name="update_social" class="btn btn-primary">
                                <i class="fas fa-save me-2"></i>حفظ روابط التواصل
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // معاينة الصورة قبل الرفع
        document.querySelector('input[name="owner_image"]').addEventListener('change', function(e) {
            const file = e.target.files[0];
            if (file) {
                const reader = new FileReader();
                reader.onload = function(e) {
                    const preview = document.querySelector('.profile-image-preview');
                    if (preview.tagName === 'IMG') {
                        preview.src = e.target.result;
                    } else {
                        const img = document.createElement('img');
                        img.src = e.target.result;
                        img.className = 'profile-image-preview';
                        img.alt = 'معاينة الصورة';
                        preview.parentNode.replaceChild(img, preview);
                    }
                };
                reader.readAsDataURL(file);
            }
        });
    </script>
</body>
</html>

