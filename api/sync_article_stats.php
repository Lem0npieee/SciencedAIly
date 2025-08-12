<?php
require_once '../config/database.php';

header('Content-Type: application/json');

try {
    $articleConn = DatabaseManager::getConnection('article');
    $actionConn = DatabaseManager::getConnection('action');
    
    // 获取所有文章
    $result = $articleConn->query("SELECT id FROM articles");
    $articles = $result->fetch_all(MYSQLI_ASSOC);
    
    $updated = 0;
    
    foreach ($articles as $article) {
        $articleId = $article['id'];
        
        // 统计点赞数
        $stmt = $actionConn->prepare("SELECT COUNT(*) as count FROM user_likes WHERE article_id = ?");
        $stmt->bind_param("i", $articleId);
        $stmt->execute();
        $likes_count = $stmt->get_result()->fetch_assoc()['count'];
        $stmt->close();
        
        // 统计收藏数
        $stmt = $actionConn->prepare("SELECT COUNT(*) as count FROM user_collections WHERE article_id = ?");
        $stmt->bind_param("i", $articleId);
        $stmt->execute();
        $collections_count = $stmt->get_result()->fetch_assoc()['count'];
        $stmt->close();
        
        // 统计评论数
        $stmt = $actionConn->prepare("SELECT COUNT(*) as count FROM comments WHERE article_id = ?");
        $stmt->bind_param("i", $articleId);
        $stmt->execute();
        $comments_count = $stmt->get_result()->fetch_assoc()['count'];
        $stmt->close();
        
        // 更新文章表
        $stmt = $articleConn->prepare("
            UPDATE articles 
            SET likes_count = ?, collections_count = ?, comments_count = ?,
                hot_score = (? * 3 + ? * 5 + views_count * 0.1)
            WHERE id = ?
        ");
        $stmt->bind_param("iiiiii", $likes_count, $collections_count, $comments_count, 
                         $likes_count, $collections_count, $articleId);
        
        if ($stmt->execute()) {
            $updated++;
        }
        $stmt->close();
    }
    
    echo json_encode([
        'success' => true,
        'message' => "成功同步 $updated 篇文章的统计数据",
        'updated_count' => $updated
    ]);
    
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'message' => '同步失败: ' . $e->getMessage()
    ]);
}
?>
