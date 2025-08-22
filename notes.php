<?php
require_once '../config.php';
requireLogin();

$user = getCurrentUser();
$message = '';
$messageType = '';

// معالجة وضع علامة مقروءة
if (isset($_GET['mark_read'])) {
    $id = (int)$_GET['mark_read'];
    $stmt = $pdo->prepare("UPDATE anonymous_notes SET is_read = 1 WHERE id = ?");
    if ($stmt->execute([$id])) {
        $message = 'تم وضع علامة مقروءة على الملاحظة';
        $messageType = 'success';
    }
}

// معالجة حذف الملاحظة
if (isset($_GET['delete'])) {
    $id = (int)$_GET['delete'];
    $stmt = $pdo->prepare("DELETE FROM anonymous_notes WHERE id = ?");
    if ($stmt->execute([$id])) {
        $message = 'تم حذف الملاحظة بنجاح';
        $messageType = 'success';
    } else {
        $message = 'حدث خطأ أثناء الحذف';
        $messageType = 'danger';
    }
}

// معالجة الرد على الملاحظة
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['reply'])) {
    $noteId = (int)$_POST['note_id'];
    $reply = trim($_POST['admin_reply']);
    
    if (!empty($reply)) {
        $stmt = $pdo->prepare("UPDATE anonymous_notes SET admin_reply = ?, replied_at = CURRENT_TIMESTAMP, is_read = 1 WHERE id = ?");
        if ($stmt->execute([$reply, $noteId])) {
            $message = 'تم إضافة الرد بنجاح';
            $messageType = 'success';
        } else {
            $message = 'حدث خطأ أثناء إضافة الرد';
            $messageType = 'danger';
        }
    }
}

// جلب الملاحظات مع الفلترة
$filter = $_GET['filter'] ?? 'all';
$search = $_GET['search'] ?? '';

$sql = "SELECT * FROM anonymous_notes WHERE 1=1";
$params = [];

if ($filter === 'unread') {
    $sql .= " AND is_read = 0";
} elseif ($filter === 'read') {
    $sql .= " AND is_read = 1";
} elseif ($filter === 'replied') {
    $sql .= " AND admin_reply IS NOT NULL";
}

if ($search) {
    $sql .= " AND note_content LIKE ?";
    $params[] = "%$search%";
}

$sql .= " ORDER BY created_at DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$notes = $stmt->fetchAll();

// إحصائيات
$totalNotes = $pdo->query("SELECT COUNT(*) FROM anonymous_notes")->fetchColumn();
$unreadNotes = $pdo->query("SELECT COUNT(*) FROM anonymous_notes WHERE is_read = 0")->fetchColumn();
$repliedNotes = $pdo->query("SELECT COUNT(*) FROM anonymous_notes WHERE admin_reply IS NOT NULL")->fetchColumn();
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>إدارة الملاحظات - البورتفوليو الاحترافي</title>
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
        .note-card {
            border: 1px solid #e9ecef;
            border-radius: 15px;
            margin-bottom: 20px;
            background: white;
            transition: all 0.3s ease;
        }
        .note-card:hover {
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.1);
            transform: translateY(-2px);
        }
        .note-header {
            background: #f8f9fa;
            border-radius: 15px 15px 0 0;
            padding: 15px 20px;
            border-bottom: 1px solid #e9ecef;
        }
        .note-content {
            padding: 20px;
        }
        .note-footer {
            background: #f8f9fa;
            border-radius: 0 0 15px 15px;
            padding: 15px 20px;
            border-top: 1px solid #e9ecef;
        }
        .unread {
            border-left: 4px solid #dc3545;
        }
        .read {
            border-left: 4px solid #28a745;
        }
        .replied {
            border-left: 4px solid #007bff;
        }
        .stats-card {
            background: white;
            border-radius: 15px;
            padding: 20px;
            text-align: center;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.1);
            margin-bottom: 20px;
        }
        .stats-number {
            font-size: 2rem;
            font-weight: 700;
            margin-bottom: 5px;
        }
        .filter-section {
            background: white;
            border-radius: 15px;
            padding: 20px;
            margin-bottom: 20px;
        }
        .reply-section {
            background: #f8f9fa;
            border-radius: 10px;
            padding: 15px;
            margin-top: 15px;
        }
        .admin-reply {
            background: #e3f2fd;
            border-radius: 10px;
            padding: 15px;
            margin-top: 15px;
            border-left: 4px solid #2196f3;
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
                    <a class="nav-link active" href="notes.php">
                        <i class="fas fa-comment-dots me-2"></i>إدارة الملاحظات
                        <?php if ($unreadNotes > 0): ?>
                            <span class="badge bg-danger ms-2"><?php echo $unreadNotes; ?></span>
                        <?php endif; ?>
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
                    <h2><i class="fas fa-comment-dots me-2"></i>إدارة الملاحظات</h2>
                </div>
                
                <?php if ($message): ?>
                    <div class="alert alert-<?php echo $messageType; ?> alert-dismissible fade show">
                        <?php echo $message; ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>
                
                <!-- إحصائيات -->
                <div class="row mb-4">
                    <div class="col-md-4">
                        <div class="stats-card">
                            <div class="stats-number text-primary"><?php echo $totalNotes; ?></div>
                            <div>إجمالي الملاحظات</div>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="stats-card">
                            <div class="stats-number text-danger"><?php echo $unreadNotes; ?></div>
                            <div>غير مقروءة</div>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="stats-card">
                            <div class="stats-number text-success"><?php echo $repliedNotes; ?></div>
                            <div>تم الرد عليها</div>
                        </div>
                    </div>
                </div>
                
                <!-- فلاتر البحث -->
                <div class="filter-section">
                    <form method="GET" class="row g-3">
                        <div class="col-md-4">
                            <label for="search" class="form-label">البحث</label>
                            <input type="text" class="form-control" id="search" name="search" 
                                   value="<?php echo htmlspecialchars($search); ?>" placeholder="ابحث في محتوى الملاحظات">
                        </div>
                        <div class="col-md-4">
                            <label for="filter" class="form-label">الفلتر</label>
                            <select class="form-control" id="filter" name="filter">
                                <option value="all" <?php echo $filter === 'all' ? 'selected' : ''; ?>>جميع الملاحظات</option>
                                <option value="unread" <?php echo $filter === 'unread' ? 'selected' : ''; ?>>غير مقروءة</option>
                                <option value="read" <?php echo $filter === 'read' ? 'selected' : ''; ?>>مقروءة</option>
                                <option value="replied" <?php echo $filter === 'replied' ? 'selected' : ''; ?>>تم الرد عليها</option>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">&nbsp;</label>
                            <div>
                                <button type="submit" class="btn btn-primary me-2">
                                    <i class="fas fa-search me-2"></i>بحث
                                </button>
                                <a href="notes.php" class="btn btn-outline-secondary">
                                    <i class="fas fa-times me-2"></i>إلغاء
                                </a>
                            </div>
                        </div>
                    </form>
                </div>
                
                <!-- قائمة الملاحظات -->
                <?php if (empty($notes)): ?>
                    <div class="text-center py-5">
                        <i class="fas fa-comment-dots fa-5x text-muted mb-3"></i>
                        <h4 class="text-muted">لا توجد ملاحظات</h4>
                        <p class="text-muted">لم يتم استلام أي ملاحظات حتى الآن</p>
                    </div>
                <?php else: ?>
                    <?php foreach ($notes as $note): ?>
                    <div class="note-card <?php echo !$note['is_read'] ? 'unread' : ($note['admin_reply'] ? 'replied' : 'read'); ?>">
                        <div class="note-header">
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <strong>ملاحظة #<?php echo $note['id']; ?></strong>
                                    <?php if (!$note['is_read']): ?>
                                        <span class="badge bg-danger ms-2">جديدة</span>
                                    <?php endif; ?>
                                    <?php if ($note['admin_reply']): ?>
                                        <span class="badge bg-success ms-2">تم الرد</span>
                                    <?php endif; ?>
                                </div>
                                <div>
                                    <small class="text-muted">
                                        <i class="fas fa-clock me-1"></i>
                                        <?php echo date('Y-m-d H:i', strtotime($note['created_at'])); ?>
                                    </small>
                                </div>
                            </div>
                        </div>
                        
                        <div class="note-content">
                            <p class="mb-3"><?php echo nl2br(htmlspecialchars($note['note_content'])); ?></p>
                            
                            <?php if ($note['admin_reply']): ?>
                                <div class="admin-reply">
                                    <strong><i class="fas fa-reply me-2"></i>رد الإدارة:</strong>
                                    <p class="mb-2 mt-2"><?php echo nl2br(htmlspecialchars($note['admin_reply'])); ?></p>
                                    <small class="text-muted">
                                        <i class="fas fa-clock me-1"></i>
                                        <?php echo date('Y-m-d H:i', strtotime($note['replied_at'])); ?>
                                    </small>
                                </div>
                            <?php else: ?>
                                <div class="reply-section">
                                    <form method="POST" action="">
                                        <input type="hidden" name="note_id" value="<?php echo $note['id']; ?>">
                                        <div class="mb-3">
                                            <label for="admin_reply_<?php echo $note['id']; ?>" class="form-label">
                                                <i class="fas fa-reply me-2"></i>رد الإدارة
                                            </label>
                                            <textarea class="form-control" id="admin_reply_<?php echo $note['id']; ?>" 
                                                      name="admin_reply" rows="3" 
                                                      placeholder="اكتب ردك على هذه الملاحظة..."></textarea>
                                        </div>
                                        <button type="submit" name="reply" class="btn btn-primary btn-sm">
                                            <i class="fas fa-paper-plane me-2"></i>إرسال الرد
                                        </button>
                                    </form>
                                </div>
                            <?php endif; ?>
                        </div>
                        
                        <div class="note-footer">
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <small class="text-muted">
                                        <i class="fas fa-globe me-1"></i>IP: <?php echo htmlspecialchars($note['ip_address']); ?>
                                    </small>
                                </div>
                                <div>
                                    <?php if (!$note['is_read']): ?>
                                        <a href="?mark_read=<?php echo $note['id']; ?>" 
                                           class="btn btn-sm btn-outline-success me-2">
                                            <i class="fas fa-check me-1"></i>وضع علامة مقروءة
                                        </a>
                                    <?php endif; ?>
                                    
                                    <a href="?delete=<?php echo $note['id']; ?>" 
                                       class="btn btn-sm btn-outline-danger"
                                       onclick="return confirm('هل أنت متأكد من حذف هذه الملاحظة؟')">
                                        <i class="fas fa-trash me-1"></i>حذف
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
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>

