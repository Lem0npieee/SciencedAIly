<?php
// 猜你想看推荐API - 从数据库提取文章数据
session_start();
require_once '../config/database.php';

// 设置正确的HTTP头
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET');
header('Access-Control-Allow-Headers: Content-Type');

// 关闭所有错误输出
error_reporting(0);
ini_set('display_errors', 0);

try {
    $actionConn = DatabaseManager::getConnection('action');
    $articleConn = DatabaseManager::getConnection('article');
    
    if (!$actionConn || !$articleConn) {
        throw new Exception('数据库连接失败');
    }
    
    $userId = isset($_SESSION['user_id']) ? (int)$_SESSION['user_id'] : null;
    $recommendedArticles = [];
    
    // 检查数据库中的文章情况
    $countSql = "SELECT COUNT(*) as total FROM articles";
    $countResult = $articleConn->query($countSql);
    $totalCount = $countResult ? $countResult->fetch_assoc()['total'] : 0;
    
    $sampleSql = "SELECT id, title, keywords FROM articles LIMIT 3";
    $sampleResult = $articleConn->query($sampleSql);
    $sampleData = [];
    if ($sampleResult) {
        while ($row = $sampleResult->fetch_assoc()) {
            $sampleData[] = $row;
        }
    }
    
    // 直接从数据库获取文章作为推荐
    $simpleSql = "
        SELECT id, title, abstract, keywords, publication_date, 
               COALESCE(views_count, 0) as views_count
        FROM articles 
        ORDER BY id DESC
        LIMIT 6
    ";
    
    $result = $articleConn->query($simpleSql);
    if ($result && $result->num_rows > 0) {
        while ($row = $result->fetch_assoc()) {
            $keywords = $row['keywords'] ?: '';
            $keywordArray = explode(',', $keywords);
            $displayCategory = trim($keywordArray[0]) ?: '未分类';
            
            $abstract = $row['abstract'] ?: '暂无摘要';
            if (strlen($abstract) > 200) {
                $abstract = substr($abstract, 0, 200) . '...';
            }
            
            // 处理标题为空的情况
            $title = $row['title'];
            if (empty($title) || $title === '0' || $title === '') {
                $title = "科学研究文章 {$row['id']}";
            }
            
            $recommendedArticles[] = [
                'id' => (int)$row['id'],
                'title' => $title,
                'abstract' => $abstract,
                'category' => $displayCategory,
                'publication_date' => $row['publication_date'] ?: date('Y-m-d'),
                'views_count' => (int)($row['views_count'] ?? 0),
                'recommendation_reason' => '系统推荐',
                'debug_raw_title' => $row['title'] // 调试信息
            ];
        }
    }
    
    // 如果没有文章，提供默认推荐
    if (empty($recommendedArticles)) {
        $recommendedArticles = [
            [
                'id' => 1,
                'title' => 'CRISPR基因编辑技术的最新突破',
                'abstract' => '研究人员开发出更精确的CRISPR编辑系统，能够实现单碱基精准编辑，为遗传疾病治疗开辟新途径...',
                'category' => '生命科学',
                'publication_date' => '2024-12-15',
                'views_count' => 1,
                'recommendation_reason' => '系统推荐'
            ]
        ];
    }
    
    echo json_encode([
        'success' => true,
        'articles' => $recommendedArticles,
        'count' => count($recommendedArticles),
        'debug_info' => [
            'total_articles' => $totalCount,
            'sample_data' => $sampleData
        ]
    ], JSON_UNESCAPED_UNICODE);
    
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'error' => '推荐系统暂时不可用'
    ], JSON_UNESCAPED_UNICODE);
}
?>
