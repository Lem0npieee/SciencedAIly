<?php
// 获取用户阅读历史API
session_start();
require_once '../config/database.php';

header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET');
header('Access-Control-Allow-Headers: Content-Type');

// 检查用户是否登录
if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['error' => '请先登录'], JSON_UNESCAPED_UNICODE);
    exit;
}

try {
    $actionConn = DatabaseManager::getConnection('action');
    $articleConn = DatabaseManager::getConnection('article');
    $user_id = $_SESSION['user_id'];
    
    // 检查数据库连接
    if (!$actionConn || !$articleConn) {
        throw new Exception('数据库连接失败');
    }
    
    // 获取用户浏览的文章ID（按浏览顺序，最新的在前）
    $historySql = "SELECT article_id, COUNT(*) as view_count FROM user_actions WHERE user_id = ? GROUP BY article_id ORDER BY MAX(id) DESC LIMIT 20";
    $stmt = $actionConn->prepare($historySql);
    if (!$stmt) {
        throw new Exception('历史记录SQL准备失败: ' . $actionConn->error);
    }
    
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    $historyData = [];
    $articleIds = [];
    
    while ($row = $result->fetch_assoc()) {
        $historyData[$row['article_id']] = [
            'view_count' => (int)$row['view_count']
        ];
        $articleIds[] = (int)$row['article_id'];
    }
    $stmt->close();
    
    // 如果没有浏览历史，返回空数组
    if (empty($articleIds)) {
        echo json_encode([
            'success' => true,
            'history' => [],
            'total' => 0
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }
    
    // 从文章数据库获取文章详细信息
    $placeholders = str_repeat('?,', count($articleIds) - 1) . '?';
    $articleSql = "SELECT id, title, abstract, category, publication_date FROM articles WHERE id IN ($placeholders)";
    
    $articleStmt = $articleConn->prepare($articleSql);
    if (!$articleStmt) {
        throw new Exception('文章信息SQL准备失败: ' . $articleConn->error);
    }
    
    $types = str_repeat('i', count($articleIds));
    $articleStmt->bind_param($types, ...$articleIds);
    $articleStmt->execute();
    $articleResult = $articleStmt->get_result();
    
    $history = [];
    while ($row = $articleResult->fetch_assoc()) {
        $articleId = $row['id'];
        $history[] = [
            'id' => (int)$articleId,
            'title' => $row['title'],
            'abstract' => $row['abstract'] ?: '暂无摘要',
            'category' => $row['category'] ?: '未分类',
            'publish_date' => $row['publication_date'], // 使用正确的字段名
            'view_count' => $historyData[$articleId]['view_count']
        ];
    }
    $articleStmt->close();
    
    // 按照浏览顺序重新排序（保持原始顺序）
    $orderedHistory = [];
    foreach ($articleIds as $articleId) {
        foreach ($history as $article) {
            if ($article['id'] == $articleId) {
                $orderedHistory[] = $article;
                break;
            }
        }
    }
    
    echo json_encode([
        'success' => true,
        'history' => $orderedHistory,
        'total' => count($orderedHistory)
    ], JSON_UNESCAPED_UNICODE);
    
    $actionConn->close();
    $articleConn->close();
    
} catch (Exception $e) {
    error_log('get_user_history.php Error: ' . $e->getMessage());
    
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage()
    ], JSON_UNESCAPED_UNICODE);
}
?>
