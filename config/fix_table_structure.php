<?php
// 数据库表结构修复脚本
require_once '../config/database.php';

echo "<h2>修复数据库表结构</h2>";

try {
    $db = new DatabaseManager();
    $conn = $db->getConnection('article');
    
    echo "<h3>当前articles表结构:</h3>";
    $result = $conn->query("DESCRIBE articles");
    $currentFields = [];
    if ($result) {
        echo "<ul>";
        while ($row = $result->fetch_assoc()) {
            $currentFields[] = $row['Field'];
            echo "<li>" . $row['Field'] . " - " . $row['Type'] . "</li>";
        }
        echo "</ul>";
    }
    
    // 检查并添加缺失的字段
    $requiredFields = [
        'category' => "VARCHAR(100) NOT NULL DEFAULT ''",
        'views_count' => "INT DEFAULT 0", 
        'likes_count' => "INT DEFAULT 0",
        'comments_count' => "INT DEFAULT 0",
        'collections_count' => "INT DEFAULT 0",
        'daily_views' => "INT DEFAULT 0",
        'weekly_views' => "INT DEFAULT 0",
        'hot_score' => "DECIMAL(10,2) DEFAULT 0.00",
        'publication_date' => "DATE DEFAULT NULL"
    ];
    
    echo "<h3>修复字段:</h3>";
    foreach ($requiredFields as $field => $definition) {
        if (!in_array($field, $currentFields)) {
            echo "<p style='color: orange;'>添加缺失字段: $field</p>";
            $sql = "ALTER TABLE articles ADD COLUMN $field $definition";
            if ($conn->query($sql)) {
                echo "<p style='color: green;'>✅ 成功添加: $field</p>";
            } else {
                echo "<p style='color: red;'>❌ 添加失败: $field - " . $conn->error . "</p>";
            }
        } else {
            echo "<p style='color: green;'>✅ 字段已存在: $field</p>";
        }
    }
    
    // 删除可能冲突的旧字段
    $oldFields = ['publish_date', 'views', 'likes', 'collections', 'category_id'];
    echo "<h3>清理旧字段:</h3>";
    foreach ($oldFields as $field) {
        if (in_array($field, $currentFields)) {
            echo "<p style='color: orange;'>删除旧字段: $field</p>";
            $sql = "ALTER TABLE articles DROP COLUMN $field";
            if ($conn->query($sql)) {
                echo "<p style='color: green;'>✅ 成功删除: $field</p>";
            } else {
                echo "<p style='color: red;'>❌ 删除失败: $field - " . $conn->error . "</p>";
            }
        }
    }
    
    echo "<h3>修复后的表结构:</h3>";
    $result = $conn->query("DESCRIBE articles");
    if ($result) {
        echo "<ul>";
        while ($row = $result->fetch_assoc()) {
            echo "<li>" . $row['Field'] . " - " . $row['Type'] . "</li>";
        }
        echo "</ul>";
    }
    
    $conn->close();
    echo "<p style='color: green; font-weight: bold;'>✅ 表结构修复完成！</p>";
    echo "<p><a href='import_articles.php'>现在可以导入文章数据</a></p>";
    
} catch (Exception $e) {
    echo "<p style='color: red;'>❌ 错误: " . $e->getMessage() . "</p>";
}
?>
