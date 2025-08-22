<?php
require_once '../config.php';
requireLogin();

$user = getCurrentUser();
$message = '';
$messageType = '';

// معالجة تفعيل الثيم
if (isset($_POST['activate_theme'])) {
    $themeId = (int)$_POST['theme_id'];
    
    // إلغاء تفعيل جميع الثيمز
    $pdo->query("UPDATE themes SET is_active = 0");
    
    // تفعيل الثيم المحدد
    $stmt = $pdo->prepare("UPDATE themes SET is_active = 1 WHERE id = ?");
    if ($stmt->execute([$themeId])) {
        $message = 'تم تفعيل الثيم بنجاح';
        $messageType = 'success';
    }
}

// معالجة الحذف
if (isset($_GET['delete'])) {
    $id = (int)$_GET['delete'];
    
    // التأكد من أن الثيم ليس نشطاً
    $stmt = $pdo->prepare("SELECT is_active FROM themes WHERE id = ?");
    $stmt->execute([$id]);
    $theme = $stmt->fetch();
    
    if ($theme && !$theme['is_active']) {
        $stmt = $pdo->prepare("DELETE FROM themes WHERE id = ?");
        if ($stmt->execute([$id])) {
            $message = 'تم حذف الثيم بنجاح';
            $messageType = 'success';
        }
    } else {
        $message = 'لا يمكن حذف الثيم النشط';
        $messageType = 'danger';
    }
}

// معالجة الإضافة والتعديل
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !isset($_POST['activate_theme'])) {
    $name = sanitizeInput($_POST['name'] ?? '');
    $description = $_POST['description'] ?? '';
    $primary_color = sanitizeInput($_POST['primary_color'] ?? '#007bff');
    $secondary_color = sanitizeInput($_POST['secondary_color'] ?? '#6c757d');
    $background_color = sanitizeInput($_POST['background_color'] ?? '#ffffff');
    $text_color = sanitizeInput($_POST['text_color'] ?? '#333333');
    $id = isset($_POST['id']) ? (int)$_POST['id'] : 0;
    
    if (empty($name)) {
        $message = 'يرجى إدخال اسم الثيم';
        $messageType = 'danger';
    } else {
        if ($id > 0) {
            // تعديل
            $stmt = $pdo->prepare("UPDATE themes SET name = ?, description = ?, primary_color = ?, secondary_color = ?, background_color = ?, text_color = ? WHERE id = ?");
            if ($stmt->execute([$name, $description, $primary_color, $secondary_color, $background_color, $text_color, $id])) {
                $message = 'تم تحديث الثيم بنجاح';
                $messageType = 'success';
            }
        } else {
            // إضافة جديد
            $stmt = $pdo->prepare("INSERT INTO themes (name, description, primary_color, secondary_color, background_color, text_color) VALUES (?, ?, ?, ?, ?, ?)");
            if ($stmt->execute([$name, $description, $primary_color, $secondary_color, $background_color, $text_color])) {
                $message = 'تم إضافة الثيم بنجاح';
                $messageType = 'success';
            }
        }
    }
}

// جلب ثيم للتعديل
$editTheme = null;
if (isset($_GET['edit'])) {
    $id = (int)$_GET['edit'];
    $stmt = $pdo->prepare("SELECT * FROM themes WHERE id = ?");
    $stmt->execute([$id]);
    $editTheme = $stmt->fetch();
}

// جلب جميع الثيمز
$stmt = $pdo->query("SELECT * FROM themes ORDER BY is_active DESC, created_at DESC");
$themesList = $stmt->fetchAll();

// إضافة ثيمز افتراضية إذا لم توجد
if (empty($themesList)) {
    $defaultThemes = [
        [
            'name' => 'الثيم الأزرق الكلاسيكي',
            'description' => 'ثيم أزرق احترافي مناسب للأعمال',
            'primary_color' => '#007bff',
            'secondary_color' => '#6c757d',
            'background_color' => '#ffffff',
            'text_color' => '#333333',
            'is_active' => 1
        ],
        [
            'name' => 'الثيم الأخضر الطبيعي',
            'description' => 'ثيم أخضر مستوحى من الطبيعة',
            'primary_color' => '#28a745',
            'secondary_color' => '#20c997',
            'background_color' => '#f8f9fa',
            'text_color' => '#2d3436',
            'is_active' => 0
        ],
        [
            'name' => 'الثيم البنفسجي الإبداعي',
            'description' => 'ثيم بنفسجي مناسب للمبدعين والفنانين',
            'primary_color' => '#6f42c1',
            'secondary_color' => '#e83e8c',
            'background_color' => '#ffffff',
            'text_color' => '#495057',
            'is_active' => 0
        ],
        [
            'name' => 'الثيم الداكن الأنيق',
            'description' => 'ثيم داكن أنيق للمظهر العصري',
            'primary_color' => '#fd7e14',
            'secondary_color' => '#ffc107',
            'background_color' => '#212529',
            'text_color' => '#ffffff',
            'is_active' => 0
        ]
    ];
    
    foreach ($defaultThemes as $theme) {
        $stmt = $pdo->prepare("INSERT INTO themes (name, description, primary_color, secondary_color, background_color, text_color, is_active) VALUES (?, ?, ?, ?, ?, ?, ?)");
        $stmt->execute([$theme['name'], $theme['description'], $theme['primary_color'], $theme['secondary_color'], $theme['background_color'], $theme['text_color'], $theme['is_active']]);
    }
    
    // إعادة جلب الثيمز
    $stmt = $pdo->query("SELECT * FROM themes ORDER BY is_active DESC, created_at DESC");
    $themesList = $stmt->fetchAll();
}
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>إدارة الثيمز - البورتفوليو الاحترافي</title>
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
        }
        .btn {
            border-radius: 10px;
        }
        .form-control {
            border-radius: 10px;
        }
        .theme-card {
            border: 1px solid #e9ecef;
            border-radius: 15px;
            padding: 25px;
            margin-bottom: 25px;
            background: white;
            transition: all 0.3s ease;
            position: relative;
        }
        .theme-card:hover {
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.1);
            transform: translateY(-3px);
        }
        .theme-card.active {
            border-color: #28a745;
            box-shadow: 0 5px 20px rgba(40, 167, 69, 0.3);
        }
        .theme-preview {
            height: 120px;
            border-radius: 10px;
            margin-bottom: 15px;
            position: relative;
            overflow: hidden;
        }
        .theme-preview-header {
            height: 30px;
            display: flex;
            align-items: center;
            padding: 0 15px;
            font-size: 12px;
            font-weight: 600;
        }
        .theme-preview-body {
            height: 90px;
            padding: 15px;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
        }
        .theme-preview-text {
            height: 8px;
            border-radius: 4px;
            margin-bottom: 8px;
        }
        .theme-preview-button {
            height: 25px;
            width: 80px;
            border-radius: 12px;
            align-self: flex-start;
        }
        .color-palette {
            display: flex;
            gap: 10px;
            margin: 15px 0;
        }
        .color-swatch {
            width: 30px;
            height: 30px;
            border-radius: 50%;
            border: 2px solid #fff;
            box-shadow: 0 2px 5px rgba(0, 0, 0, 0.2);
        }
        .active-badge {
            position: absolute;
            top: 15px;
            right: 15px;
            background: #28a745;
            color: white;
            padding: 5px 10px;
            border-radius: 15px;
            font-size: 12px;
            font-weight: 600;
        }
        .color-input-group {
            display: flex;
            align-items: center;
            gap: 10px;
            margin-bottom: 15px;
        }
        .color-preview {
            width: 40px;
            height: 40px;
            border-radius: 8px;
            border: 2px solid #dee2e6;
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
                    <a class="nav-link active" href="themes.php">
                        <i class="fas fa-palette me-2"></i>إدارة الثيمز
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
                    <h2><i class="fas fa-palette me-2"></i>إدارة الثيمز</h2>
                    <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#themeModal">
                        <i class="fas fa-plus me-2"></i>إضافة ثيم جديد
                    </button>
                </div>
                
                <?php if ($message): ?>
                    <div class="alert alert-<?php echo $messageType; ?> alert-dismissible fade show">
                        <?php echo $message; ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>
                
                <!-- قائمة الثيمز -->
                <div class="row">
                    <?php foreach ($themesList as $theme): ?>
                    <div class="col-lg-6 col-xl-4 mb-4">
                        <div class="theme-card <?php echo $theme['is_active'] ? 'active' : ''; ?>">
                            <?php if ($theme['is_active']): ?>
                                <div class="active-badge">
                                    <i class="fas fa-check me-1"></i>نشط
                                </div>
                            <?php endif; ?>
                            
                            <!-- معاينة الثيم -->
                            <div class="theme-preview" style="background-color: <?php echo $theme['background_color']; ?>;">
                                <div class="theme-preview-header" style="background-color: <?php echo $theme['primary_color']; ?>; color: white;">
                                    <i class="fas fa-bars me-2"></i>معاينة الثيم
                                </div>
                                <div class="theme-preview-body">
                                    <div class="theme-preview-text" style="background-color: <?php echo $theme['text_color']; ?>; opacity: 0.8;"></div>
                                    <div class="theme-preview-text" style="background-color: <?php echo $theme['text_color']; ?>; opacity: 0.6; width: 70%;"></div>
                                    <div class="theme-preview-button" style="background-color: <?php echo $theme['secondary_color']; ?>;"></div>
                                </div>
                            </div>
                            
                            <h5 class="card-title"><?php echo htmlspecialchars($theme['name']); ?></h5>
                            
                            <?php if (isset($theme["description"]) && $theme["description"]): ?>
                                <p class="text-muted mb-3"><?php echo htmlspecialchars($theme['description']); ?></p>
                            <?php endif; ?>
                            
                            <!-- لوحة الألوان -->
                            <div class="color-palette">
                                <div class="color-swatch" style="background-color: <?php echo $theme['primary_color']; ?>" 
                                     title="اللون الأساسي"></div>
                                <div class="color-swatch" style="background-color: <?php echo $theme['secondary_color']; ?>" 
                                     title="اللون الثانوي"></div>
                                <div class="color-swatch" style="background-color: <?php echo $theme['background_color']; ?>" 
                                     title="لون الخلفية"></div>
                                <div class="color-swatch" style="background-color: <?php echo $theme['text_color']; ?>" 
                                     title="لون النص"></div>
                            </div>
                            
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <?php if (!$theme['is_active']): ?>
                                        <form method="POST" class="d-inline">
                                            <input type="hidden" name="theme_id" value="<?php echo $theme['id']; ?>">
                                            <button type="submit" name="activate_theme" class="btn btn-success btn-sm me-1">
                                                <i class="fas fa-check me-1"></i>تفعيل
                                            </button>
                                        </form>
                                    <?php endif; ?>
                                    
                                    <button class="btn btn-outline-primary btn-sm me-1" 
                                            onclick="editTheme(<?php echo htmlspecialchars(json_encode($theme)); ?>)">
                                        <i class="fas fa-edit"></i>
                                    </button>
                                    
                                    <?php if (!$theme['is_active']): ?>
                                        <a href="?delete=<?php echo $theme['id']; ?>" 
                                           class="btn btn-outline-danger btn-sm"
                                           onclick="return confirm('هل أنت متأكد من حذف هذا الثيم؟')">
                                            <i class="fas fa-trash"></i>
                                        </a>
                                    <?php endif; ?>
                                </div>
                                
                                <small class="text-muted">
                                    <?php echo date('Y-m-d', strtotime($theme['created_at'])); ?>
                                </small>
                            </div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Modal إضافة/تعديل الثيم -->
    <div class="modal fade" id="themeModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <form method="POST">
                    <div class="modal-header">
                        <h5 class="modal-title" id="modalTitle">إضافة ثيم جديد</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <input type="hidden" name="id" id="themeId">
                        
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="name" class="form-label">اسم الثيم</label>
                                    <input type="text" class="form-control" id="name" name="name" required>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="description" class="form-label">وصف الثيم</label>
                                    <input type="text" class="form-control" id="description" name="description">
                                </div>
                            </div>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6">
                                <div class="color-input-group">
                                    <label for="primary_color" class="form-label">اللون الأساسي</label>
                                    <input type="color" class="form-control color-preview" id="primary_color" name="primary_color" value="#007bff">
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="color-input-group">
                                    <label for="secondary_color" class="form-label">اللون الثانوي</label>
                                    <input type="color" class="form-control color-preview" id="secondary_color" name="secondary_color" value="#6c757d">
                                </div>
                            </div>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6">
                                <div class="color-input-group">
                                    <label for="background_color" class="form-label">لون الخلفية</label>
                                    <input type="color" class="form-control color-preview" id="background_color" name="background_color" value="#ffffff">
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="color-input-group">
                                    <label for="text_color" class="form-label">لون النص</label>
                                    <input type="color" class="form-control color-preview" id="text_color" name="text_color" value="#333333">
                                </div>
                            </div>
                        </div>
                        
                        <!-- معاينة مباشرة -->
                        <div class="mt-4">
                            <label class="form-label">معاينة مباشرة</label>
                            <div id="livePreview" class="theme-preview">
                                <div id="previewHeader" class="theme-preview-header">
                                    <i class="fas fa-bars me-2"></i>معاينة الثيم
                                </div>
                                <div class="theme-preview-body">
                                    <div id="previewText1" class="theme-preview-text"></div>
                                    <div id="previewText2" class="theme-preview-text" style="width: 70%;"></div>
                                    <div id="previewButton" class="theme-preview-button"></div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">إلغاء</button>
                        <button type="submit" class="btn btn-primary">حفظ</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function editTheme(theme) {
            document.getElementById('modalTitle').textContent = 'تعديل الثيم';
            document.getElementById('themeId').value = theme.id;
            document.getElementById('name').value = theme.name;
            document.getElementById('description').value = theme.description || '';
            document.getElementById('primary_color').value = theme.primary_color;
            document.getElementById('secondary_color').value = theme.secondary_color;
            document.getElementById('background_color').value = theme.background_color;
            document.getElementById('text_color').value = theme.text_color;
            
            updateLivePreview();
            new bootstrap.Modal(document.getElementById('themeModal')).show();
        }
        
        function updateLivePreview() {
            const primaryColor = document.getElementById('primary_color').value;
            const secondaryColor = document.getElementById('secondary_color').value;
            const backgroundColor = document.getElementById('background_color').value;
            const textColor = document.getElementById('text_color').value;
            
            document.getElementById('livePreview').style.backgroundColor = backgroundColor;
            document.getElementById('previewHeader').style.backgroundColor = primaryColor;
            document.getElementById('previewText1').style.backgroundColor = textColor;
            document.getElementById('previewText2').style.backgroundColor = textColor;
            document.getElementById('previewButton').style.backgroundColor = secondaryColor;
        }
        
        // تحديث المعاينة المباشرة عند تغيير الألوان
        document.querySelectorAll('input[type="color"]').forEach(input => {
            input.addEventListener('change', updateLivePreview);
            input.addEventListener('input', updateLivePreview);
        });
        
        // إعادة تعيين النموذج عند إغلاق المودال
        document.getElementById('themeModal').addEventListener('hidden.bs.modal', function () {
            document.getElementById('modalTitle').textContent = 'إضافة ثيم جديد';
            document.querySelector('form').reset();
            document.getElementById('themeId').value = '';
            
            // إعادة تعيين الألوان الافتراضية
            document.getElementById('primary_color').value = '#007bff';
            document.getElementById('secondary_color').value = '#6c757d';
            document.getElementById('background_color').value = '#ffffff';
            document.getElementById('text_color').value = '#333333';
            
            updateLivePreview();
        });
        
        // تحديث المعاينة عند فتح المودال
        document.getElementById('themeModal').addEventListener('shown.bs.modal', function () {
            updateLivePreview();
        });
    </script>
</body>
</html>

