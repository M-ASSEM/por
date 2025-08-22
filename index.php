<?php
require_once 'config.php';

// جلب إعدادات الموقع
$settingsStmt = $pdo->query("SELECT setting_key, setting_value FROM site_settings");
$settings = [];
while ($row = $settingsStmt->fetch()) {
    $settings[$row['setting_key']] = $row['setting_value'];
}

// جلب الثيم النشط
$themeStmt = $pdo->query("SELECT * FROM themes WHERE is_active = 1 LIMIT 1");
$activeTheme = $themeStmt->fetch();

// جلب آخر الأخبار المنشورة
$newsStmt = $pdo->query("SELECT * FROM news WHERE status = 'published' ORDER BY created_at DESC LIMIT 5");
$latestNews = $newsStmt->fetchAll();

// جلب الشهادات النشطة
$certificatesStmt = $pdo->query("SELECT * FROM certificates WHERE status = 'active' ORDER BY issue_date DESC LIMIT 6");
$certificates = $certificatesStmt->fetchAll();

// جلب الصور النشطة
$imagesStmt = $pdo->query("SELECT * FROM images WHERE status = 'active' ORDER BY created_at DESC LIMIT 8");
$images = $imagesStmt->fetchAll();

// إحصائيات
$stats = [
    'news_count' => $pdo->query("SELECT COUNT(*) FROM news WHERE status = 'published'")->fetchColumn(),
    'certificates_count' => $pdo->query("SELECT COUNT(*) FROM certificates WHERE status = 'active'")->fetchColumn(),
    'images_count' => $pdo->query("SELECT COUNT(*) FROM images WHERE status = 'active'")->fetchColumn()
];

// جلب إعدادات الفوتر والتواصل الاجتماعي
$footerSettingsStmt = $pdo->query("SELECT setting_key, setting_value FROM site_settings WHERE setting_key IN ('footer_email', 'footer_phone', 'footer_address', 'footer_copyright', 'social_facebook', 'social_twitter', 'social_linkedin', 'social_instagram')");
$footerSettings = [];
while ($row = $footerSettingsStmt->fetch()) {
    $footerSettings[$row['setting_key']] = $row['setting_value'];
}
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($settings['site_title'] ?? '3ssem'); ?></title>
    <meta name="description" content="<?php echo htmlspecialchars($settings['site_description'] ?? 'موقع بورتفوليو شخصي احترافي'); ?>">
    
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/aos/2.3.4/aos.css" rel="stylesheet">
    
    <style>
        :root {
            --primary-color: <?php echo $activeTheme['primary_color'] ?? '#007bff'; ?>;
            --secondary-color: <?php echo $activeTheme['secondary_color'] ?? '#6c757d'; ?>;
            --background-color: <?php echo $activeTheme['background_color'] ?? '#ffffff'; ?>;
            --text-color: <?php echo $activeTheme['text_color'] ?? '#333333'; ?>;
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
        
        .news-card {
            background: white;
            border-radius: 15px;
            padding: 25px;
            margin-bottom: 25px;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.08);
            transition: all 0.3s ease;
            border-left: 4px solid var(--primary-color);
        }
        
        .news-card:hover {
            transform: translateX(-5px);
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.12);
        }
        
        .news-meta {
            color: var(--secondary-color);
            font-size: 0.9rem;
            margin-bottom: 10px;
        }
        
        .news-title {
            font-size: 1.3rem;
            font-weight: 600;
            margin-bottom: 15px;
            color: var(--text-color);
        }
        
        .news-excerpt {
            color: #666;
            line-height: 1.6;
        }
        
        .certificate-card {
            background: white;
            border-radius: 15px;
            padding: 20px;
            text-align: center;
            height: 100%;
            transition: all 0.3s ease;
        }
        
        .certificate-card:hover {
            transform: translateY(-5px);
        }
        
        .certificate-icon {
            width: 60px;
            height: 60px;
            background: linear-gradient(135deg, var(--primary-color), var(--secondary-color));
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 15px;
            color: white;
            font-size: 24px;
        }
        
        .image-gallery {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
            margin-top: 30px;
        }
        
        .gallery-item {
            position: relative;
            border-radius: 15px;
            overflow: hidden;
            aspect-ratio: 1;
            cursor: pointer;
            transition: all 0.3s ease;
        }
        
        .gallery-item:hover {
            transform: scale(1.05);
        }
        
        .gallery-item img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            transition: all 0.3s ease;
        }
        
        .gallery-overlay {
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: linear-gradient(45deg, rgba(0, 0, 0, 0.7), rgba(0, 0, 0, 0.3));
            opacity: 0;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-weight: 600;
        }
        
        .gallery-item:hover .gallery-overlay {
            opacity: 1;
        }
        
        .stats-section {
            background: linear-gradient(135deg, #f8f9fa, #e9ecef);
            padding: 60px 0;
        }
        
        .stat-card {
            text-align: center;
            padding: 30px;
            background: white;
            border-radius: 15px;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.1);
        }
        
        .stat-number {
            font-size: 3rem;
            font-weight: 700;
            color: var(--primary-color);
            margin-bottom: 10px;
        }
        
        .stat-label {
            color: var(--secondary-color);
            font-weight: 500;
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
            
            .news-card {
                padding: 20px;
            }
        }
    </style>
</head>
<body>
    <!-- Navigation -->
    <nav class="navbar navbar-expand-lg navbar-light fixed-top">
        <div class="container">
            <a class="navbar-brand" href="#home">
                <i class="fas fa-briefcase me-2"></i>3ssem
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
                        <a class="nav-link" href="#news">الأخبار</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="#certificates">الشهادات</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="#gallery">معرض الصور</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="notes.php">
                            <i class="fas fa-comment-dots me-1"></i>ملاحظاتك
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="login.php">
                            <i class="fas fa-sign-in-alt me-1"></i>دخول الإدارة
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
                <div class="col-lg-6" data-aos="fade-right">
                    <h1 class="display-4 fw-bold mb-4">
                        مرحباً، أنا <?php echo htmlspecialchars($settings['owner_name'] ?? 'مدير الموقع'); ?>
                    </h1>
                    <h3 class="h4 mb-4 text-light">
                        <?php echo htmlspecialchars($settings['owner_title'] ?? 'مطور ومصمم مواقع'); ?>
                    </h3>
                    <p class="lead mb-4">
                        <?php echo htmlspecialchars($settings['site_description'] ?? 'موقع بورتفوليو شخصي احترافي يعرض أحدث الأخبار والشهادات والأعمال'); ?>
                    </p>
                    <div class="d-flex gap-3">
                        <a href="#news" class="btn btn-primary btn-lg">
                            <i class="fas fa-newspaper me-2"></i>تصفح الأخبار
                        </a>
                        <a href="#certificates" class="btn btn-outline-light btn-lg">
                            <i class="fas fa-certificate me-2"></i>الشهادات
                        </a>
                    </div>
                </div>
                <div class="col-lg-6" data-aos="fade-left">
                    <div class="text-center">
                        <?php if (!empty($settings['owner_image'])): ?>
                            <img src="uploads/<?php echo htmlspecialchars($settings['owner_image']); ?>" 
                                 alt="<?php echo htmlspecialchars($settings['owner_name'] ?? 'صورة شخصية'); ?>"
                                 class="img-fluid rounded-circle shadow-lg"
                                 style="width: 300px; height: 300px; object-fit: cover; border: 5px solid rgba(255,255,255,0.3);">
                        <?php else: ?>
                            <div class="rounded-circle bg-light d-inline-flex align-items-center justify-content-center shadow-lg"
                                 style="width: 300px; height: 300px; border: 5px solid rgba(255,255,255,0.3);">
                                <i class="fas fa-user text-muted" style="font-size: 8rem;"></i>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </section>
    
    <!-- Stats Section -->
    <section class="stats-section">
        <div class="container">
            <div class="row">
                <div class="col-md-4 mb-4" data-aos="fade-up" data-aos-delay="100">
                    <div class="stat-card">
                        <div class="stat-number"><?php echo $stats['news_count']; ?></div>
                        <div class="stat-label">خبر منشور</div>
                    </div>
                </div>
                <div class="col-md-4 mb-4" data-aos="fade-up" data-aos-delay="200">
                    <div class="stat-card">
                        <div class="stat-number"><?php echo $stats['certificates_count']; ?></div>
                        <div class="stat-label">شهادة حاصل عليها</div>
                    </div>
                </div>
                <div class="col-md-4 mb-4" data-aos="fade-up" data-aos-delay="300">
                    <div class="stat-card">
                        <div class="stat-number"><?php echo $stats['images_count']; ?></div>
                        <div class="stat-label">صورة في المعرض</div>
                    </div>
                </div>
            </div>
        </div>
    </section>
    
    <!-- News Section -->
    <section id="news" class="py-5">
        <div class="container">
            <h2 class="section-title" data-aos="fade-up">آخر الأخبار</h2>
            
            <div class="row">
                <?php if (empty($latestNews)): ?>
                    <div class="col-12">
                        <div class="text-center py-5">
                            <i class="fas fa-newspaper fa-5x text-muted mb-3"></i>
                            <h4 class="text-muted">لا توجد أخبار حتى الآن</h4>
                            <p class="text-muted">سيتم نشر الأخبار قريباً</p>
                        </div>
                    </div>
                <?php else: ?>
                    <?php foreach ($latestNews as $index => $news): ?>
                    <div class="col-lg-6 mb-4" data-aos="fade-up" data-aos-delay="<?php echo ($index + 1) * 100; ?>">
                        <div class="news-card">
                            <?php if ($news['image']): ?>
                                <img src="image_display.php?id=<?php echo $news['id']; ?>" 
                                     alt="<?php echo htmlspecialchars($news['title']); ?>"
                                     class="img-fluid rounded mb-3" style="width: 100%; height: 200px; object-fit: cover;">
                            <?php endif; ?>
                            
                            <div class="news-meta">
                                <i class="fas fa-calendar me-2"></i>
                                <?php echo date('Y-m-d', strtotime($news['created_at'])); ?>
                                
                         
(Content truncated due to size limit. Use page ranges or line ranges to read remaining content)
                                <span class="text-muted ms-3">
                                    <i class="fas fa-user me-1"></i>
                                    <?php echo htmlspecialchars($news["author"]); ?>
                                </span>
                            </div>
                            <h3 class="news-title">
                                <a href="#" class="text-decoration-none text-dark">
                                    <?php echo htmlspecialchars($news["title"]); ?>
                                </a>
                            </h3>
                            <p class="news-excerpt">
                                <?php echo htmlspecialchars(substr($news["content"], 0, 150)); ?>...
                            </p>
                            <a href="#" class="btn btn-sm btn-outline-primary">
                                <i class="fas fa-arrow-right me-1"></i>اقرأ المزيد
                            </a>
                        </div>
                    </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
    </section>

    <!-- Certificates Section -->
    <section id="certificates" class="py-5 bg-light">
        <div class="container">
            <h2 class="section-title" data-aos="fade-up">الشهادات</h2>
            <div class="row">
                <?php if (empty($certificates)): ?>
                    <div class="col-12">
                        <div class="text-center py-5">
                            <i class="fas fa-certificate fa-5x text-muted mb-3"></i>
                            <h4 class="text-muted">لا توجد شهادات حتى الآن</h4>
                            <p class="text-muted">سيتم إضافة الشهادات قريباً</p>
                        </div>
                    </div>
                <?php else: ?>
                    <?php foreach ($certificates as $index => $certificate): ?>
                    <div class="col-lg-4 col-md-6 mb-4" data-aos="fade-up" data-aos-delay="<?php echo ($index + 1) * 100; ?>">
                        <div class="certificate-card">
                            <div class="certificate-icon">
                                <i class="fas fa-award"></i>
                            </div>
                            <h5 class="mt-3 mb-2"><?php echo htmlspecialchars($certificate["title"]); ?></h5>
                            <p class="text-muted mb-1"><?php echo htmlspecialchars($certificate["issuer"]); ?></p>
                            <small class="text-muted">
                                <i class="fas fa-calendar me-1"></i>
                                <?php echo date("Y-m-d", strtotime($certificate["issue_date"])); ?>
                            </small>
                        </div>
                    </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
    </section>

    <!-- Gallery Section -->
    <section id="gallery" class="py-5">
        <div class="container">
            <h2 class="section-title" data-aos="fade-up">معرض الصور</h2>
            <div class="image-gallery">
                <?php if (empty($images)): ?>
                    <div class="col-12">
                        <div class="text-center py-5">
                            <i class="fas fa-images fa-5x text-muted mb-3"></i>
                            <h4 class="text-muted">لا توجد صور في المعرض حتى الآن</h4>
                            <p class="text-muted">سيتم إضافة الصور قريباً</p>
                        </div>
                    </div>
                <?php else: ?>
                    <?php foreach ($images as $index => $image): ?>
                    <div class="gallery-item" data-aos="fade-up" data-aos-delay="<?php echo ($index + 1) * 100; ?>">
                        <img src="image_display.php?id=<?php echo $image['id']; ?>" 
                             alt="<?php echo htmlspecialchars($image["title"]); ?>">
                        <div class="gallery-overlay">
                            <?php echo htmlspecialchars($image["title"]); ?>
                        </div>
                    </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </        </div>
    </section>
    
    <!-- Footer -->
    <footer class="footer">
        <div class="container">
            <div class="row">
                <div class="col-md-4 mb-4">
                    <h5><i class="fas fa-briefcase me-2"></i>3ssem</h5>
                    <p class="mb-3"><?php echo htmlspecialchars($settings['site_description'] ?? 'موقع بورتفوليو شخصي احترافي'); ?></p>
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
                    <h5><i class="fas fa-sitemap me-2"></i>روابط سريعة</h5>
                    <ul class="list-unstyled">
                        <li><a href="#home" class="text-light text-decoration-none"><i class="fas fa-home me-2"></i>الرئيسية</a></li>
                        <li><a href="#news" class="text-light text-decoration-none"><i class="fas fa-newspaper me-2"></i>الأخبار</a></li>
                        <li><a href="#certificates" class="text-light text-decoration-none"><i class="fas fa-certificate me-2"></i>الشهادات</a></li>
                        <li><a href="#gallery" class="text-light text-decoration-none"><i class="fas fa-images me-2"></i>معرض الصور</a></li>
                        <li><a href="notes.php" class="text-light text-decoration-none"><i class="fas fa-comment-dots me-2"></i>ملاحظاتك</a></li>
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
        
        // Gallery lightbox effect
        document.querySelectorAll('.gallery-item').forEach(item => {
            item.addEventListener('click', function() {
                // يمكن إضافة مكتبة lightbox هنا
                console.log('Gallery item clicked');
            });
        });
    </script>
</body>
</html>

