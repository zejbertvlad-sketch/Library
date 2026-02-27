<?php
require_once '../includes/session.php';
require_once '../includes/functions.php';
require_once '../config/database.php';

redirectIfNotAdmin();

$overdue_count = getOverdueBooksCount($_SESSION['user_id'], $pdo);

$stmt = $pdo->query("SELECT COUNT(*) as total FROM books");
$total_books = $stmt->fetch()['total'];

$stmt = $pdo->query("SELECT COUNT(*) as total FROM users WHERE role = 'reader'");
$total_readers = $stmt->fetch()['total'];

$stmt = $pdo->query("
    SELECT COUNT(*) as total 
    FROM book_loans 
    WHERE status = 'active' AND due_date < CURDATE()
");
$total_overdue = $stmt->fetch()['total'];

$stmt = $pdo->query("
    SELECT COUNT(*) as total 
    FROM book_requests 
    WHERE status = 'pending'
");
$pending_requests = $stmt->fetch()['total'];

$stmt = $pdo->query("
    SELECT 
        COUNT(*) as total_loans,
        COUNT(DISTINCT user_id) as active_readers,
        SUM(CASE WHEN status = 'active' THEN 1 ELSE 0 END) as active_loans
    FROM book_loans
");
$loan_stats = $stmt->fetch();

$stmt = $pdo->query("
    SELECT br.*, u.full_name, u.email, b.title 
    FROM book_requests br
    JOIN users u ON br.user_id = u.id
    JOIN books b ON br.book_id = b.id
    WHERE br.status = 'pending'
    ORDER BY br.request_date DESC
    LIMIT 5
");
$recent_requests = $stmt->fetchAll();

$stmt = $pdo->query("
    SELECT bl.*, u.full_name, b.title 
    FROM book_loans bl
    JOIN users u ON bl.user_id = u.id
    JOIN books b ON bl.book_id = b.id
    WHERE bl.status = 'active'
    ORDER BY bl.loan_date DESC
    LIMIT 5
");
$recent_loans = $stmt->fetchAll();

$stmt = $pdo->query("
    SELECT b.title, b.author, COUNT(bl.id) as loan_count
    FROM books b
    LEFT JOIN book_loans bl ON b.id = bl.book_id
    GROUP BY b.id
    ORDER BY loan_count DESC
    LIMIT 5
");
$popular_books = $stmt->fetchAll();

$stmt = $pdo->query("
    SELECT 
        DATE_FORMAT(loan_date, '%Y-%m') as month,
        COUNT(*) as count
    FROM book_loans
    WHERE loan_date >= DATE_SUB(CURDATE(), INTERVAL 6 MONTH)
    GROUP BY DATE_FORMAT(loan_date, '%Y-%m')
    ORDER BY month DESC
");
$monthly_stats = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Панель администратора - Bibliotech</title>
    <link rel="stylesheet" href="../assets/css/modern-style.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
</head>
<body>
    <header>
        <nav class="navbar">
            <div class="nav-container">
                <a href="../index.php" class="logo">Bibliotech</a>
                <ul class="nav-menu">
                    <li><a href="../catalog.php">📚 Каталог</a></li>
                    <li><a href="manage_books.php">📖 Книги</a></li>
                    <li><a href="manage_users.php">👥 Читатели</a></li>
                    <li><a href="manage_loans.php">📋 Выдачи</a></li>
                    <?php if ($pending_requests > 0 || $total_overdue > 0): ?>
                        <li class="notification">
                            <?php if ($pending_requests > 0): ?>
                                <span class="badge"><?php echo $pending_requests; ?></span>
                                📨 Заявки
                            <?php endif; ?>
                            <?php if ($total_overdue > 0): ?>
                                <span class="badge"><?php echo $total_overdue; ?></span>
                                ⚠️ Просрочки
                            <?php endif; ?>
                        </li>
                    <?php endif; ?>
                    <li><a href="../logout.php">🚪 Выход</a></li>
                </ul>
            </div>
        </nav>
    </header>

    <main class="container">
        <div style="margin-bottom: 2rem;">
            <a href="../index.php" style="color: var(--gray); text-decoration: none;">Главная</a>
            <span style="color: var(--gray); margin: 0 0.5rem;">→</span>
            <span style="color: var(--dark);">Панель администратора</span>
        </div>

        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 2rem; flex-wrap: wrap; gap: 1rem;">
            <div>
                <h1 style="font-size: 2rem; color: var(--dark); margin-bottom: 0.5rem;">
                    Здравствуйте, <?php echo htmlspecialchars($_SESSION['user_name']); ?>!
                </h1>
                <p style="color: var(--gray);">Панель управления библиотекой</p>
            </div>
            <div style="display: flex; gap: 1rem;">
                <span style="background: var(--light); padding: 0.5rem 1rem; border-radius: var(--radius);">
                    📅 <?php echo date('d.m.Y'); ?>
                </span>
            </div>
        </div>
        
        <div class="stats-grid" style="margin-bottom: 2rem; grid-template-columns: repeat(4, 1fr);">
            <div class="stat-card">
                <div style="font-size: 2rem; margin-bottom: 0.5rem;">📚</div>
                <h3>Всего книг</h3>
                <div class="stat-number"><?php echo $total_books; ?></div>
                <small style="color: var(--gray);">в библиотеке</small>
            </div>
            <div class="stat-card">
                <div style="font-size: 2rem; margin-bottom: 0.5rem;">👥</div>
                <h3>Читателей</h3>
                <div class="stat-number"><?php echo $total_readers; ?></div>
                <small style="color: var(--gray);">зарегистрировано</small>
            </div>
            <div class="stat-card <?php echo $pending_requests > 0 ? 'warning' : ''; ?>">
                <div style="font-size: 2rem; margin-bottom: 0.5rem;">📨</div>
                <h3>Ожидающих заявок</h3>
                <div class="stat-number"><?php echo $pending_requests; ?></div>
                <small style="color: var(--gray);">требуют обработки</small>
            </div>
            <div class="stat-card <?php echo $total_overdue > 0 ? 'danger' : ''; ?>">
                <div style="font-size: 2rem; margin-bottom: 0.5rem;">⚠️</div>
                <h3>Просроченных книг</h3>
                <div class="stat-number"><?php echo $total_overdue; ?></div>
                <small style="color: var(--gray);">нужно вернуть</small>
            </div>
        </div>

        <div class="stats-grid" style="margin-bottom: 2rem; grid-template-columns: repeat(3, 1fr);">
            <div class="stat-card">
                <div style="font-size: 1.5rem; margin-bottom: 0.5rem;">📊</div>
                <h3>Активных читателей</h3>
                <div class="stat-number"><?php echo $loan_stats['active_readers'] ?? 0; ?></div>
                <small style="color: var(--gray);">с книгами на руках</small>
            </div>
            <div class="stat-card">
                <div style="font-size: 1.5rem; margin-bottom: 0.5rem;">📖</div>
                <h3>Книг на руках</h3>
                <div class="stat-number"><?php echo $loan_stats['active_loans'] ?? 0; ?></div>
                <small style="color: var(--gray);">сейчас выдано</small>
            </div>
            <div class="stat-card">
                <div style="font-size: 1.5rem; margin-bottom: 0.5rem;">🔄</div>
                <h3>Всего выдач</h3>
                <div class="stat-number"><?php echo $loan_stats['total_loans'] ?? 0; ?></div>
                <small style="color: var(--gray);">за все время</small>
            </div>
        </div>

        <div class="card" style="margin-bottom: 2rem;">
            <h2 style="margin-bottom: 1.5rem;">⚡ Быстрые действия</h2>
            <div class="actions-grid" style="grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));">
                <a href="add_book.php" class="action-btn">
                    <span>➕</span> Добавить книгу
                </a>
                <a href="manage_loans.php?filter=pending" class="action-btn <?php echo $pending_requests > 0 ? 'warning' : ''; ?>">
                    <span>📨</span> Обработать заявки
                    <?php if ($pending_requests > 0): ?>
                        <span class="badge" style="margin-left: 0.5rem;"><?php echo $pending_requests; ?></span>
                    <?php endif; ?>
                </a>
                <a href="manage_loans.php?filter=overdue" class="action-btn <?php echo $total_overdue > 0 ? 'danger' : ''; ?>">
                    <span>⚠️</span> Просроченные книги
                    <?php if ($total_overdue > 0): ?>
                        <span class="badge" style="margin-left: 0.5rem;"><?php echo $total_overdue; ?></span>
                    <?php endif; ?>
                </a>
                <a href="manage_users.php" class="action-btn">
                    <span>👥</span> Управление читателями
                </a>
                <a href="manage_books.php" class="action-btn">
                    <span>📚</span> Управление книгами
                </a>
                <a href="../catalog.php" class="action-btn">
                    <span>🔍</span> Просмотр каталога
                </a>
            </div>
        </div>

        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 2rem; margin-bottom: 2rem;">
            <div class="card">
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1rem;">
                    <h3>📨 Последние заявки</h3>
                    <a href="manage_loans.php?filter=pending" style="color: var(--primary); font-size: 0.9rem;">Все →</a>
                </div>
                
                <?php if (empty($recent_requests)): ?>
                    <div style="text-align: center; padding: 2rem; color: var(--gray);">
                        <p>Нет новых заявок</p>
                    </div>
                <?php else: ?>
                    <div style="display: flex; flex-direction: column; gap: 1rem;">
                        <?php foreach ($recent_requests as $request): ?>
                        <div style="display: flex; justify-content: space-between; align-items: center; padding: 0.75rem; background: var(--light); border-radius: var(--radius);">
                            <div>
                                <div style="font-weight: 500;"><?php echo htmlspecialchars($request['title']); ?></div>
                                <small style="color: var(--gray);">
                                    <?php echo htmlspecialchars($request['full_name']); ?> • 
                                    <?php echo date('d.m.Y H:i', strtotime($request['request_date'])); ?>
                                </small>
                            </div>
                            <a href="manage_loans.php?approve=<?php echo $request['id']; ?>" class="btn-small btn-success">
                                ✅ Выдать
                            </a>
                        </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>

            <div class="card">
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1rem;">
                    <h3>📖 Последние выдачи</h3>
                    <a href="manage_loans.php" style="color: var(--primary); font-size: 0.9rem;">Все →</a>
                </div>
                
                <?php if (empty($recent_loans)): ?>
                    <div style="text-align: center; padding: 2rem; color: var(--gray);">
                        <p>Нет активных выдач</p>
                    </div>
                <?php else: ?>
                    <div style="display: flex; flex-direction: column; gap: 1rem;">
                        <?php foreach ($recent_loans as $loan): 
                            $days_left = (strtotime($loan['due_date']) - time()) / 86400;
                            $is_overdue = $loan['due_date'] < date('Y-m-d');
                        ?>
                        <div style="display: flex; justify-content: space-between; align-items: center; padding: 0.75rem; background: var(--light); border-radius: var(--radius); <?php echo $is_overdue ? 'border-left: 4px solid var(--danger);' : ''; ?>">
                            <div>
                                <div style="font-weight: 500;"><?php echo htmlspecialchars($loan['title']); ?></div>
                                <small style="color: var(--gray);">
                                    <?php echo htmlspecialchars($loan['full_name']); ?> • 
                                    до <?php echo date('d.m.Y', strtotime($loan['due_date'])); ?>
                                    <?php if ($is_overdue): ?>
                                        <span style="color: var(--danger);">(просрочка)</span>
                                    <?php endif; ?>
                                </small>
                            </div>
                            <span class="badge" style="background: <?php echo $is_overdue ? 'var(--danger)' : 'var(--success)'; ?>;">
                                <?php echo $is_overdue ? 'Просрочена' : round($days_left) . ' дн.'; ?>
                            </span>
                        </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 2rem;">
            <div class="card">
                <h3 style="margin-bottom: 1rem;">🔥 Популярные книги</h3>
                <?php if (empty($popular_books)): ?>
                    <div style="text-align: center; padding: 2rem; color: var(--gray);">
                        <p>Нет данных о выдачах</p>
                    </div>
                <?php else: ?>
                    <div style="display: flex; flex-direction: column; gap: 0.75rem;">
                        <?php foreach ($popular_books as $index => $book): ?>
                        <div style="display: flex; align-items: center; gap: 1rem;">
                            <div style="width: 30px; height: 30px; background: var(--primary); color: white; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-weight: 600;">
                                <?php echo $index + 1; ?>
                            </div>
                            <div style="flex: 1;">
                                <div style="font-weight: 500;"><?php echo htmlspecialchars($book['title']); ?></div>
                                <small style="color: var(--gray);"><?php echo htmlspecialchars($book['author']); ?></small>
                            </div>
                            <div class="badge" style="background: var(--success);">
                                <?php echo $book['loan_count']; ?> выдач
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>

            <div class="card">
                <h3 style="margin-bottom: 1rem;">📊 Активность по месяцам</h3>
                <?php if (empty($monthly_stats)): ?>
                    <div style="text-align: center; padding: 2rem; color: var(--gray);">
                        <p>Нет данных за последние 6 месяцев</p>
                    </div>
                <?php else: ?>
                    <div style="display: flex; flex-direction: column; gap: 0.75rem;">
                        <?php foreach ($monthly_stats as $stat): 
                            $month_name = date('F Y', strtotime($stat['month'] . '-01'));
                            $max_count = max(array_column($monthly_stats, 'count'));
                            $width = ($stat['count'] / $max_count) * 100;
                        ?>
                        <div>
                            <div style="display: flex; justify-content: space-between; margin-bottom: 0.25rem;">
                                <span style="font-size: 0.9rem;"><?php echo $month_name; ?></span>
                                <span style="font-weight: 600;"><?php echo $stat['count']; ?></span>
                            </div>
                            <div style="width: 100%; height: 8px; background: var(--gray-light); border-radius: 4px; overflow: hidden;">
                                <div style="width: <?php echo $width; ?>%; height: 100%; background: linear-gradient(90deg, var(--primary), var(--primary-dark)); border-radius: 4px;"></div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <div class="card" style="margin-top: 2rem; background: var(--light);">
            <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 1rem;">
                <div style="display: flex; align-items: center; gap: 1rem;">
                    <span>ℹ️</span>
                    <div>
                        <strong>Версия системы:</strong> 2.0.0
                    </div>
                    <div>
                        <strong>Последнее обновление:</strong> <?php echo date('d.m.Y'); ?>
                    </div>
                </div>
                <div>
                    <span style="color: var(--success);">●</span> Все системы работают нормально
                </div>
            </div>
        </div>
    </main>

    <footer style="background: var(--dark); color: white; margin-top: 4rem; padding: 2rem 0;">
        <div class="container">
            <div style="text-align: center; opacity: 0.6;">
                &copy; <?php echo date('Y'); ?> Bibliotech. Административная панель
            </div>
        </div>
    </footer>

    <script>
    document.querySelectorAll('.stat-card').forEach(card => {
        card.addEventListener('click', function() {
        });
    });
    </script>
</body>
</html>