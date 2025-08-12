<?php
// 禁用错误输出，确保纯净的JSON响应
error_reporting(0);
ini_set('display_errors', 0);

header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET');
header('Access-Control-Allow-Headers: Content-Type');
header('Cache-Control: no-cache, no-store, must-revalidate');
header('Pragma: no-cache');
header('Expires: 0');

require_once '../config/database.php';

try {
    if (!isset($_GET['id'])) {
        throw new Exception('缺少文章ID参数');
    }
    
    $article_id = intval($_GET['id']);
    
    if ($article_id <= 0) {
        throw new Exception('无效的文章ID');
    }
    
    // 使用article数据库连接
    $articleConn = DatabaseManager::getConnection('article');
    
    // 获取文章基本信息
    $stmt = $articleConn->prepare("SELECT * FROM articles WHERE id = ?");
    $stmt->bind_param("i", $article_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows === 0) {
        throw new Exception('文章不存在');
    }
    
    $article = $result->fetch_assoc();
    $stmt->close();
    
    // 使用category数据库连接获取分类信息
    try {
        $categoryConn = DatabaseManager::getConnection('category');
        if (!empty($article['category_id'])) {
            $stmt = $categoryConn->prepare("SELECT category_name FROM academic_categories WHERE id = ?");
            $stmt->bind_param("i", $article['category_id']);
            $stmt->execute();
            $categoryResult = $stmt->get_result();
            if ($categoryResult->num_rows > 0) {
                $categoryData = $categoryResult->fetch_assoc();
                $article['category_name'] = $categoryData['category_name'];
            }
            $stmt->close();
        }
        if (empty($article['category_name'])) {
            $article['category_name'] = $article['category'] ?? '未分类';
        }
        $categoryConn->close();
    } catch (Exception $e) {
        $article['category_name'] = $article['category'] ?? '未分类';
    }
    
    // 使用action数据库连接获取统计信息
    try {
        $actionConn = DatabaseManager::getConnection('action');
        
        // 获取点赞数
        $stmt = $actionConn->prepare("SELECT COUNT(*) as likes FROM user_likes WHERE article_id = ?");
        $stmt->bind_param("i", $article_id);
        $stmt->execute();
        $likeResult = $stmt->get_result();
        $article['likes'] = $likeResult->fetch_assoc()['likes'];
        $stmt->close();
        
        // 获取收藏数
        $stmt = $actionConn->prepare("SELECT COUNT(*) as collections FROM user_collections WHERE article_id = ?");
        $stmt->bind_param("i", $article_id);
        $stmt->execute();
        $collectResult = $stmt->get_result();
        $article['collections'] = $collectResult->fetch_assoc()['collections'];
        $stmt->close();
        
        $actionConn->close();
    } catch (Exception $e) {
        $article['likes'] = 0;
        $article['collections'] = 0;
    }
    
    // 确保数值字段不为null
    $article['views'] = intval($article['views_count'] ?? 0);
    $article['likes_count'] = intval($article['likes'] ?? 0);
    $article['comments_count'] = intval($article['comments_count'] ?? 0);
    $article['collections_count'] = intval($article['collections'] ?? 0);
    
    // 处理图片URL
    if (empty($article['image_url'])) {
        $article['image_url'] = 'https://design.gemcoder.com/staticResource/echoAiSystemImages/62e896962e2c2c00d8528867f8b2ab24.png';
    }
    
    // 处理摘要
    if (empty($article['abstract']) && !empty($article['content'])) {
        $article['abstract'] = mb_substr($article['content'], 0, 200, 'UTF-8') . '...';
    }
    
    // 格式化日期
    if (!empty($article['publication_date'])) {
        $article['publication_date'] = date('Y-m-d', strtotime($article['publication_date']));
    }
    if (!empty($article['publish_date'])) {
        $article['publish_date'] = date('Y-m-d', strtotime($article['publish_date']));
    }
    
    // 关闭数据库连接
    $articleConn->close();
    
    echo json_encode([
        'success' => true,
        'article' => $article
    ], JSON_UNESCAPED_UNICODE);
    
} catch (Exception $e) {
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage()
    ], JSON_UNESCAPED_UNICODE);
}
?>
