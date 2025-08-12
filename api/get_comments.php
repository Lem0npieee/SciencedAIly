<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET');
header('Access-Control-Allow-Headers: Content-Type');

require_once '../config/database.php';

try {
    if (!isset($_GET['article_id'])) {
        throw new Exception('缺少文章ID参数');
    }
    
    $article_id = intval($_GET['article_id']);
    $page = isset($_GET['page']) ? intval($_GET['page']) : 1;
    $limit = 10; // 每页评论数
    $offset = ($page - 1) * $limit;
    
    if ($article_id <= 0) {
        throw new Exception('无效的文章ID');
    }
    
    $db = new DatabaseManager();
    $actionConn = $db->getConnection('action');
    $clientConn = $db->getConnection('client');
    
    // 获取评论总数
    $stmt = $actionConn->prepare("SELECT COUNT(*) as total FROM comments WHERE article_id = ?");
    $stmt->bind_param("i", $article_id);
    $stmt->execute();
    $total_result = $stmt->get_result();
    $total = $total_result->fetch_assoc()['total'];
    $stmt->close();
    
    // 获取评论列表（不包含用户名）
    $stmt = $actionConn->prepare("
        SELECT 
            c.*,
            (SELECT COUNT(*) FROM comment_likes cl WHERE cl.comment_id = c.id) as likes
        FROM comments c 
        WHERE c.article_id = ? 
        ORDER BY c.created_at DESC 
        LIMIT ? OFFSET ?
    ");
    
    $stmt->bind_param("iii", $article_id, $limit, $offset);
    $stmt->execute();
    $result = $stmt->get_result();
    
    $comments = [];
    while ($row = $result->fetch_assoc()) {
        $row['likes'] = intval($row['likes']);
        
        // 单独查询用户名
        $userStmt = $clientConn->prepare("SELECT username FROM users WHERE id = ?");
        $userStmt->bind_param("i", $row['user_id']);
        $userStmt->execute();
        $userResult = $userStmt->get_result();
        if ($userResult->num_rows > 0) {
            $row['username'] = $userResult->fetch_assoc()['username'];
        } else {
            $row['username'] = '未知用户';
        }
        $userStmt->close();
        
        $comments[] = $row;
    }
    
    $stmt->close();
    $actionConn->close();
    $clientConn->close();
    
    $has_more = ($offset + $limit) < $total;
    
    echo json_encode([
        'success' => true,
        'comments' => $comments,
        'total' => intval($total),
        'has_more' => $has_more,
        'current_page' => $page
    ]);
    
} catch (Exception $e) {
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
}
?>
