<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET');
header('Access-Control-Allow-Headers: Content-Type');

// 关闭错误显示，避免HTML错误输出
error_reporting(0);
ini_set('display_errors', 0);

try {
    require_once '../config/database.php';
    
    $articleConn = DatabaseManager::getConnection('article');
    
    // 获取数据库中所有不同的学术分类
    $sql = "SELECT DISTINCT category FROM articles WHERE category IS NOT NULL AND category != '' ORDER BY category";
    $result = $articleConn->query($sql);
    
    $categories = [];
    if ($result) {
        while ($row = $result->fetch_assoc()) {
            $categories[] = [
                'name' => $row['category'],
                'value' => $row['category']
            ];
        }
    }
    
    $articleConn->close();
    
    echo json_encode([
        'success' => true,
        'categories' => $categories
    ]);
    
} catch (Exception $e) {
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
}
?>
