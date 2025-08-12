<?php
// 简化版收藏文章API用于调试
session_start();
require_once '../config/database.php';

header('Content-Type: application/json; charset=utf-8');

// 输出调试信息
$debug = [];

// 检查用户登录状态
if (!isset($_SESSION['user_id'])) {
    echo json_encode([
        'success' => false,
        'error' => '请先登录',
        'debug' => ['session' => 'no user_id in session']
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

$debug['user_id'] = $_SESSION['user_id'];

try {
    // 测试数据库连接
    $actionConn = DatabaseManager::getConnection('action');
    $debug['action_db'] = $actionConn ? 'connected' : 'failed';
    
    if (!$actionConn) {
        throw new Exception('无法连接到action数据库');
    }
    
    // 简单查询收藏数量
    $user_id = $_SESSION['user_id'];
    $stmt = $actionConn->prepare("SELECT COUNT(*) as count FROM user_collections WHERE user_id = ?");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $count = $result->fetch_assoc()['count'];
    $stmt->close();
    
    $debug['collections_count'] = $count;
    
    // 返回调试信息
    echo json_encode([
        'success' => true,
        'debug' => $debug,
        'message' => "用户 {$user_id} 有 {$count} 个收藏"
    ], JSON_UNESCAPED_UNICODE);
    
    $actionConn->close();
    
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage(),
        'debug' => $debug
    ], JSON_UNESCAPED_UNICODE);
}
?>
