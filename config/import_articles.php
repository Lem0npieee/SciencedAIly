<?php
require_once 'database.php';

header('Content-Type: text/html; charset=utf-8');

class ArticleImporter {
    
    public static function importFromFiles() {
        echo "<div style='font-family: Arial, sans-serif; margin: 20px;'>";
        echo "<h2>SciencedAIly 文章导入工具</h2>";
        
        try {
            $articlesDir = __DIR__ . '/../articles/';
            
            if (!is_dir($articlesDir)) {
                throw new Exception("文章目录不存在: $articlesDir");
            }
            
            $files = glob($articlesDir . '*.txt');
            if (empty($files)) {
                echo "<p>⚠️ 在文章目录中没有找到任何 .txt 文件</p>";
                echo "</div>";
                return;
            }
            
            $db = new DatabaseManager();
            $conn = $db->getConnection('article');
            
            // 检查是否已有文章
            $checkResult = $conn->query("SELECT COUNT(*) as count FROM articles");
            $existingCount = $checkResult->fetch_assoc()['count'];
            
            if ($existingCount > 0) {
                echo "<p style='color: orange;'>⚠️ 数据库中已有 {$existingCount} 篇文章，继续导入新文章...</p>";
            }
            
            $importCount = 0;
            $skippedCount = 0;
            
            foreach ($files as $file) {
                $result = self::parseAndImportFile($file, $conn);
                if ($result['success']) {
                    $importCount++;
                    echo "<p style='color: green;'>✅ 成功导入: {$result['title']}</p>";
                } else {
                    $skippedCount++;
                    echo "<p style='color: red;'>❌ 导入失败: " . basename($file) . " - {$result['error']}</p>";
                }
            }
            
            echo "<div style='margin-top: 20px; padding: 15px; background-color: #f8f9fa; border-radius: 5px;'>";
            echo "<h3>导入完成</h3>";
            echo "<p><strong>总文件数:</strong> " . count($files) . "</p>";
            echo "<p><strong>成功导入:</strong> $importCount 篇</p>";
            echo "<p><strong>导入失败:</strong> $skippedCount 篇</p>";
            echo "</div>";
            
            if ($importCount > 0) {
                echo "<p style='margin-top: 15px;'>";
                echo "<a href='../index.html' style='background-color: #007bff; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px;'>查看网站</a>";
                echo "</p>";
            }
            
        } catch (Exception $e) {
            echo "<p style='color: red;'>❌ 导入过程中发生错误: " . $e->getMessage() . "</p>";
        }
        
        echo "</div>";
    }
    
    private static function parseAndImportFile($filePath, $conn) {
        try {
            echo "<p>🔍 开始解析文件: " . basename($filePath) . "</p>";
            
            // 提取文章编号（从文件名中）
            $fileName = basename($filePath, '.txt');
            $articleNumber = '';
            if (preg_match('/(\d+)/', $fileName, $matches)) {
                $articleNumber = $matches[1];
                echo "<p style='color: blue;'>🔢 检测到文章编号: $articleNumber</p>";
            }
            
            // 查找对应的图片文件
            $imageUrl = '';
            $imagesDir = __DIR__ . '/../assets/images/';
            if (!empty($articleNumber)) {
                // 查找可能的图片文件扩展名
                $possibleExtensions = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
                foreach ($possibleExtensions as $ext) {
                    $imagePath = $imagesDir . "image{$articleNumber}.$ext";
                    $relativeImagePath = "/assets/images/image{$articleNumber}.$ext";
                    if (file_exists($imagePath)) {
                        $imageUrl = $relativeImagePath;
                        echo "<p style='color: green;'>🖼️ 找到配图: $imageUrl</p>";
                        break;
                    }
                }
                if (empty($imageUrl)) {
                    echo "<p style='color: orange;'>⚠️ 未找到编号为 $articleNumber 的配图文件</p>";
                }
            }
            
            $content = file_get_contents($filePath);
            if ($content === false) {
                return ['success' => false, 'error' => '无法读取文件'];
            }
            
            $content = trim($content);
            $lines = explode("\n", $content);
            
            $article = [];
            $currentSection = '';
            $contentLines = [];
            
            foreach ($lines as $line) {
                $line = trim($line);
                if (empty($line)) continue;
                
                echo "<p style='font-size: 12px; color: #666;'>🔍 处理行: " . htmlspecialchars($line) . "</p>";
                
                if (strpos($line, '标题:') === 0) {
                    $article['title'] = trim(str_replace('标题:', '', $line));
                    echo "<p style='color: blue;'>✅ 找到标题: " . htmlspecialchars($article['title']) . "</p>";
                } elseif (strpos($line, '作者:') === 0) {
                    $article['authors'] = trim(str_replace('作者:', '', $line));
                    echo "<p style='color: blue;'>✅ 找到作者: " . htmlspecialchars($article['authors']) . "</p>";
                } elseif (strpos($line, '期刊:') === 0) {
                    $article['journal'] = trim(str_replace('期刊:', '', $line));
                    echo "<p style='color: blue;'>✅ 找到期刊: " . htmlspecialchars($article['journal']) . "</p>";
                } elseif (strpos($line, '分类:') === 0) {
                    $article['category'] = trim(str_replace('分类:', '', $line));
                    echo "<p style='color: blue;'>✅ 找到分类: " . htmlspecialchars($article['category']) . "</p>";
                } elseif (strpos($line, '发表日期:') === 0) {
                    $article['publication_date'] = trim(str_replace('发表日期:', '', $line));
                    echo "<p style='color: blue;'>✅ 找到发表日期: " . htmlspecialchars($article['publication_date']) . "</p>";
                } elseif (strpos($line, '摘要:') === 0) {
                    $article['abstract'] = trim(str_replace('摘要:', '', $line));
                    echo "<p style='color: blue;'>✅ 找到摘要: " . htmlspecialchars(substr($article['abstract'], 0, 50)) . "...</p>";
                } elseif (strpos($line, '正文:') === 0) {
                    $currentSection = 'content';
                    echo "<p style='color: green;'>📖 开始读取正文内容</p>";
                } elseif ($currentSection === 'content') {
                    $contentLines[] = $line;
                    if (count($contentLines) % 5 == 0) {
                        echo "<p style='color: gray; font-size: 11px;'>📝 已读取正文 " . count($contentLines) . " 行</p>";
                    }
                }
            }
            
            // 显示解析结果
            echo "<p>📝 解析结果:</p>";
            echo "<ul>";
            echo "<li>标题: " . ($article['title'] ?? '未找到') . "</li>";
            echo "<li>作者: " . ($article['authors'] ?? '未找到') . "</li>";
            echo "<li>期刊: " . ($article['journal'] ?? '未找到') . "</li>";
            echo "<li>分类: " . ($article['category'] ?? '未找到') . "</li>";
            echo "<li>发表日期: " . ($article['publication_date'] ?? '未找到') . "</li>";
            echo "<li>正文行数: " . count($contentLines) . "</li>";
            echo "</ul>";
            
            // 验证必需字段
            echo "<p>🔍 开始验证必需字段...</p>";
            $required = ['title', 'authors', 'journal', 'category', 'publication_date'];
            foreach ($required as $field) {
                if (empty($article[$field])) {
                    echo "<p style='color: red;'>❌ 缺少字段: $field</p>";
                    return ['success' => false, 'error' => "缺少必需字段: $field"];
                } else {
                    echo "<p style='color: green; font-size: 12px;'>✅ 字段 $field: " . htmlspecialchars($article[$field]) . "</p>";
                }
            }
            
            echo "<p style='color: green;'>✅ 所有必需字段验证通过</p>";
            
            // 检查文章是否已存在
            echo "<p>🔍 检查文章是否已存在...</p>";
            $checkStmt = $conn->prepare("SELECT id FROM articles WHERE title = ?");
            $checkStmt->bind_param('s', $article['title']);
            $checkStmt->execute();
            $result = $checkStmt->get_result();
            if ($result->fetch_assoc()) {
                $checkStmt->close();
                echo "<p style='color: orange;'>⚠️ 文章已存在，跳过导入</p>";
                return ['success' => false, 'error' => '文章已存在'];
            }
            $checkStmt->close();
            echo "<p style='color: green;'>✅ 文章不存在，可以导入</p>";
            
            // 组装正文
            echo "<p>📝 组装正文内容...</p>";
            $article['content'] = implode("\n\n", $contentLines);
            echo "<p>📝 正文总长度: " . strlen($article['content']) . " 字符</p>";
            if (empty($article['abstract'])) {
                $article['abstract'] = substr($article['content'], 0, 200) . '...';
                echo "<p>📝 自动生成摘要: " . htmlspecialchars(substr($article['abstract'], 0, 50)) . "...</p>";
            }
            
            // 生成其他字段
            echo "<p>🔧 生成其他字段...</p>";
            $article['tags'] = $article['category'] . ',' . $article['journal'];
            $article['keywords'] = $article['category'] . ',' . $article['journal'];
            $article['doi'] = '10.1000/example.' . uniqid();
            $article['url'] = 'https://example.com/' . uniqid();
            $article['image_url'] = $imageUrl; // 添加图片URL
            $article['views_count'] = 0;
            $article['likes_count'] = 0;
            $article['comments_count'] = 0;
            $article['collections_count'] = 0;
            $article['daily_views'] = 0;
            $article['weekly_views'] = 0;
            $article['hot_score'] = 0;
            echo "<p style='color: green;'>✅ 其他字段生成完成</p>";
            if (!empty($imageUrl)) {
                echo "<p style='color: green;'>🖼️ 配图URL: " . htmlspecialchars($imageUrl) . "</p>";
            }
            
            // 插入数据库
            echo "<hr style='margin: 20px 0;'>";
            echo "<p>💾 <strong>准备插入数据库...</strong></p>";
            echo "<p>📊 最终数据预览:</p>";
            echo "<ul style='font-size: 12px;'>";
            echo "<li>标题: " . htmlspecialchars(substr($article['title'], 0, 50)) . "...</li>";
            echo "<li>期刊: " . htmlspecialchars($article['journal']) . "</li>";
            echo "<li>分类: " . htmlspecialchars($article['category']) . "</li>";
            echo "<li>发表日期: " . htmlspecialchars($article['publication_date']) . "</li>";
            echo "<li>正文字符数: " . strlen($article['content']) . "</li>";
            echo "</ul>";
            
            $sql = "INSERT INTO articles (
                title, abstract, content, authors, journal, category, tags, doi, 
                publication_date, url, keywords, image_url, views_count, likes_count, 
                comments_count, collections_count, daily_views, weekly_views, hot_score
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
            
            echo "<p>🔧 准备SQL语句...</p>";
            $stmt = $conn->prepare($sql);
            if (!$stmt) {
                echo "<p style='color: red;'>❌ SQL准备失败: " . htmlspecialchars($conn->error) . "</p>";
                return ['success' => false, 'error' => 'SQL准备失败: ' . $conn->error];
            }
            echo "<p style='color: green;'>✅ SQL语句准备成功</p>";
            
            echo "<p>🔗 绑定参数...</p>";
            $stmt->bind_param(
                'ssssssssssssiiiiiid',
                $article['title'],
                $article['abstract'],
                $article['content'],
                $article['authors'],
                $article['journal'],
                $article['category'],
                $article['tags'],
                $article['doi'],
                $article['publication_date'],
                $article['url'],
                $article['keywords'],
                $article['image_url'],
                $article['views_count'],
                $article['likes_count'],
                $article['comments_count'],
                $article['collections_count'],
                $article['daily_views'],
                $article['weekly_views'],
                $article['hot_score']
            );
            echo "<p style='color: green;'>✅ 参数绑定成功</p>";
            
            echo "<p>⚡ 执行SQL语句...</p>";
            $result = $stmt->execute();
            if (!$result) {
                echo "<p style='color: red; font-weight: bold;'>❌ SQL执行失败!</p>";
                echo "<p style='color: red;'>错误信息: " . htmlspecialchars($stmt->error) . "</p>";
                echo "<p style='color: red;'>错误代码: " . $stmt->errno . "</p>";
                
                // 检查是否是期刊字段问题
                if (strpos($stmt->error, 'journal') !== false) {
                    echo "<p style='color: orange;'>💡 提示: 期刊字段只支持 'Science' 或 'Nature'，当前值: " . htmlspecialchars($article['journal']) . "</p>";
                }
                
                $stmt->close();
                return ['success' => false, 'error' => 'SQL执行失败: ' . $stmt->error];
            }
            
            echo "<p style='color: green; font-weight: bold;'>🎉 数据库插入成功!</p>";
            echo "<p style='color: green;'>✅ 文章ID: " . $conn->insert_id . "</p>";
            $stmt->close();
            
            return ['success' => true, 'title' => $article['title']];
            
        } catch (Exception $e) {
            return ['success' => false, 'error' => $e->getMessage()];
        }
    }
}

// 如果直接访问此文件，则执行导入
if (basename(__FILE__) == basename($_SERVER["SCRIPT_FILENAME"])) {
    ArticleImporter::importFromFiles();
}
?>
