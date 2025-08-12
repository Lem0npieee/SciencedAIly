<?php
// 禁用错误输出，确保纯净的JSON响应
error_reporting(0);
ini_set('display_errors', 0);

session_start();
require_once '../config/database.php';

header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $username = trim($_POST['username']);
    $password = $_POST['password'];
    
    if (empty($username) || empty($password)) {
        echo json_encode(['success' => false, 'message' => '请填写所有字段']);
        exit;
    }
    
    try {
        // 直接连接客户端数据库
        $conn = new mysqli('localhost', 'client', '123456', 'client');
        
        if ($conn->connect_error) {
            throw new Exception("数据库连接失败: " . $conn->connect_error);
        }
        
        $conn->set_charset("utf8mb4");
        
        // 检查并确保last_login字段存在
        $checkColumn = $conn->query("SHOW COLUMNS FROM users LIKE 'last_login'");
        if ($checkColumn->num_rows == 0) {
            $conn->query("ALTER TABLE users ADD COLUMN last_login TIMESTAMP NULL DEFAULT NULL");
        }
        
        // 查询用户（支持用户名或邮箱登录）
        $stmt = $conn->prepare("SELECT id, username, email, password FROM users WHERE username = ? OR email = ?");
        $stmt->bind_param("ss", $username, $username);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows == 1) {
            $user = $result->fetch_assoc();
            
            if (password_verify($password, $user['password'])) {
                // 登录成功，设置session
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['username'] = $user['username'];
                $_SESSION['email'] = $user['email'];
                
                // 更新最后登录时间
                $updateStmt = $conn->prepare("UPDATE users SET last_login = NOW() WHERE id = ?");
                $updateStmt->bind_param("i", $user['id']);
                $updateStmt->execute();
                $updateStmt->close();
                
                echo json_encode(['success' => true, 'message' => '登录成功！正在跳转...']);
            } else {
                echo json_encode(['success' => false, 'message' => '密码错误']);
            }
        } else {
            echo json_encode(['success' => false, 'message' => '用户不存在']);
        }
        
        $stmt->close();
        $conn->close();
        
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => '登录过程中发生错误: ' . $e->getMessage()]);
    }
} else {
    echo json_encode(['success' => false, 'message' => '无效的请求方法']);
}
?>
