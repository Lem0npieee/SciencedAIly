<?php
// 获取用户阅读统计数据API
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
    
    // 先从client_action数据库获取用户浏览的文章ID列表
    $userActionsSql = "SELECT DISTINCT article_id FROM user_actions WHERE user_id = ?";
    $stmt = $actionConn->prepare($userActionsSql);
    if (!$stmt) {
        throw new Exception('用户行为SQL准备失败: ' . $actionConn->error);
    }
    
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    $articleIds = [];
    while ($row = $result->fetch_assoc()) {
        $articleIds[] = (int)$row['article_id'];
    }
    $stmt->close();
    
    // 如果没有浏览记录，返回空数据
    if (empty($articleIds)) {
        echo json_encode([
            'success' => true,
            'data' => [
                'category_stats' => [],
                'activity_stats' => [],
                'total_stats' => [
                    'total_views' => 0,
                    'unique_articles' => 0,
                    'week_views' => 0,
                    'today_views' => 0
                ]
            ]
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }
    
    // 从article数据库获取文章分类信息
    $placeholders = str_repeat('?,', count($articleIds) - 1) . '?';
    $categorySql = "SELECT category, COUNT(*) as count FROM articles WHERE id IN ($placeholders) AND category IS NOT NULL AND category != '' GROUP BY category ORDER BY count DESC";
    
    $categoryStmt = $articleConn->prepare($categorySql);
    if (!$categoryStmt) {
        throw new Exception('分类统计SQL准备失败: ' . $articleConn->error);
    }
    
    $types = str_repeat('i', count($articleIds));
    $categoryStmt->bind_param($types, ...$articleIds);
    $categoryStmt->execute();
    $categoryResult = $categoryStmt->get_result();
    
    $categoryStats = [];
    while ($row = $categoryResult->fetch_assoc()) {
        $categoryStats[] = [
            'category' => $row['category'],
            'count' => (int)$row['count']
        ];
    }
    $categoryStmt->close();
    
    // 获取用户最近7天的真实浏览活跃度数据
    $activitySql = "
        SELECT 
            DATE(created_at) as date,
            COUNT(*) as view_count
        FROM user_actions 
        WHERE user_id = ? 
        AND created_at >= DATE_SUB(CURDATE(), INTERVAL 7 DAY)
        GROUP BY DATE(created_at)
        ORDER BY date ASC
    ";
    
    $activityStmt = $actionConn->prepare($activitySql);
    if (!$activityStmt) {
        throw new Exception('活跃度统计SQL准备失败: ' . $actionConn->error);
    }
    
    $activityStmt->bind_param("i", $user_id);
    $activityStmt->execute();
    $activityResult = $activityStmt->get_result();
    
    // 获取数据库中的活跃度数据
    $dbActivityData = [];
    while ($row = $activityResult->fetch_assoc()) {
        $dbActivityData[$row['date']] = (int)$row['view_count'];
    }
    $activityStmt->close();
    
    // 生成最近7天的完整活跃度数据（包括没有浏览记录的日期）
    $activityStats = [];
    $today = new DateTime();
    
    for ($i = 6; $i >= 0; $i--) {
        $date = clone $today;
        $date->sub(new DateInterval("P{$i}D"));
        $dateStr = $date->format('Y-m-d');
        $dateLabel = $date->format('m-d');
        
        // 从数据库数据中获取该日期的浏览次数，如果没有则为0
        $viewCount = isset($dbActivityData[$dateStr]) ? $dbActivityData[$dateStr] : 0;
        
        $activityStats[] = [
            'date_label' => $dateLabel,
            'view_count' => $viewCount
        ];
    }
    // 获取总体统计数据
    $totalStatsSql = "
        SELECT 
            COUNT(*) as total_views,
            COUNT(DISTINCT article_id) as unique_articles,
            COUNT(CASE WHEN created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY) THEN 1 END) as week_views,
            COUNT(CASE WHEN DATE(created_at) = CURDATE() THEN 1 END) as today_views
        FROM user_actions 
        WHERE user_id = ?
    ";
    
    $totalStmt = $actionConn->prepare($totalStatsSql);
    if (!$totalStmt) {
        throw new Exception('总体统计SQL准备失败: ' . $actionConn->error);
    }
    
    $totalStmt->bind_param("i", $user_id);
    $totalStmt->execute();
    $totalResult = $totalStmt->get_result();
    $totalStats = $totalResult->fetch_assoc();
    $totalStmt->close();
    // 返回统计数据
    echo json_encode([
        'success' => true,
        'data' => [
            'category_stats' => $categoryStats,
            'activity_stats' => $activityStats,
            'total_stats' => [
                'total_views' => (int)$totalStats['total_views'],
                'unique_articles' => (int)$totalStats['unique_articles'],
                'week_views' => (int)$totalStats['week_views'],
                'today_views' => (int)$totalStats['today_views']
            ]
        ]
    ], JSON_UNESCAPED_UNICODE);
    
    $actionConn->close();
    $articleConn->close();
    
} catch (Exception $e) {
    error_log('get_reading_stats.php Error: ' . $e->getMessage());
    
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage()
    ], JSON_UNESCAPED_UNICODE);
}
?>
