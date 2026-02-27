<?php
require_once 'includes/session.php';
require_once 'config/database.php';

if (isLoggedIn()) {
    header('Location: index.php');
    exit();
}

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = filter_var($_POST['email'], FILTER_SANITIZE_EMAIL);
    $password = $_POST['password'];
    $full_name = htmlspecialchars($_POST['full_name']);
    $confirm_password = $_POST['confirm_password'];
    
    if ($password !== $confirm_password) {
        $error = 'Пароли не совпадают';
    } elseif (strlen($password) < 6) {
        $error = 'Пароль должен быть не менее 6 символов';
    } else {
        $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
        $stmt->execute([$email]);
        
        if ($stmt->fetch()) {
            $error = 'Пользователь с таким email уже существует';
        } else {
            $hashed_password = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $pdo->prepare("
                INSERT INTO users (email, password, full_name, role) 
                VALUES (?, ?, ?, 'reader')
            ");
            
            if ($stmt->execute([$email, $hashed_password, $full_name])) {
                $success = 'Регистрация успешна! Теперь вы можете войти.';
                $_POST = [];
            } else {
                $error = 'Ошибка при регистрации';
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Регистрация - Bibliotech</title>
    <link rel="stylesheet" href="assets/css/modern-style.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
</head>
<body>
    <header>
        <nav class="navbar">
            <div class="nav-container">
                <a href="index.php" class="logo">Bibliotech</a>
                <ul class="nav-menu">
                    <li><a href="catalog.php">📚 Каталог</a></li>
                    <li><a href="login.php">🔑 Вход</a></li>
                </ul>
            </div>
        </nav>
    </header>

    <main class="container">
        <div style="max-width: 480px; margin: 0 auto;">
            <!-- Хлебные крошки -->
            <div style="margin-bottom: 2rem;">
                <a href="index.php" style="color: var(--gray); text-decoration: none;">Главная</a>
                <span style="color: var(--gray); margin: 0 0.5rem;">→</span>
                <span style="color: var(--dark);">Регистрация</span>
            </div>

            <div class="card" style="padding: 2.5rem;">
                <!-- Заголовок с иконкой -->
                <div style="text-align: center; margin-bottom: 2rem;">
                    <div style="font-size: 3rem; margin-bottom: 1rem;">📝</div>
                    <h1 style="font-size: 1.8rem; color: var(--dark); margin-bottom: 0.5rem;">Создать аккаунт</h1>
                    <p style="color: var(--gray);">Присоединяйтесь к Bibliotech</p>
                </div>
                
                <?php if ($error): ?>
                    <div class="alert error">
                        <strong>Ошибка!</strong> <?php echo $error; ?>
                    </div>
                <?php endif; ?>
                
                <?php if ($success): ?>
                    <div class="alert success">
                        <strong>Успешно!</strong> <?php echo $success; ?>
                    </div>
                    <div style="text-align: center; margin-top: 1.5rem;">
                        <a href="login.php" class="btn-primary" style="padding: 0.75rem 2rem;">Войти в систему</a>
                    </div>
                <?php else: ?>
                    <form method="POST" style="margin-top: 1.5rem;">
                        <div class="form-group">
                            <label for="full_name">
                                <span style="display: flex; align-items: center; gap: 0.5rem;">
                                    <span>👤</span> ФИО
                                </span>
                            </label>
                            <input 
                                type="text" 
                                id="full_name" 
                                name="full_name" 
                                value="<?php echo htmlspecialchars($_POST['full_name'] ?? ''); ?>"
                                placeholder="Иванов Иван Иванович"
                                required
                            >
                        </div>
                        
                        <div class="form-group">
                            <label for="email">
                                <span style="display: flex; align-items: center; gap: 0.5rem;">
                                    <span>📧</span> Email
                                </span>
                            </label>
                            <input 
                                type="email" 
                                id="email" 
                                name="email" 
                                value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>"
                                placeholder="ivan@example.com"
                                required
                            >
                        </div>
                        
                        <div class="form-group">
                            <label for="password">
                                <span style="display: flex; align-items: center; gap: 0.5rem;">
                                    <span>🔒</span> Пароль
                                </span>
                            </label>
                            <input 
                                type="password" 
                                id="password" 
                                name="password" 
                                placeholder="Минимум 6 символов"
                                required
                                minlength="6"
                            >
                            <small style="color: var(--gray); display: block; margin-top: 0.25rem;">Минимум 6 символов</small>
                        </div>
                        
                        <div class="form-group">
                            <label for="confirm_password">
                                <span style="display: flex; align-items: center; gap: 0.5rem;">
                                    <span>✓</span> Подтвердите пароль
                                </span>
                            </label>
                            <input 
                                type="password" 
                                id="confirm_password" 
                                name="confirm_password" 
                                placeholder="Введите пароль еще раз"
                                required
                                minlength="6"
                            >
                        </div>
                        <button type="submit" class="btn-primary" style="width: 100%; padding: 1rem; font-size: 1.1rem;">
                            Зарегистрироваться
                        </button>
                        
                        <div style="text-align: center; margin-top: 1.5rem; padding-top: 1.5rem; border-top: 1px solid var(--gray-light);">
                            <span style="color: var(--gray);">Уже есть аккаунт?</span>
                            <a href="login.php" style="color: var(--primary); font-weight: 500; margin-left: 0.5rem;">Войти</a>
                        </div>
                    </form>

                    <!-- Преимущества регистрации -->
                    <div style="margin-top: 2rem; background: var(--light); padding: 1.5rem; border-radius: var(--radius);">
                        <h3 style="font-size: 1rem; margin-bottom: 1rem; color: var(--dark);">После регистрации вы сможете:</h3>
                        <ul style="list-style: none; color: var(--gray);">
                            <li style="margin-bottom: 0.5rem; display: flex; align-items: center; gap: 0.5rem;">
                                <span style="color: var(--success);">✓</span> Бронировать книги онлайн
                            </li>
                            <li style="margin-bottom: 0.5rem; display: flex; align-items: center; gap: 0.5rem;">
                                <span style="color: var(--success);">✓</span> Отслеживать статус заказов
                            </li>
                            <li style="margin-bottom: 0.5rem; display: flex; align-items: center; gap: 0.5rem;">
                                <span style="color: var(--success);">✓</span> Получать уведомления о новых книгах
                            </li>
                            <li style="display: flex; align-items: center; gap: 0.5rem;">
                                <span style="color: var(--success);">✓</span> Управлять списком чтения
                            </li>
                        </ul>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </main>

    <footer style="background: var(--dark); color: white; margin-top: 4rem; padding: 2rem 0;">
        <div class="container">
            <div style="text-align: center; opacity: 0.6;">
                &copy; <?php echo date('Y'); ?> Bibliotech. Все права защищены.
            </div>
        </div>
    </footer>

    <script>
    document.querySelector('form')?.addEventListener('submit', function(e) {
        const password = document.getElementById('password');
        const confirm = document.getElementById('confirm_password');
        
        if (password.value !== confirm.value) {
            e.preventDefault();
            alert('Пароли не совпадают!');
        }
    });
    </script>
</body>
</html>