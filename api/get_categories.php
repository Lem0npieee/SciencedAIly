<?php
require_once '../config/database.php';

header('Content-Type: application/json');

try {
    $conn = DatabaseManager::getConnection('category');
    
    // 检查表是否存在并有数据
    $sql = "SELECT id, name, description FROM categories ORDER BY id";
    $result = $conn->query($sql);
    
    $categories = [];
    if ($result) {
        while ($row = $result->fetch_assoc()) {
            $categories[] = [
                'id' => $row['id'],
                'name' => $row['name'],
                'description' => $row['description'],
                'article_count' => 0  // 暂时设为0，避免复杂查询
            ];
        }
    }
    
    echo json_encode($categories);
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['error' => $e->getMessage()]);
}
?>
