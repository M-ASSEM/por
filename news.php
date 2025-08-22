<?php
require_once '../config.php';
requireLogin();

$user = getCurrentUser();
$message = '';
$messageType = '';

// معالجة الحذف
if (isset($_GET['delete'])) {
    $id = (int)$_GET['delete'];
    $stmt = $pdo->prepare("DELETE FROM news WHERE id = ?");
    if ($stmt->execute([$id])) {
        $message = 'تم حذف الخبر بنجاح';
        $messageType = 'success';
    } else {
        $message = 'حدث خطأ أثناء الحذف';
        $messageType = 'danger';
    }
}

// معالجة الإضافة والتعديل
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = sanitizeInput($_POST['title'] ?? '');
    $content = $_POST['content'] ?? '';
    $excerpt = sanitizeInput($_POST['excerpt'] ?? '');
    $status = $_POST['status'] ?? 'draft';
    $featured = isset($_POST['featured']) ? 1 : 0;
    $id = isset($_POST['id']) ? (int)$_POST['id'] : 0;
    
    $imagePath = '';
    if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
        $upload = uploadFile($_FILES['image'], ['jpg', 'jpeg', 'png', 'gif']);
        if ($upload['success']) {
            $imagePath = $upload['filename'];
        } else {
            $message = $upload['message'];
            $messageType = 'danger';
        }
    }
    
    if (empty($title) || empty($content)) {
        $message = 'يرجى إدخال العنوان والمحتوى';
        $messageType = 'danger';
    } else {
        if ($id > 0) {
            // تعديل
            $sql = "UPDATE news SET title = ?, content = ?, excerpt = ?, status = ?, featured = ?";
            $params = [$title, $content, $excerpt, $status, $featured];
            
            if ($imagePath) {
                $sql .= ", image = ?";
                $params[] = $imagePath;
            }
            
            $sql .= " WHERE id = ?";
            $params[] = $id;
            
            $stmt = $pdo->prepare($sql);
            if ($stmt->execute($params)) {
                $message = 'تم تحديث الخبر بنجاح';
                $messageType = 'success';
            }
        } else {
            // إضافة جديد
            $stmt = $pdo->prepare("INSERT INTO news (title, content, excerpt, image, status, featured, created_by) VALUES (?, ?, ?, ?, ?, ?, ?)");
            if ($stmt->execute([$title, $content, $excerpt, $imagePath, $status, $featured, $user['id']])) {
                $message = 'تم إضافة الخبر بنجاح';
                $messageType = 'success';
            }
        }
    }
}

// جلب خبر للتعديل
$editNews = null;
if (isset($_GET['edit'])) {
    $id = (int)$_GET['edit'];
    $stmt = $pdo->prepare("SELECT * FROM news WHERE id = ?");
    $stmt->execute([$id]);
    $editNews = $stmt->fetch();
}

// جلب جميع الأخبار
$stmt = $pdo->query("SELECT n.*, u.full_name as author FROM news n LEFT JOIN users u ON n.created_by = u.id ORDER BY n.created_at DESC");
$newsList = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>إدارة الأخبار - البورتفوليو الاحترافي</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <script src="https://cdn.ckeditor.com/4.16.2/standard/ckeditor.js"></script>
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
        .table img {
            border-radius: 8px;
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
                    <a class="nav-link active" href="news.php">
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
                    <h2><i class="fas fa-newspaper me-2"></i>إدارة الأخبار</h2>
                    <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#newsModal">
                        <i class="fas fa-plus me-2"></i>إضافة خبر جديد
                    </button>
                </div>
                
                <?php if ($message): ?>
                    <div class="alert alert-<?php echo $messageType; ?> alert-dismissible fade show">
                        <?php echo $message; ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>
                
                <!-- قائمة الأخبار -->
                <div class="card">
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead>
                                    <tr>
                                        <th>الصورة</th>
                                        <th>العنوان</th>
                                        <th>الحالة</th>
                                        <th>مميز</th>
                                        <th>المؤلف</th>
                                        <th>تاريخ الإنشاء</th>
                                        <th>الإجراءات</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($newsList as $news): ?>
                                    <tr>
                                        <td>
                                            <?php if ($news['image']): ?>
                                                <img src="../uploads/<?php echo htmlspecialchars($news['image']); ?>" 
                                                     alt="صورة الخبر" style="width: 50px; height: 50px; object-fit: cover;">
                                            <?php else: ?>
                                                <div class="bg-light d-flex align-items-center justify-content-center" 
                                                     style="width: 50px; height: 50px; border-radius: 8px;">
                                                    <i class="fas fa-image text-muted"></i>
                                                </div>
                                            <?php endif; ?>
                                        </td>
                                        <td><?php echo htmlspecialchars($news['title']); ?></td>
                                        <td>
                                            <span class="badge bg-<?php echo $news['status'] === 'published' ? 'success' : 'warning'; ?>">
                                                <?php echo $news['status'] === 'published' ? 'منشور' : 'مسودة'; ?>
                                            </span>
                                        </td>
                                        <td>
                                            <?php if ($news['featured']): ?>
                                                <i class="fas fa-star text-warning"></i>
                                            <?php endif; ?>
                                        </td>
                                        <td><?php echo htmlspecialchars($news['author'] ?? 'غير محدد'); ?></td>
                                        <td><?php echo date('Y-m-d H:i', strtotime($news['created_at'])); ?></td>
                                        <td>
                                            <button class="btn btn-sm btn-outline-primary me-1" 
                                                    onclick="editNews(<?php echo htmlspecialchars(json_encode($news)); ?>)">
                                                <i class="fas fa-edit"></i>
                                            </button>
                                            <a href="?delete=<?php echo $news['id']; ?>" 
                                               class="btn btn-sm btn-outline-danger"
                                               onclick="return confirm('هل أنت متأكد من حذف هذا الخبر؟')">
                                                <i class="fas fa-trash"></i>
                                            </a>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Modal إضافة/تعديل الخبر -->
    <div class="modal fade" id="newsModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <form method="POST" enctype="multipart/form-data">
                    <div class="modal-header">
                        <h5 class="modal-title" id="modalTitle">إضافة خبر جديد</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <input type="hidden" name="id" id="newsId">
                        
                        <div class="mb-3">
                            <label for="title" class="form-label">عنوان الخبر</label>
                            <input type="text" class="form-control" id="title" name="title" required>
                        </div>
                        
                        <div class="mb-3">
                            <label for="excerpt" class="form-label">مقتطف الخبر</label>
                            <textarea class="form-control" id="excerpt" name="excerpt" rows="2"></textarea>
                        </div>
                        
                        <div class="mb-3">
                            <label for="content" class="form-label">محتوى الخبر</label>
                            <textarea class="form-control" id="content" name="content" rows="10"></textarea>
                        </div>
                        
                        <div class="mb-3">
                            <label for="image" class="form-label">صورة الخبر</label>
                            <input type="file" class="form-control" id="image" name="image" accept="image/*">
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="status" class="form-label">حالة النشر</label>
                                    <select class="form-control" id="status" name="status">
                                        <option value="draft">مسودة</option>
                                        <option value="published">منشور</option>
                                    </select>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <div class="form-check mt-4">
                                        <input class="form-check-input" type="checkbox" id="featured" name="featured">
                                        <label class="form-check-label" for="featured">
                                            خبر مميز
                                        </label>
                                    </div>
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
        // تفعيل محرر النصوص
        CKEDITOR.replace('content');
        
        function editNews(news) {
            document.getElementById('modalTitle').textContent = 'تعديل الخبر';
            document.getElementById('newsId').value = news.id;
            document.getElementById('title').value = news.title;
            document.getElementById('excerpt').value = news.excerpt || '';
            document.getElementById('status').value = news.status;
            document.getElementById('featured').checked = news.featured == 1;
            
            CKEDITOR.instances.content.setData(news.content);
            
            new bootstrap.Modal(document.getElementById('newsModal')).show();
        }
        
        // إعادة تعيين النموذج عند إغلاق المودال
        document.getElementById('newsModal').addEventListener('hidden.bs.modal', function () {
            document.getElementById('modalTitle').textContent = 'إضافة خبر جديد';
            document.querySelector('form').reset();
            document.getElementById('newsId').value = '';
            CKEDITOR.instances.content.setData('');
        });
    </script>
</body>
</html>

