<?php
header('Content-Type: text/html; charset=utf-8');

echo "<div style='font-family: Arial, sans-serif; margin: 20px;'>";
echo "<h3>🖼️ 配图文件检查</h3>";

try {
    $articlesDir = __DIR__ . '/../articles/';
    $imagesDir = __DIR__ . '/../assets/images/';
    
    // 检查目录是否存在
    if (!is_dir($articlesDir)) {
        throw new Exception("文章目录不存在: $articlesDir");
    }
    
    if (!is_dir($imagesDir)) {
        throw new Exception("图片目录不存在: $imagesDir");
    }
    
    // 获取所有文章文件
    $articleFiles = glob($articlesDir . '*.txt');
    if (empty($articleFiles)) {
        echo "<p style='color: orange;'>⚠️ 在文章目录中没有找到任何 .txt 文件</p>";
        echo "</div>";
        return;
    }
    
    echo "<p>📄 找到 " . count($articleFiles) . " 个文章文件</p>";
    
    $foundImages = 0;
    $missingImages = 0;
    $supportedExtensions = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
    
    echo "<div style='margin: 15px 0;'>";
    echo "<h4>配图检查结果：</h4>";
    
    foreach ($articleFiles as $articleFile) {
        $fileName = basename($articleFile, '.txt');
        $articleNumber = '';
        
        // 提取文章编号
        if (preg_match('/(\d+)/', $fileName, $matches)) {
            $articleNumber = $matches[1];
        }
        
        if (empty($articleNumber)) {
            echo "<p style='color: orange;'>⚠️ $fileName - 无法提取文章编号</p>";
            continue;
        }
        
        // 查找对应的图片文件
        $imageFound = false;
        $foundImageFile = '';
        
        foreach ($supportedExtensions as $ext) {
            $imagePath = $imagesDir . "image{$articleNumber}.$ext";
            if (file_exists($imagePath)) {
                $imageFound = true;
                $foundImageFile = "image{$articleNumber}.$ext";
                break;
            }
        }
        
        if ($imageFound) {
            $foundImages++;
            $fileSize = round(filesize($imagesDir . $foundImageFile) / 1024, 1);
            echo "<p style='color: green;'>✅ $fileName → <strong>$foundImageFile</strong> ({$fileSize}KB)</p>";
        } else {
            $missingImages++;
            echo "<p style='color: red;'>❌ $fileName → 缺少配图 image{$articleNumber}.[jpg|png|gif|webp]</p>";
        }
    }
    
    echo "</div>";
    
    // 汇总信息
    echo "<div style='margin-top: 20px; padding: 15px; background-color: #f8f9fa; border-radius: 5px;'>";
    echo "<h4>检查汇总：</h4>";
    echo "<p><strong>文章总数:</strong> " . count($articleFiles) . "</p>";
    echo "<p><strong>已配图:</strong> <span style='color: green;'>$foundImages</span></p>";
    echo "<p><strong>缺少配图:</strong> <span style='color: red;'>$missingImages</span></p>";
    
    if ($missingImages > 0) {
        echo "<div style='margin-top: 15px; padding: 10px; background-color: #fff3cd; border: 1px solid #ffeaa7; border-radius: 5px;'>";
        echo "<h5 style='margin: 0 0 10px 0; color: #856404;'>📋 操作建议：</h5>";
        echo "<ul style='margin: 0; color: #856404;'>";
        echo "<li>将配图文件放置在 <code>assets/images/</code> 目录下</li>";
        echo "<li>确保文件名格式为 <code>image编号.扩展名</code></li>";
        echo "<li>支持的图片格式：jpg, jpeg, png, gif, webp</li>";
        echo "</ul>";
        echo "</div>";
    }
    
    if ($foundImages > 0) {
        echo "<p style='color: green; margin-top: 15px;'>✅ 配图检查完成，可以继续导入文章数据</p>";
    }
    
    echo "</div>";
    
    // 列出当前images目录中的所有文件（用于调试）
    echo "<div style='margin-top: 20px; padding: 15px; background-color: #e7f3ff; border-radius: 5px;'>";
    echo "<h4>📁 当前图片目录内容：</h4>";
    $allImageFiles = glob($imagesDir . '*');
    if (empty($allImageFiles)) {
        echo "<p style='color: gray;'>目录为空</p>";
    } else {
        foreach ($allImageFiles as $file) {
            if (is_file($file)) {
                $fileName = basename($file);
                $fileSize = round(filesize($file) / 1024, 1);
                echo "<p>📁 $fileName ({$fileSize}KB)</p>";
            }
        }
    }
    echo "</div>";
    
} catch (Exception $e) {
    echo "<p style='color: red;'>❌ 检查过程中发生错误: " . $e->getMessage() . "</p>";
}

echo "</div>";
?>
