<?php
session_start();
header('Content-Type: application/json');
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
    
    if (!isset($input['article_id']) || !isset($input['content'])) {
        throw new Exception('缺少必要参数');
    }
    
    $user_id = $_SESSION['user_id'];
    $article_id = intval($input['article_id']);
    $content = trim($input['content']);
    
    if ($article_id <= 0) {
        throw new Exception('无效的文章ID');
    }
    
    if (empty($content)) {
        throw new Exception('评论内容不能为空');
    }
    
    if (strlen($content) > 500) {
        throw new Exception('评论内容不能超过500字');
    }
    
    $db = new DatabaseManager();
    $actionConn = $db->getConnection('action');
    $articleConn = $db->getConnection('article');
    $clientConn = $db->getConnection('client');
    
    // 检查文章是否存在
    $stmt = $articleConn->prepare("SELECT 1 FROM articles WHERE id = ?");
    $stmt->bind_param("i", $article_id);
    $stmt->execute();
    
    if ($stmt->get_result()->num_rows === 0) {
        $stmt->close();
        throw new Exception('文章不存在');
    }
    $stmt->close();
    
    // 插入评论
    $stmt = $actionConn->prepare("
        INSERT INTO comments (user_id, article_id, content, created_at) 
        VALUES (?, ?, ?, NOW())
    ");
    
    $stmt->bind_param("iis", $user_id, $article_id, $content);
    
    if (!$stmt->execute()) {
        throw new Exception('评论发表失败');
    }
    
    $comment_id = $actionConn->insert_id;
    $stmt->close();
    
    // 更新articles表中的comments_count字段
    $stmt = $actionConn->prepare("SELECT COUNT(*) as comment_count FROM comments WHERE article_id = ?");
    $stmt->bind_param("i", $article_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $comment_count = $result->fetch_assoc()['comment_count'];
    $stmt->close();
    
    $stmt = $articleConn->prepare("UPDATE articles SET comments_count = ?, hot_score = (likes_count * 3 + collections_count * 5 + views_count * 0.1) WHERE id = ?");
    $stmt->bind_param("ii", $comment_count, $article_id);
    $stmt->execute();
    $stmt->close();
    
    // 获取新评论的信息
    $stmt = $actionConn->prepare("SELECT * FROM comments WHERE id = ?");
    $stmt->bind_param("i", $comment_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $new_comment = $result->fetch_assoc();
    $stmt->close();
    
    // 直接使用session中的用户名
    $new_comment['username'] = isset($_SESSION['username']) ? $_SESSION['username'] : '未知用户';
    
    $actionConn->close();
    $articleConn->close();
    $clientConn->close();
    
    echo json_encode([
        'success' => true,
        'message' => '评论发表成功',
        'comment' => $new_comment
    ]);
    
} catch (Exception $e) {
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
}
?>
