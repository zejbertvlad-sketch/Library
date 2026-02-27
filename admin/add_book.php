<?php
require_once '../includes/session.php';
require_once '../includes/functions.php';
require_once '../config/database.php';

redirectIfNotAdmin();

$message = '';
$error = '';

try {
    $genres = $pdo->query("SELECT DISTINCT genre FROM books WHERE genre IS NOT NULL ORDER BY genre")->fetchAll(PDO::FETCH_COLUMN);
} catch (PDOException $e) {
    $genres = [];
}

try {
    $authors = $pdo->query("SELECT DISTINCT author FROM books ORDER BY author")->fetchAll(PDO::FETCH_COLUMN);
} catch (PDOException $e) {
    $authors = [];
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = trim($_POST['title']);
    $author = trim($_POST['author']);
    $isbn = trim($_POST['isbn']);
    $genre = trim($_POST['genre']);
    $description = trim($_POST['description']);
    $year = !empty($_POST['year']) ? (int)$_POST['year'] : null;
    $quantity = (int)$_POST['quantity'];
    
    $errors = [];
    if (empty($title)) $errors[] = 'Название книги обязательно';
    if (empty($author)) $errors[] = 'Автор обязателен';
    if ($quantity < 1) $errors[] = 'Количество должно быть не менее 1';
    
    if (!empty($isbn)) {
        try {
            $stmt = $pdo->prepare("SELECT id FROM books WHERE isbn = ?");
            $stmt->execute([$isbn]);
            if ($stmt->fetch()) {
                $errors[] = 'Книга с таким ISBN уже существует';
            }
        } catch (PDOException $e) {
        }
    }
    
    if (empty($errors)) {
        try {
            $pdo->beginTransaction();
            
            $stmt = $pdo->prepare("
                INSERT INTO books (title, author, isbn, genre, description, year, quantity, available_quantity)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?)
            ");
            
            $stmt->execute([
                $title,
                $author,
                $isbn,
                $genre,
                $description,
                $year,
                $quantity,
                $quantity
            ]);
            
            $book_id = $pdo->lastInsertId();
            
            try {
                $stmt = $pdo->prepare("
                    INSERT INTO admin_logs (admin_id, action, details) 
                    VALUES (?, 'add_book', ?)
                ");
                $stmt->execute([$_SESSION['user_id'], "Добавлена книга: $title (ID: $book_id)"]);
            } catch (PDOException $e) {
                // Если таблицы логов нет - просто игнорируем
                error_log("Admin log table not found: " . $e->getMessage());
            }
            
            $pdo->commit();
            
            $message = 'Книга успешно добавлена';
            
            $_POST = [];
        } catch (PDOException $e) {
            $pdo->rollBack();
            $error = 'Ошибка при добавлении книги: ' . $e->getMessage();
        }
    } else {
        $error = implode('<br>', $errors);
    }
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Добавление книги - Bibliotech</title>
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
                    <li><a href="manage_loans.php">📋 Выдачи</a></li>
                    <li><a href="../logout.php">🚪 Выход</a></li>
                </ul>
            </div>
        </nav>
    </header>

    <main class="container">
        <div style="margin-bottom: 2rem;">
            <a href="dashboard.php" style="color: var(--gray); text-decoration: none;">Панель администратора</a>
            <span style="color: var(--gray); margin: 0 0.5rem;">→</span>
            <a href="manage_books.php" style="color: var(--gray); text-decoration: none;">Управление книгами</a>
            <span style="color: var(--gray); margin: 0 0.5rem;">→</span>
            <span style="color: var(--dark);">Добавление книги</span>
        </div>

        <div style="display: flex; align-items: center; gap: 1rem; margin-bottom: 2rem;">
            <div style="width: 60px; height: 60px; background: linear-gradient(135deg, var(--primary), var(--primary-dark)); border-radius: 50%; display: flex; align-items: center; justify-content: center;">
                <span style="font-size: 2rem; color: white;">➕</span>
            </div>
            <div>
                <h1 style="font-size: 2rem; color: var(--dark); margin-bottom: 0.5rem;">Добавление новой книги</h1>
                <p style="color: var(--gray);">Заполните информацию о книге</p>
            </div>
        </div>
        
        <?php if ($message): ?>
            <div class="alert success">
                <strong>✓ Успешно!</strong> <?php echo $message; ?>
            </div>
        <?php endif; ?>
        
        <?php if ($error): ?>
            <div class="alert error">
                <strong>✗ Ошибка!</strong> <?php echo $error; ?>
            </div>
        <?php endif; ?>
        
        <div class="card" style="max-width: 800px; margin: 0 auto;">
            <form method="POST" class="book-form" id="addBookForm">
                <div style="margin-bottom: 2rem;">
                    <h3 style="margin-bottom: 1.5rem; display: flex; align-items: center; gap: 0.5rem;">
                        <span>📖</span> Основная информация
                    </h3>
                    
                    <div class="form-group">
                        <label for="title">
                            <span style="display: flex; align-items: center; gap: 0.5rem;">
                                <span>📝</span> Название книги *
                            </span>
                        </label>
                        <input 
                            type="text" 
                            id="title" 
                            name="title" 
                            value="<?php echo htmlspecialchars($_POST['title'] ?? ''); ?>" 
                            required
                            placeholder="Введите название книги"
                            autofocus
                        >
                    </div>
                    
                    <div class="form-group">
                        <label for="author">
                            <span style="display: flex; align-items: center; gap: 0.5rem;">
                                <span>✍️</span> Автор *
                            </span>
                        </label>
                        <input 
                            type="text" 
                            id="author" 
                            name="author" 
                            value="<?php echo htmlspecialchars($_POST['author'] ?? ''); ?>" 
                            required
                            placeholder="ФИО автора"
                            list="authors-list"
                        >
                        <datalist id="authors-list">
                            <?php if (!empty($authors)): ?>
                                <?php foreach ($authors as $author): ?>
                                    <option value="<?php echo htmlspecialchars($author); ?>">
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </datalist>
                    </div>
                </div>

                <div style="margin-bottom: 2rem;">
                    <h3 style="margin-bottom: 1.5rem; display: flex; align-items: center; gap: 0.5rem;">
                        <span>🔍</span> Детальная информация
                    </h3>

                    <div class="form-group">
                        <label for="isbn">
                            <span style="display: flex; align-items: center; gap: 0.5rem;">
                                <span>🔢</span> ISBN
                            </span>
                        </label>
                        <input 
                            type="text" 
                            id="isbn" 
                            name="isbn" 
                            value="<?php echo htmlspecialchars($_POST['isbn'] ?? ''); ?>"
                            placeholder="978-5-699-12014-7"
                            pattern="^(?=(?:\D*\d){10,15}\D*$)[0-9-]+$"
                            title="Введите корректный ISBN (10 или 13 цифр)"
                        >
                        <small style="color: var(--gray); display: block; margin-top: 0.25rem;">
                            Формат: 978-5-699-12014-7 (10 или 13 цифр)
                        </small>
                    </div>

                    <div class="form-group">
                        <label for="genre">
                            <span style="display: flex; align-items: center; gap: 0.5rem;">
                                <span>🏷️</span> Жанр
                            </span>
                        </label>
                        <input 
                            type="text" 
                            id="genre" 
                            name="genre" 
                            value="<?php echo htmlspecialchars($_POST['genre'] ?? ''); ?>"
                            placeholder="Например: Роман, Фантастика"
                            list="genres-list"
                        >
                        <datalist id="genres-list">
                            <?php if (!empty($genres)): ?>
                                <?php foreach ($genres as $genre): ?>
                                    <option value="<?php echo htmlspecialchars($genre); ?>">
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </datalist>
                    </div>

                    <div class="form-group">
                        <label for="year">
                            <span style="display: flex; align-items: center; gap: 0.5rem;">
                                <span>📅</span> Год издания
                            </span>
                        </label>
                        <input 
                            type="number" 
                            id="year" 
                            name="year" 
                            value="<?php echo htmlspecialchars($_POST['year'] ?? ''); ?>"
                            min="1000" 
                            max="<?php echo date('Y'); ?>"
                            placeholder="2024"
                        >
                    </div>
                </div>

                <div style="margin-bottom: 2rem;">
                    <h3 style="margin-bottom: 1.5rem; display: flex; align-items: center; gap: 0.5rem;">
                        <span>📊</span> Доступность
                    </h3>

                    <div class="form-group">
                        <label for="quantity">
                            <span style="display: flex; align-items: center; gap: 0.5rem;">
                                <span>📦</span> Количество экземпляров *
                            </span>
                        </label>
                        <input 
                            type="number" 
                            id="quantity" 
                            name="quantity" 
                            value="<?php echo htmlspecialchars($_POST['quantity'] ?? '1'); ?>"
                            min="1" 
                            required
                        >
                        <small style="color: var(--gray);">Общее количество книг в библиотеке</small>
                    </div>
                </div>

                <div style="margin-bottom: 2rem;">
                    <h3 style="margin-bottom: 1.5rem; display: flex; align-items: center; gap: 0.5rem;">
                        <span>📄</span> Описание
                    </h3>

                    <div class="form-group">
                        <label for="description">Аннотация</label>
                        <textarea 
                            id="description" 
                            name="description" 
                            rows="6"
                            placeholder="Краткое описание книги, аннотация, содержание..."
                        ><?php echo htmlspecialchars($_POST['description'] ?? ''); ?></textarea>
                        <small style="color: var(--gray);">
                            Осталось символов: <span id="charCount">0</span>/2000
                        </small>
                    </div>
                </div>

                <div class="form-actions">
                    <button type="submit" class="btn-primary" style="flex: 2;">
                        <span>➕</span> Добавить книгу
                    </button>
                    <a href="manage_books.php" class="btn-secondary" style="flex: 1;">
                        <span>✖️</span> Отмена
                    </a>
                </div>

                <div style="margin-top: 2rem; padding-top: 1rem; border-top: 1px solid var(--gray-light);">
                    <label style="display: flex; align-items: center; gap: 0.5rem; cursor: pointer;">
                        <input type="checkbox" name="add_another" style="width: auto;">
                        <span style="color: var(--gray);">Добавить еще одну книгу после сохранения</span>
                    </label>
                </div>
            </form>
        </div>

        <div class="card" style="margin-top: 2rem; background: var(--light);">
            <h4 style="margin-bottom: 1rem; display: flex; align-items: center; gap: 0.5rem;">
                <span>💡</span> Советы по заполнению
            </h4>
            <ul style="list-style: none; color: var(--gray);">
                <li style="margin-bottom: 0.5rem;">• Указывайте полное название книги без сокращений</li>
                <li style="margin-bottom: 0.5rem;">• Для автора указывайте Фамилию И.О. (например: Пушкин А.С.)</li>
                <li style="margin-bottom: 0.5rem;">• ISBN должен соответствовать международному стандарту</li>
                <li style="margin-bottom: 0.5rem;">• В описании укажите основное содержание и целевую аудиторию</li>
                <li>• Количество экземпляров можно будет изменить позже</li>
            </ul>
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
    const description = document.getElementById('description');
    const charCount = document.getElementById('charCount');
    
    if (description && charCount) {
        description.addEventListener('input', function() {
            const count = this.value.length;
            charCount.textContent = count;
            
            if (count > 1900) {
                charCount.style.color = 'var(--warning)';
            } else if (count > 1950) {
                charCount.style.color = 'var(--danger)';
            } else {
                charCount.style.color = 'var(--gray)';
            }
        });
        
        charCount.textContent = description.value.length;
    }

    document.getElementById('addBookForm')?.addEventListener('submit', function(e) {
        const title = document.getElementById('title').value.trim();
        const author = document.getElementById('author').value.trim();
        const quantity = document.getElementById('quantity').value;
        
        if (!title || !author) {
            e.preventDefault();
            alert('Пожалуйста, заполните обязательные поля');
            return;
        }
        
        if (quantity < 1) {
            e.preventDefault();
            alert('Количество должно быть не менее 1');
            return;
        }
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