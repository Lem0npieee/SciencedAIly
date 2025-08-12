<?php
// 头像上传API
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

// 检查是否有文件上传
if (!isset($_FILES['avatar']) || $_FILES['avatar']['error'] !== UPLOAD_ERR_OK) {
    http_response_code(400);
    echo json_encode(['error' => '请选择要上传的头像文件'], JSON_UNESCAPED_UNICODE);
    exit;
}

try {
    $user_id = $_SESSION['user_id'];
    $uploadFile = $_FILES['avatar'];
    
    // 验证文件类型
    $allowedTypes = ['image/jpeg', 'image/jpg', 'image/png', 'image/gif', 'image/webp'];
    $fileType = $uploadFile['type'];
    
    if (!in_array($fileType, $allowedTypes)) {
        http_response_code(400);
        echo json_encode(['error' => '只支持JPG、PNG、GIF、WebP格式的图片'], JSON_UNESCAPED_UNICODE);
        exit;
    }
    
    // 验证文件大小（限制为2MB）
    $maxSize = 2 * 1024 * 1024; // 2MB
    if ($uploadFile['size'] > $maxSize) {
        http_response_code(400);
        echo json_encode(['error' => '头像文件大小不能超过2MB'], JSON_UNESCAPED_UNICODE);
        exit;
    }
    
    // 验证是否为有效图片
    $imageInfo = getimagesize($uploadFile['tmp_name']);
    if ($imageInfo === false) {
        http_response_code(400);
        echo json_encode(['error' => '上传的文件不是有效的图片'], JSON_UNESCAPED_UNICODE);
        exit;
    }
    
    // 创建上传目录
    $uploadDir = '../assets/uploads/avatars/';
    if (!file_exists($uploadDir)) {
        if (!mkdir($uploadDir, 0755, true)) {
            http_response_code(500);
            echo json_encode(['error' => '无法创建上传目录'], JSON_UNESCAPED_UNICODE);
            exit;
        }
    }
    
    // 生成唯一文件名
    $fileExtension = pathinfo($uploadFile['name'], PATHINFO_EXTENSION);
    $fileName = 'avatar_' . $user_id . '_' . time() . '.' . $fileExtension;
    $filePath = $uploadDir . $fileName;
    
    // 移动上传文件
    if (!move_uploaded_file($uploadFile['tmp_name'], $filePath)) {
        http_response_code(500);
        echo json_encode(['error' => '文件上传失败'], JSON_UNESCAPED_UNICODE);
        exit;
    }
    
    // 更新数据库中的头像路径
    $conn = DatabaseManager::getConnection('client');
    $relativePath = 'assets/uploads/avatars/' . $fileName;
    
    // 删除旧头像文件（如果存在）
    $oldAvatarStmt = $conn->prepare("SELECT avatar FROM users WHERE id = ?");
    $oldAvatarStmt->bind_param("i", $user_id);
    $oldAvatarStmt->execute();
    $oldAvatarResult = $oldAvatarStmt->get_result();
    $oldAvatarData = $oldAvatarResult->fetch_assoc();
    $oldAvatarStmt->close();
    
    if ($oldAvatarData && !empty($oldAvatarData['avatar'])) {
        $oldAvatarPath = '../' . $oldAvatarData['avatar'];
        if (file_exists($oldAvatarPath) && strpos($oldAvatarData['avatar'], 'assets/uploads/avatars/') !== false) {
            unlink($oldAvatarPath);
        }
    }
    
    // 更新数据库
    $updateStmt = $conn->prepare("UPDATE users SET avatar = ? WHERE id = ?");
    $updateStmt->bind_param("si", $relativePath, $user_id);
    
    if ($updateStmt->execute()) {
        $updateStmt->close();
        $conn->close();
        
        // 返回成功响应
        echo json_encode([
            'success' => true,
            'message' => '头像上传成功',
            'avatar_url' => $relativePath
        ], JSON_UNESCAPED_UNICODE);
    } else {
        // 数据库更新失败，删除已上传的文件
        unlink($filePath);
        $updateStmt->close();
        $conn->close();
        
        http_response_code(500);
        echo json_encode(['error' => '数据库更新失败'], JSON_UNESCAPED_UNICODE);
    }
    
} catch (Exception $e) {
    // 如果有异常，尝试删除已上传的文件
    if (isset($filePath) && file_exists($filePath)) {
        unlink($filePath);
    }
    
    http_response_code(500);
    echo json_encode(['error' => '服务器错误: ' . $e->getMessage()], JSON_UNESCAPED_UNICODE);
}
?>
