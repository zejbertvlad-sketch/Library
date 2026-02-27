<?php
require_once '../includes/session.php';
require_once '../includes/functions.php';
require_once '../config/database.php';

redirectIfNotAdmin();

$message = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['approve_request'])) {
        $request_id = $_POST['request_id'];
        
        try {
            $pdo->beginTransaction();
            
            $stmt = $pdo->prepare("
                SELECT br.*, b.available_quantity 
                FROM book_requests br
                JOIN books b ON br.book_id = b.id
                WHERE br.id = ? AND br.status = 'pending'
            ");
            $stmt->execute([$request_id]);
            $request = $stmt->fetch();
            
            if ($request && $request['available_quantity'] > 0) {
                $stmt = $pdo->prepare("UPDATE book_requests SET status = 'approved' WHERE id = ?");
                $stmt->execute([$request_id]);
                
                $loan_date = date('Y-m-d');
                $due_date = date('Y-m-d', strtotime('+14 days'));
                
                $stmt = $pdo->prepare("
                    INSERT INTO book_loans (book_id, user_id, request_id, loan_date, due_date, status)
                    VALUES (?, ?, ?, ?, ?, 'active')
                ");
                $stmt->execute([$request['book_id'], $request['user_id'], $request_id, $loan_date, $due_date]);
                
                $stmt = $pdo->prepare("
                    UPDATE books 
                    SET available_quantity = available_quantity - 1 
                    WHERE id = ?
                ");
                $stmt->execute([$request['book_id']]);
                
                $pdo->commit();
                $message = 'Заявка одобрена, книга выдана';
            } else {
                $error = 'Книга недоступна';
            }
        } catch (Exception $e) {
            $pdo->rollBack();
            $error = 'Ошибка при обработке заявки';
        }
    }
    
    if (isset($_POST['return_book'])) {
        $loan_id = $_POST['loan_id'];
        
        try {
            $pdo->beginTransaction();
            
            $stmt = $pdo->prepare("SELECT * FROM book_loans WHERE id = ? AND status = 'active'");
            $stmt->execute([$loan_id]);
            $loan = $stmt->fetch();
            
            if ($loan) {
                $stmt = $pdo->prepare("
                    UPDATE book_loans 
                    SET return_date = CURDATE(), status = 'returned' 
                    WHERE id = ?
                ");
                $stmt->execute([$loan_id]);
                
                $stmt = $pdo->prepare("
                    UPDATE books 
                    SET available_quantity = available_quantity + 1 
                    WHERE id = ?
                ");
                $stmt->execute([$loan['book_id']]);
                
                if ($loan['request_id']) {
                    $stmt = $pdo->prepare("
                        UPDATE book_requests 
                        SET status = 'completed' 
                        WHERE id = ?
                    ");
                    $stmt->execute([$loan['request_id']]);
                }
                
                $pdo->commit();
                $message = 'Книга успешно возвращена';
            }
        } catch (Exception $e) {
            $pdo->rollBack();
            $error = 'Ошибка при возврате книги';
        }
    }
    
    if (isset($_POST['extend_loan'])) {
        $loan_id = $_POST['loan_id'];
        
        $stmt = $pdo->prepare("
            UPDATE book_loans 
            SET due_date = DATE_ADD(due_date, INTERVAL 7 DAY) 
            WHERE id = ? AND status = 'active'
        ");
        
        if ($stmt->execute([$loan_id])) {
            $message = 'Срок продлен на 7 дней';
        } else {
            $error = 'Ошибка при продлении срока';
        }
    }
}

$pending_requests = $pdo->query("
    SELECT br.*, u.full_name, u.email, b.title, b.author 
    FROM book_requests br
    JOIN users u ON br.user_id = u.id
    JOIN books b ON br.book_id = b.id
    WHERE br.status = 'pending'
    ORDER BY br.request_date
")->fetchAll();

$active_loans = $pdo->query("
    SELECT bl.*, u.full_name, b.title, b.author,
           CASE WHEN bl.due_date < CURDATE() THEN 1 ELSE 0 END as is_overdue,
           DATEDIFF(CURDATE(), bl.due_date) as overdue_days
    FROM book_loans bl
    JOIN users u ON bl.user_id = u.id
    JOIN books b ON bl.book_id = b.id
    WHERE bl.status = 'active'
    ORDER BY is_overdue DESC, bl.due_date
")->fetchAll();

$filter = $_GET['filter'] ?? '';
if ($filter === 'pending') {
    $pending_requests = $pdo->query("
        SELECT br.*, u.full_name, u.email, b.title, b.author 
        FROM book_requests br
        JOIN users u ON br.user_id = u.id
        JOIN books b ON br.book_id = b.id
        WHERE br.status = 'pending'
        ORDER BY br.request_date
    ")->fetchAll();
} elseif ($filter === 'overdue') {
    $active_loans = $pdo->query("
        SELECT bl.*, u.full_name, b.title, b.author,
               CASE WHEN bl.due_date < CURDATE() THEN 1 ELSE 0 END as is_overdue,
               DATEDIFF(CURDATE(), bl.due_date) as overdue_days
        FROM book_loans bl
        JOIN users u ON bl.user_id = u.id
        JOIN books b ON bl.book_id = b.id
        WHERE bl.status = 'active' AND bl.due_date < CURDATE()
        ORDER BY bl.due_date
    ")->fetchAll();
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Управление выдачами - Bibliotech</title>
    <link rel="stylesheet" href="../assets/css/modern-style.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
</head>
<body>
    <header>
        <nav class="navbar">
            <div class="nav-container">
                <a href="../index.php" class="logo">Bibliotech</a>
                <ul class="nav-menu">
                    <li><a href="dashboard.php">📊 Панель</a></li>
                    <li><a href="manage_books.php">📚 Книги</a></li>
                    <li><a href="manage_users.php">👥 Читатели</a></li>
                    <li><a href="manage_loans.php" style="color: var(--primary);">📋 Выдачи</a></li>
                    <li><a href="../logout.php">🚪 Выход</a></li>
                </ul>
            </div>
        </nav>
    </header>

    <main class="container">
        <div style="margin-bottom: 2rem;">
            <a href="dashboard.php" style="color: var(--gray); text-decoration: none;">Панель администратора</a>
            <span style="color: var(--gray); margin: 0 0.5rem;">→</span>
            <span style="color: var(--dark);">Управление выдачами</span>
        </div>

        <div style="display: flex; align-items: center; gap: 1rem; margin-bottom: 2rem;">
            <div style="width: 60px; height: 60px; background: linear-gradient(135deg, var(--primary), var(--primary-dark)); border-radius: 50%; display: flex; align-items: center; justify-content: center;">
                <span style="font-size: 2rem; color: white;">📋</span>
            </div>
            <div>
                <h1 style="font-size: 2rem; color: var(--dark); margin-bottom: 0.5rem;">Управление выдачами</h1>
                <p style="color: var(--gray);">Обработка заявок и контроль возвратов</p>
            </div>
        </div>
        
        <?php if ($message): ?>
            <div class="alert success"><?php echo $message; ?></div>
        <?php endif; ?>
        
        <?php if ($error): ?>
            <div class="alert error"><?php echo $error; ?></div>
        <?php endif; ?>

        <div style="display: flex; gap: 1rem; margin-bottom: 2rem; flex-wrap: wrap;">
            <a href="?filter=pending" class="btn <?php echo $filter === 'pending' ? 'btn-primary' : 'btn-secondary'; ?>">
                📨 Заявки (<?php echo count($pending_requests); ?>)
            </a>
            <a href="?filter=overdue" class="btn <?php echo $filter === 'overdue' ? 'btn-primary' : 'btn-secondary'; ?>">
                ⚠️ Просрочки (<?php echo count(array_filter($active_loans, function($l) { return $l['is_overdue']; })); ?>)
            </a>
            <a href="?" class="btn <?php echo !$filter ? 'btn-primary' : 'btn-secondary'; ?>">
                📋 Все выдачи
            </a>
        </div>
        
        <section class="card" style="margin-bottom: 2rem;">
            <div style="display: flex; align-items: center; gap: 0.5rem; margin-bottom: 1.5rem;">
                <span style="font-size: 1.5rem;">📨</span>
                <h2 style="font-size: 1.3rem; margin: 0;">Заявки на выдачу книг</h2>
                <?php if (!empty($pending_requests)): ?>
                    <span class="badge" style="background: var(--warning);"><?php echo count($pending_requests); ?></span>
                <?php endif; ?>
            </div>
            
            <?php if (empty($pending_requests)): ?>
                <div style="text-align: center; padding: 2rem; color: var(--gray);">
                    <div style="font-size: 3rem; margin-bottom: 1rem;">📭</div>
                    <p>Нет новых заявок</p>
                </div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Читатель</th>
                                <th>Книга</th>
                                <th>Автор</th>
                                <th>Дата заявки</th>
                                <th>Действия</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($pending_requests as $request): ?>
                                <tr>
                                    <td>
                                        <div style="display: flex; align-items: center; gap: 0.5rem;">
                                            <div style="width: 32px; height: 32px; background: var(--primary); border-radius: 50%; display: flex; align-items: center; justify-content: center;">
                                                <span style="color: white; font-size: 0.9rem;"><?php echo mb_substr($request['full_name'], 0, 1); ?></span>
                                            </div>
                                            <div>
                                                <div style="font-weight: 500;"><?php echo htmlspecialchars($request['full_name']); ?></div>
                                                <small style="color: var(--gray);"><?php echo htmlspecialchars($request['email']); ?></small>
                                            </div>
                                        </div>
                                    </td>
                                    <td><strong><?php echo htmlspecialchars($request['title']); ?></strong></td>
                                    <td><?php echo htmlspecialchars($request['author']); ?></td>
                                    <td><?php echo date('d.m.Y H:i', strtotime($request['request_date'])); ?></td>
                                    <td>
                                        <form method="POST" style="display: inline;">
                                            <input type="hidden" name="request_id" value="<?php echo $request['id']; ?>">
                                            <button type="submit" name="approve_request" class="btn-small btn-success" title="Выдать книгу">
                                                ✅ Выдать
                                            </button>
                                        </form>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </section>
        
        <section class="card">
            <div style="display: flex; align-items: center; gap: 0.5rem; margin-bottom: 1.5rem;">
                <span style="font-size: 1.5rem;">📖</span>
                <h2 style="font-size: 1.3rem; margin: 0;">Книги на руках</h2>
                <?php if (!empty($active_loans)): ?>
                    <span class="badge" style="background: var(--primary);"><?php echo count($active_loans); ?></span>
                <?php endif; ?>
            </div>
            
            <?php if (empty($active_loans)): ?>
                <div style="text-align: center; padding: 2rem; color: var(--gray);">
                    <div style="font-size: 3rem; margin-bottom: 1rem;">📚</div>
                    <p>Нет выданных книг</p>
                </div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Читатель</th>
                                <th>Книга</th>
                                <th>Автор</th>
                                <th>Дата выдачи</th>
                                <th>Срок возврата</th>
                                <th>Статус</th>
                                <th>Действия</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($active_loans as $loan): 
                                $days_left = (strtotime($loan['due_date']) - time()) / 86400;
                                $is_overdue = $loan['is_overdue'];
                            ?>
                                <tr class="<?php echo $is_overdue ? 'overdue' : ''; ?>">
                                    <td>
                                        <div style="display: flex; align-items: center; gap: 0.5rem;">
                                            <div style="width: 32px; height: 32px; background: <?php echo $is_overdue ? 'var(--danger)' : 'var(--success)'; ?>; border-radius: 50%; display: flex; align-items: center; justify-content: center;">
                                                <span style="color: white; font-size: 0.9rem;"><?php echo mb_substr($loan['full_name'], 0, 1); ?></span>
                                            </div>
                                            <span><?php echo htmlspecialchars($loan['full_name']); ?></span>
                                        </div>
                                    </td>
                                    <td><strong><?php echo htmlspecialchars($loan['title']); ?></strong></td>
                                    <td><?php echo htmlspecialchars($loan['author']); ?></td>
                                    <td><?php echo date('d.m.Y', strtotime($loan['loan_date'])); ?></td>
                                    <td>
                                        <?php echo date('d.m.Y', strtotime($loan['due_date'])); ?>
                                        <?php if ($is_overdue): ?>
                                            <br><small style="color: var(--danger);">Просрочка <?php echo abs(round($days_left)); ?> дн.</small>
                                        <?php else: ?>
                                            <br><small style="color: var(--gray);">Осталось <?php echo round($days_left); ?> дн.</small>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?php if ($is_overdue): ?>
                                            <span class="badge" style="background: var(--danger);">Просрочена</span>
                                        <?php else: ?>
                                            <span class="badge" style="background: var(--success);">На руках</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <form method="POST" style="display: inline;">
                                            <input type="hidden" name="loan_id" value="<?php echo $loan['id']; ?>">
                                            <button type="submit" name="return_book" class="btn-small btn-success" title="Принять возврат">
                                                🔄
                                            </button>
                                            <button type="submit" name="extend_loan" class="btn-small btn-primary" title="Продлить на 7 дней">
                                                ⏱️
                                            </button>
                                        </form>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                
                <div style="margin-top: 1rem; display: flex; justify-content: flex-end; gap: 1rem;">
                    <div style="display: flex; align-items: center; gap: 0.5rem;">
                        <div style="width: 12px; height: 12px; background: var(--success); border-radius: 50%;"></div>
                        <span style="color: var(--gray); font-size: 0.9rem;">В срок</span>
                    </div>
                    <div style="display: flex; align-items: center; gap: 0.5rem;">
                        <div style="width: 12px; height: 12px; background: var(--danger); border-radius: 50%;"></div>
                        <span style="color: var(--gray); font-size: 0.9rem;">Просрочено</span>
                    </div>
                </div>
            <?php endif; ?>
        </section>
    </main>

    <footer style="background: var(--dark); color: white; margin-top: 4rem; padding: 2rem 0;">
        <div class="container">
            <div style="text-align: center; opacity: 0.6;">
                &copy; <?php echo date('Y'); ?> Bibliotech. Административная панель
            </div>
        </div>
    </footer>

    <script>
    const alerts = document.querySelectorAll('.alert');
    alerts.forEach(alert => {
        setTimeout(() => {
            alert.style.opacity = '0';
            alert.style.transition = 'opacity 0.5s';
            setTimeout(() => alert.remove(), 500);
        }, 5000);
    });
    </script>
</body>
</html>