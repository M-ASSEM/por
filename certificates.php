<?php
require_once '../config.php';
requireLogin();

$user = getCurrentUser();
$message = '';
$messageType = '';

// معالجة الحذف
if (isset($_GET['delete'])) {
    $id = (int)$_GET['delete'];
    $stmt = $pdo->prepare("DELETE FROM certificates WHERE id = ?");
    if ($stmt->execute([$id])) {
        $message = 'تم حذف الشهادة بنجاح';
        $messageType = 'success';
    } else {
        $message = 'حدث خطأ أثناء الحذف';
        $messageType = 'danger';
    }
}

// معالجة الإضافة والتعديل
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = sanitizeInput($_POST['title'] ?? '');
    $description = $_POST['description'] ?? '';
    $issuer = sanitizeInput($_POST['issuer'] ?? '');
    $issue_date = $_POST['issue_date'] ?? '';
    $certificate_url = sanitizeInput($_POST['certificate_url'] ?? '');
    $status = $_POST['status'] ?? 'active';
    $id = isset($_POST['id']) ? (int)$_POST['id'] : 0;
    
    $imagePath = '';
    if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
        $upload = uploadFile($_FILES['image'], ['jpg', 'jpeg', 'png', 'gif', 'pdf']);
        if ($upload['success']) {
            $imagePath = $upload['filename'];
        } else {
            $message = $upload['message'];
            $messageType = 'danger';
        }
    }
    
    if (empty($title) || empty($issuer)) {
        $message = 'يرجى إدخال اسم الشهادة والجهة المانحة';
        $messageType = 'danger';
    } else {
        if ($id > 0) {
            // تعديل
            $sql = "UPDATE certificates SET title = ?, description = ?, issuer = ?, issue_date = ?, certificate_url = ?, status = ?";
            $params = [$title, $description, $issuer, $issue_date, $certificate_url, $status];
            
            if ($imagePath) {
                $sql .= ", image = ?";
                $params[] = $imagePath;
            }
            
            $sql .= " WHERE id = ?";
            $params[] = $id;
            
            $stmt = $pdo->prepare($sql);
            if ($stmt->execute($params)) {
                $message = 'تم تحديث الشهادة بنجاح';
                $messageType = 'success';
            }
        } else {
            // إضافة جديد
            $stmt = $pdo->prepare("INSERT INTO certificates (title, description, issuer, issue_date, certificate_url, image, status) VALUES (?, ?, ?, ?, ?, ?, ?)");
            if ($stmt->execute([$title, $description, $issuer, $issue_date, $certificate_url, $imagePath, $status])) {
                $message = 'تم إضافة الشهادة بنجاح';
                $messageType = 'success';
            }
        }
    }
}

// جلب شهادة للتعديل
$editCertificate = null;
if (isset($_GET['edit'])) {
    $id = (int)$_GET['edit'];
    $stmt = $pdo->prepare("SELECT * FROM certificates WHERE id = ?");
    $stmt->execute([$id]);
    $editCertificate = $stmt->fetch();
}

// جلب جميع الشهادات
$stmt = $pdo->query("SELECT * FROM certificates ORDER BY issue_date DESC");
$certificatesList = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>إدارة الشهادات - البورتفوليو الاحترافي</title>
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
        .certificate-card {
            border: 1px solid #e9ecef;
            border-radius: 15px;
            padding: 20px;
            margin-bottom: 20px;
            background: white;
            transition: all 0.3s ease;
        }
        .certificate-card:hover {
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.1);
            transform: translateY(-2px);
        }
        .certificate-image {
            width: 100px;
            height: 100px;
            object-fit: cover;
            border-radius: 10px;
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
                    <a class="nav-link active" href="certificates.php">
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
                    <h2><i class="fas fa-certificate me-2"></i>إدارة الشهادات</h2>
                    <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#certificateModal">
                        <i class="fas fa-plus me-2"></i>إضافة شهادة جديدة
                    </button>
                </div>
                
                <?php if ($message): ?>
                    <div class="alert alert-<?php echo $messageType; ?> alert-dismissible fade show">
                        <?php echo $message; ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>
                
                <!-- قائمة الشهادات -->
                <div class="row">
                    <?php if (empty($certificatesList)): ?>
                        <div class="col-12">
                            <div class="text-center py-5">
                                <i class="fas fa-certificate fa-5x text-muted mb-3"></i>
                                <h4 class="text-muted">لا توجد شهادات حتى الآن</h4>
                                <p class="text-muted">ابدأ بإضافة شهادة جديدة</p>
                                <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#certificateModal">
                                    <i class="fas fa-plus me-2"></i>إضافة شهادة جديدة
                                </button>
                            </div>
                        </div>
                    <?php else: ?>
                        <?php foreach ($certificatesList as $certificate): ?>
                        <div class="col-md-6 col-lg-4 mb-4">
                            <div class="certificate-card">
                                <?php if ($certificate['image']): ?>
                                    <div class="text-center mb-3">
                                        <img src="../uploads/<?php echo htmlspecialchars($certificate['image']); ?>" 
                                             alt="صورة الشهادة" class="certificate-image">
                                    </div>
                                <?php endif; ?>
                                
                                <h5 class="card-title"><?php echo htmlspecialchars($certificate['title']); ?></h5>
                                <p class="text-muted mb-2">
                                    <i class="fas fa-building me-2"></i><?php echo htmlspecialchars($certificate['issuer']); ?>
                                </p>
                                
                                <?php if ($certificate['issue_date']): ?>
                                    <p class="text-muted mb-2">
                                        <i class="fas fa-calendar me-2"></i><?php echo date('Y-m-d', strtotime($certificate['issue_date'])); ?>
                                    </p>
                                <?php endif; ?>
                                
                                <?php if ($certificate['description']): ?>
                                    <p class="text-muted small mb-3"><?php echo htmlspecialchars(substr($certificate['description'], 0, 100)); ?>...</p>
                                <?php endif; ?>
                                
                                <div class="d-flex justify-content-between align-items-center">
                                    <span class="badge bg-<?php echo $certificate['status'] === 'active' ? 'success' : 'secondary'; ?>">
                                        <?php echo $certificate['status'] === 'active' ? 'نشط' : 'غير نشط'; ?>
                                    </span>
                                    
                                    <div>
                                        <?php if ($certificate['certificate_url']): ?>
                                            <a href="<?php echo htmlspecialchars($certificate['certificate_url']); ?>" 
                                               target="_blank" class="btn btn-sm btn-outline-info me-1">
                                                <i class="fas fa-external-link-alt"></i>
                                            </a>
                                        <?php endif; ?>
                                        
                                        <button class="btn btn-sm btn-outline-primary me-1" 
                                                onclick="editCertificate(<?php echo htmlspecialchars(json_encode($certificate)); ?>)">
                                            <i class="fas fa-edit"></i>
                                        </button>
                                        
                                        <a href="?delete=<?php echo $certificate['id']; ?>" 
                                           class="btn btn-sm btn-outline-danger"
                                           onclick="return confirm('هل أنت متأكد من حذف هذه الشهادة؟')">
                                            <i class="fas fa-trash"></i>
                                        </a>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Modal إضافة/تعديل الشهادة -->
    <div class="modal fade" id="certificateModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <form method="POST" enctype="multipart/form-data">
                    <div class="modal-header">
                        <h5 class="modal-title" id="modalTitle">إضافة شهادة جديدة</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <input type="hidden" name="id" id="certificateId">
                        
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="title" class="form-label">اسم الشهادة</label>
                                    <input type="text" class="form-control" id="title" name="title" required>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="issuer" class="form-label">الجهة المانحة</label>
                                    <input type="text" class="form-control" id="issuer" name="issuer" required>
                                </div>
                            </div>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="issue_date" class="form-label">تاريخ الحصول على الشهادة</label>
                                    <input type="date" class="form-control" id="issue_date" name="issue_date">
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
                        
                        <div class="mb-3">
                            <label for="description" class="form-label">وصف الشهادة</label>
                            <textarea class="form-control" id="description" name="description" rows="3"></textarea>
                        </div>
                        
                        <div class="mb-3">
                            <label for="certificate_url" class="form-label">رابط الشهادة (اختياري)</label>
                            <input type="url" class="form-control" id="certificate_url" name="certificate_url" placeholder="https://...">
                        </div>
                        
                        <div class="mb-3">
                            <label for="image" class="form-label">صورة الشهادة</label>
                            <input type="file" class="form-control" id="image" name="image" accept="image/*,.pdf">
                            <small class="text-muted">يمكن رفع صور أو ملفات PDF</small>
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
        function editCertificate(certificate) {
            document.getElementById('modalTitle').textContent = 'تعديل الشهادة';
            document.getElementById('certificateId').value = certificate.id;
            document.getElementById('title').value = certificate.title;
            document.getElementById('issuer').value = certificate.issuer;
            document.getElementById('description').value = certificate.description || '';
            document.getElementById('issue_date').value = certificate.issue_date;
            document.getElementById('certificate_url').value = certificate.certificate_url || '';
            document.getElementById('status').value = certificate.status;
            
            new bootstrap.Modal(document.getElementById('certificateModal')).show();
        }
        
        // إعادة تعيين النموذج عند إغلاق المودال
        document.getElementById('certificateModal').addEventListener('hidden.bs.modal', function () {
            document.getElementById('modalTitle').textContent = 'إضافة شهادة جديدة';
            document.querySelector('form').reset();
            document.getElementById('certificateId').value = '';
        });
    </script>
</body>
</html>

