// 全局变量
let currentUser = null;
let currentPage = 1;
let currentFilter = { type: 'all', value: 'all' };
let articlesCache = {};

// 页面加载完成后初始化
document.addEventListener('DOMContentLoaded', function() {
    checkLoginStatus();
    loadCategories();
    loadHomeArticles();
    loadStatistics();
    
    // 绑定搜索事件
    document.getElementById('searchInput').addEventListener('keypress', function(e) {
        if (e.key === 'Enter') {
            searchArticles();
        }
    });
});

// 检查登录状态
async function checkLoginStatus() {
    try {
        const response = await fetch('api/check_login.php');
        const data = await response.json();
        
        const authLink = document.getElementById('authLink');
        if (data.logged_in) {
            currentUser = data;
            authLink.textContent = data.username;
            authLink.href = 'pages/dashboard.html';
        } else {
            authLink.textContent = '登录';
            authLink.href = 'pages/login.html';
        }
    } catch (error) {
        console.error('检查登录状态失败:', error);
    }
}

// 加载分类列表
async function loadCategories() {
    try {
        const response = await fetch('api/get_categories.php');
        const categories = await response.json();
        
        const categoryList = document.getElementById('categoryList');
        if (categoryList && Array.isArray(categories)) {
            categories.forEach(category => {
                const li = document.createElement('li');
                li.innerHTML = `<a href="#" onclick="filterByCategory('${category.name}')">${category.name}</a>`;
                categoryList.appendChild(li);
            });
        }
    } catch (error) {
        console.error('加载分类失败:', error);
    }
}

// 加载首页文章
async function loadHomeArticles() {
    try {
        // 加载热门文章
        const hotResponse = await fetch('api/get_articles.php?type=hot&limit=6');
        const hotArticles = await hotResponse.json();
        displayArticles(hotArticles, 'hotArticles');
        
        // 加载推荐文章
        const recResponse = await fetch('api/get_articles.php?type=recommended&limit=6');
        const recArticles = await recResponse.json();
        displayArticles(recArticles, 'recommendedArticles');
        
        // 加载热门文章列表
        loadTrendingArticles();
        
    } catch (error) {
        console.error('加载首页文章失败:', error);
        showNoArticles('hotArticles');
        showNoArticles('recommendedArticles');
    }
}

// 加载热门文章列表
async function loadTrendingArticles() {
    try {
        const response = await fetch('api/get_articles.php?type=trending&limit=5');
        const articles = await response.json();
        
        const trendingList = document.getElementById('trendingList');
        if (trendingList) {
            trendingList.innerHTML = '';
            
            if (Array.isArray(articles) && articles.length > 0) {
                articles.forEach((article, index) => {
                    const li = document.createElement('li');
                    li.className = 'trending-item';
                    li.onclick = () => openArticle(article.id);
                    li.innerHTML = `
                        <div class="trending-rank">${index + 1}</div>
                        <div class="trending-content">
                            <div class="trending-title">${truncateText(article.title, 50)}</div>
                            <div class="trending-meta">${article.journal} • ${article.views_count} 阅读</div>
                        </div>
                    `;
                    trendingList.appendChild(li);
                });
            } else {
                trendingList.innerHTML = '<li style="color: #6b7280; text-align: center; padding: 20px;">暂无热门文章</li>';
            }
        }
    } catch (error) {
        console.error('加载热门文章失败:', error);
        const trendingList = document.getElementById('trendingList');
        if (trendingList) {
            trendingList.innerHTML = '<li style="color: #6b7280; text-align: center; padding: 20px;">加载失败</li>';
        }
    }
}

// 加载统计信息
async function loadStatistics() {
    try {
        const response = await fetch('api/get_statistics.php');
        const stats = await response.json();
        
        document.getElementById('totalArticles').textContent = stats.articles || 0;
        document.getElementById('totalUsers').textContent = stats.users || 0;
        document.getElementById('totalCategories').textContent = stats.categories || 0;
    } catch (error) {
        console.error('加载统计信息失败:', error);
    }
}

// 显示文章列表
function displayArticles(articles, containerId) {
    const container = document.getElementById(containerId);
    container.innerHTML = '';
    
    if (!articles || articles.length === 0) {
        showNoArticles(containerId);
        return;
    }
    
    articles.forEach(article => {
        const articleCard = createArticleCard(article);
        container.appendChild(articleCard);
    });
}

// 创建文章卡片
function createArticleCard(article) {
    const card = document.createElement('div');
    card.className = 'article-card';
    card.onclick = () => openArticle(article.id);
    
    // 处理图片
    const imageContent = article.image_url 
        ? `<img src="${article.image_url}" alt="${article.title}" style="width: 100%; height: 100%; object-fit: cover;">`
        : getJournalIcon(article.journal);
    
    // 格式化日期
    const publishDate = new Date(article.publication_date).toLocaleDateString('zh-CN');
    
    card.innerHTML = `
        <div class="article-image">
            ${imageContent}
            <div class="journal-badge">${article.journal}</div>
        </div>
        <div class="article-content">
            <h3 class="article-title">${article.title}</h3>
            <div class="article-meta">
                <span>📅 ${publishDate}</span>
                <span>👁️ ${article.views_count}</span>
                <span>📂 ${article.category}</span>
            </div>
            <div class="article-abstract">
                ${article.abstract || '暂无摘要'}
            </div>
            <div class="article-actions">
                <div class="action-buttons">
                    <button class="action-btn" onclick="event.stopPropagation(); toggleLike(${article.id}, this)">
                        ❤️ ${article.likes_count}
                    </button>
                    <button class="action-btn" onclick="event.stopPropagation(); toggleCollect(${article.id}, this)">
                        ⭐ ${article.collections_count}
                    </button>
                    <button class="action-btn" onclick="event.stopPropagation(); showComments(${article.id})">
                        💬 ${article.comments_count}
                    </button>
                </div>
                <div class="article-stats">
                    <span>热度: ${article.hot_score || 0}</span>
                </div>
            </div>
        </div>
    `;
    
    return card;
}

// 获取期刊图标
function getJournalIcon(journal) {
    const icons = {
        'Science': '🔬',
        'Nature': '🌿'
    };
    return `<div style="font-size: 4rem;">${icons[journal] || '📄'}</div>`;
}

// 显示无文章提示
function showNoArticles(containerId) {
    const container = document.getElementById(containerId);
    container.innerHTML = `
        <div style="grid-column: 1 / -1; text-align: center; padding: 60px 20px; color: #6b7280;">
            <div style="font-size: 3rem; margin-bottom: 20px;">📝</div>
            <h3>暂无文章</h3>
            <p>请稍后再来查看，或尝试其他分类</p>
        </div>
    `;
}

// 切换页面section
function showSection(sectionName) {
    // 隐藏所有section
    document.querySelectorAll('main section').forEach(section => {
        section.style.display = 'none';
    });
    
    // 更新导航状态
    document.querySelectorAll('.nav-links a').forEach(link => {
        link.classList.remove('active');
    });
    event.target.classList.add('active');
    
    // 显示对应section
    switch(sectionName) {
        case 'home':
            document.getElementById('homeSection').style.display = 'block';
            loadHomeArticles();
            break;
        case 'science':
            document.getElementById('scienceSection').style.display = 'block';
            loadJournalArticles('Science', 'scienceArticles');
            break;
        case 'nature':
            document.getElementById('natureSection').style.display = 'block';
            loadJournalArticles('Nature', 'natureArticles');
            break;
    }
}

// 加载期刊文章
async function loadJournalArticles(journal, containerId) {
    try {
        const response = await fetch(`api/get_articles.php?journal=${journal}&page=${currentPage}`);
        const data = await response.json();
        displayArticles(data.articles, containerId);
        updatePagination(data.pagination);
    } catch (error) {
        console.error(`加载${journal}文章失败:`, error);
        showNoArticles(containerId);
    }
}

// 按分类筛选
function filterByCategory(category) {
    currentFilter = { type: 'category', value: category };
    updateFilterUI('category', category);
    loadFilteredArticles();
}

// 按期刊筛选
function filterByJournal(journal) {
    currentFilter = { type: 'journal', value: journal };
    updateFilterUI('journal', journal);
    loadFilteredArticles();
}

// 更新筛选UI状态
function updateFilterUI(type, value) {
    if (type === 'category') {
        document.querySelectorAll('.category-list a').forEach(link => {
            link.classList.remove('active');
        });
        event.target.classList.add('active');
    } else if (type === 'journal') {
        document.querySelectorAll('.journal-list a').forEach(link => {
            link.classList.remove('active');
        });
        event.target.classList.add('active');
    }
}

// 加载筛选后的文章
async function loadFilteredArticles() {
    try {
        let url = `api/get_articles.php?page=${currentPage}`;
        if (currentFilter.type === 'category' && currentFilter.value !== 'all') {
            url += `&category=${encodeURIComponent(currentFilter.value)}`;
        } else if (currentFilter.type === 'journal' && currentFilter.value !== 'all') {
            url += `&journal=${currentFilter.value}`;
        }
        
        const response = await fetch(url);
        const data = await response.json();
        
        // 显示在首页推荐区域
        displayArticles(data.articles, 'recommendedArticles');
        updatePagination(data.pagination);
        
    } catch (error) {
        console.error('加载筛选文章失败:', error);
    }
}

// 搜索文章
async function searchArticles() {
    const query = document.getElementById('searchInput').value.trim();
    if (!query) return;
    
    try {
        const response = await fetch(`api/search_articles.php?q=${encodeURIComponent(query)}&page=${currentPage}`);
        const data = await response.json();
        
        // 显示搜索结果
        document.querySelectorAll('main section').forEach(section => {
            section.style.display = 'none';
        });
        document.getElementById('searchSection').style.display = 'block';
        
        displayArticles(data.articles, 'searchResults');
        updatePagination(data.pagination);
        
    } catch (error) {
        console.error('搜索失败:', error);
        showNoArticles('searchResults');
    }
}

// 点赞功能
async function toggleLike(articleId, button) {
    if (!currentUser) {
        alert('请先登录');
        return;
    }
    
    try {
        const response = await fetch('api/toggle_like.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ article_id: articleId })
        });
        
        const data = await response.json();
        if (data.success) {
            button.innerHTML = `❤️ ${data.like_count}`;
            button.classList.toggle('liked', data.liked);
        }
    } catch (error) {
        console.error('点赞失败:', error);
    }
}

// 收藏功能
async function toggleCollect(articleId, button) {
    if (!currentUser) {
        alert('请先登录');
        return;
    }
    
    try {
        const response = await fetch('api/toggle_collect.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ article_id: articleId })
        });
        
        const data = await response.json();
        if (data.success) {
            button.innerHTML = `⭐ ${data.collect_count}`;
            button.classList.toggle('collected', data.collected);
        }
    } catch (error) {
        console.error('收藏失败:', error);
    }
}

// 显示评论
function showComments(articleId) {
    // TODO: 实现评论功能
    console.log('显示文章评论:', articleId);
}

// 打开文章详情
function openArticle(articleId) {
    // 跳转到文章详情页（浏览量将在文章详情页记录）
    window.location.href = `pages/article.html?id=${articleId}`;
}

// 更新分页
function updatePagination(pagination) {
    const paginationDiv = document.getElementById('pagination');
    paginationDiv.innerHTML = '';
    
    if (!pagination || pagination.total_pages <= 1) return;
    
    // 上一页
    if (pagination.current_page > 1) {
        const prevBtn = document.createElement('a');
        prevBtn.href = '#';
        prevBtn.textContent = '‹ 上一页';
        prevBtn.onclick = (e) => {
            e.preventDefault();
            goToPage(pagination.current_page - 1);
        };
        paginationDiv.appendChild(prevBtn);
    }
    
    // 页码
    for (let i = Math.max(1, pagination.current_page - 2); 
         i <= Math.min(pagination.total_pages, pagination.current_page + 2); 
         i++) {
        const pageBtn = document.createElement(i === pagination.current_page ? 'span' : 'a');
        pageBtn.textContent = i;
        if (i === pagination.current_page) {
            pageBtn.className = 'current';
        } else {
            pageBtn.href = '#';
            pageBtn.onclick = (e) => {
                e.preventDefault();
                goToPage(i);
            };
        }
        paginationDiv.appendChild(pageBtn);
    }
    
    // 下一页
    if (pagination.current_page < pagination.total_pages) {
        const nextBtn = document.createElement('a');
        nextBtn.href = '#';
        nextBtn.textContent = '下一页 ›';
        nextBtn.onclick = (e) => {
            e.preventDefault();
            goToPage(pagination.current_page + 1);
        };
        paginationDiv.appendChild(nextBtn);
    }
}

// 跳转页面
function goToPage(page) {
    currentPage = page;
    // 根据当前显示的section重新加载数据
    const activeSection = document.querySelector('main section[style*="block"]').id;
    
    switch(activeSection) {
        case 'homeSection':
            loadHomeArticles();
            break;
        case 'scienceSection':
            loadJournalArticles('Science', 'scienceArticles');
            break;
        case 'natureSection':
            loadJournalArticles('Nature', 'natureArticles');
            break;
        case 'searchSection':
            searchArticles();
            break;
    }
}

// 工具函数：截取文本
function truncateText(text, maxLength) {
    if (text.length <= maxLength) return text;
    return text.substring(0, maxLength) + '...';
}
