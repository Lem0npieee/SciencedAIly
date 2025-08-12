// 文章页面JavaScript功能
let currentArticleId = null;
let currentUser = null;
let isLiked = false;
let isCollected = false;
let commentPage = 1;
let hasMoreComments = true;

// 页面加载完成后初始化
document.addEventListener('DOMContentLoaded', function() {
    // 获取文章ID
    const urlParams = new URLSearchParams(window.location.search);
    currentArticleId = urlParams.get('id');
    
    if (!currentArticleId) {
        showError('缺少文章ID参数');
        return;
    }
    
    // 初始化页面
    checkLoginStatus();
    loadArticleContent();
    setupScrollHandlers();
    setupCommentForm();
});

// 检查登录状态
async function checkLoginStatus() {
    try {
        const response = await fetch('../api/check_login.php');
        const data = await response.json();
        
        const authLink = document.getElementById('authLink');
        if (data.logged_in) {
            currentUser = data;
            authLink.textContent = data.username;
            authLink.href = 'dashboard.html';
        } else {
            authLink.textContent = '登录';
            authLink.href = 'login.html';
        }
    } catch (error) {
        console.error('检查登录状态失败:', error);
    }
}

// 加载文章内容
async function loadArticleContent() {
    try {
        // 显示加载状态
        document.getElementById('loadingState').style.display = 'block';
        document.getElementById('errorState').style.display = 'none';
        document.getElementById('articleContent').style.display = 'none';
        
        // 获取文章详情 (临时使用简化版API)
        const response = await fetch(`../api/get_article_detail_simple.php?id=${currentArticleId}`);
        const responseText = await response.text();
        
        console.log('API响应状态:', response.status);
        console.log('API原始响应:', responseText);
        
        let data;
        try {
            data = JSON.parse(responseText);
        } catch (jsonError) {
            console.error('JSON解析错误:', jsonError);
            throw new Error(`API返回了无效的JSON格式数据。原始响应: ${responseText.substring(0, 200)}...`);
        }
        
        if (!data.success) {
            throw new Error(data.message || '文章不存在');
        }
        
        const article = data.article;
        
        // 更新页面标题
        document.title = `${article.title} - SciencedAIly`;
        
        // 填充文章内容
        fillArticleContent(article);
        
        // 记录浏览量
        recordView();
        
        // 加载用户交互状态
        if (currentUser) {
            loadUserInteractions();
        }
        
        // 加载评论
        loadComments();
        
        // 加载相关文章
        if (article.category_id) {
            loadRelatedArticles(article.category_id);
        }
        
        // 生成目录
        generateTOC();
        
        // 隐藏加载状态，显示文章内容
        document.getElementById('loadingState').style.display = 'none';
        document.getElementById('articleContent').style.display = 'block';
        
    } catch (error) {
        console.error('加载文章失败:', error);
        showError(error.message);
    }
}

// 填充文章内容
function fillArticleContent(article) {
    // 期刊标签
    document.getElementById('journalBadge').textContent = article.journal;
    
    // 分类标签
    document.getElementById('categoryBadge').textContent = article.category_name;
    
    // 发表日期
    document.getElementById('publishDate').textContent = formatDate(article.publish_date);
    
    // 标题
    document.getElementById('articleTitle').textContent = article.title;
    
    // 作者
    document.getElementById('articleAuthors').textContent = article.authors;
    
    // 统计数据
    document.getElementById('viewCount').textContent = article.views_count || 0;
    document.getElementById('likeCount').textContent = article.likes_count || 0;
    document.getElementById('collectCount').textContent = article.collections_count || 0;
    
    // 摘要
    document.getElementById('articleAbstract').textContent = article.abstract;
    
    // 正文（支持HTML格式）
    const articleBody = document.getElementById('articleBody');
    articleBody.innerHTML = formatArticleContent(article.content);
    
    // 更新操作按钮的计数
    document.getElementById('likeCountBtn').textContent = article.likes_count || 0;
    document.getElementById('collectCountBtn').textContent = article.collections_count || 0;
}

// 格式化文章内容
function formatArticleContent(content) {
    // 将换行符转换为段落
    let formattedContent = content
        .split('\n\n')
        .filter(paragraph => paragraph.trim())
        .map(paragraph => `<p>${paragraph.trim()}</p>`)
        .join('');
    
    // 如果没有段落分割，至少包装在p标签中
    if (!formattedContent.includes('<p>')) {
        formattedContent = `<p>${content}</p>`;
    }
    
    return formattedContent;
}

// 格式化日期
function formatDate(dateString) {
    const date = new Date(dateString);
    return date.toLocaleDateString('zh-CN', {
        year: 'numeric',
        month: 'long',
        day: 'numeric'
    });
}

// 记录浏览量
async function recordView() {
    try {
        await fetch('../api/record_view.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
            },
            body: JSON.stringify({
                article_id: currentArticleId
            })
        });
    } catch (error) {
        console.error('记录浏览量失败:', error);
    }
}

// 加载用户交互状态
async function loadUserInteractions() {
    try {
        const response = await fetch(`../api/get_user_interactions.php?article_id=${currentArticleId}`);
        const data = await response.json();
        
        if (data.success) {
            isLiked = data.is_liked;
            isCollected = data.is_collected;
            
            // 更新按钮状态
            updateActionButtons();
        }
    } catch (error) {
        console.error('加载用户交互状态失败:', error);
    }
}

// 更新操作按钮状态
function updateActionButtons() {
    const likeBtn = document.getElementById('likeBtn');
    const collectBtn = document.getElementById('collectBtn');
    
    if (isLiked) {
        likeBtn.classList.add('active');
        likeBtn.querySelector('.action-text').textContent = '已点赞';
    } else {
        likeBtn.classList.remove('active');
        likeBtn.querySelector('.action-text').textContent = '点赞';
    }
    
    if (isCollected) {
        collectBtn.classList.add('active');
        collectBtn.querySelector('.action-text').textContent = '已收藏';
    } else {
        collectBtn.classList.remove('active');
        collectBtn.querySelector('.action-text').textContent = '收藏';
    }
}

// 切换点赞状态
async function toggleLike() {
    if (!currentUser) {
        alert('请先登录');
        window.location.href = 'login.html';
        return;
    }
    
    try {
        const response = await fetch('../api/toggle_like.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
            },
            body: JSON.stringify({
                article_id: currentArticleId
            })
        });
        
        const data = await response.json();
        
        if (data.success) {
            isLiked = data.is_liked;
            
            // 更新计数
            const likeCountElements = [
                document.getElementById('likeCount'),
                document.getElementById('likeCountBtn')
            ];
            
            likeCountElements.forEach(el => {
                el.textContent = data.like_count;
            });
            
            // 更新按钮状态
            updateActionButtons();
            
            // 显示反馈动画
            showActionFeedback('like', isLiked);
        } else {
            throw new Error(data.message);
        }
    } catch (error) {
        console.error('点赞操作失败:', error);
        alert('操作失败，请重试');
    }
}

// 切换收藏状态
async function toggleCollect() {
    if (!currentUser) {
        alert('请先登录');
        window.location.href = 'login.html';
        return;
    }
    
    try {
        const response = await fetch('../api/toggle_collect.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
            },
            body: JSON.stringify({
                article_id: currentArticleId
            })
        });
        
        const data = await response.json();
        
        if (data.success) {
            isCollected = data.is_collected;
            
            // 更新计数
            const collectCountElements = [
                document.getElementById('collectCount'),
                document.getElementById('collectCountBtn')
            ];
            
            collectCountElements.forEach(el => {
                el.textContent = data.collect_count;
            });
            
            // 更新按钮状态
            updateActionButtons();
            
            // 显示反馈动画
            showActionFeedback('collect', isCollected);
        } else {
            throw new Error(data.message);
        }
    } catch (error) {
        console.error('收藏操作失败:', error);
        alert('操作失败，请重试');
    }
}

// 显示操作反馈动画
function showActionFeedback(action, isActive) {
    const btn = document.getElementById(action === 'like' ? 'likeBtn' : 'collectBtn');
    
    // 添加动画效果
    btn.style.transform = 'scale(1.1)';
    btn.style.transition = 'transform 0.2s ease';
    
    setTimeout(() => {
        btn.style.transform = 'scale(1)';
    }, 200);
    
    // 显示提示消息
    const message = action === 'like' 
        ? (isActive ? '👍 点赞成功！' : '取消点赞')
        : (isActive ? '⭐ 收藏成功！' : '取消收藏');
    
    showToast(message);
}

// 分享文章
function shareArticle() {
    const title = document.getElementById('articleTitle').textContent;
    const url = window.location.href;
    
    if (navigator.share) {
        // 使用原生分享API
        navigator.share({
            title: title,
            text: '推荐一篇好文章',
            url: url
        });
    } else {
        // 复制链接到剪贴板
        navigator.clipboard.writeText(url).then(() => {
            showToast('📤 链接已复制到剪贴板');
        }).catch(() => {
            // 降级方案
            const textArea = document.createElement('textarea');
            textArea.value = url;
            document.body.appendChild(textArea);
            textArea.select();
            document.execCommand('copy');
            document.body.removeChild(textArea);
            showToast('📤 链接已复制到剪贴板');
        });
    }
}

// 滚动到评论区
function scrollToComments() {
    document.getElementById('commentsSection').scrollIntoView({
        behavior: 'smooth'
    });
}

// 加载评论
async function loadComments() {
    try {
        const response = await fetch(`../api/get_comments.php?article_id=${currentArticleId}&page=${commentPage}`);
        const data = await response.json();
        
        if (data.success) {
            const commentsList = document.getElementById('commentsList');
            
            if (commentPage === 1) {
                commentsList.innerHTML = '';
            }
            
            data.comments.forEach(comment => {
                const commentElement = createCommentElement(comment);
                commentsList.appendChild(commentElement);
            });
            
            // 更新评论总数
            document.getElementById('totalCommentCount').textContent = `(${data.total})`;
            document.getElementById('commentCountBtn').textContent = data.total;
            
            // 更新加载更多按钮状态
            hasMoreComments = data.has_more;
            const loadMoreBtn = document.getElementById('loadMoreComments');
            loadMoreBtn.style.display = hasMoreComments ? 'block' : 'none';
        }
    } catch (error) {
        console.error('加载评论失败:', error);
    }
}

// 创建评论元素
function createCommentElement(comment) {
    const div = document.createElement('div');
    div.className = 'comment-item';
    div.innerHTML = `
        <div class="comment-header">
            <div class="comment-author">
                <div class="comment-avatar">${comment.username.charAt(0).toUpperCase()}</div>
                <span class="comment-username">${comment.username}</span>
            </div>
            <span class="comment-date">${formatCommentDate(comment.created_at)}</span>
        </div>
        <div class="comment-content">${escapeHtml(comment.content)}</div>
        <div class="comment-actions">
            <button class="comment-action" onclick="likeComment(${comment.id})">
                <span>👍</span>
                <span>${comment.likes || 0}</span>
            </button>
            <button class="comment-action" onclick="replyToComment(${comment.id})">
                <span>💬</span>
                <span>回复</span>
            </button>
        </div>
    `;
    return div;
}

// 格式化评论日期
function formatCommentDate(dateString) {
    const date = new Date(dateString);
    const now = new Date();
    const diff = now - date;
    
    const minutes = Math.floor(diff / 60000);
    const hours = Math.floor(diff / 3600000);
    const days = Math.floor(diff / 86400000);
    
    if (minutes < 1) {
        return '刚刚';
    } else if (minutes < 60) {
        return `${minutes}分钟前`;
    } else if (hours < 24) {
        return `${hours}小时前`;
    } else if (days < 7) {
        return `${days}天前`;
    } else {
        return date.toLocaleDateString('zh-CN');
    }
}

// HTML转义
function escapeHtml(text) {
    const div = document.createElement('div');
    div.textContent = text;
    return div.innerHTML;
}

// 设置评论表单
function setupCommentForm() {
    const commentInput = document.getElementById('commentInput');
    const charCount = document.getElementById('charCount');
    
    commentInput.addEventListener('input', function() {
        const length = this.value.length;
        charCount.textContent = length;
        
        if (length > 500) {
            charCount.style.color = '#ef4444';
        } else if (length > 400) {
            charCount.style.color = '#f59e0b';
        } else {
            charCount.style.color = '#64748b';
        }
    });
}

// 提交评论
async function submitComment() {
    if (!currentUser) {
        alert('请先登录');
        window.location.href = 'login.html';
        return;
    }
    
    const commentInput = document.getElementById('commentInput');
    const content = commentInput.value.trim();
    
    if (!content) {
        alert('请输入评论内容');
        return;
    }
    
    if (content.length > 500) {
        alert('评论内容不能超过500字');
        return;
    }
    
    try {
        const response = await fetch('../api/submit_comment.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
            },
            body: JSON.stringify({
                article_id: currentArticleId,
                content: content
            })
        });
        
        const data = await response.json();
        
        if (data.success) {
            // 清空输入框
            commentInput.value = '';
            document.getElementById('charCount').textContent = '0';
            
            // 重新加载评论
            commentPage = 1;
            loadComments();
            
            showToast('💬 评论发表成功！');
        } else {
            throw new Error(data.message);
        }
    } catch (error) {
        console.error('提交评论失败:', error);
        alert('评论发表失败，请重试');
    }
}

// 加载更多评论
function loadMoreComments() {
    if (hasMoreComments) {
        commentPage++;
        loadComments();
    }
}

// 加载相关文章
async function loadRelatedArticles(categoryId) {
    try {
        const response = await fetch(`../api/get_related_articles.php?category_id=${categoryId}&exclude_id=${currentArticleId}&limit=5`);
        const data = await response.json();
        
        if (data.success && data.articles.length > 0) {
            const relatedContainer = document.getElementById('relatedArticles');
            relatedContainer.innerHTML = '';
            
            data.articles.forEach(article => {
                const articleElement = createRelatedArticleElement(article);
                relatedContainer.appendChild(articleElement);
            });
        }
    } catch (error) {
        console.error('加载相关文章失败:', error);
    }
}

// 创建相关文章元素
function createRelatedArticleElement(article) {
    const a = document.createElement('a');
    a.href = `article.html?id=${article.id}`;
    a.className = 'related-item';
    a.innerHTML = `
        <div class="related-item-title">${article.title}</div>
        <div class="related-item-meta">
            ${article.journal} • ${formatDate(article.publish_date)}
        </div>
    `;
    return a;
}

// 生成文章目录
function generateTOC() {
    const tocContent = document.getElementById('tocContent');
    const articleBody = document.getElementById('articleBody');
    const headings = articleBody.querySelectorAll('h1, h2, h3, h4, h5, h6');
    
    if (headings.length === 0) {
        tocContent.innerHTML = '<p style="color: #64748b; font-size: 0.9rem;">暂无目录</p>';
        return;
    }
    
    const ul = document.createElement('ul');
    
    headings.forEach((heading, index) => {
        // 为标题添加ID
        if (!heading.id) {
            heading.id = `heading-${index}`;
        }
        
        const li = document.createElement('li');
        const a = document.createElement('a');
        a.href = `#${heading.id}`;
        a.textContent = heading.textContent;
        a.className = `toc-level-${heading.tagName.charAt(1)}`;
        
        // 平滑滚动到对应标题
        a.addEventListener('click', function(e) {
            e.preventDefault();
            heading.scrollIntoView({
                behavior: 'smooth',
                block: 'start'
            });
            
            // 更新活跃状态
            document.querySelectorAll('.toc-content a').forEach(link => {
                link.classList.remove('active');
            });
            a.classList.add('active');
        });
        
        li.appendChild(a);
        ul.appendChild(li);
    });
    
    tocContent.appendChild(ul);
}

// 设置滚动处理器
function setupScrollHandlers() {
    // 返回顶部按钮
    const backToTopBtn = document.getElementById('backToTop');
    
    window.addEventListener('scroll', function() {
        if (window.pageYOffset > 300) {
            backToTopBtn.style.display = 'block';
        } else {
            backToTopBtn.style.display = 'none';
        }
        
        // 更新目录中的活跃项
        updateActiveTOCItem();
    });
}

// 更新目录中的活跃项
function updateActiveTOCItem() {
    const headings = document.querySelectorAll('#articleBody h1, #articleBody h2, #articleBody h3, #articleBody h4, #articleBody h5, #articleBody h6');
    const tocLinks = document.querySelectorAll('.toc-content a');
    
    let activeIndex = -1;
    const scrollTop = window.pageYOffset;
    
    headings.forEach((heading, index) => {
        if (heading.offsetTop <= scrollTop + 100) {
            activeIndex = index;
        }
    });
    
    tocLinks.forEach((link, index) => {
        if (index === activeIndex) {
            link.classList.add('active');
        } else {
            link.classList.remove('active');
        }
    });
}

// 返回顶部
function scrollToTop() {
    window.scrollTo({
        top: 0,
        behavior: 'smooth'
    });
}

// 显示错误信息
function showError(message) {
    document.getElementById('loadingState').style.display = 'none';
    document.getElementById('articleContent').style.display = 'none';
    
    const errorState = document.getElementById('errorState');
    const errorMessage = document.getElementById('errorMessage');
    
    errorMessage.textContent = message;
    errorState.style.display = 'block';
}

// 显示提示消息
function showToast(message) {
    // 创建提示元素
    const toast = document.createElement('div');
    toast.style.cssText = `
        position: fixed;
        top: 20px;
        right: 20px;
        background: rgba(79, 70, 229, 0.9);
        color: white;
        padding: 15px 20px;
        border-radius: 8px;
        font-size: 0.9rem;
        font-weight: 500;
        z-index: 10000;
        transform: translateX(100%);
        transition: transform 0.3s ease;
        backdrop-filter: blur(10px);
        box-shadow: 0 4px 12px rgba(0, 0, 0, 0.15);
    `;
    toast.textContent = message;
    
    document.body.appendChild(toast);
    
    // 显示动画
    setTimeout(() => {
        toast.style.transform = 'translateX(0)';
    }, 100);
    
    // 自动隐藏
    setTimeout(() => {
        toast.style.transform = 'translateX(100%)';
        setTimeout(() => {
            document.body.removeChild(toast);
        }, 300);
    }, 3000);
}

// 搜索功能（重定向到主页）
function searchArticles() {
    const searchInput = document.getElementById('searchInput');
    const query = searchInput.value.trim();
    
    if (query) {
        window.location.href = `../index.html?search=${encodeURIComponent(query)}`;
    }
}

// 评论点赞（待实现）
function likeComment(commentId) {
    if (!currentUser) {
        alert('请先登录');
        return;
    }
    
    // TODO: 实现评论点赞功能
    console.log('点赞评论:', commentId);
}

// 回复评论（待实现）
function replyToComment(commentId) {
    if (!currentUser) {
        alert('请先登录');
        return;
    }
    
    // TODO: 实现评论回复功能
    console.log('回复评论:', commentId);
}
