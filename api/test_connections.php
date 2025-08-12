<?php
// 彻底禁用所有输出缓冲和错误显示
ob_clean();
error_reporting(0);
ini_set('display_errors', 0);
ini_set('log_errors', 0);

// 设置JSON响应头
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET');
header('Access-Control-Allow-Headers: Content-Type');

try {
    require_once '../config/database.php';
    
    $result = [
        'success' => true,
        'connections' => [],
        'errors' => [],
        'timestamp' => date('Y-m-d H:i:s')
    ];

    // 测试文章数据库连接
    try {
        $articleConn = DatabaseManager::getConnection('article');
        if ($articleConn) {
            $result['connections']['article'] = [
                'status' => 'connected',
                'host' => 'localhost'
            ];
            
            // 测试查询文章数量
            $testQuery = $articleConn->query("SELECT COUNT(*) as count FROM articles");
            if ($testQuery) {
                $row = $testQuery->fetch_assoc();
                $result['connections']['article']['article_count'] = intval($row['count']);
            } else {
                $result['connections']['article']['article_count'] = 0;
            }
        } else {
            $result['connections']['article'] = ['status' => 'failed', 'error' => 'Connection failed'];
            $result['success'] = false;
        }
    } catch (Exception $e) {
        $result['connections']['article'] = ['status' => 'error', 'message' => $e->getMessage()];
        $result['errors'][] = 'Article DB: ' . $e->getMessage();
        $result['success'] = false;
    }
    
    // 测试分类数据库连接
    try {
        $categoryConn = DatabaseManager::getConnection('category');
        if ($categoryConn) {
            $result['connections']['category'] = [
                'status' => 'connected',
                'host' => 'localhost'
            ];
            
            // 测试查询分类数量
            $testQuery = $categoryConn->query("SELECT COUNT(*) as count FROM categories");
            if ($testQuery) {
                $row = $testQuery->fetch_assoc();
                $result['connections']['category']['category_count'] = intval($row['count']);
            } else {
                $result['connections']['category']['category_count'] = 0;
            }
        } else {
            $result['connections']['category'] = ['status' => 'failed', 'error' => 'Connection failed'];
            $result['success'] = false;
        }
    } catch (Exception $e) {
        $result['connections']['category'] = ['status' => 'error', 'message' => $e->getMessage()];
        $result['errors'][] = 'Category DB: ' . $e->getMessage();
        $result['success'] = false;
    }
    
    // 测试用户数据库连接
    try {
        $clientConn = DatabaseManager::getConnection('client');
        if ($clientConn) {
            $result['connections']['client'] = [
                'status' => 'connected',
                'host' => 'localhost'
            ];
            
            // 测试查询用户数量
            $testQuery = $clientConn->query("SELECT COUNT(*) as count FROM users");
            if ($testQuery) {
                $row = $testQuery->fetch_assoc();
                $result['connections']['client']['user_count'] = intval($row['count']);
            } else {
                $result['connections']['client']['user_count'] = 0;
            }
        } else {
            $result['connections']['client'] = ['status' => 'failed', 'error' => 'Connection failed'];
            $result['success'] = false;
        }
    } catch (Exception $e) {
        $result['connections']['client'] = ['status' => 'error', 'message' => $e->getMessage()];
        $result['errors'][] = 'Client DB: ' . $e->getMessage();
        $result['success'] = false;
    }
    
    // 测试行为数据库连接
    try {
        $actionConn = DatabaseManager::getConnection('action');
        if ($actionConn) {
            $result['connections']['action'] = [
                'status' => 'connected',
                'host' => 'localhost'
            ];
        } else {
            $result['connections']['action'] = ['status' => 'failed', 'error' => 'Connection failed'];
        }
    } catch (Exception $e) {
        $result['connections']['action'] = ['status' => 'error', 'message' => $e->getMessage()];
        $result['errors'][] = 'Action DB: ' . $e->getMessage();
    }

} catch (Exception $e) {
    $result = [
        'success' => false,
        'error' => 'Critical error: ' . $e->getMessage(),
        'timestamp' => date('Y-m-d H:i:s')
    ];
}

// 确保输出纯净的JSON
echo json_encode($result, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
exit;
?>
