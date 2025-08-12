<?php
require_once '../config/database.php';

try {
    $conn = DatabaseManager::getConnection('client');
    
    // 检查 signature 字段是否存在
    $result = $conn->query("SHOW COLUMNS FROM users LIKE 'signature'");
    
    if ($result->num_rows == 0) {
        // 如果字段不存在，添加它
        $sql = "ALTER TABLE users ADD COLUMN signature VARCHAR(200) DEFAULT '探索科学的奇妙世界。' AFTER bio";
        
        if ($conn->query($sql)) {
            echo "✅ 成功添加 signature 字段到 users 表\n";
        } else {
            echo "❌ 添加 signature 字段失败: " . $conn->error . "\n";
        }
    } else {
        echo "✅ signature 字段已存在\n";
    }
    
    // 为没有签名的用户设置默认签名
    $updateSql = "UPDATE users SET signature = '探索科学的奇妙世界。' WHERE signature IS NULL OR signature = ''";
    $conn->query($updateSql);
    
    echo "✅ 数据库更新完成\n";
    
} catch (Exception $e) {
    echo "❌ 数据库更新失败: " . $e->getMessage() . "\n";
}
?>
