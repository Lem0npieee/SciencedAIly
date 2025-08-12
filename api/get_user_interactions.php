<?php
// 禁用错误输出，确保纯净的JSON响应
error_reporting(0);
ini_set('display_errors', 0);

session_start();
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET');
header('Access-Control-Allow-Headers: Content-Type');

require_once '../config/database.php';

try {
    // 检查用户是否登录
    if (!isset($_SESSION['user_id'])) {
        echo json_encode([
            'success' => true,
            'is_liked' => false,
            'is_collected' => false
        ]);
        exit;
    }
    
    if (!isset($_GET['article_id'])) {
        throw new Exception('缺少文章ID参数');
    }
    
    $user_id = $_SESSION['user_id'];
    $article_id = intval($_GET['article_id']);
    
    if ($article_id <= 0) {
        throw new Exception('无效的文章ID');
    }
    
    $db = new DatabaseManager();
    $actionConn = $db->getConnection('action');
    
    // 检查点赞状态
    $stmt = $actionConn->prepare("SELECT 1 FROM user_likes WHERE user_id = ? AND article_id = ?");
    $stmt->bind_param("ii", $user_id, $article_id);
    $stmt->execute();
    $is_liked = $stmt->get_result()->num_rows > 0;
    $stmt->close();
    
    // 检查收藏状态
    $stmt = $actionConn->prepare("SELECT 1 FROM user_collections WHERE user_id = ? AND article_id = ?");
    $stmt->bind_param("ii", $user_id, $article_id);
    $stmt->execute();
    $is_collected = $stmt->get_result()->num_rows > 0;
    $stmt->close();
    
    $actionConn->close();
    
    echo json_encode([
        'success' => true,
        'is_liked' => $is_liked,
        'is_collected' => $is_collected
    ]);
    
} catch (Exception $e) {
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
}
?>
