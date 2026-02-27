<?php
require_once 'includes/session.php';
require_once 'includes/functions.php';
require_once 'config/database.php';

$search = $_GET['search'] ?? '';
$genre = $_GET['genre'] ?? '';
$year = $_GET['year'] ?? '';

$books = getBooks($pdo, $search, $genre, $year);

$genres = $pdo->query("SELECT DISTINCT genre FROM books WHERE genre IS NOT NULL ORDER BY genre")->fetchAll();

$years = $pdo->query("SELECT DISTINCT year FROM books WHERE year IS NOT NULL ORDER BY year DESC")->fetchAll();

$request_message = '';
$request_message_type = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['request_book']) && isLoggedIn()) {
    $book_id = $_POST['book_id'];
    $result = requestBook($book_id, $_SESSION['user_id'], $pdo);
    
    if ($result['success']) {
        $request_message = $result['message'];
        $request_message_type = 'success';
    } else {
        $request_message = $result['message'];
        $request_message_type = 'error';
    }
}

$total_results = count($books);
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Каталог книг - Bibliotech</title>
    <link rel="stylesheet" href="assets/css/modern-style.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
</head>
<body>
    <header>
        <nav class="navbar">
            <div class="nav-container">
                <a href="index.php" class="logo">Bibliotech</a>
                <ul class="nav-menu">
                    <li><a href="catalog.php" style="color: var(--primary);">📚 Каталог</a></li>
                    <?php if (isLoggedIn()): ?>
                        <li>
                            <a href="<?php echo isAdmin() ? 'admin/dashboard.php' : 'user/dashboard.php'; ?>">
                                👤 Личный кабинет
                            </a>
                        </li>
                        <li><a href="logout.php">🚪 Выход</a></li>
                    <?php else: ?>
                        <li><a href="login.php">🔑 Вход</a></li>
                        <li><a href="register.php">📝 Регистрация</a></li>
                    <?php endif; ?>
                </ul>
            </div>
        </nav>
    </header>

    <main class="container">
        <div style="margin-bottom: 2rem;">
            <a href="index.php" style="color: var(--gray); text-decoration: none;">Главная</a>
            <span style="color: var(--gray); margin: 0 0.5rem;">→</span>
            <span style="color: var(--dark);">Каталог книг</span>
            
            <?php if ($search || $genre || $year): ?>
                <span style="color: var(--gray); margin: 0 0.5rem;">→</span>
                <span style="color: var(--primary);">Результаты поиска</span>
            <?php endif; ?>
        </div>

        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 2rem; flex-wrap: wrap; gap: 1rem;">
            <h1 style="font-size: 2rem; color: var(--dark);">Каталог книг</h1>
            <?php if ($total_results > 0): ?>
                <div style="background: var(--light); padding: 0.5rem 1rem; border-radius: var(--radius); color: var(--gray);">
                    Найдено книг: <strong><?php echo $total_results; ?></strong>
                </div>
            <?php endif; ?>
        </div>
        
        <?php if ($request_message): ?>
            <div class="alert <?php echo $request_message_type; ?>" style="margin-bottom: 2rem;">
                <?php echo $request_message; ?>
            </div>
        <?php endif; ?>
        
        <div class="card" style="margin-bottom: 2rem;">
            <div style="display: flex; align-items: center; gap: 1rem; margin-bottom: 1.5rem;">
                <span style="font-size: 1.5rem;">🔍</span>
                <h2 style="font-size: 1.3rem;">Поиск книг</h2>
            </div>
            
            <form action="catalog.php" method="GET" class="search-form" style="margin-bottom: 1.5rem;">
                <input 
                    type="text" 
                    name="search" 
                    placeholder="Введите название книги, автора или ISBN..." 
                    value="<?php echo htmlspecialchars($search); ?>"
                >
                <button type="submit">Найти</button>
                <?php if ($search || $genre || $year): ?>
                    <a href="catalog.php" class="btn-secondary" style="text-decoration: none; display: flex; align-items: center;">Сбросить</a>
                <?php endif; ?>
            </form>
            
            <details <?php echo ($genre || $year) ? 'open' : ''; ?> style="margin-top: 1rem;">
                <summary style="cursor: pointer; color: var(--primary); font-weight: 500; margin-bottom: 1rem;">
                    Расширенный поиск ▼
                </summary>
                
                <form action="catalog.php" method="GET" class="advanced-search">
                    <input type="hidden" name="search" value="<?php echo htmlspecialchars($search); ?>">
                    
                    <div class="form-group">
                        <label for="genre">Жанр</label>
                        <select id="genre" name="genre">
                            <option value="">Все жанры</option>
                            <?php foreach ($genres as $g): ?>
                                <option value="<?php echo htmlspecialchars($g['genre']); ?>" 
                                    <?php echo $genre == $g['genre'] ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($g['genre']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label for="year">Год издания</label>
                        <select id="year" name="year">
                            <option value="">Все годы</option>
                            <?php foreach ($years as $y): ?>
                                <option value="<?php echo $y['year']; ?>" 
                                    <?php echo $year == $y['year'] ? 'selected' : ''; ?>>
                                    <?php echo $y['year']; ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="form-group" style="display: flex; align-items: flex-end;">
                        <button type="submit" class="btn-primary" style="width: 100%;">Применить фильтры</button>
                    </div>
                </form>
            </details>
            
            <?php if ($search || $genre || $year): ?>
                <div style="display: flex; flex-wrap: wrap; gap: 0.5rem; margin-top: 1rem; padding-top: 1rem; border-top: 1px solid var(--gray-light);">
                    <span style="color: var(--gray);">Активные фильтры:</span>
                    <?php if ($search): ?>
                        <span style="background: var(--light); padding: 0.25rem 0.75rem; border-radius: 20px; font-size: 0.85rem;">
                            Поиск: "<?php echo htmlspecialchars($search); ?>"
                        </span>
                    <?php endif; ?>
                    <?php if ($genre): ?>
                        <span style="background: var(--light); padding: 0.25rem 0.75rem; border-radius: 20px; font-size: 0.85rem;">
                            Жанр: <?php echo htmlspecialchars($genre); ?>
                        </span>
                    <?php endif; ?>
                    <?php if ($year): ?>
                        <span style="background: var(--light); padding: 0.25rem 0.75rem; border-radius: 20px; font-size: 0.85rem;">
                            Год: <?php echo $year; ?>
                        </span>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
        </div>
        
        <?php if (empty($books)): ?>
            <div class="card" style="text-align: center; padding: 3rem;">
                <div style="font-size: 4rem; margin-bottom: 1rem;">🔍</div>
                <h3 style="font-size: 1.5rem; color: var(--dark); margin-bottom: 1rem;">Книги не найдены</h3>
                <p style="color: var(--gray); margin-bottom: 2rem;">Попробуйте изменить параметры поиска или <a href="catalog.php">посмотреть все книги</a></p>
                <div style="display: flex; gap: 1rem; justify-content: center;">
                    <a href="catalog.php" class="btn-primary">Сбросить фильтры</a>
                    <?php if (!isLoggedIn()): ?>
                        <a href="register.php" class="btn-secondary">Зарегистрироваться</a>
                    <?php endif; ?>
                </div>
            </div>
        <?php else: ?>
            <div class="books-grid">
                <?php foreach ($books as $book): ?>
                    <div class="book-card">
                        <div class="book-card-content">
                            <div style="background: linear-gradient(135deg, var(--primary-light), var(--primary)); height: 120px; border-radius: var(--radius); margin-bottom: 1rem; display: flex; align-items: center; justify-content: center;">
                                <span style="font-size: 3rem;">📖</span>
                            </div>
                            
                            <h3><?php echo htmlspecialchars($book['title']); ?></h3>
                            <p class="author"><?php echo htmlspecialchars($book['author']); ?></p>
                            
                            <div class="meta">
                                <?php if ($book['genre']): ?>
                                    <span>🏷️ <?php echo htmlspecialchars($book['genre']); ?></span>
                                <?php endif; ?>
                                <?php if ($book['year']): ?>
                                    <span>📅 <?php echo $book['year']; ?></span>
                                <?php endif; ?>
                                <?php if ($book['isbn']): ?>
                                    <span>📌 <?php echo htmlspecialchars($book['isbn']); ?></span>
                                <?php endif; ?>
                            </div>
                            
                            <?php if ($book['description']): ?>
                                <p style="color: var(--gray); font-size: 0.9rem; margin: 0.5rem 0;">
                                    <?php echo mb_substr(htmlspecialchars($book['description']), 0, 100) . '...'; ?>
                                </p>
                            <?php endif; ?>
                            
                            <div class="availability">
                                <span>Доступно:</span>
                                <span class="available">
                                    <?php echo $book['available_quantity']; ?> из <?php echo $book['quantity']; ?>
                                </span>
                            </div>
                            
                            <?php if (isLoggedIn()): ?>
                                <?php if ($book['available_quantity'] > 0): ?>
                                    <form method="POST">
                                        <input type="hidden" name="book_id" value="<?php echo $book['id']; ?>">
                                        <button type="submit" name="request_book" class="btn-success" style="width: 100%;">
                                            📋 Запросить книгу
                                        </button>
                                    </form>
                                <?php else: ?>
                                    <button class="btn-secondary" style="width: 100%;" disabled>
                                        ❌ Нет в наличии
                                    </button>
                                <?php endif; ?>
                            <?php else: ?>
                                <div style="text-align: center;">
                                    <a href="login.php" style="color: var(--primary); font-size: 0.9rem;">Войдите</a>
                                    <span style="color: var(--gray);"> или </span>
                                    <a href="register.php" style="color: var(--primary); font-size: 0.9rem;">зарегистрируйтесь</a>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
            
            <?php if ($total_results > 12): ?>
                <div class="pagination">
                    <a href="#" class="active">1</a>
                    <a href="#">2</a>
                    <a href="#">3</a>
                    <a href="#">4</a>
                    <a href="#">5</a>
                    <span>...</span>
                    <a href="#">10</a>
                </div>
            <?php endif; ?>
        <?php endif; ?>
    </main>

    <!-- Footer -->
    <footer style="background: var(--dark); color: white; margin-top: 4rem; padding: 2rem 0;">
        <div class="container">
            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 2rem; margin-bottom: 2rem;">
                <div>
                    <h4 style="color: white; margin-bottom: 1rem;">Bibliotech</h4>
                    <p style="opacity: 0.8; font-size: 0.9rem;">Современная библиотека с тысячами книг на любой вкус.</p>
                </div>
                <div>
                    <h4 style="color: white; margin-bottom: 1rem;">Навигация</h4>
                    <ul style="list-style: none;">
                        <li><a href="catalog.php" style="color: rgba(255,255,255,0.8); text-decoration: none; font-size: 0.9rem;">📚 Каталог</a></li>
                        <?php if (!isLoggedIn()): ?>
                        <li><a href="login.php" style="color: rgba(255,255,255,0.8); text-decoration: none; font-size: 0.9rem;">🔑 Вход</a></li>
                        <li><a href="register.php" style="color: rgba(255,255,255,0.8); text-decoration: none; font-size: 0.9rem;">📝 Регистрация</a></li>
                        <?php endif; ?>
                    </ul>
                </div>
                <div>
                    <h4 style="color: white; margin-bottom: 1rem;">Контакты</h4>
                    <p style="opacity: 0.8; font-size: 0.9rem;">📧 info@bibliotech.ru</p>
                    <p style="opacity: 0.8; font-size: 0.9rem;">📞 +7 (999) 123-45-67</p>
                </div>
            </div>
            <div style="text-align: center; padding-top: 2rem; border-top: 1px solid rgba(255,255,255,0.1); opacity: 0.6; font-size: 0.9rem;">
                &copy; <?php echo date('Y'); ?> Bibliotech. Все права защищены.
            </div>
        </div>
    </footer>

    <script>
    document.querySelectorAll('.book-card').forEach(card => {
        card.addEventListener('mouseenter', function() {
            this.style.transform = 'translateY(-4px)';
        });
        card.addEventListener('mouseleave', function() {
            this.style.transform = 'translateY(0)';
        });
    });

    const alert = document.querySelector('.alert');
    if (alert) {
        setTimeout(() => {
            alert.style.opacity = '0';
            alert.style.transition = 'opacity 0.5s';
            setTimeout(() => alert.remove(), 500);
        }, 5000);
    }
    </script>
</body>
</html>