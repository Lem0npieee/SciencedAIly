<?php
// 禁用错误输出，确保纯净的JSON响应
error_reporting(0);
ini_set('display_errors', 0);

session_start();
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST');
header('Access-Control-Allow-Headers: Content-Type');

require_once '../config/database.php';

// 只允许POST请求
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => '只允许POST请求']);
    exit;
}

try {
    // 检查用户是否登录
    if (!isset($_SESSION['user_id'])) {
        throw new Exception('请先登录');
    }
    
    // 获取JSON数据
    $input = json_decode(file_get_contents('php://input'), true);
    
    if (!isset($input['article_id'])) {
        throw new Exception('缺少文章ID参数');
    }
    
    $user_id = $_SESSION['user_id'];
    $article_id = intval($input['article_id']);
    
    if ($article_id <= 0) {
        throw new Exception('无效的文章ID');
    }
    
    $db = new DatabaseManager();
    $actionConn = $db->getConnection('action');
    $articleConn = $db->getConnection('article');
    
    // 检查文章是否存在
    $stmt = $articleConn->prepare("SELECT 1 FROM articles WHERE id = ?");
    $stmt->bind_param("i", $article_id);
    $stmt->execute();
    
    if ($stmt->get_result()->num_rows === 0) {
        $stmt->close();
        throw new Exception('文章不存在');
    }
    $stmt->close();
    
    // 检查是否已收藏
    $stmt = $actionConn->prepare("SELECT 1 FROM user_collections WHERE user_id = ? AND article_id = ?");
    $stmt->bind_param("ii", $user_id, $article_id);
    $stmt->execute();
    $is_collected = $stmt->get_result()->num_rows > 0;
    $stmt->close();
    
    if ($is_collected) {
        // 取消收藏
        $stmt = $actionConn->prepare("DELETE FROM user_collections WHERE user_id = ? AND article_id = ?");
        $stmt->bind_param("ii", $user_id, $article_id);
        $stmt->execute();
        $stmt->close();
        
        $new_status = false;
        $message = '取消收藏成功';
    } else {
        // 添加收藏
        $stmt = $actionConn->prepare("INSERT INTO user_collections (user_id, article_id) VALUES (?, ?)");
        $stmt->bind_param("ii", $user_id, $article_id);
        $stmt->execute();
        $stmt->close();
        
        $new_status = true;
        $message = '收藏成功';
    }
    
    // 获取最新的收藏数
    $stmt = $actionConn->prepare("SELECT COUNT(*) as collect_count FROM user_collections WHERE article_id = ?");
    $stmt->bind_param("i", $article_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $collect_count = $result->fetch_assoc()['collect_count'];
    $stmt->close();
    
    // 同步更新articles表中的collections_count字段和热度分数
    $stmt = $articleConn->prepare("UPDATE articles SET collections_count = ?, hot_score = (likes_count * 3 + ? * 5 + views_count * 0.1) WHERE id = ?");
    $stmt->bind_param("iii", $collect_count, $collect_count, $article_id);
    $stmt->execute();
    $stmt->close();
    
    // 记录用户行为
    $action_type = $new_status ? 'collect' : 'uncollect';
    $stmt = $actionConn->prepare("INSERT INTO user_actions (user_id, article_id, action_type) VALUES (?, ?, ?)");
    $stmt->bind_param("iis", $user_id, $article_id, $action_type);
    $stmt->execute();
    $stmt->close();
    
    $actionConn->close();
    $articleConn->close();
    
    echo json_encode([
        'success' => true,
        'message' => $message,
        'is_collected' => $new_status,
        'collect_count' => intval($collect_count)
    ]);
    
} catch (Exception $e) {
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
}
?>
