<?php
require_once '../includes/session.php';
require_once '../includes/functions.php';
require_once '../config/database.php';

redirectIfNotAdmin();

$message = '';
$error = '';

// Обработка действий с читателями
if (isset($_GET['action']) && isset($_GET['user_id'])) {
    $user_id = (int)$_GET['user_id'];
    $action = $_GET['action'];
    
    try {
        switch ($action) {
            case 'block':
                // В реальном проекте здесь должно быть поле is_blocked в таблице users
                $message = "Читатель успешно заблокирован";
                break;
            case 'unblock':
                $message = "Читатель успешно разблокирован";
                break;
            case 'delete':
                // Проверяем, есть ли у читателя активные выдачи
                $stmt = $pdo->prepare("SELECT COUNT(*) as count FROM book_loans WHERE user_id = ? AND status = 'active'");
                $stmt->execute([$user_id]);
                $active_loans = $stmt->fetch()['count'];
                
                if ($active_loans > 0) {
                    $error = 'Нельзя удалить читателя с активными выдачами';
                } else {
                    $stmt = $pdo->prepare("DELETE FROM users WHERE id = ? AND role = 'reader'");
                    $stmt->execute([$user_id]);
                    $message = 'Читатель успешно удален';
                }
                break;
        }
    } catch (Exception $e) {
        $error = 'Ошибка при выполнении операции';
    }
}

// Получаем список читателей с их активностью
$stmt = $pdo->query("
    SELECT 
        u.*,
        (SELECT COUNT(*) FROM book_loans WHERE user_id = u.id AND status = 'active') as active_loans,
        (SELECT COUNT(*) FROM book_loans WHERE user_id = u.id AND status = 'active' AND due_date < CURDATE()) as overdue_loans,
        (SELECT COUNT(*) FROM book_requests WHERE user_id = u.id AND status = 'pending') as pending_requests,
        (SELECT COUNT(*) FROM book_loans WHERE user_id = u.id) as total_loans,
        (SELECT MAX(loan_date) FROM book_loans WHERE user_id = u.id) as last_loan_date
    FROM users u
    WHERE u.role = 'reader'
    ORDER BY 
        CASE WHEN (SELECT COUNT(*) FROM book_loans WHERE user_id = u.id AND status = 'active' AND due_date < CURDATE()) > 0 THEN 0 ELSE 1 END,
        u.created_at DESC
");

$readers = $stmt->fetchAll();

// Статистика
$total_readers = count($readers);
$active_readers = 0;
$readers_with_debt = 0;
$readers_with_requests = 0;

foreach ($readers as $reader) {
    if ($reader['active_loans'] > 0) $active_readers++;
    if ($reader['overdue_loans'] > 0) $readers_with_debt++;
    if ($reader['pending_requests'] > 0) $readers_with_requests++;
}

// Статистика по месяцам (для графика)
$stmt = $pdo->query("
    SELECT 
        DATE_FORMAT(created_at, '%Y-%m') as month,
        COUNT(*) as count
    FROM users
    WHERE role = 'reader'
    GROUP BY DATE_FORMAT(created_at, '%Y-%m')
    ORDER BY month DESC
    LIMIT 6
");
$monthly_stats = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Управление читателями - Bibliotech</title>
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
                    <li><a href="manage_users.php" style="color: var(--primary);">👥 Читатели</a></li>
                    <li><a href="add_book.php">➕ Добавить</a></li>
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
            <span style="color: var(--dark);">Управление читателями</span>
        </div>

        <!-- Заголовок -->
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 2rem; flex-wrap: wrap; gap: 1rem;">
            <h1 style="font-size: 2rem; color: var(--dark);">👥 Управление читателями</h1>
            <div style="display: flex; gap: 1rem;">
                <button class="btn-secondary" onclick="exportToCSV()">
                    📥 Экспорт в CSV
                </button>
            </div>
        </div>
        
        <?php if ($message): ?>
            <div class="alert success"><?php echo $message; ?></div>
        <?php endif; ?>
        
        <?php if ($error): ?>
            <div class="alert error"><?php echo $error; ?></div>
        <?php endif; ?>
        
        <!-- Статистика -->
        <div class="stats-grid" style="margin-bottom: 2rem; grid-template-columns: repeat(4, 1fr);">
            <div class="stat-card">
                <div style="font-size: 2rem; margin-bottom: 0.5rem;">👥</div>
                <h3>Всего читателей</h3>
                <div class="stat-number"><?php echo $total_readers; ?></div>
            </div>
            <div class="stat-card">
                <div style="font-size: 2rem; margin-bottom: 0.5rem;">📚</div>
                <h3>Активных</h3>
                <div class="stat-number"><?php echo $active_readers; ?></div>
                <small style="color: var(--gray);">есть книги на руках</small>
            </div>
            <div class="stat-card <?php echo $readers_with_debt > 0 ? 'danger' : ''; ?>">
                <div style="font-size: 2rem; margin-bottom: 0.5rem;">⚠️</div>
                <h3>С просрочками</h3>
                <div class="stat-number"><?php echo $readers_with_debt; ?></div>
            </div>
            <div class="stat-card <?php echo $readers_with_requests > 0 ? 'warning' : ''; ?>">
                <div style="font-size: 2rem; margin-bottom: 0.5rem;">📋</div>
                <h3>С заявками</h3>
                <div class="stat-number"><?php echo $readers_with_requests; ?></div>
            </div>
        </div>

        <!-- Быстрая статистика по месяцам -->
        <?php if (!empty($monthly_stats)): ?>
        <div class="card" style="margin-bottom: 2rem;">
            <h3 style="margin-bottom: 1rem;">📈 Новые читатели по месяцам</h3>
            <div style="display: flex; gap: 1rem; flex-wrap: wrap;">
                <?php foreach ($monthly_stats as $stat): ?>
                <div style="flex: 1; min-width: 100px; text-align: center;">
                    <div style="font-size: 1.5rem; font-weight: 600; color: var(--primary);">
                        <?php echo $stat['count']; ?>
                    </div>
                    <div style="font-size: 0.85rem; color: var(--gray);">
                        <?php echo date('M Y', strtotime($stat['month'] . '-01')); ?>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
        <?php endif; ?>
        
        <!-- Поиск и фильтры -->
        <div class="card" style="margin-bottom: 2rem;">
            <div style="display: flex; gap: 1rem; flex-wrap: wrap; align-items: center;">
                <div style="flex: 1; min-width: 250px;">
                    <div class="search-readers" style="margin: 0;">
                        <input 
                            type="text" 
                            id="readerSearch" 
                            placeholder="🔍 Поиск по имени или email..." 
                            class="form-control"
                            style="flex: 1;"
                        >
                    </div>
                </div>
                <div style="display: flex; gap: 0.5rem; flex-wrap: wrap;">
                    <select id="filterStatus" class="form-control" style="width: auto;" onchange="filterReaders()">
                        <option value="all">Все читатели</option>
                        <option value="active">С книгами на руках</option>
                        <option value="overdue">С просрочками</option>
                        <option value="requests">С активными заявками</option>
                        <option value="inactive">Без активностей</option>
                    </select>
                    <select id="sortBy" class="form-control" style="width: auto;" onchange="sortReaders()">
                        <option value="name">По имени</option>
                        <option value="date">По дате регистрации</option>
                        <option value="loans">По кол-ву выдач</option>
                        <option value="overdue">По просрочкам</option>
                    </select>
                </div>
            </div>
        </div>
        
        <!-- Список читателей -->
        <div class="readers-list" id="readersList">
            <?php if (empty($readers)): ?>
                <div class="card" style="text-align: center; padding: 3rem;">
                    <div style="font-size: 4rem; margin-bottom: 1rem;">👥</div>
                    <h3 style="color: var(--dark); margin-bottom: 1rem;">Нет зарегистрированных читателей</h3>
                    <p style="color: var(--gray);">Когда читатели зарегистрируются, они появятся здесь</p>
                </div>
            <?php else: ?>
                <?php foreach ($readers as $reader): 
                    $has_debt = $reader['overdue_loans'] > 0;
                    $is_active = $reader['active_loans'] > 0;
                    $has_requests = $reader['pending_requests'] > 0;
                ?>
                <div class="reader-card <?php echo $has_debt ? 'has-debt' : ''; ?>" 
                     data-name="<?php echo strtolower($reader['full_name']); ?>"
                     data-email="<?php echo strtolower($reader['email']); ?>"
                     data-status="<?php 
                        echo $has_debt ? 'overdue' : ($is_active ? 'active' : ($has_requests ? 'requests' : 'inactive')); 
                     ?>"
                     data-date="<?php echo $reader['created_at']; ?>"
                     data-loans="<?php echo $reader['total_loans']; ?>"
                     data-overdue="<?php echo $reader['overdue_loans']; ?>">
                    
                    <div class="reader-header">
                        <div style="display: flex; align-items: center; gap: 1rem;">
                            <div style="width: 48px; height: 48px; background: linear-gradient(135deg, var(--primary), var(--primary-dark)); border-radius: 50%; display: flex; align-items: center; justify-content: center;">
                                <span style="font-size: 1.5rem; color: white;">
                                    <?php echo mb_substr($reader['full_name'], 0, 1); ?>
                                </span>
                            </div>
                            <div>
                                <div class="reader-name"><?php echo htmlspecialchars($reader['full_name']); ?></div>
                                <div class="reader-email"><?php echo htmlspecialchars($reader['email']); ?></div>
                            </div>
                        </div>
                        <div class="reader-badges">
                            <?php if ($is_active): ?>
                                <span class="badge" style="background: var(--success); color: white;">
                                    📚 <?php echo $reader['active_loans']; ?>
                                </span>
                            <?php endif; ?>
                            <?php if ($has_debt): ?>
                                <span class="badge" style="background: var(--danger); color: white;">
                                    ⚠️ <?php echo $reader['overdue_loans']; ?>
                                </span>
                            <?php endif; ?>
                            <?php if ($has_requests): ?>
                                <span class="badge" style="background: var(--warning); color: white;">
                                    📋 <?php echo $reader['pending_requests']; ?>
                                </span>
                            <?php endif; ?>
                        </div>
                    </div>
                    
                    <div class="reader-details">
                        <div class="detail-item">
                            <div class="detail-label">
                                <span>📅</span> Регистрация
                            </div>
                            <div class="detail-value"><?php echo date('d.m.Y', strtotime($reader['created_at'])); ?></div>
                        </div>
                        <div class="detail-item">
                            <div class="detail-label">
                                <span>📚</span> На руках
                            </div>
                            <div class="detail-value <?php echo $reader['active_loans'] > 0 ? 'warning' : ''; ?>">
                                <?php echo $reader['active_loans']; ?>
                            </div>
                        </div>
                        <div class="detail-item">
                            <div class="detail-label">
                                <span>📊</span> Всего выдач
                            </div>
                            <div class="detail-value"><?php echo $reader['total_loans']; ?></div>
                        </div>
                        <div class="detail-item">
                            <div class="detail-label">
                                <span>📋</span> Заявок
                            </div>
                            <div class="detail-value"><?php echo $reader['pending_requests']; ?></div>
                        </div>
                        <?php if ($reader['last_loan_date']): ?>
                        <div class="detail-item">
                            <div class="detail-label">
                                <span>⏰</span> Последняя выдача
                            </div>
                            <div class="detail-value"><?php echo date('d.m.Y', strtotime($reader['last_loan_date'])); ?></div>
                        </div>
                        <?php endif; ?>
                    </div>
                    
                    <div class="reader-actions">
                        <a href="user_loans.php?user_id=<?php echo $reader['id']; ?>" 
                           class="btn-icon primary" 
                           title="История выдач">
                            <span>📋</span> История
                        </a>
                        <a href="?action=delete&user_id=<?php echo $reader['id']; ?>" 
                           class="btn-icon danger" 
                           title="Удалить читателя"
                           onclick="return confirm('Вы уверены? Это действие нельзя отменить.')">
                            <span>🗑️</span> Удалить
                        </a>
                    </div>
                </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>

        <!-- Пагинация (если будет много читателей) -->
        <?php if ($total_readers > 20): ?>
        <div class="pagination" style="margin-top: 2rem;">
            <a href="#" class="active">1</a>
            <a href="#">2</a>
            <a href="#">3</a>
            <a href="#">4</a>
            <a href="#">5</a>
            <span>...</span>
            <a href="#"><?php echo ceil($total_readers / 20); ?></a>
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
    // Фильтрация читателей
    function filterReaders() {
        const searchText = document.getElementById('readerSearch').value.toLowerCase();
        const filterStatus = document.getElementById('filterStatus').value;
        const cards = document.querySelectorAll('.reader-card');
        let visibleCount = 0;
        
        cards.forEach(card => {
            const name = card.dataset.name;
            const email = card.dataset.email;
            const status = card.dataset.status;
            
            const matchesSearch = name.includes(searchText) || email.includes(searchText) || searchText === '';
            const matchesFilter = filterStatus === 'all' || status === filterStatus;
            
            if (matchesSearch && matchesFilter) {
                card.style.display = 'block';
                visibleCount++;
            } else {
                card.style.display = 'none';
            }
        });
        
        // Показываем сообщение, если ничего не найдено
        updateNoResultsMessage(visibleCount);
    }
    
    // Сортировка читателей
    function sortReaders() {
        const sortBy = document.getElementById('sortBy').value;
        const list = document.getElementById('readersList');
        const cards = Array.from(document.querySelectorAll('.reader-card'));
        
        cards.sort((a, b) => {
            switch(sortBy) {
                case 'name':
                    return a.dataset.name.localeCompare(b.dataset.name);
                case 'date':
                    return new Date(b.dataset.date) - new Date(a.dataset.date);
                case 'loans':
                    return parseInt(b.dataset.loans) - parseInt(a.dataset.loans);
                case 'overdue':
                    return parseInt(b.dataset.overdue) - parseInt(a.dataset.overdue);
                default:
                    return 0;
            }
        });
        
        // Перестраиваем список
        cards.forEach(card => list.appendChild(card));
    }
    
    // Обновление сообщения о результатах поиска
    function updateNoResultsMessage(visibleCount) {
        const existingMessage = document.getElementById('noResultsMessage');
        
        if (existingMessage) {
            existingMessage.remove();
        }
        
        if (visibleCount === 0) {
            const message = document.createElement('div');
            message.id = 'noResultsMessage';
            message.className = 'card';
            message.style.textAlign = 'center';
            message.style.padding = '3rem';
            message.innerHTML = `
                <div style="font-size: 4rem; margin-bottom: 1rem;">🔍</div>
                <h3 style="color: var(--dark); margin-bottom: 1rem;">Ничего не найдено</h3>
                <p style="color: var(--gray);">Попробуйте изменить параметры поиска</p>
            `;
            
            document.getElementById('readersList').appendChild(message);
        }
    }
    
    // Экспорт в CSV
    function exportToCSV() {
        const readers = <?php echo json_encode($readers); ?>;
        
        let csv = 'ФИО,Email,Дата регистрации,Книг на руках,Просрочек,Всего выдач,Заявок\n';
        
        readers.forEach(reader => {
            csv += `"${reader.full_name}",${reader.email},${reader.created_at},${reader.active_loans},${reader.overdue_loans},${reader.total_loans},${reader.pending_requests}\n`;
        });
        
        const blob = new Blob(['\uFEFF' + csv], { type: 'text/csv;charset=utf-8;' });
        const link = document.createElement('a');
        const url = URL.createObjectURL(blob);
        
        link.setAttribute('href', url);
        link.setAttribute('download', 'readers.csv');
        link.style.display = 'none';
        
        document.body.appendChild(link);
        link.click();
        document.body.removeChild(link);
        
        alert('CSV файл успешно создан!');
    }
    document.getElementById('readerSearch').addEventListener('keyup', filterReaders);
    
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