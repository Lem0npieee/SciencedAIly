<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET');
header('Access-Control-Allow-Headers: Content-Type');

require_once '../config/database.php';

try {
    if (!isset($_GET['category_id'])) {
        throw new Exception('缺少分类ID参数');
    }
    
    $category_id = intval($_GET['category_id']);
    $exclude_id = isset($_GET['exclude_id']) ? intval($_GET['exclude_id']) : 0;
    $limit = isset($_GET['limit']) ? intval($_GET['limit']) : 5;
    
    if ($category_id <= 0) {
        throw new Exception('无效的分类ID');
    }
    
    $db = new DatabaseManager();
    $articleConn = $db->getConnection('article');
    $categoryConn = $db->getConnection('category');
    
    // 构建查询
    $sql = "
        SELECT 
            a.id,
            a.title,
            a.journal,
            a.publish_date,
            a.views
        FROM articles a 
        WHERE a.category_id = ?
    ";
    
    $params = [$category_id];
    $types = "i";
    
    if ($exclude_id > 0) {
        $sql .= " AND a.id != ?";
        $params[] = $exclude_id;
        $types .= "i";
    }
    
    $sql .= " ORDER BY a.views DESC, a.created_at DESC LIMIT ?";
    $params[] = $limit;
    $types .= "i";
    
    $stmt = $articleConn->prepare($sql);
    $stmt->bind_param($types, ...$params);
    $stmt->execute();
    $result = $stmt->get_result();
    
    $articles = [];
    while ($row = $result->fetch_assoc()) {
        $row['views'] = intval($row['views']);
        
        // 获取分类名称
        $categoryStmt = $categoryConn->prepare("SELECT name FROM categories WHERE id = ?");
        $categoryStmt->bind_param("i", $category_id);
        $categoryStmt->execute();
        $categoryResult = $categoryStmt->get_result();
        if ($categoryResult->num_rows > 0) {
            $row['category_name'] = $categoryResult->fetch_assoc()['name'];
        } else {
            $row['category_name'] = '未分类';
        }
        $categoryStmt->close();
        
        $articles[] = $row;
    }
    
    $stmt->close();
    $articleConn->close();
    $categoryConn->close();
    
    echo json_encode([
        'success' => true,
        'articles' => $articles
    ]);
    
} catch (Exception $e) {
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
}
?>
