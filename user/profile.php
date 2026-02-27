<?php
require_once '../includes/session.php';
require_once '../includes/functions.php';
require_once '../config/database.php';

redirectIfNotLoggedIn();

$user_id = $_SESSION['user_id'];
$message = '';
$error = '';

$stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
$stmt->execute([$user_id]);
$user = $stmt->fetch();

$stmt = $pdo->prepare("
    SELECT 
        (SELECT COUNT(*) FROM book_loans WHERE user_id = ?) as total_loans,
        (SELECT COUNT(*) FROM book_loans WHERE user_id = ? AND status = 'active') as active_loans,
        (SELECT COUNT(*) FROM book_loans WHERE user_id = ? AND status = 'active' AND due_date < CURDATE()) as overdue_loans,
        (SELECT COUNT(*) FROM book_requests WHERE user_id = ? AND status = 'pending') as pending_requests
");
$stmt->execute([$user_id, $user_id, $user_id, $user_id]);
$stats = $stmt->fetch();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['update_profile'])) {
        $full_name = trim($_POST['full_name']);
        $email = trim($_POST['email']);
        
        $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ? AND id != ?");
        $stmt->execute([$email, $user_id]);
        
        if ($stmt->fetch()) {
            $error = 'Этот email уже используется другим пользователем';
        } else {
            $stmt = $pdo->prepare("UPDATE users SET full_name = ?, email = ? WHERE id = ?");
            if ($stmt->execute([$full_name, $email, $user_id])) {
                $_SESSION['user_name'] = $full_name;
                $_SESSION['user_email'] = $email;
                $message = 'Профиль успешно обновлен';
                
                $user['full_name'] = $full_name;
                $user['email'] = $email;
            }
        }
    }
    
    if (isset($_POST['change_password'])) {
        $current = $_POST['current_password'];
        $new = $_POST['new_password'];
        $confirm = $_POST['confirm_password'];
        
        if (password_verify($current, $user['password'])) {
            if ($new === $confirm) {
                if (strlen($new) >= 6) {
                    $hashed = password_hash($new, PASSWORD_DEFAULT);
                    $stmt = $pdo->prepare("UPDATE users SET password = ? WHERE id = ?");
                    if ($stmt->execute([$hashed, $user_id])) {
                        $message = 'Пароль успешно изменен';
                    }
                } else {
                    $error = 'Новый пароль должен быть не менее 6 символов';
                }
            } else {
                $error = 'Новые пароли не совпадают';
            }
        } else {
            $error = 'Неверный текущий пароль';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Мой профиль - Bibliotech</title>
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
                    <li><a href="dashboard.php">👤 Личный кабинет</a></li>
                    <li><a href="../logout.php">🚪 Выход</a></li>
                </ul>
            </div>
        </nav>
    </header>

    <main class="container">
        <div style="margin-bottom: 2rem;">
            <a href="../index.php" style="color: var(--gray); text-decoration: none;">Главная</a>
            <span style="color: var(--gray); margin: 0 0.5rem;">→</span>
            <a href="dashboard.php" style="color: var(--gray); text-decoration: none;">Личный кабинет</a>
            <span style="color: var(--gray); margin: 0 0.5rem;">→</span>
            <span style="color: var(--dark);">Мой профиль</span>
        </div>

        <div style="display: flex; align-items: center; gap: 2rem; margin-bottom: 2rem; flex-wrap: wrap;">
            <div style="width: 100px; height: 100px; background: linear-gradient(135deg, var(--primary), var(--primary-dark)); border-radius: 50%; display: flex; align-items: center; justify-content: center;">
                <span style="font-size: 3rem; color: white;">
                    <?php echo mb_substr($user['full_name'], 0, 1); ?>
                </span>
            </div>
            <div>
                <h1 style="font-size: 2rem; color: var(--dark); margin-bottom: 0.5rem;">
                    <?php echo htmlspecialchars($user['full_name']); ?>
                </h1>
                <p style="color: var(--gray); display: flex; align-items: center; gap: 0.5rem;">
                    <span><?php echo htmlspecialchars($user['email']); ?></span>
                    <span style="background: var(--light); padding: 0.25rem 0.75rem; border-radius: 20px; font-size: 0.85rem;">
                        <?php echo $user['role'] == 'admin' ? 'Администратор' : 'Читатель'; ?>
                    </span>
                </p>
            </div>
        </div>
        
        <?php if ($message): ?>
            <div class="alert success"><?php echo $message; ?></div>
        <?php endif; ?>
        
        <?php if ($error): ?>
            <div class="alert error"><?php echo $error; ?></div>
        <?php endif; ?>
        
        <div class="stats-grid" style="margin-bottom: 2rem; grid-template-columns: repeat(4, 1fr);">
            <div class="stat-card">
                <div style="font-size: 2rem; margin-bottom: 0.5rem;">📚</div>
                <h3>Всего выдач</h3>
                <div class="stat-number"><?php echo $stats['total_loans'] ?: 0; ?></div>
            </div>
            <div class="stat-card">
                <div style="font-size: 2rem; margin-bottom: 0.5rem;">📖</div>
                <h3>На руках</h3>
                <div class="stat-number"><?php echo $stats['active_loans'] ?: 0; ?></div>
            </div>
            <div class="stat-card <?php echo $stats['overdue_loans'] > 0 ? 'danger' : ''; ?>">
                <div style="font-size: 2rem; margin-bottom: 0.5rem;">⏰</div>
                <h3>Просрочено</h3>
                <div class="stat-number"><?php echo $stats['overdue_loans'] ?: 0; ?></div>
            </div>
            <div class="stat-card <?php echo $stats['pending_requests'] > 0 ? 'warning' : ''; ?>">
                <div style="font-size: 2rem; margin-bottom: 0.5rem;">📋</div>
                <h3>Активных заявок</h3>
                <div class="stat-number"><?php echo $stats['pending_requests'] ?: 0; ?></div>
            </div>
        </div>
        
        <div class="profile-sections">
            <section class="profile-section">
                <div style="display: flex; align-items: center; gap: 0.5rem; margin-bottom: 1.5rem;">
                    <span style="font-size: 1.5rem;">👤</span>
                    <h2 style="font-size: 1.3rem; margin: 0;">Основная информация</h2>
                </div>
                
                <form method="POST" class="profile-form">
                    <div class="form-group">
                        <label for="full_name">
                            <span style="display: flex; align-items: center; gap: 0.5rem;">
                                <span>📝</span> ФИО
                            </span>
                        </label>
                        <input 
                            type="text" 
                            id="full_name"
                            name="full_name" 
                            value="<?php echo htmlspecialchars($user['full_name']); ?>" 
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
                            value="<?php echo htmlspecialchars($user['email']); ?>" 
                            required
                        >
                    </div>
                    
                    <div class="form-group">
                        <label>📅 Дата регистрации</label>
                        <input 
                            type="text" 
                            value="<?php echo date('d.m.Y H:i', strtotime($user['created_at'])); ?>" 
                            readonly 
                            disabled
                            style="background: var(--light);"
                        >
                    </div>
                    
                    <button type="submit" name="update_profile" class="btn-primary" style="width: 100%;">
                        Сохранить изменения
                    </button>
                </form>
            </section>
            
            <!-- Смена пароля -->
            <section class="profile-section">
                <div style="display: flex; align-items: center; gap: 0.5rem; margin-bottom: 1.5rem;">
                    <span style="font-size: 1.5rem;">🔒</span>
                    <h2 style="font-size: 1.3rem; margin: 0;">Безопасность</h2>
                </div>
                
                <form method="POST" class="password-form">
                    <div class="form-group">
                        <label for="current_password">
                            <span style="display: flex; align-items: center; gap: 0.5rem;">
                                <span>🔑</span> Текущий пароль
                            </span>
                        </label>
                        <input 
                            type="password" 
                            id="current_password"
                            name="current_password" 
                            placeholder="Введите текущий пароль"
                            required
                        >
                    </div>
                    
                    <div class="form-group">
                        <label for="new_password">
                            <span style="display: flex; align-items: center; gap: 0.5rem;">
                                <span>🆕</span> Новый пароль
                            </span>
                        </label>
                        <input 
                            type="password" 
                            id="new_password"
                            name="new_password" 
                            placeholder="Минимум 6 символов"
                            required 
                            minlength="6"
                        >
                        <small style="color: var(--gray);">Минимум 6 символов</small>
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
                            placeholder="Введите новый пароль еще раз"
                            required 
                            minlength="6"
                        >
                    </div>
                    
                    <div style="background: var(--light); padding: 1rem; border-radius: var(--radius); margin: 1rem 0;">
                        <p style="font-size: 0.85rem; color: var(--gray); margin: 0;">
                            <strong>Требования к паролю:</strong><br>
                            • Минимум 6 символов<br>
                            • Используйте буквы и цифры для надежности
                        </p>
                    </div>
                    
                    <button type="submit" name="change_password" class="btn-primary" style="width: 100%;">
                        Изменить пароль
                    </button>
                </form>
            </section>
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
    document.querySelector('form[method="POST"]:last-of-type')?.addEventListener('submit', function(e) {
        const newPass = document.getElementById('new_password');
        const confirmPass = document.getElementById('confirm_password');
        
        if (newPass.value !== confirmPass.value) {
            e.preventDefault();
            alert('Новые пароли не совпадают!');
        }
    });

    document.querySelectorAll('input[type="password"]').forEach(input => {
        const wrapper = document.createElement('div');
        wrapper.style.position = 'relative';
        
        input.parentNode.insertBefore(wrapper, input);
        wrapper.appendChild(input);
        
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
            const type = input.getAttribute('type') === 'password' ? 'text' : 'password';
            input.setAttribute('type', type);
            toggleBtn.innerHTML = type === 'password' ? '👁️' : '👁️‍🗨️';
        });
        
        wrapper.appendChild(toggleBtn);
    });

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