<?php
require_once __DIR__ . '/../config/database.php';

function getOverdueBooksCount($user_id, $pdo) {
    $stmt = $pdo->prepare("
        SELECT COUNT(*) as count 
        FROM book_loans 
        WHERE user_id = ? 
        AND status = 'active' 
        AND due_date < CURDATE()
    ");
    $stmt->execute([$user_id]);
    $result = $stmt->fetch();
    return $result['count'];
}

function getBooks($pdo, $search = '', $genre = '', $year = '') {
    $sql = "SELECT * FROM books WHERE 1=1";
    $params = [];
    
    if (!empty($search)) {
        $sql .= " AND (title LIKE ? OR author LIKE ? OR isbn LIKE ?)";
        $searchTerm = "%$search%";
        $params[] = $searchTerm;
        $params[] = $searchTerm;
        $params[] = $searchTerm;
    }
    
    if (!empty($genre)) {
        $sql .= " AND genre = ?";
        $params[] = $genre;
    }
    
    if (!empty($year)) {
        $sql .= " AND year = ?";
        $params[] = $year;
    }
    
    $sql .= " ORDER BY title";
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetchAll();
}

function requestBook($book_id, $user_id, $pdo) {
    try {
        $pdo->beginTransaction();
        
        // Проверяем, есть ли уже активная заявка
        $stmt = $pdo->prepare("
            SELECT id FROM book_requests 
            WHERE book_id = ? AND user_id = ? AND status = 'pending'
        ");
        $stmt->execute([$book_id, $user_id]);
        
        if ($stmt->fetch()) {
            return ['success' => false, 'message' => 'У вас уже есть активная заявка на эту книгу'];
        }
        
        // Создаем новую заявку
        $stmt = $pdo->prepare("
            INSERT INTO book_requests (book_id, user_id) 
            VALUES (?, ?)
        ");
        $stmt->execute([$book_id, $user_id]);
        
        $pdo->commit();
        return ['success' => true, 'message' => 'Заявка успешно отправлена'];
        
    } catch (Exception $e) {
        $pdo->rollBack();
        return ['success' => false, 'message' => 'Ошибка при создании заявки'];
    }
}
?>