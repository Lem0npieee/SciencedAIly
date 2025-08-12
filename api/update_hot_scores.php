<?php
require_once '../config/database.php';

header('Content-Type: application/json');

try {
    $articleConn = DatabaseManager::getConnection('article');
    
    // 重新计算所有文章的热度分数
    $sql = "UPDATE articles SET hot_score = (likes_count * 3 + collections_count * 5 + views_count * 0.1)";
    
    if ($articleConn->query($sql) === TRUE) {
        // 获取更新的文章数量
        $countResult = $articleConn->query("SELECT COUNT(*) as total FROM articles");
        $total = $countResult->fetch_assoc()['total'];
        
        echo json_encode([
            'success' => true,
            'message' => "成功更新 $total 篇文章的热度分数",
            'total' => $total
        ]);
    } else {
        throw new Exception('更新热度分数失败: ' . $articleConn->error);
    }
    
    $articleConn->close();
    
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'message' => '更新失败: ' . $e->getMessage()
    ]);
}
?>
