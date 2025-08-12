<?php
// 数据库配置文件
class DatabaseConfig {
    // 用户数据库配置
    const CLIENT_DB = [
        'host' => 'localhost',
        'username' => 'client',
        'password' => '123456',
        'database' => 'client'
    ];
    
    // 文章数据库配置
    const ARTICLE_DB = [
        'host' => 'localhost',
        'username' => 'article',
        'password' => '123456',
        'database' => 'article'
    ];
    
    // 分类数据库配置
    const CATEGORY_DB = [
        'host' => 'localhost',
        'username' => 'category',
        'password' => '123456',
        'database' => 'category'
    ];
    
    // 用户行为数据库配置
    const ACTION_DB = [
        'host' => 'localhost',
        'username' => 'client_action',
        'password' => '123456',
        'database' => 'client_action'
    ];
}

// 数据库连接管理类
class DatabaseManager {
    private static $connections = [];
    
    public static function getConnection($dbType) {
        if (!isset(self::$connections[$dbType])) {
            $config = null;
            
            switch ($dbType) {
                case 'client':
                    $config = DatabaseConfig::CLIENT_DB;
                    break;
                case 'article':
                    $config = DatabaseConfig::ARTICLE_DB;
                    break;
                case 'category':
                    $config = DatabaseConfig::CATEGORY_DB;
                    break;
                case 'action':
                    $config = DatabaseConfig::ACTION_DB;
                    break;
                default:
                    throw new Exception("未知的数据库类型: $dbType");
            }
            
            $conn = new mysqli(
                $config['host'],
                $config['username'],
                $config['password'],
                $config['database']
            );
            
            if ($conn->connect_error) {
                throw new Exception("数据库连接失败 ($dbType): " . $conn->connect_error);
            }
            
            $conn->set_charset("utf8mb4");
            self::$connections[$dbType] = $conn;
        }
        
        return self::$connections[$dbType];
    }
    
    public static function closeAll() {
        foreach (self::$connections as $conn) {
            $conn->close();
        }
        self::$connections = [];
    }
}
?>
