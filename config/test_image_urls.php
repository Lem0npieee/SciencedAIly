<?php
require_once 'database.php';

header('Content-Type: text/html; charset=utf-8');

echo "<h2>文章图片URL检查</h2>";

try {
    $conn = DatabaseManager::getConnection('article');
    
    $result = $conn->query("SELECT id, title, image_url FROM articles LIMIT 5");
    
    if ($result->num_rows > 0) {
        echo "<table border='1' style='border-collapse: collapse; width: 100%;'>";
        echo "<tr><th>ID</th><th>标题</th><th>图片URL</th></tr>";
        
        while ($row = $result->fetch_assoc()) {
            $imageUrl = $row['image_url'] ?: '(空)';
            echo "<tr>";
            echo "<td>" . $row['id'] . "</td>";
            echo "<td>" . htmlspecialchars($row['title']) . "</td>";
            echo "<td>" . htmlspecialchars($imageUrl) . "</td>";
            echo "</tr>";
        }
        
        echo "</table>";
    } else {
        echo "<p>没有找到文章数据</p>";
    }
    
    $conn->close();
    
} catch (Exception $e) {
    echo "<p style='color: red;'>错误: " . $e->getMessage() . "</p>";
}
?>
