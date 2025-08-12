<?php
// 用户资料更新API
session_start();
require_once '../config/database.php';

header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST');
header('Access-Control-Allow-Headers: Content-Type');

// 检查请求方法
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['error' => '只支持POST请求'], JSON_UNESCAPED_UNICODE);
    exit;
}

// 检查用户是否登录
if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['error' => '请先登录'], JSON_UNESCAPED_UNICODE);
    exit;
}

try {
    $conn = DatabaseManager::getConnection('client');
    $user_id = $_SESSION['user_id'];
    
    // 获取POST数据
    $input = json_decode(file_get_contents('php://input'), true);
    
    if (!$input) {
        http_response_code(400);
        echo json_encode(['error' => '无效的JSON数据'], JSON_UNESCAPED_UNICODE);
        exit;
    }
    
    // 验证并清理输入数据
    $username = isset($input['username']) ? trim($input['username']) : null;
    $bio = isset($input['bio']) ? trim($input['bio']) : null;
    
    // 验证用户名
    if ($username !== null) {
        if (empty($username)) {
            http_response_code(400);
            echo json_encode(['error' => '用户名不能为空'], JSON_UNESCAPED_UNICODE);
            exit;
        }
        
        if (strlen($username) < 3 || strlen($username) > 20) {
            http_response_code(400);
            echo json_encode(['error' => '用户名长度必须在3-20个字符之间'], JSON_UNESCAPED_UNICODE);
            exit;
        }
        
        // 检查用户名是否已存在（排除当前用户）
        $checkStmt = $conn->prepare("SELECT id FROM users WHERE username = ? AND id != ?");
        $checkStmt->bind_param("si", $username, $user_id);
        $checkStmt->execute();
        $result = $checkStmt->get_result();
        
        if ($result->num_rows > 0) {
            http_response_code(400);
            echo json_encode(['error' => '用户名已存在'], JSON_UNESCAPED_UNICODE);
            exit;
        }
        $checkStmt->close();
    }
    
    // 验证个性签名（bio字段）
    if ($bio !== null && strlen($bio) > 200) {
        http_response_code(400);
        echo json_encode(['error' => '个性签名不能超过200个字符'], JSON_UNESCAPED_UNICODE);
        exit;
    }
    
    // 构建更新SQL
    $updateFields = [];
    $updateValues = [];
    $updateTypes = '';
    
    if ($username !== null) {
        $updateFields[] = "username = ?";
        $updateValues[] = $username;
        $updateTypes .= 's';
    }
    
    if ($bio !== null) {
        $updateFields[] = "bio = ?";
        $updateValues[] = $bio;
        $updateTypes .= 's';
    }
    
    if (empty($updateFields)) {
        http_response_code(400);
        echo json_encode(['error' => '没有要更新的数据'], JSON_UNESCAPED_UNICODE);
        exit;
    }
    
    // 执行更新
    $updateValues[] = $user_id;
    $updateTypes .= 'i';
    
    $sql = "UPDATE users SET " . implode(', ', $updateFields) . " WHERE id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param($updateTypes, ...$updateValues);
    
    if ($stmt->execute()) {
        // 获取更新后的用户信息
        $getUserStmt = $conn->prepare("SELECT username, bio FROM users WHERE id = ?");
        $getUserStmt->bind_param("i", $user_id);
        $getUserStmt->execute();
        $userResult = $getUserStmt->get_result();
        $userData = $userResult->fetch_assoc();
        $getUserStmt->close();
        
        // 更新session中的用户名（如果更新了用户名）
        if ($username !== null) {
            $_SESSION['username'] = $username;
        }
        
        echo json_encode([
            'success' => true,
            'message' => '个人资料更新成功',
            'user' => [
                'username' => $userData['username'],
                'bio' => $userData['bio'] ?? '探索科学的奇妙世界。'
            ]
        ], JSON_UNESCAPED_UNICODE);
    } else {
        http_response_code(500);
        echo json_encode(['error' => '更新失败: ' . $stmt->error], JSON_UNESCAPED_UNICODE);
    }
    
    $stmt->close();
    $conn->close();
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['error' => '服务器错误: ' . $e->getMessage()], JSON_UNESCAPED_UNICODE);
}
?>
