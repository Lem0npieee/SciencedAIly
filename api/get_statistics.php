<?php
require_once '../config/database.php';

header('Content-Type: application/json');

try {
    // 获取文章统计
    $articleConn = DatabaseManager::getConnection('article');
    $articleResult = $articleConn->query("SELECT COUNT(*) as count FROM articles");
    $articleCount = 0;
    if ($articleResult) {
        $articleCount = $articleResult->fetch_assoc()['count'];
    }
    
    // 获取用户统计
    $clientConn = DatabaseManager::getConnection('client');
    $userResult = $clientConn->query("SELECT COUNT(*) as count FROM users");
    $userCount = 0;
    if ($userResult) {
        $userCount = $userResult->fetch_assoc()['count'];
    }
    
    // 获取分类统计
    $categoryConn = DatabaseManager::getConnection('category');
    $categoryResult = $categoryConn->query("SELECT COUNT(*) as count FROM categories");
    $categoryCount = 0;
    if ($categoryResult) {
        $categoryCount = $categoryResult->fetch_assoc()['count'];
    }
    
    echo json_encode([
        'articles' => intval($articleCount),
        'users' => intval($userCount),
        'categories' => intval($categoryCount)
    ]);
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'error' => $e->getMessage(),
        'articles' => 0,
        'users' => 0,
        'categories' => 0
    ]);
}
?>
