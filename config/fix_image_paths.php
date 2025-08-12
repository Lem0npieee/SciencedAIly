<?php
require_once 'database.php';

header('Content-Type: text/html; charset=utf-8');

echo "<h2>修复图片路径</h2>";

try {
    $conn = DatabaseManager::getConnection('article');
    
    // 更新所有以 ../assets/images/ 开头的路径，改为 /assets/images/
    $sql = "UPDATE articles SET image_url = REPLACE(image_url, '../assets/images/', '/assets/images/') WHERE image_url LIKE '../assets/images/%'";
    
    if ($conn->query($sql)) {
        $affectedRows = $conn->affected_rows;
        echo "<p style='color: green;'>✅ 成功更新了 $affectedRows 条记录的图片路径</p>";
        
        // 也处理可能的 assets/images/ 开头的路径
        $sql2 = "UPDATE articles SET image_url = CONCAT('/', image_url) WHERE image_url LIKE 'assets/images/%'";
        if ($conn->query($sql2)) {
            $affectedRows2 = $conn->affected_rows;
            echo "<p style='color: green;'>✅ 额外更新了 $affectedRows2 条记录的图片路径</p>";
        }
        
        // 显示更新后的结果
        $result = $conn->query("SELECT id, title, image_url FROM articles WHERE image_url IS NOT NULL LIMIT 5");
        
        if ($result->num_rows > 0) {
            echo "<h3>更新后的图片路径：</h3>";
            echo "<table border='1' style='border-collapse: collapse; width: 100%;'>";
            echo "<tr><th>ID</th><th>标题</th><th>图片URL</th></tr>";
            
            while ($row = $result->fetch_assoc()) {
                echo "<tr>";
                echo "<td>" . $row['id'] . "</td>";
                echo "<td>" . htmlspecialchars($row['title']) . "</td>";
                echo "<td>" . htmlspecialchars($row['image_url']) . "</td>";
                echo "</tr>";
            }
            
            echo "</table>";
        }
    } else {
        echo "<p style='color: red;'>❌ 更新失败: " . $conn->error . "</p>";
    }
    
    $conn->close();
    
} catch (Exception $e) {
    echo "<p style='color: red;'>错误: " . $e->getMessage() . "</p>";
}
?>
