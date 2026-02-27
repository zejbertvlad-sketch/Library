<?php
require_once 'includes/session.php';
require_once 'config/database.php';

if (isLoggedIn()) {
    header('Location: index.php');
    exit();
}

$error = '';
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = filter_var($_POST['email'], FILTER_SANITIZE_EMAIL);
    $password = $_POST['password'];
    
    $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ?");
    $stmt->execute([$email]);
    $user = $stmt->fetch();
    
    if ($user && password_verify($password, $user['password'])) {
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['user_email'] = $user['email'];
        $_SESSION['user_name'] = $user['full_name'];
        $_SESSION['user_role'] = $user['role'];
        
        if ($user['role'] === 'admin') {
            header('Location: admin/dashboard.php');
        } else {
            header('Location: user/dashboard.php');
        }
        exit();
    } else {
        $error = 'Неверный email или пароль';
    }
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Вход - Bibliotech</title>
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
                    <li><a href="register.php">📝 Регистрация</a></li>
                </ul>
            </div>
        </nav>
    </header>

    <main class="container">
        <div style="max-width: 440px; margin: 0 auto;">
            <div style="margin-bottom: 2rem;">
                <a href="index.php" style="color: var(--gray); text-decoration: none;">Главная</a>
                <span style="color: var(--gray); margin: 0 0.5rem;">→</span>
                <span style="color: var(--dark);">Вход</span>
            </div>

            <div class="card" style="padding: 2.5rem;">
                <div style="text-align: center; margin-bottom: 2rem;">
                    <div style="font-size: 3rem; margin-bottom: 1rem;">🔑</div>
                    <h1 style="font-size: 1.8rem; color: var(--dark); margin-bottom: 0.5rem;">Добро пожаловать!</h1>
                    <p style="color: var(--gray);">Войдите в свой аккаунт</p>
                </div>
                
                <?php if ($error): ?>
                    <div class="alert error">
                        <strong>Ошибка!</strong> <?php echo $error; ?>
                    </div>
                <?php endif; ?>
                
                <form method="POST">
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
                            value="<?php echo htmlspecialchars($email); ?>"
                            placeholder="ivan@example.com"
                            required
                            autofocus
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
                            placeholder="Введите пароль"
                            required
                        >
                    </div>
                    
                    <div style="display: flex; justify-content: space-between; align-items: center; margin: 1rem 0;">
                        <label style="display: flex; align-items: center; gap: 0.5rem; cursor: pointer;">
                            <input type="checkbox" name="remember" style="width: auto;">
                            <span style="font-size: 0.9rem; color: var(--gray);">Запомнить меня</span>
                        </label>
                        <a href="#" style="color: var(--primary); font-size: 0.9rem; text-decoration: none;">Забыли пароль?</a>
                    </div>
                    
                    <button type="submit" class="btn-primary" style="width: 100%; padding: 1rem; font-size: 1.1rem;">
                        Войти
                    </button>
                </form>
                
                <div style="text-align: center; margin-top: 2rem; padding-top: 2rem; border-top: 1px solid var(--gray-light);">
                    <span style="color: var(--gray);">Нет аккаунта?</span>
                    <a href="register.php" style="color: var(--primary); font-weight: 500; margin-left: 0.5rem;">Создать аккаунт</a>
                </div>
            </div>
            
            <div style="display: flex; justify-content: center; gap: 2rem; margin-top: 2rem;">
                <a href="catalog.php" style="color: var(--gray); text-decoration: none; font-size: 0.9rem;">
                    ← Вернуться к каталогу
                </a>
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
    document.addEventListener('DOMContentLoaded', function() {
        const passwordInput = document.getElementById('password');
        if (passwordInput) {
            const wrapper = document.createElement('div');
            wrapper.style.position = 'relative';
            
            passwordInput.parentNode.insertBefore(wrapper, passwordInput);
            wrapper.appendChild(passwordInput);
            
            const toggleBtn = document.createElement('button');
            toggleBtn.type = 'button';
            toggleBtn.innerHTML = '👁️';
            toggleBtn.style.position = 'absolute';
            toggleBtn.style.right = '10px';
            toggleBtn.style.top = '50%';
            toggleBtn.style.transform = 'translateY(-50%)';
            toggleBtn.style.background = 'none';
            toggleBtn.style.border = 'none';
            toggleBtn.style.cursor = 'pointer';
            toggleBtn.style.padding = '5px';
            toggleBtn.style.fontSize = '1.2rem';
            
            toggleBtn.addEventListener('click', function() {
                const type = passwordInput.getAttribute('type') === 'password' ? 'text' : 'password';
                passwordInput.setAttribute('type', type);
                toggleBtn.innerHTML = type === 'password' ? '👁️' : '👁️‍🗨️';
            });
            
            wrapper.appendChild(toggleBtn);
        }
    });
    </script>
</body>
</html>