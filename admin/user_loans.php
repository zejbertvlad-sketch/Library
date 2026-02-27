<?php
require_once '../includes/session.php';
require_once '../includes/functions.php';
require_once '../config/database.php';

redirectIfNotAdmin();

$user_id = isset($_GET['user_id']) ? (int)$_GET['user_id'] : 0;

// Получаем информацию о читателе
$stmt = $pdo->prepare("SELECT * FROM users WHERE id = ? AND role = 'reader'");
$stmt->execute([$user_id]);
$user = $stmt->fetch();

if (!$user) {
    header('Location: manage_users.php');
    exit();
}

// Получаем историю выдач с дополнительной информацией
$stmt = $pdo->prepare("
    SELECT 
        bl.*,
        b.title,
        b.author,
        b.isbn,
        b.genre,
        DATEDIFF(bl.return_date, bl.due_date) as days_overdue,
        CASE 
            WHEN bl.status = 'active' AND bl.due_date < CURDATE() 
            THEN DATEDIFF(CURDATE(), bl.due_date)
            ELSE 0 
        END as current_overdue_days
    FROM book_loans bl
    JOIN books b ON bl.book_id = b.id
    WHERE bl.user_id = ?
    ORDER BY bl.loan_date DESC
");
$stmt->execute([$user_id]);
$loans = $stmt->fetchAll();

// Статистика
$total_loans = count($loans);
$active_loans = 0;
$returned_loans = 0;
$overdue_count = 0;
$total_overdue_days = 0;

foreach ($loans as $loan) {
    if ($loan['status'] == 'active') {
        $active_loans++;
        if (strtotime($loan['due_date']) < time()) {
            $overdue_count++;
            $total_overdue_days += $loan['current_overdue_days'];
        }
    }
    if ($loan['status'] == 'returned') {
        $returned_loans++;
    }
}

// Получаем текущие активные заявки читателя
$stmt = $pdo->prepare("
    SELECT br.*, b.title, b.author 
    FROM book_requests br
    JOIN books b ON br.book_id = b.id
    WHERE br.user_id = ? AND br.status = 'pending'
    ORDER BY br.request_date DESC
");
$stmt->execute([$user_id]);
$pending_requests = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>История выдач - <?php echo htmlspecialchars($user['full_name']); ?> - Bibliotech</title>
    <link rel="stylesheet" href="../assets/css/modern-style.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
</head>
<body>
    <header>
        <nav class="navbar">
            <div class="nav-container">
                <a href="../index.php" class="logo">Bibliotech</a>
                <ul class="nav-menu">
                    <li><a href="dashboard.php">📊 Панель администратора</a></li>
                    <li><a href="manage_users.php">👥 Читатели</a></li>
                    <li><a href="manage_books.php">📚 Книги</a></li>
                    <li><a href="manage_loans.php">📋 Выдачи</a></li>
                    <li><a href="../logout.php">🚪 Выход</a></li>
                </ul>
            </div>
        </nav>
    </header>

    <main class="container">
        <!-- Хлебные крошки -->
        <div style="margin-bottom: 2rem;">
            <a href="dashboard.php" style="color: var(--gray); text-decoration: none;">Панель администратора</a>
            <span style="color: var(--gray); margin: 0 0.5rem;">→</span>
            <a href="manage_users.php" style="color: var(--gray); text-decoration: none;">Управление читателями</a>
            <span style="color: var(--gray); margin: 0 0.5rem;">→</span>
            <span style="color: var(--dark);">История выдач</span>
        </div>

        <!-- Информация о читателе -->
        <div class="card" style="margin-bottom: 2rem;">
            <div style="display: flex; align-items: center; gap: 2rem; flex-wrap: wrap;">
                <div style="width: 80px; height: 80px; background: linear-gradient(135deg, var(--primary), var(--primary-dark)); border-radius: 50%; display: flex; align-items: center; justify-content: center;">
                    <span style="font-size: 2.5rem; color: white;">
                        <?php echo mb_substr($user['full_name'], 0, 1); ?>
                    </span>
                </div>
                <div style="flex: 1;">
                    <h1 style="font-size: 2rem; color: var(--dark); margin-bottom: 0.5rem;">
                        <?php echo htmlspecialchars($user['full_name']); ?>
                    </h1>
                    <div style="display: flex; gap: 2rem; flex-wrap: wrap;">
                        <p style="display: flex; align-items: center; gap: 0.5rem;">
                            <span style="color: var(--gray);">📧</span>
                            <?php echo htmlspecialchars($user['email']); ?>
                        </p>
                        <p style="display: flex; align-items: center; gap: 0.5rem;">
                            <span style="color: var(--gray);">📅</span>
                            Зарегистрирован: <?php echo date('d.m.Y', strtotime($user['created_at'])); ?>
                        </p>
                    </div>
                </div>
                <div>
                    <a href="mailto:<?php echo $user['email']; ?>" class="btn-primary" style="display: flex; align-items: center; gap: 0.5rem;">
                        <span>✉️</span> Написать
                    </a>
                </div>
            </div>
        </div>
        
        <!-- Статистика -->
        <div class="stats-grid" style="margin-bottom: 2rem; grid-template-columns: repeat(4, 1fr);">
            <div class="stat-card">
                <div style="font-size: 2rem; margin-bottom: 0.5rem;">📚</div>
                <h3>Всего выдач</h3>
                <div class="stat-number"><?php echo $total_loans; ?></div>
            </div>
            <div class="stat-card">
                <div style="font-size: 2rem; margin-bottom: 0.5rem;">📖</div>
                <h3>На руках</h3>
                <div class="stat-number"><?php echo $active_loans; ?></div>
            </div>
            <div class="stat-card">
                <div style="font-size: 2rem; margin-bottom: 0.5rem;">✅</div>
                <h3>Возвращено</h3>
                <div class="stat-number"><?php echo $returned_loans; ?></div>
            </div>
            <div class="stat-card <?php echo $overdue_count > 0 ? 'danger' : ''; ?>">
                <div style="font-size: 2rem; margin-bottom: 0.5rem;">⚠️</div>
                <h3>Просрочено</h3>
                <div class="stat-number"><?php echo $overdue_count; ?></div>
                <?php if ($total_overdue_days > 0): ?>
                    <small style="color: var(--gray);">Всего дней: <?php echo $total_overdue_days; ?></small>
                <?php endif; ?>
            </div>
        </div>

        <!-- Активные заявки -->
        <?php if (!empty($pending_requests)): ?>
        <div class="card" style="margin-bottom: 2rem; border-left: 4px solid var(--warning);">
            <div style="display: flex; align-items: center; gap: 0.5rem; margin-bottom: 1rem;">
                <span style="font-size: 1.5rem;">📋</span>
                <h2 style="font-size: 1.3rem; margin: 0;">Активные заявки</h2>
                <span class="badge" style="background: var(--warning);"><?php echo count($pending_requests); ?></span>
            </div>
            
            <div class="table-responsive">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Книга</th>
                            <th>Автор</th>
                            <th>Дата заявки</th>
                            <th>Действия</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($pending_requests as $request): ?>
                        <tr>
                            <td><strong><?php echo htmlspecialchars($request['title']); ?></strong></td>
                            <td><?php echo htmlspecialchars($request['author']); ?></td>
                            <td><?php echo date('d.m.Y H:i', strtotime($request['request_date'])); ?></td>
                            <td>
                                <a href="manage_loans.php?approve=<?php echo $request['id']; ?>" class="btn-small btn-success">
                                    ✅ Выдать
                                </a>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
        <?php endif; ?>
        
        <?php if (empty($loans)): ?>
            <div class="card" style="text-align: center; padding: 3rem;">
                <div style="font-size: 4rem; margin-bottom: 1rem;">📭</div>
                <h3 style="color: var(--dark); margin-bottom: 1rem;">История выдач пуста</h3>
                <p style="color: var(--gray); margin-bottom: 2rem;">У читателя пока нет ни одной выдачи</p>
                <a href="manage_users.php" class="btn-primary">← Вернуться к списку</a>
            </div>
        <?php else: ?>
            <!-- История выдач -->
            <div class="card">
                <div style="display: flex; align-items: center; gap: 0.5rem; margin-bottom: 1.5rem;">
                    <span style="font-size: 1.5rem;">📜</span>
                    <h2 style="font-size: 1.3rem; margin: 0;">Полная история выдач</h2>
                    <span class="badge" style="background: var(--primary);"><?php echo $total_loans; ?></span>
                </div>
                
                <div class="table-responsive">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Дата выдачи</th>
                                <th>Книга</th>
                                <th>Автор</th>
                                <th>Жанр</th>
                                <th>Срок возврата</th>
                                <th>Факт. возврат</th>
                                <th>Статус</th>
                                <th>Дней</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($loans as $loan): 
                                $is_overdue = $loan['status'] == 'active' && strtotime($loan['due_date']) < time();
                                $return_date = $loan['return_date'] ? date('d.m.Y', strtotime($loan['return_date'])) : '-';
                                $due_date = date('d.m.Y', strtotime($loan['due_date']));
                                $loan_date = date('d.m.Y', strtotime($loan['loan_date']));
                                
                                // Вычисляем длительность
                                if ($loan['return_date']) {
                                    $duration = (strtotime($loan['return_date']) - strtotime($loan['loan_date'])) / 86400;
                                    $duration_text = round($duration) . ' дн.';
                                } elseif ($loan['status'] == 'active') {
                                    $duration = (time() - strtotime($loan['loan_date'])) / 86400;
                                    $duration_text = round($duration) . ' дн. (текущая)';
                                } else {
                                    $duration_text = '-';
                                }
                            ?>
                            <tr class="<?php echo $is_overdue ? 'overdue' : ''; ?>">
                                <td><?php echo $loan_date; ?></td>
                                <td>
                                    <strong><?php echo htmlspecialchars($loan['title']); ?></strong>
                                    <?php if ($loan['isbn']): ?>
                                        <br><small style="color: var(--gray);">ISBN: <?php echo $loan['isbn']; ?></small>
                                    <?php endif; ?>
                                </td>
                                <td><?php echo htmlspecialchars($loan['author']); ?></td>
                                <td><?php echo htmlspecialchars($loan['genre'] ?: '-'); ?></td>
                                <td>
                                    <?php echo $due_date; ?>
                                    <?php if ($loan['current_overdue_days'] > 0): ?>
                                        <br><small style="color: var(--danger);">Просрочка <?php echo $loan['current_overdue_days']; ?> дн.</small>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php if ($loan['return_date']): ?>
                                        <span style="color: var(--success);"><?php echo $return_date; ?></span>
                                        <?php if ($loan['days_overdue'] > 0): ?>
                                            <br><small style="color: var(--warning);">+<?php echo $loan['days_overdue']; ?> дн.</small>
                                        <?php endif; ?>
                                    <?php else: ?>
                                        <span style="color: var(--gray);">—</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php if ($loan['status'] == 'active'): ?>
                                        <?php if ($is_overdue): ?>
                                            <span class="badge" style="background: var(--danger);">Просрочена</span>
                                        <?php else: ?>
                                            <span class="badge" style="background: var(--success);">На руках</span>
                                        <?php endif; ?>
                                    <?php else: ?>
                                        <span class="badge" style="background: var(--gray);">Возвращена</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <span style="color: var(--gray);"><?php echo $duration_text; ?></span>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                
                <!-- Сводка -->
                <div style="margin-top: 2rem; padding-top: 1rem; border-top: 1px solid var(--gray-light);">
                    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 1rem;">
                        <div>
                            <h4 style="font-size: 0.9rem; color: var(--gray); margin-bottom: 0.5rem;">Средняя длительность</h4>
                            <p style="font-size: 1.2rem; font-weight: 600;">
                                <?php 
                                $avg_duration = 0;
                                $count_with_return = 0;
                                foreach ($loans as $loan) {
                                    if ($loan['return_date']) {
                                        $avg_duration += (strtotime($loan['return_date']) - strtotime($loan['loan_date'])) / 86400;
                                        $count_with_return++;
                                    }
                                }
                                echo $count_with_return > 0 ? round($avg_duration / $count_with_return) . ' дней' : '-';
                                ?>
                            </p>
                        </div>
                        <div>
                            <h4 style="font-size: 0.9rem; color: var(--gray); margin-bottom: 0.5rem;">Самая читаемая книга</h4>
                            <p style="font-size: 1rem; font-weight: 600;">
                                <?php
                                $book_count = array_count_values(array_column($loans, 'title'));
                                arsort($book_count);
                                $top_book = key($book_count);
                                echo $top_book ? htmlspecialchars($top_book) : '-';
                                ?>
                            </p>
                        </div>
                        <div>
                            <h4 style="font-size: 0.9rem; color: var(--gray); margin-bottom: 0.5rem;">Процент возвратов</h4>
                            <p style="font-size: 1.2rem; font-weight: 600;">
                                <?php echo $total_loans > 0 ? round(($returned_loans / $total_loans) * 100) : 0; ?>%
                            </p>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Кнопки действий -->
            <div style="display: flex; gap: 1rem; margin-top: 2rem; justify-content: center;">
                <a href="manage_users.php" class="btn-secondary" style="display: flex; align-items: center; gap: 0.5rem;">
                    <span>←</span> Вернуться к списку
                </a>
                <a href="manage_loans.php?user_id=<?php echo $user_id; ?>" class="btn-primary" style="display: flex; align-items: center; gap: 0.5rem;">
                    <span>📋</span> Управление выдачами
                </a>
                <button onclick="window.print()" class="btn-secondary" style="display: flex; align-items: center; gap: 0.5rem;">
                    <span>🖨️</span> Распечатать
                </button>
            </div>
        <?php endif; ?>
    </main>

    <!-- Footer -->
    <footer style="background: var(--dark); color: white; margin-top: 4rem; padding: 2rem 0;">
        <div class="container">
            <div style="text-align: center; opacity: 0.6;">
                &copy; <?php echo date('Y'); ?> Bibliotech. Административная панель
            </div>
        </div>
    </footer>

    <script>
    // Подсветка строк при наведении
    document.querySelectorAll('.table tbody tr').forEach(row => {
        row.addEventListener('mouseenter', function() {
            this.style.backgroundColor = 'var(--light)';
        });
        row.addEventListener('mouseleave', function() {
            this.style.backgroundColor = '';
        });
    });

    // Фильтрация таблицы (можно добавить позже)
    function filterTable() {
        // Будет реализовано при необходимости
    }
    </script>
</body>
</html>