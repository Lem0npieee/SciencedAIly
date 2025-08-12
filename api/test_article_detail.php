<?php
// 简单的测试文件来检查get_article_detail.php
echo "测试文章详情API\n";
echo "================\n\n";

// 测试不同的文章ID
$test_ids = [1, 2, 3, 4, 5];

foreach ($test_ids as $id) {
    echo "测试文章ID: $id\n";
    
    // 设置GET参数
    $_GET['id'] = $id;
    
    // 捕获输出
    ob_start();
    try {
        include 'get_article_detail.php';
        $output = ob_get_clean();
        
        // 尝试解析JSON
        $json = json_decode($output, true);
        if (json_last_error() === JSON_ERROR_NONE) {
            echo "✓ JSON格式正确\n";
            if (isset($json['success'])) {
                echo "返回格式: " . ($json['success'] ? "成功" : "失败") . "\n";
                if ($json['success'] && isset($json['article'])) {
                    echo "文章标题: " . ($json['article']['title'] ?? '无标题') . "\n";
                }
            } else {
                echo "旧格式，直接返回文章数据\n";
                echo "文章标题: " . ($json['title'] ?? '无标题') . "\n";
            }
        } else {
            echo "✗ JSON格式错误: " . json_last_error_msg() . "\n";
            echo "原始输出: " . substr($output, 0, 200) . "...\n";
        }
    } catch (Exception $e) {
        ob_end_clean();
        echo "✗ 错误: " . $e->getMessage() . "\n";
    }
    
    echo "\n";
    
    // 清理GET参数
    unset($_GET['id']);
}
?>
