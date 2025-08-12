<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET');
header('Access-Control-Allow-Headers: Content-Type');

// 关闭错误显示，避免HTML错误输出
error_reporting(0);
ini_set('display_errors', 0);

try {
    if (!isset($_GET['id'])) {
        throw new Exception('缺少文章ID参数');
    }
    
    $article_id = intval($_GET['id']);
    
    if ($article_id <= 0) {
        throw new Exception('无效的文章ID');
    }
    
    // 使用正确的数据库连接配置
    require_once '../config/database.php';
    
    // 尝试使用现有的数据库管理器
    try {
        $articleConn = DatabaseManager::getConnection('article');
        $categoryConn = DatabaseManager::getConnection('category');
    } catch (Exception $dbError) {
        // 如果多数据库连接失败，尝试单数据库连接
        $articleConn = new mysqli('localhost', 'root', 'root', 'sciencedaily');
        if ($articleConn->connect_error) {
            throw new Exception('数据库连接失败: ' . $articleConn->connect_error);
        }
        $categoryConn = $articleConn; // 使用同一个连接
    }
    
    // 获取文章基本信息
    $stmt = $articleConn->prepare("SELECT * FROM articles WHERE id = ?");
    if (!$stmt) {
        throw new Exception('准备语句失败: ' . $articleConn->error);
    }
    
    $stmt->bind_param("i", $article_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows === 0) {
        throw new Exception('文章不存在');
    }
    
    $article = $result->fetch_assoc();
    $stmt->close();
    
    // 获取分类名称（直接从category字段获取）
    $article['category_name'] = $article['category'] ?? '未分类';
    
    // 格式化日期
    if (!empty($article['publication_date'])) {
        $article['publish_date'] = date('Y-m-d', strtotime($article['publication_date']));
    } else {
        $article['publish_date'] = '';
    }
    
    // 设置默认值并标准化字段名
    $article['likes_count'] = intval($article['likes_count'] ?? 0);
    $article['collections_count'] = intval($article['collections_count'] ?? 0);
    $article['views_count'] = intval($article['views_count'] ?? 0);
    $article['comments_count'] = intval($article['comments_count'] ?? 0);
    
    // 确保category_id字段为整数（为了兼容性）
    $article['category_id'] = 0; 
    
    // 关闭数据库连接
    if ($articleConn !== $categoryConn) {
        $categoryConn->close();
    }
    $articleConn->close();
    
    echo json_encode([
        'success' => true,
        'article' => $article
    ]);
    
} catch (Exception $e) {
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
}
?>
