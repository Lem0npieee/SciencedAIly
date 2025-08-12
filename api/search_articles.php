<?php
require_once '../config/database.php';

header('Content-Type: application/json');

try {
    $conn = DatabaseManager::getConnection('article');
    
    $query = $_GET['q'] ?? '';
    $page = max(1, intval($_GET['page'] ?? 1));
    $limit = min(50, max(1, intval($_GET['limit'] ?? 12)));
    $offset = ($page - 1) * $limit;
    
    if (empty($query)) {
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
    
    // 首先检查表中是否有数据
    $countResult = $conn->query("SELECT COUNT(*) as total FROM articles");
    $totalCount = 0;
    if ($countResult) {
        $totalCount = $countResult->fetch_assoc()['total'];
    }
    
    if ($totalCount == 0) {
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
    
    // 搜索条件
    $searchTerm = '%' . $query . '%';
    
    // 获取搜索结果总数
    $countSql = "SELECT COUNT(*) as total FROM articles 
                WHERE title LIKE ? OR abstract LIKE ? OR keywords LIKE ? OR authors LIKE ?";
    $countStmt = $conn->prepare($countSql);
    $countStmt->bind_param('ssss', $searchTerm, $searchTerm, $searchTerm, $searchTerm);
    $countStmt->execute();
    $total = $countStmt->get_result()->fetch_assoc()['total'];
    $countStmt->close();
    
    // 获取搜索结果
    $sql = "SELECT 
                id, title, abstract, authors, journal, category, 
                publication_date, image_url, views_count, 
                likes_count, comments_count, collections_count, 
                hot_score, created_at,
                (CASE 
                    WHEN title LIKE ? THEN 3
                    WHEN abstract LIKE ? THEN 2
                    WHEN keywords LIKE ? THEN 2
                    WHEN authors LIKE ? THEN 1
                    ELSE 0 
                END) as relevance_score
            FROM articles 
            WHERE title LIKE ? OR abstract LIKE ? OR keywords LIKE ? OR authors LIKE ?
            ORDER BY relevance_score DESC, hot_score DESC, publication_date DESC
            LIMIT ? OFFSET ?";
    
    $stmt = $conn->prepare($sql);
    $stmt->bind_param('ssssssssii', 
        $searchTerm, $searchTerm, $searchTerm, $searchTerm,
        $searchTerm, $searchTerm, $searchTerm, $searchTerm,
        $limit, $offset
    );
    $stmt->execute();
    $result = $stmt->get_result();
    
    $articles = [];
    while ($row = $result->fetch_assoc()) {
        // 高亮搜索关键词
        $row['title'] = highlightSearchTerm($row['title'], $query);
        if ($row['abstract']) {
            $row['abstract'] = highlightSearchTerm(
                mb_substr($row['abstract'], 0, 150, 'UTF-8'), 
                $query
            );
        }
        unset($row['relevance_score']); // 移除相关性评分
        $articles[] = $row;
    }
    
    $stmt->close();
    
    // 分页信息
    $totalPages = ceil($total / $limit);
    $pagination = [
        'current_page' => $page,
        'total_pages' => $totalPages,
        'total_items' => $total,
        'items_per_page' => $limit
    ];
    
    echo json_encode([
        'articles' => $articles,
        'pagination' => $pagination,
        'query' => $query
    ]);
    
} catch (Exception $e) {
    echo json_encode(['error' => $e->getMessage()]);
}

function highlightSearchTerm($text, $term) {
    return preg_replace('/(' . preg_quote($term, '/') . ')/i', '<mark>$1</mark>', $text);
}
?>
