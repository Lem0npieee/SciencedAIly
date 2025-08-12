<?php
session_start();
require_once '../config/database.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $username = trim($_POST['username']);
    $email = trim($_POST['email']);
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];
    
    // 验证输入
    if (empty($username) || empty($email) || empty($password) || empty($confirm_password)) {
        echo json_encode(['success' => false, 'message' => '请填写所有字段']);
        exit;
    }
    
    if ($password !== $confirm_password) {
        echo json_encode(['success' => false, 'message' => '密码确认不匹配']);
        exit;
    }
    
    if (strlen($password) < 8) {
        echo json_encode(['success' => false, 'message' => '密码长度至少8个字符']);
        exit;
    }
    
    if (strlen($username) < 3 || strlen($username) > 20) {
        echo json_encode(['success' => false, 'message' => '用户名长度应在3-20个字符之间']);
        exit;
    }
    
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        echo json_encode(['success' => false, 'message' => '邮箱格式不正确']);
        exit;
    }
    
    try {
        $conn = DatabaseManager::getConnection('client');
        
        // 检查用户名是否已存在
        $stmt = $conn->prepare("SELECT id FROM users WHERE username = ?");
        $stmt->bind_param("s", $username);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows > 0) {
            echo json_encode(['success' => false, 'message' => '用户名已存在']);
            $stmt->close();
            exit;
        }
        $stmt->close();
        
        // 检查邮箱是否已存在
        $stmt = $conn->prepare("SELECT id FROM users WHERE email = ?");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows > 0) {
            echo json_encode(['success' => false, 'message' => '邮箱已被注册']);
            $stmt->close();
            exit;
        }
        $stmt->close();
        
        // 加密密码
        $hashed_password = password_hash($password, PASSWORD_DEFAULT);
        
        // 插入新用户
        $stmt = $conn->prepare("INSERT INTO users (username, email, password, bio) VALUES (?, ?, ?, ?)");
        $default_bio = '探索科学的奇妙世界。';
        $stmt->bind_param("ssss", $username, $email, $hashed_password, $default_bio);
        
        if ($stmt->execute()) {
            echo json_encode(['success' => true, 'message' => '注册成功！正在跳转到登录页面...']);
        } else {
            echo json_encode(['success' => false, 'message' => '注册失败，请稍后重试']);
        }
        
        $stmt->close();
        
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => '注册过程中发生错误']);
    }
} else {
    echo json_encode(['success' => false, 'message' => '无效的请求方法']);
}
?>
