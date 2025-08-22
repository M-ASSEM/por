<?php
require_once '../config.php';
requireLogin();

$user = getCurrentUser();
$message = '';
$messageType = '';

// معالجة الحذف
if (isset($_GET['delete'])) {
    $id = (int)$_GET['delete'];
    
    // جلب معلومات الصورة قبل الحذف
    $stmt = $pdo->prepare("SELECT file_path FROM images WHERE id = ?");
    $stmt->execute([$id]);
    $image = $stmt->fetch();
    
    if ($image) {
        // حذف الملف من الخادم
        if (file_exists($image['file_path'])) {
            unlink($image['file_path']);
        }
        
        // حذف من قاعدة البيانات
        $stmt = $pdo->prepare("DELETE FROM images WHERE id = ?");
        if ($stmt->execute([$id])) {
            $message = 'تم حذف الصورة بنجاح';
            $messageType = 'success';
        } else {
            $message = 'حدث خطأ أثناء الحذف';
            $messageType = 'danger';
        }
    }
}

// معالجة الإضافة والتعديل
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = sanitizeInput($_POST['title'] ?? '');
    $description = $_POST['description'] ?? '';
    $category = sanitizeInput($_POST['category'] ?? '');
    $tags = sanitizeInput($_POST['tags'] ?? '');
    $status = $_POST['status'] ?? 'active';
    $id = isset($_POST['id']) ? (int)$_POST['id'] : 0;
    
    if ($id > 0) {
        // تعديل
        $sql = "UPDATE images SET title = ?, description = ?, category = ?, tags = ?, status = ? WHERE id = ?";
        $params = [$title, $description, $category, $tags, $status, $id];
        
        $stmt = $pdo->prepare($sql);
        if ($stmt->execute($params)) {
            $message = 'تم تحديث الصورة بنجاح';
            $messageType = 'success';
        }
    } else {
        // إضافة جديد
        if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
            $upload = uploadFile($_FILES['image'], ['jpg', 'jpeg', 'png', 'gif', 'webp']);
            if ($upload['success']) {
                // ضغط الصورة لتوفير المساحة
                $compressedImageData = compressImage($upload['image_data'], $upload['mime_type'], 85);
                
                $stmt = $pdo->prepare("INSERT INTO images (title, description, filename, file_size, mime_type, image_data, category, tags, status) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
                if ($stmt->execute([$title, $description, $upload['filename'], $upload['size'], $upload['mime_type'], $compressedImageData, $category, $tags, $status])) {
                    $message = 'تم إضافة الصورة بنجاح';
                    $messageType = 'success';
                } else {
                    $message = 'حدث خطأ أثناء حفظ الصورة في قاعدة البيانات';
                    $messageType = 'danger';
                }
            } else {
                $message = $upload['message'];
                $messageType = 'danger';
            }
        } else {
            $message = 'يرجى اختيار صورة للرفع';
            $messageType = 'danger';
        }
    }
}

// جلب صورة للتعديل
$editImage = null;
if (isset($_GET['edit'])) {
    $id = (int)$_GET['edit'];
    $stmt = $pdo->prepare("SELECT * FROM images WHERE id = ?");
    $stmt->execute([$id]);
    $editImage = $stmt->fetch();
}

// جلب جميع الصور
$category = $_GET['category'] ?? '';
$search = $_GET['search'] ?? '';

$sql = "SELECT * FROM images WHERE 1=1";
$params = [];

if ($category) {
    $sql .= " AND category = ?";
    $params[] = $category;
}

if ($search) {
    $sql .= " AND (title LIKE ? OR tags LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
}

$sql .= " ORDER BY created_at DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$imagesList = $stmt->fetchAll();

// جلب الفئات المتاحة
$categoriesStmt = $pdo->query("SELECT DISTINCT category FROM images WHERE category IS NOT NULL AND category != ''");
$categories = $categoriesStmt->fetchAll(PDO::FETCH_COLUMN);
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>إدارة الصور - البورتفوليو الاحترافي</title>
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
        .image-card {
            border: 1px solid #e9ecef;
            border-radius: 15px;
            overflow: hidden;
            background: white;
            transition: all 0.3s ease;
            height: 100%;
        }
        .image-card:hover {
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.1);
            transform: translateY(-2px);
        }
        .image-preview {
            width: 100%;
            height: 200px;
            object-fit: cover;
        }
        .image-info {
            padding: 15px;
        }
        .filter-section {
            background: white;
            border-radius: 15px;
            padding: 20px;
            margin-bottom: 20px;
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
                    <a class="nav-link active" href="images.php">
                        <i class="fas fa-images me-2"></i>إدارة الصور
                    </a>
                    <a class="nav-link" href="themes.php">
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
                    <h2><i class="fas fa-images me-2"></i>إدارة الصور</h2>
                    <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#imageModal">
                        <i class="fas fa-plus me-2"></i>رفع صورة جديدة
                    </button>
                </div>
                
                <?php if ($message): ?>
                    <div class="alert alert-<?php echo $messageType; ?> alert-dismissible fade show">
                        <?php echo $message; ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>
                
                <!-- فلاتر البحث -->
                <div class="filter-section">
                    <form method="GET" class="row g-3">
                        <div class="col-md-4">
                            <label for="search" class="form-label">البحث</label>
                            <input type="text" class="form-control" id="search" name="search" 
                                   value="<?php echo htmlspecialchars($search); ?>" placeholder="ابحث في العناوين والعلامات">
                        </div>
                        <div class="col-md-4">
                            <label for="category" class="form-label">الفئة</label>
                            <select class="form-control" id="category" name="category">
                                <option value="">جميع الفئات</option>
                                <?php foreach ($categories as $cat): ?>
                                    <option value="<?php echo htmlspecialchars($cat); ?>" 
                                            <?php echo $category === $cat ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($cat); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">&nbsp;</label>
                            <div>
                                <button type="submit" class="btn btn-primary me-2">
                                    <i class="fas fa-search me-2"></i>بحث
                                </button>
                                <a href="images.php" class="btn btn-outline-secondary">
                                    <i class="fas fa-times me-2"></i>إلغاء
                                </a>
                            </div>
                        </div>
                    </form>
                </div>
                
                <!-- معرض الصور -->
                <div class="row">
                    <?php if (empty($imagesList)): ?>
                        <div class="col-12">
                            <div class="text-center py-5">
                                <i class="fas fa-images fa-5x text-muted mb-3"></i>
                                <h4 class="text-muted">لا توجد صور حتى الآن</h4>
                                <p class="text-muted">ابدأ برفع صورة جديدة</p>
                                <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#imageModal">
                                    <i class="fas fa-plus me-2"></i>رفع صورة جديدة
                                </button>
                            </div>
                        </div>
                    <?php else: ?>
                        <?php foreach ($imagesList as $image): ?>
                        <div class="col-md-6 col-lg-4 col-xl-3 mb-4">
                            <div class="image-card">
                            <img src="../image_display.php?id=<?php echo $image['id']; ?>" 
                                 alt="<?php echo htmlspecialchars($image['title']); ?>" 
                                 class="image-preview">
                                
                                <div class="image-info">
                                    <h6 class="mb-2"><?php echo htmlspecialchars($image['title']); ?></h6>
                                    
                                    <?php if ($image['category']): ?>
                                        <span class="badge bg-secondary mb-2"><?php echo htmlspecialchars($image['category']); ?></span>
                                    <?php endif; ?>
                                    
                                    <div class="d-flex justify-content-between align-items-center">
                                        <small class="text-muted">
                                            <?php echo number_format($image['file_size'] / 1024, 1); ?> KB
                                        </small>
                                        
                                        <div>
                                            <button class="btn btn-sm btn-outline-primary me-1" 
                                                    onclick="editImage(<?php echo htmlspecialchars(json_encode($image)); ?>)">
                                                <i class="fas fa-edit"></i>
                                            </button>
                                            
                                            <a href="?delete=<?php echo $image['id']; ?>" 
                                               class="btn btn-sm btn-outline-danger"
                                               onclick="return confirm('هل أنت متأكد من حذف هذه الصورة؟')">
                                                <i class="fas fa-trash"></i>
                                            </a>
                                        </div>
                                    </div>
                                    
                                    <?php if ($image['tags']): ?>
                                        <div class="mt-2">
                                            <small class="text-muted">
                                                <i class="fas fa-tags me-1"></i><?php echo htmlspecialchars($image['tags']); ?>
                                            </small>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Modal إضافة/تعديل الصورة -->
    <div class="modal fade" id="imageModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <form method="POST" enctype="multipart/form-data">
                    <div class="modal-header">
                        <h5 class="modal-title" id="modalTitle">رفع صورة جديدة</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <input type="hidden" name="id" id="imageId">
                        
                        <div class="mb-3" id="imageUploadSection">
                            <label for="image" class="form-label">اختر الصورة</label>
                            <input type="file" class="form-control" id="image" name="image" accept="image/*" required>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="title" class="form-label">عنوان الصورة</label>
                                    <input type="text" class="form-control" id="title" name="title" required>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="category" class="form-label">الفئة</label>
                                    <input type="text" class="form-control" id="imageCategory" name="category" 
                                           placeholder="مثل: طبيعة، تقنية، فن">
                                </div>
                            </div>
                        </div>
                        
                        <div class="mb-3">
                            <label for="description" class="form-label">وصف الصورة</label>
                            <textarea class="form-control" id="description" name="description" rows="3"></textarea>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="tags" class="form-label">العلامات</label>
                                    <input type="text" class="form-control" id="tags" name="tags" 
                                           placeholder="علامة1، علامة2، علامة3">
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="status" class="form-label">الحالة</label>
                                    <select class="form-control" id="status" name="status">
                                        <option value="active">نشط</option>
                                        <option value="inactive">غير نشط</option>
                                    </select>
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
        function editImage(image) {
            document.getElementById('modalTitle').textContent = 'تعديل الصورة';
            document.getElementById('imageId').value = image.id;
            document.getElementById('title').value = image.title;
            document.getElementById('imageCategory').value = image.category || '';
            document.getElementById('description').value = image.description || '';
            document.getElementById('tags').value = image.tags || '';
            document.getElementById('status').value = image.status;
            
            // إخفاء حقل رفع الصورة في وضع التعديل
            document.getElementById('imageUploadSection').style.display = 'none';
            document.getElementById('image').required = false;
            
            new bootstrap.Modal(document.getElementById('imageModal')).show();
        }
        
        // إعادة تعيين النموذج عند إغلاق المودال
        document.getElementById('imageModal').addEventListener('hidden.bs.modal', function () {
            document.getElementById('modalTitle').textContent = 'رفع صورة جديدة';
            document.querySelector('form').reset();
            document.getElementById('imageId').value = '';
            document.getElementById('imageUploadSection').style.display = 'block';
            document.getElementById('image').required = true;
        });
    </script>
</body>
</html>

