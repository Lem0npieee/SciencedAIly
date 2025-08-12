<?php
require_once '../config/database.php';

// 修复user_actions表的action_type枚举值，添加unlike和uncollect
class FixActionTypeEnum {
    
    public static function fix() {
        try {
            $db = new DatabaseManager();
            $actionConn = $db->getConnection('action');
            
            echo "开始修复user_actions表的action_type枚举值...\n";
            
            // 修改action_type枚举，添加unlike和uncollect
            $sql = "ALTER TABLE user_actions MODIFY COLUMN action_type ENUM('view', 'like', 'unlike', 'collect', 'uncollect', 'comment', 'share') NOT NULL";
            
            if ($actionConn->query($sql) === TRUE) {
                echo "✅ 成功添加 'unlike' 和 'uncollect' 到 action_type 枚举值\n";
                
                // 验证修改结果
                $result = $actionConn->query("SHOW COLUMNS FROM user_actions WHERE Field = 'action_type'");
                if ($result && $row = $result->fetch_assoc()) {
                    echo "✅ 当前action_type字段定义: " . $row['Type'] . "\n";
                } else {
                    echo "⚠️  无法验证字段修改结果\n";
                }
                
            } else {
                throw new Exception("修改action_type枚举失败: " . $actionConn->error);
            }
            
            $actionConn->close();
            echo "✅ 修复完成！现在可以正确记录取消点赞和取消收藏的操作了。\n";
            
        } catch (Exception $e) {
            echo "❌ 修复失败: " . $e->getMessage() . "\n";
        }
    }
}

// 如果直接运行此脚本
if (basename($_SERVER['PHP_SELF']) == basename(__FILE__)) {
    FixActionTypeEnum::fix();
}
?>
