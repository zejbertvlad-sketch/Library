<?php
require_once '../includes/session.php';
require_once '../includes/functions.php';
require_once '../config/database.php';

redirectIfNotAdmin();

$message = '';
$error = '';

$genres = $pdo->query("SELECT DISTINCT genre FROM books WHERE genre IS NOT NULL ORDER BY genre")->fetchAll(PDO::FETCH_COLUMN);

if (isset($_GET['delete'])) {
    $id = (int)$_GET['delete'];
    
    $stmt = $pdo->prepare("
        SELECT COUNT(*) as count 
        FROM book_loans 
        WHERE book_id = ? AND status = 'active'
    ");
    $stmt->execute([$id]);
    $active_loans = $stmt->fetch()['count'];
    
    if ($active_loans > 0) {
        $error = 'Нельзя удалить книгу, так как есть выданные экземпляры';
    } else {
        try {
            $pdo->beginTransaction();
            
            $stmt = $pdo->prepare("DELETE FROM book_requests WHERE book_id = ?");
            $stmt->execute([$id]);
            
            $stmt = $pdo->prepare("DELETE FROM books WHERE id = ?");
            $stmt->execute([$id]);
            
            $pdo->commit();
            $message = 'Книга успешно удалена';
        } catch (PDOException $e) {
            $pdo->rollBack();
            $error = 'Ошибка при удалении книги';
        }
    }
}

if (isset($_POST['bulk_action']) && isset($_POST['selected_books'])) {
    $action = $_POST['bulk_action'];
    $selected = $_POST['selected_books'];
    
    if (!empty($selected)) {
        $ids = implode(',', array_map('intval', $selected));
        
        switch ($action) {
            case 'delete':
                $stmt = $pdo->query("
                    SELECT COUNT(*) as count 
                    FROM book_loans 
                    WHERE book_id IN ($ids) AND status = 'active'
                ");
                $active = $stmt->fetch()['count'];
                
                if ($active > 0) {
                    $error = 'Нельзя удалить книги с активными выдачами';
                } else {
                    $pdo->query("DELETE FROM book_requests WHERE book_id IN ($ids)");
                    $pdo->query("DELETE FROM books WHERE id IN ($ids)");
                    $message = 'Выбранные книги успешно удалены';
                }
                break;
                
            case 'increase':
                $pdo->query("UPDATE books SET quantity = quantity + 1, available_quantity = available_quantity + 1 WHERE id IN ($ids)");
                $message = 'Количество увеличено на 1 для выбранных книг';
                break;
        }
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_book'])) {
    $id = (int)$_POST['book_id'];
    $title = trim($_POST['title']);
    $author = trim($_POST['author']);
    $isbn = trim($_POST['isbn']);
    $genre = trim($_POST['genre']);
    $description = trim($_POST['description']);
    $year = !empty($_POST['year']) ? (int)$_POST['year'] : null;
    $quantity = (int)$_POST['quantity'];
    
    $stmt = $pdo->prepare("SELECT available_quantity FROM books WHERE id = ?");
    $stmt->execute([$id]);
    $current = $stmt->fetch();
    
    $diff = $quantity - ($_POST['old_quantity'] ?? 0);
    $new_available = $current['available_quantity'] + $diff;
    
    if ($new_available < 0) {
        $error = 'Нельзя уменьшить количество меньше, чем количество выданных экземпляров';
    } else {
        try {
            $stmt = $pdo->prepare("
                UPDATE books 
                SET title = ?, author = ?, isbn = ?, genre = ?, 
                    description = ?, year = ?, quantity = ?, available_quantity = ?
                WHERE id = ?
            ");
            $stmt->execute([$title, $author, $isbn, $genre, $description, $year, $quantity, $new_available, $id]);
            $message = 'Книга успешно обновлена';
        } catch (PDOException $e) {
            $error = 'Ошибка при обновлении книги';
        }
    }
}

$books = $pdo->query("
    SELECT b.*, 
           (SELECT COUNT(*) FROM book_loans WHERE book_id = b.id AND status = 'active') as active_loans,
           (SELECT COUNT(*) FROM book_requests WHERE book_id = b.id AND status = 'pending') as pending_requests,
           (SELECT COUNT(*) FROM book_loans WHERE book_id = b.id) as total_loans
    FROM books b
    ORDER BY 
        CASE WHEN (SELECT COUNT(*) FROM book_loans WHERE book_id = b.id AND status = 'active') > 0 THEN 0 ELSE 1 END,
        b.title
")->fetchAll();

$edit_book = null;
if (isset($_GET['edit'])) {
    $stmt = $pdo->prepare("SELECT * FROM books WHERE id = ?");
    $stmt->execute([$_GET['edit']]);
    $edit_book = $stmt->fetch();
}

$total_books = count($books);
$total_available = array_sum(array_column($books, 'available_quantity'));
$total_loaned = array_sum(array_column($books, 'active_loans'));
$out_of_stock = count(array_filter($books, function($b) { return $b['available_quantity'] == 0; }));
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Управление книгами - Bibliotech</title>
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
                    <li><a href="manage_books.php" style="color: var(--primary);">📚 Книги</a></li>
                    <li><a href="manage_users.php">👥 Читатели</a></li>
                    <li><a href="add_book.php">➕ Добавить</a></li>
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
            <span style="color: var(--dark);">Управление книгами</span>
        </div>

        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 2rem; flex-wrap: wrap; gap: 1rem;">
            <div style="display: flex; align-items: center; gap: 1rem;">
                <div style="width: 60px; height: 60px; background: linear-gradient(135deg, var(--primary), var(--primary-dark)); border-radius: 50%; display: flex; align-items: center; justify-content: center;">
                    <span style="font-size: 2rem; color: white;">📚</span>
                </div>
                <div>
                    <h1 style="font-size: 2rem; color: var(--dark); margin-bottom: 0.5rem;">Управление книгами</h1>
                    <p style="color: var(--gray);">Всего книг: <?php echo $total_books; ?></p>
                </div>
            </div>
            <a href="add_book.php" class="btn-primary" style="display: flex; align-items: center; gap: 0.5rem;">
                <span>➕</span> Добавить книгу
            </a>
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
                <h3>Всего книг</h3>
                <div class="stat-number"><?php echo $total_books; ?></div>
            </div>
            <div class="stat-card">
                <div style="font-size: 2rem; margin-bottom: 0.5rem;">✅</div>
                <h3>Доступно</h3>
                <div class="stat-number"><?php echo $total_available; ?></div>
            </div>
            <div class="stat-card">
                <div style="font-size: 2rem; margin-bottom: 0.5rem;">📖</div>
                <h3>На руках</h3>
                <div class="stat-number"><?php echo $total_loaned; ?></div>
            </div>
            <div class="stat-card <?php echo $out_of_stock > 0 ? 'warning' : ''; ?>">
                <div style="font-size: 2rem; margin-bottom: 0.5rem;">⚠️</div>
                <h3>Нет в наличии</h3>
                <div class="stat-number"><?php echo $out_of_stock; ?></div>
            </div>
        </div>

        <div class="card" style="margin-bottom: 2rem;">
            <div style="display: flex; gap: 1rem; flex-wrap: wrap; align-items: center;">
                <div style="flex: 1; min-width: 250px;">
                    <input 
                        type="text" 
                        id="searchBooks" 
                        placeholder="🔍 Поиск по названию или автору..." 
                        class="form-control"
                    >
                </div>
                <select id="filterGenre" class="form-control" style="width: auto;">
                    <option value="">Все жанры</option>
                    <?php foreach ($genres as $genre): ?>
                        <option value="<?php echo htmlspecialchars($genre); ?>">
                            <?php echo htmlspecialchars($genre); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <select id="filterStatus" class="form-control" style="width: auto;">
                    <option value="">Все книги</option>
                    <option value="available">В наличии</option>
                    <option value="loaned">На руках</option>
                    <option value="out">Нет в наличии</option>
                </select>
                <button class="btn-secondary" onclick="resetFilters()">Сбросить</button>
            </div>
        </div>

        <?php if ($edit_book): ?>
        <div class="card" style="margin-bottom: 2rem; border: 2px solid var(--primary);">
            <div style="display: flex; align-items: center; gap: 0.5rem; margin-bottom: 1.5rem;">
                <span style="font-size: 1.5rem;">✏️</span>
                <h2 style="font-size: 1.3rem; margin: 0;">Редактирование книги</h2>
            </div>
            
            <form method="POST" class="book-form" style="max-width: 600px; margin: 0 auto;">
                <input type="hidden" name="book_id" value="<?php echo $edit_book['id']; ?>">
                <input type="hidden" name="old_quantity" value="<?php echo $edit_book['quantity']; ?>">
                
                <div class="form-group">
                    <label for="edit_title">📝 Название *</label>
                    <input type="text" id="edit_title" name="title" 
                           value="<?php echo htmlspecialchars($edit_book['title']); ?>" required>
                </div>
                
                <div class="form-group">
                    <label for="edit_author">✍️ Автор *</label>
                    <input type="text" id="edit_author" name="author" 
                           value="<?php echo htmlspecialchars($edit_book['author']); ?>" required>
                </div>
                
                <div class="form-group">
                    <label for="edit_isbn">🔢 ISBN</label>
                    <input type="text" id="edit_isbn" name="isbn" 
                           value="<?php echo htmlspecialchars($edit_book['isbn']); ?>"
                           placeholder="978-5-699-12014-7">
                </div>
                
                <div class="form-group">
                    <label for="edit_genre">🏷️ Жанр</label>
                    <input type="text" id="edit_genre" name="genre" 
                           value="<?php echo htmlspecialchars($edit_book['genre']); ?>"
                           list="genres-list">
                    <datalist id="genres-list">
                        <?php foreach ($genres as $genre): ?>
                            <option value="<?php echo htmlspecialchars($genre); ?>">
                        <?php endforeach; ?>
                    </datalist>
                </div>
                
                <div class="form-group">
                    <label for="edit_year">📅 Год</label>
                    <input type="number" id="edit_year" name="year" 
                           value="<?php echo $edit_book['year']; ?>"
                           min="1000" max="<?php echo date('Y'); ?>">
                </div>
                
                <div class="form-group">
                    <label for="edit_quantity">📦 Количество *</label>
                    <input type="number" id="edit_quantity" name="quantity" 
                           value="<?php echo $edit_book['quantity']; ?>" min="1" required>
                    <small style="color: var(--gray);">
                        Доступно сейчас: <?php echo $edit_book['available_quantity']; ?> | 
                        Выдано: <?php echo $edit_book['quantity'] - $edit_book['available_quantity']; ?>
                    </small>
                </div>
                
                <div class="form-group">
                    <label for="edit_description">📄 Описание</label>
                    <textarea id="edit_description" name="description" rows="4"><?php 
                        echo htmlspecialchars($edit_book['description']); 
                    ?></textarea>
                    <small style="color: var(--gray);">
                        Осталось символов: <span id="editCharCount"><?php echo strlen($edit_book['description'] ?? ''); ?></span>/2000
                    </small>
                </div>
                
                <div class="form-actions">
                    <button type="submit" name="update_book" class="btn-primary" style="flex: 2;">
                        💾 Сохранить изменения
                    </button>
                    <a href="manage_books.php" class="btn-secondary" style="flex: 1;">
                        ✖️ Отмена
                    </a>
                </div>
            </form>
        </div>
        
        <script>
        const editDesc = document.getElementById('edit_description');
        const editCharCount = document.getElementById('editCharCount');
        if (editDesc && editCharCount) {
            editDesc.addEventListener('input', function() {
                editCharCount.textContent = this.value.length;
            });
        }
        </script>
        <?php endif; ?>
        
        <div style="margin-bottom: 1rem; display: flex; gap: 1rem; align-items: center;">
            <select id="bulkAction" class="form-control" style="width: auto;">
                <option value="">Массовые действия</option>
                <option value="delete">Удалить выбранные</option>
                <option value="increase">Увеличить количество на 1</option>
            </select>
            <button class="btn-secondary" onclick="bulkAction()">Применить</button>
            <span style="color: var(--gray);" id="selectedCount">Выбрано: 0</span>
        </div>
        
        <div class="table-responsive">
            <table class="table" id="booksTable">
                <thead>
                    <tr>
                        <th style="width: 30px;">
                            <input type="checkbox" id="selectAll" onclick="toggleAll()">
                        </th>
                        <th>ID</th>
                        <th>Название</th>
                        <th>Автор</th>
                        <th>Жанр</th>
                        <th>Год</th>
                        <th>Всего</th>
                        <th>Доступно</th>
                        <th>Выдано</th>
                        <th>Заявки</th>
                        <th>Статус</th>
                        <th>Действия</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($books)): ?>
                        <tr>
                            <td colspan="12" style="text-align: center; padding: 3rem;">
                                <div style="font-size: 4rem; margin-bottom: 1rem;">📚</div>
                                <h3 style="color: var(--dark); margin-bottom: 1rem;">В библиотеке нет книг</h3>
                                <a href="add_book.php" class="btn-primary">Добавить первую книгу</a>
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($books as $book): 
                            $status = $book['available_quantity'] > 0 ? 'available' : 'out';
                            $status_text = $book['available_quantity'] > 0 ? 'В наличии' : 'Нет в наличии';
                            $status_color = $book['available_quantity'] > 0 ? 'var(--success)' : 'var(--danger)';
                        ?>
                        <tr data-title="<?php echo strtolower($book['title']); ?>" 
                            data-author="<?php echo strtolower($book['author']); ?>"
                            data-genre="<?php echo strtolower($book['genre']); ?>"
                            data-status="<?php echo $status; ?>">
                            <td>
                                <input type="checkbox" class="book-checkbox" value="<?php echo $book['id']; ?>">
                            </td>
                            <td><span class="badge" style="background: var(--primary);">#<?php echo $book['id']; ?></span></td>
                            <td>
                                <strong><?php echo htmlspecialchars($book['title']); ?></strong>
                                <?php if ($book['pending_requests'] > 0): ?>
                                    <span class="badge" style="background: var(--warning); margin-left: 0.5rem;">
                                        📨 <?php echo $book['pending_requests']; ?>
                                    </span>
                                <?php endif; ?>
                            </td>
                            <td><?php echo htmlspecialchars($book['author']); ?></td>
                            <td><?php echo htmlspecialchars($book['genre'] ?: '-'); ?></td>
                            <td><?php echo $book['year'] ?: '-'; ?></td>
                            <td><?php echo $book['quantity']; ?></td>
                            <td>
                                <span style="color: <?php echo $book['available_quantity'] > 0 ? 'var(--success)' : 'var(--danger)'; ?>; font-weight: 600;">
                                    <?php echo $book['available_quantity']; ?>
                                </span>
                            </td>
                            <td><?php echo $book['active_loans']; ?></td>
                            <td>
                                <?php if ($book['pending_requests'] > 0): ?>
                                    <span class="badge" style="background: var(--warning);">
                                        <?php echo $book['pending_requests']; ?>
                                    </span>
                                <?php else: ?>
                                    <span style="color: var(--gray);">0</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <span class="badge" style="background: <?php echo $status_color; ?>;">
                                    <?php echo $status_text; ?>
                                </span>
                            </td>
                            <td class="actions">
                                <a href="?edit=<?php echo $book['id']; ?>" class="btn-small btn-primary" title="Редактировать">
                                    ✏️
                                </a>
                                <?php if ($book['active_loans'] == 0): ?>
                                    <a href="?delete=<?php echo $book['id']; ?>" 
                                       class="btn-small btn-danger"
                                       title="Удалить"
                                       onclick="return confirm('Вы уверены, что хотите удалить книгу?')">
                                        🗑️
                                    </a>
                                <?php else: ?>
                                    <span class="btn-small btn-secondary disabled" 
                                          title="Нельзя удалить, есть выданные экземпляры">
                                        🗑️
                                    </span>
                                <?php endif; ?>
                                <a href="../catalog.php?search=<?php echo urlencode($book['title']); ?>" 
                                   class="btn-small btn-secondary" 
                                   title="Просмотр в каталоге"
                                   target="_blank">
                                    👁️
                                </a>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <div style="margin-top: 2rem; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 1rem;">
            <div style="color: var(--gray);">
                Показано записей: <strong><?php echo count($books); ?></strong>
            </div>
            <div>
                <a href="add_book.php" class="btn-primary" style="display: inline-flex; align-items: center; gap: 0.5rem;">
                    <span>➕</span> Добавить книгу
                </a>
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
    function filterTable() {
        const searchText = document.getElementById('searchBooks')?.value.toLowerCase() || '';
        const filterGenre = document.getElementById('filterGenre')?.value.toLowerCase() || '';
        const filterStatus = document.getElementById('filterStatus')?.value || '';
        const rows = document.querySelectorAll('#booksTable tbody tr');
        let visibleCount = 0;
        
        rows.forEach(row => {
            if (row.children.length <= 1) return;
            
            const title = row.dataset.title || '';
            const author = row.dataset.author || '';
            const genre = row.dataset.genre || '';
            const status = row.dataset.status || '';
            
            const matchesSearch = searchText === '' || 
                                 title.includes(searchText) || 
                                 author.includes(searchText);
            const matchesGenre = filterGenre === '' || genre === filterGenre;
            const matchesStatus = filterStatus === '' || status === filterStatus;
            
            if (matchesSearch && matchesGenre && matchesStatus) {
                row.style.display = '';
                visibleCount++;
            } else {
                row.style.display = 'none';
            }
        });
        
        updateNoResultsMessage(visibleCount);
    }
    
    function updateNoResultsMessage(visibleCount) {
        const existingMessage = document.getElementById('noResultsMessage');
        if (existingMessage) existingMessage.remove();
        
        if (visibleCount === 0) {
            const tbody = document.querySelector('#booksTable tbody');
            const messageRow = document.createElement('tr');
            messageRow.id = 'noResultsMessage';
            messageRow.innerHTML = `
                <td colspan="12" style="text-align: center; padding: 3rem;">
                    <div style="font-size: 3rem; margin-bottom: 1rem;">🔍</div>
                    <h3 style="color: var(--dark); margin-bottom: 0.5rem;">Ничего не найдено</h3>
                    <p style="color: var(--gray);">Попробуйте изменить параметры поиска</p>
                </td>
            `;
            tbody.appendChild(messageRow);
        }
    }
    
    function resetFilters() {
        document.getElementById('searchBooks').value = '';
        document.getElementById('filterGenre').value = '';
        document.getElementById('filterStatus').value = '';
        filterTable();
    }
    
    function toggleAll() {
        const checkboxes = document.querySelectorAll('.book-checkbox');
        const selectAll = document.getElementById('selectAll');
        checkboxes.forEach(cb => cb.checked = selectAll.checked);
        updateSelectedCount();
    }
    
    function updateSelectedCount() {
        const selected = document.querySelectorAll('.book-checkbox:checked').length;
        document.getElementById('selectedCount').textContent = `Выбрано: ${selected}`;
    }
    
    function bulkAction() {
        const action = document.getElementById('bulkAction').value;
        const selected = Array.from(document.querySelectorAll('.book-checkbox:checked'))
                              .map(cb => cb.value);
        
        if (!action) {
            alert('Выберите действие');
            return;
        }
        
        if (selected.length === 0) {
            alert('Выберите книги');
            return;
        }
        
        if (action === 'delete') {
            if (!confirm(`Вы уверены, что хотите удалить ${selected.length} книг?`)) {
                return;
            }
        }
        
        const form = document.createElement('form');
        form.method = 'POST';
        form.innerHTML = `
            <input type="hidden" name="bulk_action" value="${action}">
            ${selected.map(id => `<input type="hidden" name="selected_books[]" value="${id}">`).join('')}
        `;
        document.body.appendChild(form);
        form.submit();
    }
    
    document.addEventListener('DOMContentLoaded', function() {
        document.getElementById('searchBooks')?.addEventListener('input', filterTable);
        document.getElementById('filterGenre')?.addEventListener('change', filterTable);
        document.getElementById('filterStatus')?.addEventListener('change', filterTable);
        
        document.querySelectorAll('.book-checkbox').forEach(cb => {
            cb.addEventListener('change', updateSelectedCount);
        });
        
        filterTable();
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