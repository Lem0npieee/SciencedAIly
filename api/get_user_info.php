<?php
// 获取用户信息API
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
    $conn = DatabaseManager::getConnection('client');
    $user_id = $_SESSION['user_id'];
    
    // 获取用户基本信息
    $stmt = $conn->prepare("SELECT id, username, email, avatar, bio, created_at FROM users WHERE id = ?");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows === 0) {
        http_response_code(404);
        echo json_encode(['error' => '用户不存在'], JSON_UNESCAPED_UNICODE);
        exit;
    }
    
    $user = $result->fetch_assoc();
    $stmt->close();
    
    // 获取用户统计信息
    $actionConn = DatabaseManager::getConnection('action');
    
    // 获取收藏数量
    $collectionsStmt = $actionConn->prepare("SELECT COUNT(*) as count FROM user_collections WHERE user_id = ?");
    $collectionsStmt->bind_param("i", $user_id);
    $collectionsStmt->execute();
    $collectionsResult = $collectionsStmt->get_result();
    $collectionsCount = $collectionsResult->fetch_assoc()['count'];
    $collectionsStmt->close();
    
    // 获取点赞数量
    $likesStmt = $actionConn->prepare("SELECT COUNT(*) as count FROM user_likes WHERE user_id = ?");
    $likesStmt->bind_param("i", $user_id);
    $likesStmt->execute();
    $likesResult = $likesStmt->get_result();
    $likesCount = $likesResult->fetch_assoc()['count'];
    $likesStmt->close();
    
    // 获取评论数量
    $commentsStmt = $actionConn->prepare("SELECT COUNT(*) as count FROM comments WHERE user_id = ?");
    $commentsStmt->bind_param("i", $user_id);
    $commentsStmt->execute();
    $commentsResult = $commentsStmt->get_result();
    $commentsCount = $commentsResult->fetch_assoc()['count'];
    $commentsStmt->close();
    
    // 处理头像URL
    $avatarUrl = null;
    if (!empty($user['avatar'])) {
        // 如果是完整URL，直接使用；否则返回相对路径（不添加../）
        if (filter_var($user['avatar'], FILTER_VALIDATE_URL)) {
            $avatarUrl = $user['avatar'];
        } else {
            $avatarUrl = $user['avatar'];
        }
    }
    
    // 返回用户信息
    echo json_encode([
        'success' => true,
        'user' => [
            'id' => $user['id'],
            'username' => $user['username'],
            'email' => $user['email'],
            'avatar' => $avatarUrl,
            'bio' => $user['bio'] ?? '探索科学的奇妙世界。',
            'created_at' => $user['created_at']
        ],
        'stats' => [
            'collections' => $collectionsCount,
            'likes' => $likesCount,
            'comments' => $commentsCount
        ]
    ], JSON_UNESCAPED_UNICODE);
    
    $conn->close();
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['error' => '服务器错误: ' . $e->getMessage()], JSON_UNESCAPED_UNICODE);
}
?>