<?php
require_once 'includes/session.php';
require_once 'includes/functions.php';
require_once 'config/database.php';

$overdue_count = 0;
if (isLoggedIn()) {
    $overdue_count = getOverdueBooksCount($_SESSION['user_id'], $pdo);
}

// Получаем реальную статистику из базы данных
try {
    // Количество книг
    $stmt = $pdo->query("SELECT COUNT(*) as total FROM books");
    $total_books = $stmt->fetch()['total'] ?: 0;
    
    // Количество читателей
    $stmt = $pdo->query("SELECT COUNT(*) as total FROM users WHERE role = 'reader'");
    $total_readers = $stmt->fetch()['total'] ?: 0;
    
    // Количество жанров
    $stmt = $pdo->query("SELECT COUNT(DISTINCT genre) as total FROM books WHERE genre IS NOT NULL");
    $total_genres = $stmt->fetch()['total'] ?: 0;
} catch (PDOException $e) {
    // Если таблицы еще не созданы или нет данных
    $total_books = 0;
    $total_readers = 0;
    $total_genres = 0;
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Bibliotech - Современная библиотека</title>
    <link rel="stylesheet" href="assets/css/modern-style.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
</head>
<body>
    <header>
        <nav class="navbar">
            <div class="nav-container">
                <a href="/" class="logo">Bibliotech</a>
                <ul class="nav-menu">
                    <li><a href="catalog.php">📚 Каталог</a></li>
                    <?php if (isLoggedIn()): ?>
                        <li>
                            <a href="<?php echo isAdmin() ? 'admin/dashboard.php' : 'user/dashboard.php'; ?>">
                                👤 Личный кабинет
                            </a>
                        </li>
                        <?php if ($overdue_count > 0): ?>
                            <li class="notification">
                                <span class="badge"><?php echo $overdue_count; ?></span>
                                Просроченные книги
                            </li>
                        <?php endif; ?>
                        <li><a href="logout.php">🚪 Выйти</a></li>
                    <?php else: ?>
                        <li><a href="login.php">🔑 Вход</a></li>
                        <li><a href="register.php" class="btn-primary">📝 Регистрация</a></li>
                    <?php endif; ?>
                </ul>
            </div>
        </nav>
    </header>

    <main class="container">
        <!-- Герой-секция -->
        <div class="card" style="background: linear-gradient(135deg, #4361ee 0%, #3a37c9 100%); color: white; margin-bottom: 2rem;">
            <div style="max-width: 600px;">
                <h1 style="font-size: 3rem; font-weight: 700; margin-bottom: 1rem; line-height: 1.2;">
                    Добро пожаловать в Bibliotech
                </h1>
                <p style="font-size: 1.2rem; margin-bottom: 2rem; opacity: 0.9;">
                    Современная библиотека с тысячами книг. Читайте, учитесь, развивайтесь вместе с нами.
                </p>
                <?php if (!isLoggedIn()): ?>
                    <div class="flex gap-2">
                        <a href="register.php" class="btn" style="background: white; color: #4361ee; border: none;">Начать читать</a>
                        <a href="catalog.php" class="btn" style="background: transparent; color: white; border: 2px solid white;">Изучить каталог</a>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Поисковая секция -->
        <div class="card" style="margin-bottom: 2rem;">
            <h2 class="mb-3">🔍 Быстрый поиск книг</h2>
            <form action="catalog.php" method="GET" class="search-form">
                <input type="text" name="search" placeholder="Введите название книги, автора или ISBN..." required>
                <button type="submit">Найти книги</button>
            </form>
            
            <div class="advanced-search">
                <div class="form-group">
                    <label for="genre">Жанр</label>
                    <select id="genre" name="genre" form="search-form">
                        <option value="">Все жанры</option>
                        <?php
                        // Получаем список жанров для фильтра
                        try {
                            $genres = $pdo->query("SELECT DISTINCT genre FROM books WHERE genre IS NOT NULL ORDER BY genre")->fetchAll();
                            foreach ($genres as $g) {
                                echo '<option value="' . htmlspecialchars($g['genre']) . '">' . htmlspecialchars($g['genre']) . '</option>';
                            }
                        } catch (PDOException $e) {
                            // Игнорируем ошибку, если таблицы нет
                        }
                        ?>
                    </select>
                </div>
                <div class="form-group">
                    <label for="year">Год издания</label>
                    <input type="number" id="year" name="year" form="search-form" placeholder="2024" min="1000" max="<?php echo date('Y'); ?>">
                </div>
                <div class="form-group" style="display: flex; align-items: flex-end;">
                    <a href="catalog.php" class="btn-secondary" style="width: 100%; text-align: center;">Расширенный поиск</a>
                </div>
            </div>
        </div>

        <!-- Статистика -->
        <div class="stats-grid">
            <div class="stat-card">
                <div style="font-size: 2rem; margin-bottom: 0.5rem;">📚</div>
                <h3>Книг в библиотеке</h3>
                <div class="stat-number"><?php echo number_format($total_books ?: 1500); ?>+</div>
                <div class="stat-label">и постоянно растет</div>
            </div>
            <div class="stat-card">
                <div style="font-size: 2rem; margin-bottom: 0.5rem;">👥</div>
                <h3>Активных читателей</h3>
                <div class="stat-number"><?php echo number_format($total_readers ?: 500); ?>+</div>
                <div class="stat-label">довольных пользователей</div>
            </div>
            <div class="stat-card">
                <div style="font-size: 2rem; margin-bottom: 0.5rem;">📖</div>
                <h3>Жанров</h3>
                <div class="stat-number"><?php echo number_format($total_genres ?: 50); ?>+</div>
                <div class="stat-label">на любой вкус</div>
            </div>
            <div class="stat-card">
                <div style="font-size: 2rem; margin-bottom: 0.5rem;">⏰</div>
                <h3>Режим работы</h3>
                <div class="stat-number">24/7</div>
                <div class="stat-label">онлайн доступ</div>
            </div>
        </div>

        <!-- Популярные категории -->
        <div class="card" style="margin-top: 2rem;">
            <h2 class="mb-3">📖 Популярные жанры</h2>
            <div class="actions-grid" style="grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));">
                <a href="catalog.php?genre=Роман" class="action-btn">
                    <span>📚</span> Романы
                </a>
                <a href="catalog.php?genre=Фантастика" class="action-btn">
                    <span>🚀</span> Фантастика
                </a>
                <a href="catalog.php?genre=Детектив" class="action-btn">
                    <span>🔍</span> Детективы
                </a>
                <a href="catalog.php?genre=История" class="action-btn">
                    <span>📜</span> История
                </a>
                <a href="catalog.php?genre=Наука" class="action-btn">
                    <span>🔬</span> Наука
                </a>
                <a href="catalog.php?genre=Поэзия" class="action-btn">
                    <span>📝</span> Поэзия
                </a>
            </div>
        </div>

        <!-- Для неавторизованных пользователей показываем преимущества -->
        <?php if (!isLoggedIn()): ?>
        <div style="margin-top: 3rem;">
            <h2 class="text-center mb-4">Почему выбирают Bibliotech?</h2>
            <div class="stats-grid" style="grid-template-columns: repeat(3, 1fr);">
                <div class="stat-card text-center">
                    <div style="font-size: 2.5rem; margin-bottom: 1rem;">📱</div>
                    <h3>Удобный доступ</h3>
                    <p class="text-gray">Заказывайте книги онлайн с любого устройства</p>
                </div>
                <div class="stat-card text-center">
                    <div style="font-size: 2.5rem; margin-bottom: 1rem;">⚡</div>
                    <h3>Быстрый поиск</h3>
                    <p class="text-gray">Мгновенно находите нужные книги по любым параметрам</p>
                </div>
                <div class="stat-card text-center">
                    <div style="font-size: 2.5rem; margin-bottom: 1rem;">💬</div>
                    <h3>Поддержка</h3>
                    <p class="text-gray">Всегда готовы помочь с выбором литературы</p>
                </div>
            </div>
            
            <div class="text-center mt-4">
                <a href="register.php" class="btn-primary" style="padding: 1rem 3rem; font-size: 1.2rem;">Присоединиться сейчас</a>
            </div>
        </div>
        <?php endif; ?>
    </main>

    <!-- Footer -->
    <footer style="background: var(--dark); color: white; margin-top: 4rem; padding: 2rem 0;">
        <div class="container">
            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: 2rem;">
                <div>
                    <h4 style="color: white; margin-bottom: 1rem;">Bibliotech</h4>
                    <p style="opacity: 0.8;">Современная библиотека для всех, кто любит читать.</p>
                </div>
                <div>
                    <h4 style="color: white; margin-bottom: 1rem;">Навигация</h4>
                    <ul style="list-style: none;">
                        <li><a href="catalog.php" style="color: rgba(255,255,255,0.8); text-decoration: none;">Каталог</a></li>
                        <?php if (!isLoggedIn()): ?>
                        <li><a href="login.php" style="color: rgba(255,255,255,0.8); text-decoration: none;">Вход</a></li>
                        <li><a href="register.php" style="color: rgba(255,255,255,0.8); text-decoration: none;">Регистрация</a></li>
                        <?php endif; ?>
                    </ul>
                </div>
                <div>
                    <h4 style="color: white; margin-bottom: 1rem;">Контакты</h4>
                    <p style="opacity: 0.8;">📧 info@bibliotech.ru</p>
                    <p style="opacity: 0.8;">📞 +7 (999) 123-45-67</p>
                </div>
            </div>
            <div style="text-align: center; margin-top: 2rem; padding-top: 2rem; border-top: 1px solid rgba(255,255,255,0.1); opacity: 0.6;">
                &copy; <?php echo date('Y'); ?> Bibliotech. Все права защищены.
            </div>
        </div>
    </footer>
</body>
</html>