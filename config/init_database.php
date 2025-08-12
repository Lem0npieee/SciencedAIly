<?php
require_once '../config/database.php';

// 数据库表创建脚本
class DatabaseInitializer {
    
    public static function initializeAll() {
        try {
            self::initClientDB();
            self::initArticleDB();
            self::initCategoryDB();
            self::initActionDB();
            echo "✅ 所有数据库初始化成功！\n";
        } catch (Exception $e) {
            echo "❌ 数据库初始化失败: " . $e->getMessage() . "\n";
        }
    }
    
    // 初始化用户数据库
    private static function initClientDB() {
        $conn = DatabaseManager::getConnection('client');
        
        // 扩展用户表
        $sql = "CREATE TABLE IF NOT EXISTS users (
            id INT AUTO_INCREMENT PRIMARY KEY,
            username VARCHAR(50) NOT NULL UNIQUE,
            email VARCHAR(100) NOT NULL UNIQUE,
            password VARCHAR(255) NOT NULL,
            avatar VARCHAR(255) DEFAULT NULL,
            bio VARCHAR(200) DEFAULT '探索科学的奇妙世界。',
            interests TEXT DEFAULT NULL,
            last_login TIMESTAMP DEFAULT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        )";
        
        if ($conn->query($sql) === FALSE) {
            throw new Exception("创建用户表失败: " . $conn->error);
        }
        
        // 清空用户表数据（保留表结构）
        $conn->query("TRUNCATE TABLE users");
        echo "✅ 清空用户表数据\n";
        
        echo "✅ Client数据库初始化完成\n";
    }
    
    // 初始化文章数据库
    private static function initArticleDB() {
        $conn = DatabaseManager::getConnection('article');
        
        $sql = "CREATE TABLE IF NOT EXISTS articles (
            id INT AUTO_INCREMENT PRIMARY KEY,
            title VARCHAR(500) NOT NULL,
            abstract TEXT,
            content LONGTEXT,
            authors VARCHAR(1000),
            journal ENUM('Science', 'Nature', 'Cell', 'Science Advances', 'Nature Medicine', 'Nature Astronomy', 'Physical Review Letters') NOT NULL,
            category VARCHAR(100) NOT NULL DEFAULT '',
            tags TEXT,
            doi VARCHAR(255) UNIQUE,
            publication_date DATE,
            url VARCHAR(500),
            image_url VARCHAR(500),
            keywords TEXT,
            
            -- 统计字段
            views_count INT DEFAULT 0,
            likes_count INT DEFAULT 0,
            comments_count INT DEFAULT 0,
            collections_count INT DEFAULT 0,
            daily_views INT DEFAULT 0,
            weekly_views INT DEFAULT 0,
            hot_score DECIMAL(10,2) DEFAULT 0,
            
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            
            INDEX idx_journal (journal),
            INDEX idx_category (category),
            INDEX idx_publication_date (publication_date),
            INDEX idx_hot_score (hot_score),
            INDEX idx_views_count (views_count),
            INDEX idx_likes_count (likes_count)
        )";
        
        if ($conn->query($sql) === FALSE) {
            throw new Exception("创建文章表失败: " . $conn->error);
        }
        
        // 清空文章表数据（保留表结构）
        $conn->query("TRUNCATE TABLE articles");
        echo "✅ 清空文章表数据\n";
        
        echo "✅ Article数据库初始化完成\n";
    }
    
    // 初始化分类数据库
    private static function initCategoryDB() {
        $conn = DatabaseManager::getConnection('category');
        
        $sql = "CREATE TABLE IF NOT EXISTS categories (
            id INT AUTO_INCREMENT PRIMARY KEY,
            name VARCHAR(100) NOT NULL UNIQUE,
            description TEXT,
            article_count INT DEFAULT 0,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        )";
        
        if ($conn->query($sql) === FALSE) {
            throw new Exception("创建分类表失败: " . $conn->error);
        }
        
        // 清空分类表数据（保留表结构）
        $conn->query("TRUNCATE TABLE categories");
        
        // 插入初始分类数据（与文章中的分类保持一致）
        $categories = [
            ['生命科学', '生物学、生物技术、生态学、遗传学'],
            ['医学', '临床医学、基础医学、公共卫生、药学'],
            ['物理学', '理论物理、量子物理、应用物理、天体物理'],
            ['天文学', '天体物理、宇宙学、行星科学、空间科学'],
            ['化学', '有机化学、无机化学、物理化学、分析化学'],
            ['材料科学', '纳米材料、智能材料、复合材料、功能材料'],
            ['地球科学', '地质学、地理学、海洋科学、大气科学'],
            ['环境科学', '环境保护、气候变化、可持续发展、生态环境'],
            ['工程科学与技术', '机械工程、电子工程、土木工程、能源工程'],
            ['数学', '应用数学、统计学、数值分析、数学理论'],
            ['计算机科学', '人工智能、软件工程、数据科学、网络安全'],
            ['社会科学', '经济学、政治学、社会学、心理学'],
            ['交叉学科', '生物信息学、计算化学、数学生物学、认知科学']
        ];
        
        $stmt = $conn->prepare("INSERT IGNORE INTO categories (name, description) VALUES (?, ?)");
        foreach ($categories as $category) {
            $stmt->bind_param("ss", $category[0], $category[1]);
            $stmt->execute();
        }
        $stmt->close();
        
        echo "✅ Category数据库初始化完成\n";
    }
    
    // 初始化用户行为数据库
    private static function initActionDB() {
        $conn = DatabaseManager::getConnection('action');
        
        // 用户点赞表
        $sql = "CREATE TABLE IF NOT EXISTS user_likes (
            id INT AUTO_INCREMENT PRIMARY KEY,
            user_id INT NOT NULL,
            article_id INT NOT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            UNIQUE KEY unique_user_article (user_id, article_id),
            INDEX idx_article_id (article_id)
        )";
        
        if ($conn->query($sql) === FALSE) {
            throw new Exception("创建用户点赞表失败: " . $conn->error);
        }
        
        // 用户收藏表
        $sql = "CREATE TABLE IF NOT EXISTS user_collections (
            id INT AUTO_INCREMENT PRIMARY KEY,
            user_id INT NOT NULL,
            article_id INT NOT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            UNIQUE KEY unique_user_article (user_id, article_id),
            INDEX idx_article_id (article_id)
        )";
        
        if ($conn->query($sql) === FALSE) {
            throw new Exception("创建用户收藏表失败: " . $conn->error);
        }
        
        // 评论表
        $sql = "CREATE TABLE IF NOT EXISTS comments (
            id INT AUTO_INCREMENT PRIMARY KEY,
            user_id INT NOT NULL,
            article_id INT NOT NULL,
            content TEXT NOT NULL,
            parent_id INT DEFAULT NULL,
            likes_count INT DEFAULT 0,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            
            INDEX idx_article_id (article_id),
            INDEX idx_user_id (user_id),
            INDEX idx_parent_id (parent_id),
            INDEX idx_created_at (created_at)
        )";
        
        if ($conn->query($sql) === FALSE) {
            throw new Exception("创建评论表失败: " . $conn->error);
        }
        
        // 评论点赞表
        $sql = "CREATE TABLE IF NOT EXISTS comment_likes (
            id INT AUTO_INCREMENT PRIMARY KEY,
            user_id INT NOT NULL,
            comment_id INT NOT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            UNIQUE KEY unique_user_comment (user_id, comment_id),
            INDEX idx_comment_id (comment_id)
        )";
        
        if ($conn->query($sql) === FALSE) {
            throw new Exception("创建评论点赞表失败: " . $conn->error);
        }
        
        // 用户行为记录表（用于统计分析）
        $sql = "CREATE TABLE IF NOT EXISTS user_actions (
            id INT AUTO_INCREMENT PRIMARY KEY,
            user_id INT NOT NULL,
            article_id INT NOT NULL,
            action_type ENUM('view', 'like', 'collect', 'comment', 'share') NOT NULL,
            reading_duration INT DEFAULT 0,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            
            INDEX idx_user_article (user_id, article_id),
            INDEX idx_action_type (action_type),
            INDEX idx_created_at (created_at)
        )";
        
        if ($conn->query($sql) === FALSE) {
            throw new Exception("创建用户行为表失败: " . $conn->error);
        }
        
        // 清空所有Action数据库表的数据（保留表结构）
        $conn->query("TRUNCATE TABLE user_likes");
        $conn->query("TRUNCATE TABLE user_collections");
        $conn->query("TRUNCATE TABLE comments");
        $conn->query("TRUNCATE TABLE comment_likes");
        $conn->query("TRUNCATE TABLE user_actions");
        echo "✅ 清空所有Action表数据\n";
        
        echo "✅ Action数据库初始化完成\n";
    }
}

// 如果直接访问此文件，则执行初始化
if (basename(__FILE__) == basename($_SERVER["SCRIPT_FILENAME"])) {
    DatabaseInitializer::initializeAll();
}
?>
