<?php
require_once 'config/database.php';

try {
    $articleConn = DatabaseManager::getConnection('article');
    
    // 检查文章表数据
    $sql = "SELECT id, title, category, abstract FROM articles LIMIT 5";
    $result = $articleConn->query($sql);
    
    echo "<h3>文章表前5条数据：</h3>";
    if ($result->num_rows > 0) {
        while ($row = $result->fetch_assoc()) {
            echo "<div style='border:1px solid #ccc; margin:10px; padding:10px;'>";
            echo "<strong>ID:</strong> " . $row['id'] . "<br>";
            echo "<strong>标题:</strong> " . ($row['title'] ?: '【标题为空】') . "<br>";
            echo "<strong>分类:</strong> " . ($row['category'] ?: '【分类为空】') . "<br>";
            echo "<strong>摘要:</strong> " . substr($row['abstract'] ?: '【摘要为空】', 0, 100) . "...<br>";
            echo "</div>";
        }
    } else {
        echo "文章表中没有数据！";
    }
    
    // 检查总数
    $countSql = "SELECT COUNT(*) as total FROM articles";
    $countResult = $articleConn->query($countSql);
    $count = $countResult->fetch_assoc()['total'];
    echo "<p><strong>文章总数:</strong> " . $count . "</p>";
    
} catch (Exception $e) {
    echo "错误: " . $e->getMessage();
}
?>
