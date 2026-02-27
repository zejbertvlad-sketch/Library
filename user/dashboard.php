<?php
require_once '../includes/session.php';
require_once '../includes/functions.php';
require_once '../config/database.php';

redirectIfNotLoggedIn();

if (isAdmin()) {
    header('Location: ../admin/dashboard.php');
    exit();
}

$user_id = $_SESSION['user_id'];
$overdue_count = getOverdueBooksCount($user_id, $pdo);

// Получаем заявки пользователя
$stmt = $pdo->prepare("
    SELECT br.*, b.title, b.author, b.id as book_id
    FROM book_requests br
    JOIN books b ON br.book_id = b.id
    WHERE br.user_id = ?
    ORDER BY br.request_date DESC
");
$stmt->execute([$user_id]);
$requests = $stmt->fetchAll();

// Получаем выданные книги
$stmt = $pdo->prepare("
    SELECT bl.*, b.title, b.author, b.id as book_id
    FROM book_loans bl
    JOIN books b ON bl.book_id = b.id
    WHERE bl.user_id = ? AND bl.status IN ('active', 'overdue')
    ORDER BY bl.due_date
");
$stmt->execute([$user_id]);
$loans = $stmt->fetchAll();

// Получаем историю возвращенных книг
$stmt = $pdo->prepare("
    SELECT bl.*, b.title, b.author, b.id as book_id
    FROM book_loans bl
    JOIN books b ON bl.book_id = b.id
    WHERE bl.user_id = ? AND bl.status = 'returned'
    ORDER BY bl.return_date DESC
    LIMIT 5
");
$stmt->execute([$user_id]);
$history = $stmt->fetchAll();

// Статистика
$total_loans = count($loans);
$total_requests = count($requests);
$pending_requests = count(array_filter($requests, function($r) { return $r['status'] == 'pending'; }));
$completed_loans = count($history);
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Личный кабинет читателя - Bibliotech</title>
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
                    <li><a href="profile.php">👤 Профиль</a></li>
                    <?php if ($overdue_count > 0): ?>
                        <li class="notification">
                            <span class="badge"><?php echo $overdue_count; ?></span>
                            ⏰ Просрочки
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
            <span style="color: var(--dark);">Личный кабинет</span>
        </div>

        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 2rem; flex-wrap: wrap; gap: 1rem;">
            <div>
                <h1 style="font-size: 2rem; color: var(--dark); margin-bottom: 0.5rem;">
                    Здравствуйте, <?php echo htmlspecialchars($_SESSION['user_name']); ?>!
                </h1>
                <p style="color: var(--gray);">Добро пожаловать в ваш личный кабинет</p>
            </div>
            <a href="profile.php" class="btn-primary" style="display: flex; align-items: center; gap: 0.5rem;">
                <span>⚙️</span> Управление профилем
            </a>
        </div>
        
        <?php if ($overdue_count > 0): ?>
            <div class="alert warning" style="margin-bottom: 2rem;">
                <strong>⚠️ Внимание!</strong> У вас <?php echo $overdue_count; ?> 
                просроченн<?php echo $overdue_count == 1 ? 'ая книга' : 'ые книги'; ?>.
                Пожалуйста, верните их как можно скорее, чтобы избежать штрафов.
            </div>
        <?php endif; ?>
        
        <!-- Статистика -->
        <div class="stats-grid" style="margin-bottom: 2rem; grid-template-columns: repeat(4, 1fr);">
            <div class="stat-card">
                <div style="font-size: 2rem; margin-bottom: 0.5rem;">📚</div>
                <h3>Книг на руках</h3>
                <div class="stat-number"><?php echo $total_loans; ?></div>
            </div>
            <div class="stat-card <?php echo $overdue_count > 0 ? 'danger' : ''; ?>">
                <div style="font-size: 2rem; margin-bottom: 0.5rem;">⏰</div>
                <h3>Просрочено</h3>
                <div class="stat-number"><?php echo $overdue_count; ?></div>
            </div>
            <div class="stat-card <?php echo $pending_requests > 0 ? 'warning' : ''; ?>">
                <div style="font-size: 2rem; margin-bottom: 0.5rem;">📋</div>
                <h3>Активных заявок</h3>
                <div class="stat-number"><?php echo $pending_requests; ?></div>
            </div>
            <div class="stat-card">
                <div style="font-size: 2rem; margin-bottom: 0.5rem;">✅</div>
                <h3>Возвращено</h3>
                <div class="stat-number"><?php echo $completed_loans; ?></div>
            </div>
        </div>
        
        <!-- Текущие книги -->
        <section class="card" style="margin-bottom: 2rem;">
            <div style="display: flex; align-items: center; gap: 0.5rem; margin-bottom: 1.5rem;">
                <span style="font-size: 1.5rem;">📖</span>
                <h2 style="font-size: 1.3rem; margin: 0;">Книги на руках</h2>
                <?php if (!empty($loans)): ?>
                    <span class="badge" style="background: var(--primary);"><?php echo count($loans); ?></span>
                <?php endif; ?>
            </div>
            
            <?php if (empty($loans)): ?>
                <div style="text-align: center; padding: 3rem;">
                    <div style="font-size: 4rem; margin-bottom: 1rem;">📚</div>
                    <h3 style="color: var(--dark); margin-bottom: 1rem;">У вас нет книг на руках</h3>
                    <p style="color: var(--gray); margin-bottom: 2rem;">Самое время выбрать что-нибудь почитать!</p>
                    <a href="../catalog.php" class="btn-primary">Перейти в каталог</a>
                </div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Книга</th>
                                <th>Автор</th>
                                <th>Дата выдачи</th>
                                <th>Срок возврата</th>
                                <th>Статус</th>
                                <th>Дней осталось</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($loans as $loan): 
                                $days_left = (strtotime($loan['due_date']) - time()) / 86400;
                                $is_overdue = $loan['due_date'] < date('Y-m-d');
                            ?>
                                <tr class="<?php echo $is_overdue ? 'overdue' : ''; ?>">
                                    <td>
                                        <strong><?php echo htmlspecialchars($loan['title']); ?></strong>
                                    </td>
                                    <td><?php echo htmlspecialchars($loan['author']); ?></td>
                                    <td><?php echo date('d.m.Y', strtotime($loan['loan_date'])); ?></td>
                                    <td><?php echo date('d.m.Y', strtotime($loan['due_date'])); ?></td>
                                    <td>
                                        <?php if ($is_overdue): ?>
                                            <span class="badge" style="background: var(--danger);">Просрочена</span>
                                        <?php else: ?>
                                            <span class="badge" style="background: var(--success);">На руках</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?php if ($is_overdue): ?>
                                            <span style="color: var(--danger); font-weight: 600;">
                                                Просрочка <?php echo abs(round($days_left)); ?> дн.
                                            </span>
                                        <?php else: ?>
                                            <span style="color: var(--success);">
                                                <?php echo round($days_left); ?> дн.
                                            </span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                
                <div style="margin-top: 1rem; text-align: right;">
                    <small style="color: var(--gray);">
                        * Для продления срока обратитесь к администратору
                    </small>
                </div>
            <?php endif; ?>
        </section>
        
        <section class="card" style="margin-bottom: 2rem;">
            <div style="display: flex; align-items: center; gap: 0.5rem; margin-bottom: 1.5rem;">
                <span style="font-size: 1.5rem;">📋</span>
                <h2 style="font-size: 1.3rem; margin: 0;">Мои заявки</h2>
                <?php if (!empty($requests)): ?>
                    <span class="badge" style="background: var(--primary);"><?php echo count($requests); ?></span>
                <?php endif; ?>
            </div>
            
            <?php if (empty($requests)): ?>
                <div style="text-align: center; padding: 2rem;">
                    <p style="color: var(--gray);">У вас нет активных заявок</p>
                </div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Книга</th>
                                <th>Автор</th>
                                <th>Дата заявки</th>
                                <th>Статус</th>
                                <th>Действия</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($requests as $request): 
                                $status_colors = [
                                    'pending' => ['bg' => '#fff3cd', 'color' => '#856404', 'text' => 'На рассмотрении'],
                                    'approved' => ['bg' => '#d4edda', 'color' => '#155724', 'text' => 'Одобрена'],
                                    'rejected' => ['bg' => '#f8d7da', 'color' => '#721c24', 'text' => 'Отклонена'],
                                    'completed' => ['bg' => '#d1ecf1', 'color' => '#0c5460', 'text' => 'Выполнена']
                                ];
                                $status = $status_colors[$request['status']];
                            ?>
                                <tr>
                                    <td>
                                        <strong><?php echo htmlspecialchars($request['title']); ?></strong>
                                    </td>
                                    <td><?php echo htmlspecialchars($request['author']); ?></td>
                                    <td><?php echo date('d.m.Y H:i', strtotime($request['request_date'])); ?></td>
                                    <td>
                                        <span style="background: <?php echo $status['bg']; ?>; color: <?php echo $status['color']; ?>; padding: 0.25rem 0.75rem; border-radius: 20px; font-size: 0.85rem;">
                                            <?php echo $status['text']; ?>
                                        </span>
                                    </td>
                                    <td>
                                        <?php if ($request['status'] == 'pending'): ?>
                                            <button class="btn-small btn-danger" onclick="if(confirm('Отменить заявку?')) alert('Функция отмены заявки будет здесь')">
                                                Отменить
                                            </button>
                                        <?php elseif ($request['status'] == 'approved'): ?>
                                            <span style="color: var(--success);">✓ Можно получить</span>
                                        <?php elseif ($request['status'] == 'rejected'): ?>
                                            <span style="color: var(--danger);">✗ Причина отказа</span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </section>
        
        <?php if (!empty($history)): ?>
        <section class="card">
            <div style="display: flex; align-items: center; gap: 0.5rem; margin-bottom: 1.5rem;">
                <span style="font-size: 1.5rem;">📜</span>
                <h2 style="font-size: 1.3rem; margin: 0;">Недавние возвраты</h2>
            </div>
            
            <div class="table-responsive">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Книга</th>
                            <th>Автор</th>
                            <th>Дата выдачи</th>
                            <th>Дата возврата</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($history as $item): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($item['title']); ?></td>
                                <td><?php echo htmlspecialchars($item['author']); ?></td>
                                <td><?php echo date('d.m.Y', strtotime($item['loan_date'])); ?></td>
                                <td><?php echo date('d.m.Y', strtotime($item['return_date'])); ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </section>
        <?php endif; ?>
        
        <section class="card" style="margin-top: 2rem; background: linear-gradient(135deg, var(--primary), var(--primary-dark)); color: white;">
            <div style="display: flex; align-items: center; gap: 1rem; flex-wrap: wrap;">
                <div style="flex: 1;">
                    <h3 style="color: white; margin-bottom: 0.5rem;">Не знаете, что почитать?</h3>
                    <p style="opacity: 0.9; margin-bottom: 1rem;">Посмотрите наши рекомендации или обратитесь к библиотекарю за советом.</p>
                    <a href="../catalog.php" class="btn" style="background: white; color: var(--primary); border: none;">Посмотреть каталог</a>
                </div>
                <div style="font-size: 5rem;">📚</div>
            </div>
        </section>
    </main>

    <footer style="background: var(--dark); color: white; margin-top: 4rem; padding: 2rem 0;">
        <div class="container">
            <div style="text-align: center; opacity: 0.6;">
                &copy; <?php echo date('Y'); ?> Bibliotech. Все права защищены.
            </div>
        </div>
    </footer>

    <script>
    document.querySelectorAll('.table tr').forEach(row => {
        row.addEventListener('click', function(e) {
            if (e.target.tagName === 'BUTTON') return;
            // Можно добавить переход на страницу книги
        });
    });

    const alerts = document.querySelectorAll('.alert');
    alerts.forEach(alert => {
        setTimeout(() => {
            alert.style.opacity = '0';
            alert.style.transition = 'opacity 0.5s';
            setTimeout(() => alert.remove(), 500);
        }, 7000);
    });
    </script>
</body>
</html>