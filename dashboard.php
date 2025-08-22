<?php
require_once '../config.php';
requireLogin();

$user = getCurrentUser();

// إحصائيات سريعة
$stats = [];
$stats['news'] = $pdo->query("SELECT COUNT(*) FROM news")->fetchColumn();
$stats['certificates'] = $pdo->query("SELECT COUNT(*) FROM certificates")->fetchColumn();
$stats['images'] = $pdo->query("SELECT COUNT(*) FROM images")->fetchColumn();
$stats['themes'] = $pdo->query("SELECT COUNT(*) FROM themes")->fetchColumn();

// آخر الأخبار
$recentNews = $pdo->query("SELECT * FROM news ORDER BY created_at DESC LIMIT 5")->fetchAll();

// جلب إعدادات الفوتر والتواصل الاجتماعي
$settingsStmt = $pdo->query("SELECT setting_key, setting_value FROM site_settings WHERE setting_key IN ('footer_email', 'footer_phone', 'footer_address', 'footer_copyright', 'social_facebook', 'social_twitter', 'social_linkedin', 'social_instagram')");
$footerSettings = [];
while ($row = $settingsStmt->fetch()) {
    $footerSettings[$row['setting_key']] = $row['setting_value'];
}
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>لوحة التحكم - 3ssem</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/aos/2.3.4/aos.css" rel="stylesheet">
    
    <style>
        :root {
            --primary-color: #007bff;
            --secondary-color: #6c757d;
            --background-color: #ffffff;
            --text-color: #333333;
        }
        
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background-color: var(--background-color);
            color: var(--text-color);
            line-height: 1.6;
        }
        
        .hero-section {
            background: linear-gradient(135deg, var(--primary-color), var(--secondary-color));
            color: white;
            padding: 100px 0;
            position: relative;
            overflow: hidden;
        }
        
        .hero-section::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: url('data:image/svg+xml,<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 1000 100" fill="white" opacity="0.1"><polygon points="0,0 1000,0 1000,100 0,80"/></svg>');
            background-size: cover;
        }
        
        .hero-content {
            position: relative;
            z-index: 2;
        }
        
        .navbar {
            background: rgba(255, 255, 255, 0.95) !important;
            backdrop-filter: blur(10px);
            box-shadow: 0 2px 20px rgba(0, 0, 0, 0.1);
            transition: all 0.3s ease;
        }
        
        .navbar.scrolled {
            background: white !important;
            box-shadow: 0 2px 30px rgba(0, 0, 0, 0.15);
        }
        
        .navbar-brand {
            font-weight: 700;
            font-size: 1.5rem;
            color: var(--primary-color) !important;
        }
        
        .nav-link {
            font-weight: 500;
            color: var(--text-color) !important;
            transition: all 0.3s ease;
            position: relative;
        }
        
        .nav-link:hover {
            color: var(--primary-color) !important;
            transform: translateY(-2px);
        }
        
        .card {
            border: none;
            border-radius: 20px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.1);
            transition: all 0.3s ease;
            overflow: hidden;
        }
        
        .card:hover {
            transform: translateY(-10px);
            box-shadow: 0 20px 40px rgba(0, 0, 0, 0.15);
        }
        
        .stat-card {
            background: white;
            border-radius: 15px;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.1);
            transition: all 0.3s ease;
            padding: 25px;
            margin-bottom: 25px;
            border-left: 4px solid var(--primary-color);
        }
        
        .stat-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.15);
        }
        
        .stat-icon {
            width: 60px;
            height: 60px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 24px;
            color: white;
            margin: 0 auto 15px;
        }
        
        .stats-section {
            background: linear-gradient(135deg, #f8f9fa, #e9ecef);
            padding: 60px 0;
        }
        
        .section-title {
            font-size: 2.5rem;
            font-weight: 700;
            text-align: center;
            margin-bottom: 50px;
            position: relative;
        }
        
        .section-title::after {
            content: '';
            position: absolute;
            bottom: -10px;
            left: 50%;
            transform: translateX(-50%);
            width: 80px;
            height: 4px;
            background: linear-gradient(135deg, var(--primary-color), var(--secondary-color));
            border-radius: 2px;
        }
        
        .btn-primary {
            background: linear-gradient(135deg, var(--primary-color), var(--secondary-color));
            border: none;
            border-radius: 25px;
            padding: 12px 30px;
            font-weight: 600;
            transition: all 0.3s ease;
        }
        
        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 20px rgba(0, 0, 0, 0.2);
        }
        
        .admin-actions {
            background: white;
            border-radius: 15px;
            padding: 25px;
            margin-bottom: 25px;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.08);
            border-left: 4px solid var(--primary-color);
        }
        
        .action-btn {
            background: linear-gradient(135deg, var(--primary-color), var(--secondary-color));
            border: none;
            border-radius: 15px;
            padding: 15px 25px;
            color: white;
            text-decoration: none;
            display: inline-block;
            margin: 10px;
            transition: all 0.3s ease;
            font-weight: 600;
        }
        
        .action-btn:hover {
            transform: translateY(-3px);
            box-shadow: 0 10px 20px rgba(0, 0, 0, 0.2);
            color: white;
        }
        
        .footer {
            background: #2c3e50;
            color: white;
            padding: 40px 0;
            text-align: center;
        }
        
        @media (max-width: 768px) {
            .hero-section {
                padding: 60px 0;
            }
            
            .section-title {
                font-size: 2rem;
            }
        }
    </style>
</head>
<body>
    <!-- Navigation -->
    <nav class="navbar navbar-expand-lg navbar-light fixed-top">
        <div class="container">
            <a class="navbar-brand" href="#home">
                <i class="fas fa-briefcase me-2"></i>3ssem - لوحة التحكم
            </a>
            
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav ms-auto">
                    <li class="nav-item">
                        <a class="nav-link" href="#home">الرئيسية</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="news.php">
                            <i class="fas fa-newspaper me-1"></i>إدارة الأخبار
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="certificates.php">
                            <i class="fas fa-certificate me-1"></i>إدارة الشهادات
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="images.php">
                            <i class="fas fa-images me-1"></i>إدارة الصور
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="notes.php">
                            <i class="fas fa-comment-dots me-1"></i>إدارة الملاحظات
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="settings.php">
                            <i class="fas fa-cog me-1"></i>الإعدادات
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="../index.php" target="_blank">
                            <i class="fas fa-external-link-alt me-1"></i>عرض الموقع
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="logout.php">
                            <i class="fas fa-sign-out-alt me-1"></i>تسجيل الخروج
                        </a>
                    </li>
                </ul>
            </div>
        </div>
    </nav>
    
    <!-- Hero Section -->
    <section id="home" class="hero-section">
        <div class="container hero-content">
            <div class="row align-items-center">
                <div class="col-lg-8" data-aos="fade-right">
                    <h1 class="display-4 fw-bold mb-4">
                        مرحباً، <?php echo htmlspecialchars($user['full_name']); ?>
                    </h1>
                    <h3 class="h4 mb-4 text-light">
                        لوحة التحكم الخاصة بالبورتفوليو الاحترافي
                    </h3>
                    <p class="lead mb-4">
                        إدارة شاملة لجميع محتويات موقعك الشخصي من أخبار وشهادات وصور وإعدادات
                    </p>
                    <div class="d-flex gap-3 flex-wrap">
                        <a href="news.php" class="btn btn-primary btn-lg">
                            <i class="fas fa-newspaper me-2"></i>إدارة الأخبار
                        </a>
                        <a href="certificates.php" class="btn btn-outline-light btn-lg">
                            <i class="fas fa-certificate me-2"></i>إدارة الشهادات
                        </a>
                    </div>
                </div>
                <div class="col-lg-4" data-aos="fade-left">
                    <div class="text-center">
                        <div class="rounded-circle bg-light d-inline-flex align-items-center justify-content-center shadow-lg"
                             style="width: 200px; height: 200px; border: 5px solid rgba(255,255,255,0.3);">
                            <i class="fas fa-user-shield text-primary" style="font-size: 5rem;"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>
    
    <!-- Stats Section -->
    <section class="stats-section">
        <div class="container">
            <div class="row">
                <div class="col-md-3 mb-4" data-aos="fade-up" data-aos-delay="100">
                    <div class="stat-card text-center">
                        <div class="stat-icon" style="background: linear-gradient(135deg, #28a745, #20c997);">
                            <i class="fas fa-newspaper"></i>
                        </div>
                        <div class="stat-number" style="font-size: 3rem; font-weight: 700; color: var(--primary-color); margin-bottom: 10px;"><?php echo $stats['news']; ?></div>
                        <div class="stat-label" style="color: var(--secondary-color); font-weight: 500;">خبر منشور</div>
                    </div>
                </div>
                <div class="col-md-3 mb-4" data-aos="fade-up" data-aos-delay="200">
                    <div class="stat-card text-center">
                        <div class="stat-icon" style="background: linear-gradient(135deg, #007bff, #6610f2);">
                            <i class="fas fa-certificate"></i>
                        </div>
                        <div class="stat-number" style="font-size: 3rem; font-weight: 700; color: var(--primary-color); margin-bottom: 10px;"><?php echo $stats['certificates']; ?></div>
                        <div class="stat-label" style="color: var(--secondary-color); font-weight: 500;">شهادة حاصل عليها</div>
                    </div>
                </div>
                <div class="col-md-3 mb-4" data-aos="fade-up" data-aos-delay="300">
                    <div class="stat-card text-center">
                        <div class="stat-icon" style="background: linear-gradient(135deg, #fd7e14, #e83e8c);">
                            <i class="fas fa-images"></i>
                        </div>
                        <div class="stat-number" style="font-size: 3rem; font-weight: 700; color: var(--primary-color); margin-bottom: 10px;"><?php echo $stats['images']; ?></div>
                        <div class="stat-label" style="color: var(--secondary-color); font-weight: 500;">صورة في المعرض</div>
                    </div>
                </div>
                <div class="col-md-3 mb-4" data-aos="fade-up" data-aos-delay="400">
                    <div class="stat-card text-center">
                        <div class="stat-icon" style="background: linear-gradient(135deg, #6f42c1, #e83e8c);">
                            <i class="fas fa-palette"></i>
                        </div>
                        <div class="stat-number" style="font-size: 3rem; font-weight: 700; color: var(--primary-color); margin-bottom: 10px;"><?php echo $stats['themes']; ?></div>
                        <div class="stat-label" style="color: var(--secondary-color); font-weight: 500;">ثيم متاح</div>
                    </div>
                </div>
            </div>
        </div>
    </section>
    
    <!-- Admin Actions Section -->
    <section class="py-5">
        <div class="container">
            <h2 class="section-title" data-aos="fade-up">إجراءات الإدارة السريعة</h2>
            
            <div class="row">
                <div class="col-12" data-aos="fade-up" data-aos-delay="100">
                    <div class="admin-actions text-center">
                        <h5 class="mb-4">الإجراءات الأساسية</h5>
                        <div class="d-flex flex-wrap justify-content-center">
                            <a href="notes.php" class="action-btn">
                                <i class="fas fa-comment-dots me-2"></i>إدارة الملاحظات
                            </a>
                            <a href="settings.php" class="action-btn">
                                <i class="fas fa-cog me-2"></i>الإعدادات
                            </a>
                            <a href="themes.php" class="action-btn">
                                <i class="fas fa-palette me-2"></i>إدارة الثيمز
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>
    
    <!-- Recent News Section -->
    <section class="py-5" style="background: linear-gradient(135deg, #f8f9fa, #e9ecef);">
        <div class="container">
            <h2 class="section-title" data-aos="fade-up">آخر الأخبار</h2>
            
            <div class="row">
                <div class="col-12" data-aos="fade-up" data-aos-delay="100">
                    <div class="card">
                        <div class="card-header">
                            <h5><i class="fas fa-clock me-2"></i>آخر الأخبار المنشورة</h5>
                        </div>
                        <div class="card-body">
                            <?php if (empty($recentNews)): ?>
                                <div class="text-center text-muted py-4">
                                    <i class="fas fa-newspaper fa-3x mb-3"></i>
                                    <h4 class="text-muted">لا توجد أخبار حتى الآن</h4>
                                    <p class="text-muted">ابدأ بإضافة أول خبر لموقعك</p>
                                    <a href="news.php" class="btn btn-primary">إضافة خبر جديد</a>
                                </div>
                            <?php else: ?>
                                <div class="table-responsive">
                                    <table class="table table-hover">
                                        <thead>
                                            <tr>
                                                <th>العنوان</th>
                                                <th>الحالة</th>
                                                <th>تاريخ الإنشاء</th>
                                                <th>الإجراءات</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($recentNews as $news): ?>
                                            <tr>
                                                <td><?php echo htmlspecialchars($news['title']); ?></td>
                                                <td>
                                                    <span class="badge bg-<?php echo $news['status'] === 'published' ? 'success' : 'warning'; ?>">
                                                        <?php echo $news['status'] === 'published' ? 'منشور' : 'مسودة'; ?>
                                                    </span>
                                                </td>
                                                <td><?php echo date('Y-m-d H:i', strtotime($news['created_at'])); ?></td>
                                                <td>
                                                    <a href="news.php?edit=<?php echo $news['id']; ?>" class="btn btn-sm btn-outline-primary">
                                                        <i class="fas fa-edit"></i>
                                                    </a>
                                                </td>
                                            </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>
    
    <!-- Footer -->
    <footer class="footer">
        <div class="container">
            <div class="row">
                <div class="col-md-4 mb-4">
                    <h5><i class="fas fa-briefcase me-2"></i>3ssem</h5>
                    <p class="mb-3">لوحة التحكم الخاصة بالبورتفوليو الاحترافي</p>
                    <?php if (!empty($footerSettings['footer_email']) || !empty($footerSettings['footer_phone'])): ?>
                        <div class="contact-info">
                            <?php if (!empty($footerSettings['footer_email'])): ?>
                                <p><i class="fas fa-envelope me-2"></i><?php echo htmlspecialchars($footerSettings['footer_email']); ?></p>
                            <?php endif; ?>
                            <?php if (!empty($footerSettings['footer_phone'])): ?>
                                <p><i class="fas fa-phone me-2"></i><?php echo htmlspecialchars($footerSettings['footer_phone']); ?></p>
                            <?php endif; ?>
                            <?php if (!empty($footerSettings['footer_address'])): ?>
                                <p><i class="fas fa-map-marker-alt me-2"></i><?php echo htmlspecialchars($footerSettings['footer_address']); ?></p>
                            <?php endif; ?>
                        </div>
                    <?php endif; ?>
                </div>
                
                <div class="col-md-4 mb-4">
                    <h5><i class="fas fa-cogs me-2"></i>روابط سريعة</h5>
                    <ul class="list-unstyled">
                        <li><a href="news.php" class="text-light text-decoration-none"><i class="fas fa-newspaper me-2"></i>إدارة الأخبار</a></li>
                        <li><a href="certificates.php" class="text-light text-decoration-none"><i class="fas fa-certificate me-2"></i>إدارة الشهادات</a></li>
                        <li><a href="images.php" class="text-light text-decoration-none"><i class="fas fa-images me-2"></i>إدارة الصور</a></li>
                        <li><a href="notes.php" class="text-light text-decoration-none"><i class="fas fa-comment-dots me-2"></i>إدارة الملاحظات</a></li>
                        <li><a href="settings.php" class="text-light text-decoration-none"><i class="fas fa-cog me-2"></i>الإعدادات</a></li>
                    </ul>
                </div>
                
                <div class="col-md-4 mb-4">
                    <h5><i class="fas fa-share-alt me-2"></i>تابعنا</h5>
                    <div class="social-links">
                        <?php if (!empty($footerSettings['social_facebook'])): ?>
                            <a href="<?php echo htmlspecialchars($footerSettings['social_facebook']); ?>" target="_blank" class="text-light me-3">
                                <i class="fab fa-facebook-f fa-2x"></i>
                            </a>
                        <?php endif; ?>
                        <?php if (!empty($footerSettings['social_twitter'])): ?>
                            <a href="<?php echo htmlspecialchars($footerSettings['social_twitter']); ?>" target="_blank" class="text-light me-3">
                                <i class="fab fa-twitter fa-2x"></i>
                            </a>
                        <?php endif; ?>
                        <?php if (!empty($footerSettings['social_linkedin'])): ?>
                            <a href="<?php echo htmlspecialchars($footerSettings['social_linkedin']); ?>" target="_blank" class="text-light me-3">
                                <i class="fab fa-linkedin-in fa-2x"></i>
                            </a>
                        <?php endif; ?>
                        <?php if (!empty($footerSettings['social_instagram'])): ?>
                            <a href="<?php echo htmlspecialchars($footerSettings['social_instagram']); ?>" target="_blank" class="text-light me-3">
                                <i class="fab fa-instagram fa-2x"></i>
                            </a>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            
            <hr class="my-4" style="border-color: rgba(255,255,255,0.2);">
            
            <div class="row align-items-center">
                <div class="col-md-6">
                    <p class="mb-0">
                        <?php echo htmlspecialchars($footerSettings['footer_copyright'] ?? '© 2024 3ssem. جميع الحقوق محفوظة.'); ?>
                    </p>
                </div>
                <div class="col-md-6 text-md-end">
                    <p class="mb-0">
                        <i class="fas fa-heart text-danger"></i> تم التطوير بواسطة 3ssem
                    </p>
                </div>
            </div>
        </div>
    </footer>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/aos/2.3.4/aos.js"></script>
    <script>
        AOS.init({
            duration: 1000,
            once: true
        });
        
        // Navbar scroll effect
        window.addEventListener('scroll', function() {
            const navbar = document.querySelector('.navbar');
            if (window.scrollY > 50) {
                navbar.classList.add('scrolled');
            } else {
                navbar.classList.remove('scrolled');
            }
        });
    </script>
</body>
</html>

