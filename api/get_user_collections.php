<?php
// 获取用户收藏文章API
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
    
    // 首先检查数据库连接
    if (!$actionConn || !$articleConn) {
        throw new Exception('数据库连接失败');
    }
    
    // 分析用户的收藏动作，获取最终收藏状态
    // 先使用简单的方法：直接从user_collections表获取
    $sql = "SELECT article_id FROM user_collections WHERE user_id = ? ORDER BY created_at DESC";
    
    $stmt = $actionConn->prepare($sql);
    if (!$stmt) {
        throw new Exception('SQL准备失败: ' . $actionConn->error);
    }
    
    $stmt->bind_param("i", $user_id);
    if (!$stmt->execute()) {
        throw new Exception('SQL执行失败: ' . $stmt->error);
    }
    
    $result = $stmt->get_result();
    
    $collectedArticleIds = [];
    while ($row = $result->fetch_assoc()) {
        $collectedArticleIds[] = (int)$row['article_id'];
    }
    $stmt->close();
    
    // 如果没有收藏的文章，返回空数组
    if (empty($collectedArticleIds)) {
        echo json_encode([
            'success' => true,
            'collections' => [],
            'total' => 0
        ], JSON_UNESCAPED_UNICODE);
        $actionConn->close();
        exit;
    }
    
    // 获取收藏文章的详细信息 - 使用简单的方式
    $articleIds = implode(',', $collectedArticleIds);
    
    $articleSql = "SELECT id, title, abstract, category, views_count, likes_count, collections_count, publication_date, created_at FROM articles WHERE id IN ({$articleIds}) ORDER BY publication_date DESC";
    
    $articleResult = $articleConn->query($articleSql);
    if (!$articleResult) {
        throw new Exception('文章查询失败: ' . $articleConn->error);
    }
    
    $collections = [];
    while ($article = $articleResult->fetch_assoc()) {
        $collections[] = [
            'id' => (int)$article['id'],
            'title' => $article['title'] ?: '无标题',
            'summary' => $article['abstract'] ?: '暂无摘要', // 使用abstract字段作为summary
            'category' => $article['category'] ?: '未分类',
            'views_count' => (int)$article['views_count'],
            'likes_count' => (int)$article['likes_count'],
            'collections_count' => (int)$article['collections_count'],
            'publish_date' => $article['publication_date'], // 使用publication_date字段
            'created_at' => $article['created_at']
        ];
    }
    
    // 返回收藏文章列表
    echo json_encode([
        'success' => true,
        'collections' => $collections,
        'total' => count($collections)
    ], JSON_UNESCAPED_UNICODE);
    
    $actionConn->close();
    $articleConn->close();
    
} catch (Exception $e) {
    // 记录详细错误信息
    error_log('get_user_collections.php Error: ' . $e->getMessage() . ' at ' . $e->getFile() . ':' . $e->getLine());
    
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage(),
        'debug_info' => [
            'user_id' => $_SESSION['user_id'] ?? 'not_set',
            'timestamp' => date('Y-m-d H:i:s'),
            'line' => $e->getLine(),
            'file' => basename($e->getFile())
        ]
    ], JSON_UNESCAPED_UNICODE);
}
?>
