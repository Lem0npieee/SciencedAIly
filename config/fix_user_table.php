<?php
// 用户表结构修复脚本 - 设置bio字段的默认个性签名
require_once '../config/database.php';

echo "<h2>修复用户表结构 - 设置个性签名默认值</h2>";

try {
    $db = new DatabaseManager();
    $conn = $db->getConnection('client');
    
    echo "<h3>当前users表结构:</h3>";
    $result = $conn->query("DESCRIBE users");
    $currentFields = [];
    if ($result) {
        echo "<ul>";
        while ($row = $result->fetch_assoc()) {
            $currentFields[] = $row['Field'];
            echo "<li>" . $row['Field'] . " - " . $row['Type'] . "</li>";
        }
        echo "</ul>";
    }
    
    // 检查bio字段并设置默认值
    echo "<h3>检查bio字段:</h3>";
    if (in_array('bio', $currentFields)) {
        echo "<p style='color: green;'>✅ bio字段已存在</p>";
        
        // 修改bio字段类型和默认值
        echo "<p style='color: orange;'>更新bio字段为VARCHAR(200)类型并设置默认值...</p>";
        $sql = "ALTER TABLE users MODIFY COLUMN bio VARCHAR(200) DEFAULT '探索科学的奇妙世界。'";
        if ($conn->query($sql)) {
            echo "<p style='color: green;'>✅ 成功更新bio字段类型和默认值</p>";
        } else {
            echo "<p style='color: red;'>❌ 更新bio字段失败: " . $conn->error . "</p>";
        }
        
        // 为bio为空的用户设置默认签名
        $checkSql = "SELECT COUNT(*) as count FROM users WHERE bio IS NULL OR bio = ''";
        $checkResult = $conn->query($checkSql);
        if ($checkResult) {
            $row = $checkResult->fetch_assoc();
            if ($row['count'] > 0) {
                echo "<p style='color: orange;'>发现 {$row['count']} 个用户的个性签名为空，正在设置默认签名...</p>";
                $updateSql = "UPDATE users SET bio = '探索科学的奇妙世界。' WHERE bio IS NULL OR bio = ''";
                if ($conn->query($updateSql)) {
                    echo "<p style='color: green;'>✅ 已为空签名用户设置默认个性签名</p>";
                } else {
                    echo "<p style='color: red;'>❌ 设置默认签名失败: " . $conn->error . "</p>";
                }
            } else {
                echo "<p style='color: green;'>✅ 所有用户都已有个性签名</p>";
            }
        }
    } else {
        echo "<p style='color: orange;'>添加bio字段...</p>";
        $sql = "ALTER TABLE users ADD COLUMN bio VARCHAR(200) DEFAULT '探索科学的奇妙世界。' AFTER avatar";
        if ($conn->query($sql)) {
            echo "<p style='color: green;'>✅ 成功添加bio字段</p>";
        } else {
            echo "<p style='color: red;'>❌ 添加bio字段失败: " . $conn->error . "</p>";
        }
    }
    
    echo "<h3>修复后的用户表结构:</h3>";
    $result = $conn->query("DESCRIBE users");
    if ($result) {
        echo "<ul>";
        while ($row = $result->fetch_assoc()) {
            echo "<li>" . $row['Field'] . " - " . $row['Type'] . "</li>";
        }
        echo "</ul>";
    }
    
    // 显示用户表中的数据示例（不显示密码）
    echo "<h3>用户表数据示例:</h3>";
    $result = $conn->query("SELECT id, username, email, avatar, bio, created_at FROM users LIMIT 5");
    if ($result && $result->num_rows > 0) {
        echo "<table border='1' style='border-collapse: collapse; width: 100%;'>";
        echo "<tr><th>ID</th><th>用户名</th><th>邮箱</th><th>头像</th><th>个性签名</th><th>创建时间</th></tr>";
        while ($row = $result->fetch_assoc()) {
            echo "<tr>";
            echo "<td>" . htmlspecialchars($row['id']) . "</td>";
            echo "<td>" . htmlspecialchars($row['username']) . "</td>";
            echo "<td>" . htmlspecialchars($row['email']) . "</td>";
            echo "<td>" . (empty($row['avatar']) ? '无' : '有') . "</td>";
            echo "<td>" . htmlspecialchars($row['bio'] ?? '探索科学的奇妙世界。') . "</td>";
            echo "<td>" . htmlspecialchars($row['created_at']) . "</td>";
            echo "</tr>";
        }
        echo "</table>";
    } else {
        echo "<p>暂无用户数据</p>";
    }
    
    $conn->close();
    echo "<p style='color: green; font-weight: bold;'>✅ 用户表结构修复完成！</p>";
    echo "<p><a href='../index.html'>返回主页</a></p>";
    
} catch (Exception $e) {
    echo "<p style='color: red;'>❌ 错误: " . $e->getMessage() . "</p>";
}
?>
