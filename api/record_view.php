<?php
session_start();
require_once '../config/database.php';

header('Content-Type: application/json');

// 检查登录状态
if (!isset($_SESSION['user_id'])) {
    echo json_encode(['error' => '请先登录']);
    exit;
}

$input = json_decode(file_get_contents('php://input'), true);
$articleId = intval($input['article_id'] ?? 0);
$userId = $_SESSION['user_id'];

if (!$articleId) {
    echo json_encode(['error' => '无效的文章ID']);
    exit;
}

try {
    $actionConn = DatabaseManager::getConnection('action');
    $articleConn = DatabaseManager::getConnection('article');
    
    // 记录浏览行为
    $insertSql = "INSERT INTO user_actions (user_id, article_id, action_type) VALUES (?, ?, 'view')";
    $insertStmt = $actionConn->prepare($insertSql);
    $insertStmt->bind_param('ii', $userId, $articleId);
    $insertStmt->execute();
    $insertStmt->close();
    
    // 增加文章浏览数并更新热度分数
    $updateSql = "UPDATE articles SET views_count = views_count + 1, daily_views = daily_views + 1, hot_score = (likes_count * 3 + collections_count * 5 + (views_count + 1) * 0.1) WHERE id = ?";
    $updateStmt = $articleConn->prepare($updateSql);
    $updateStmt->bind_param('i', $articleId);
    $updateStmt->execute();
    $updateStmt->close();
    
    // 获取更新后的浏览量
    $selectSql = "SELECT views_count FROM articles WHERE id = ?";
    $selectStmt = $articleConn->prepare($selectSql);
    $selectStmt->bind_param('i', $articleId);
    $selectStmt->execute();
    $result = $selectStmt->get_result();
    $article = $result->fetch_assoc();
    $selectStmt->close();
    
    $actionConn->close();
    $articleConn->close();
    
    echo json_encode([
        'success' => true,
        'new_views_count' => intval($article['views_count'])
    ]);
    
} catch (Exception $e) {
    echo json_encode(['error' => $e->getMessage()]);
}
?>
