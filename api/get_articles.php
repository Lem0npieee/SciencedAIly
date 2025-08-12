<?php
// 禁用错误输出，确保纯净的JSON响应
error_reporting(0);
ini_set('display_errors', 0);

require_once '../config/database.php';

header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET');
header('Access-Control-Allow-Headers: Content-Type');

try {
    $conn = DatabaseManager::getConnection('article');
    
    // 获取参数
    $type = $_GET['type'] ?? 'latest';
    $journal = $_GET['journal'] ?? null;
    $category = $_GET['category'] ?? null;
    $page = max(1, intval($_GET['page'] ?? 1));
    $limit = min(50, max(1, intval($_GET['limit'] ?? 12)));
    $offset = ($page - 1) * $limit;
    
    // 首先检查表中是否有数据
    $countResult = $conn->query("SELECT COUNT(*) as total FROM articles");
    $totalCount = 0;
    if ($countResult) {
        $totalCount = $countResult->fetch_assoc()['total'];
    }
    
    if ($totalCount == 0) {
        // 如果没有数据，返回空结果
        echo json_encode([
            'articles' => [],
            'pagination' => [
                'current_page' => $page,
                'total_pages' => 0,
                'total_count' => 0,
                'per_page' => $limit
            ]
        ]);
        exit;
    }
    
    // 构建基础查询
    $whereConditions = [];
    $params = [];
    $paramTypes = '';
    
    if ($journal) {
        $whereConditions[] = "journal = ?";
        $params[] = $journal;
        $paramTypes .= 's';
    }
    
    if ($category) {
        $whereConditions[] = "category = ?";
        $params[] = $category;
        $paramTypes .= 's';
    }
    
    $whereClause = $whereConditions ? 'WHERE ' . implode(' AND ', $whereConditions) : '';
    
    // 根据类型确定排序
    $orderBy = '';
    switch ($type) {
        case 'hot':
            $orderBy = 'ORDER BY COALESCE(views_count, 0) DESC, COALESCE(likes_count, 0) DESC';
            break;
        case 'trending':
            $orderBy = 'ORDER BY COALESCE(views_count, 0) DESC, publication_date DESC';
            break;
        case 'recommended':
            $orderBy = 'ORDER BY (COALESCE(likes_count, 0) + COALESCE(collections_count, 0) * 2 + COALESCE(views_count, 0) * 0.1) DESC';
            break;
        default:
            $orderBy = 'ORDER BY publication_date DESC, created_at DESC';
    }
    
    // 获取文章总数
    $countSql = "SELECT COUNT(*) as total FROM articles $whereClause";
    $countStmt = $conn->prepare($countSql);
    if ($params) {
        $countStmt->bind_param($paramTypes, ...$params);
    }
    $countStmt->execute();
    $totalResult = $countStmt->get_result();
    $total = $totalResult->fetch_assoc()['total'];
    $countStmt->close();
    
    // 获取文章列表 - 使用实际存在的字段
    $sql = "SELECT 
                id, title, 
                COALESCE(abstract, SUBSTRING(content, 1, 150)) as summary,
                authors, journal, category, 
                publication_date, 
                COALESCE(image_url, 'https://design.gemcoder.com/staticResource/echoAiSystemImages/62e896962e2c2c00d8528867f8b2ab24.png') as image_url,
                COALESCE(views_count, 0) as views, 
                COALESCE(likes_count, 0) as likes, 
                COALESCE(comments_count, 0) as comments_count, 
                COALESCE(collections_count, 0) as bookmarks,
                created_at,
                publication_date as publish_date
            FROM articles 
            $whereClause 
            $orderBy 
            LIMIT ? OFFSET ?";
    
    $stmt = $conn->prepare($sql);
    $params[] = $limit;
    $params[] = $offset;
    $paramTypes .= 'ii';
    
    $stmt->bind_param($paramTypes, ...$params);
    $stmt->execute();
    $result = $stmt->get_result();
    
    $articles = [];
    while ($row = $result->fetch_assoc()) {
        // 确保摘要不为空
        if (empty($row['summary'])) {
            $row['summary'] = '暂无摘要';
        } else {
            // 限制摘要长度
            $row['summary'] = mb_substr($row['summary'], 0, 150, 'UTF-8') . 
                              (mb_strlen($row['summary'], 'UTF-8') > 150 ? '...' : '');
        }
        
        // 确保数值字段不为null
        $row['views'] = intval($row['views']);
        $row['likes'] = intval($row['likes']);
        $row['comments_count'] = intval($row['comments_count']);
        $row['bookmarks'] = intval($row['bookmarks']);
        
        $articles[] = $row;
    }
    
    $stmt->close();
    
    // 计算分页信息
    $totalPages = ceil($total / $limit);
    $pagination = [
        'current_page' => $page,
        'total_pages' => $totalPages,
        'total_count' => $total,
        'per_page' => $limit
    ];
    
    // 返回结果
    echo json_encode([
        'articles' => $articles,
        'pagination' => $pagination
    ], JSON_UNESCAPED_UNICODE);
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['error' => '获取文章失败: ' . $e->getMessage()], JSON_UNESCAPED_UNICODE);
}
?>
