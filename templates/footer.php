    <!-- Mobil Alt Navigasyon Menüsü -->
    <?php if ($user_is_logged_in): ?>
    <?php endif; ?>

    <!-- Bildirme Onay Modalı -->
    <div id="report-confirmation-modal" class="fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center p-4 hidden z-50">
        <div class="bg-white rounded-lg shadow-xl w-full max-w-sm p-6 text-center">
            <h3 class="text-lg font-medium leading-6 text-gray-900 mb-2">İçeriği Bildir</h3>
            <p class="text-sm text-gray-500 mb-4">Bu içeriğin topluluk kurallarını ihlal ettiğini düşünüyor musun? Bildirimin yönetici tarafından incelenecektir.</p>
            <div class="flex justify-center space-x-4">
                <button id="confirm-report-btn" class="bg-red-600 text-white px-4 py-2 rounded-md hover:bg-red-700">Evet, Bildir</button>
                <button id="cancel-report-btn" class="bg-gray-200 text-gray-800 px-4 py-2 rounded-md hover:bg-gray-300">İptal</button>
            </div>
        </div>
    </div>

    <!-- Toast Bildirim Konteyneri -->
    <div id="toast-container"></div>

    <script>
        const userIsLoggedIn = <?php echo json_encode($user_is_logged_in ?? false); ?>;
        const currentUsername = <?php echo json_encode($current_username ?? null); ?>;
        const isAdmin = <?php echo json_encode($is_admin ?? false); ?>;

        document.addEventListener('DOMContentLoaded', function() {
            // --- FIX: Modal markup injector for pages missing #confessionModal ---
            (function ensureConfessionModalExists(){
                if (!document.getElementById('confessionModal')) {
                    var modalMarkup = [
                    ].join('');
                    document.body.insertAdjacentHTML('beforeend', modalMarkup);
                }
            })();

            const avatarStyles = ['pixel-art', 'adventurer', 'miniavs', 'notionists', 'fun-emoji', 'identicon'];

            function getAvatarStyle(username) {
                if (!username || username.toLowerCase() === 'anonim') return 'pixel-art';
                let hash = 0;
                for (let i = 0; i < username.length; i++) {
                    const char = username.charCodeAt(i);
                    hash = ((hash << 5) - hash) + char;
                    hash = hash & hash;
                }
                const index = Math.abs(hash % (avatarStyles.length - 1)) + 1;
                return avatarStyles[index];
            }

            const mainContent = document.getElementById('mainContent');
            const pageId = mainContent ? mainContent.dataset.page : null;
            const mainHeader = document.getElementById('mainHeader');
            const confessionGrid = document.getElementById('confession-grid');
            const loadMoreBtn = document.getElementById('loadMoreBtn');
            const landingPage = document.getElementById('landingPage');
            const openModalBtn = document.getElementById('openModalBtn');
            const confessionModal = document.getElementById('confessionModal');
            const modalContent = document.getElementById('modalContent');
            const confessionForm = document.getElementById('confessionForm');
            const modalTitle = document.getElementById('modalTitle');
            const submitBtn = document.getElementById('submitBtn');
            const confessionInput = document.getElementById('confession');
            const errorMessage = document.getElementById('error-message');
            const mobileOpenModalBtn = document.getElementById('mobileOpenModalBtn');
            const reportConfirmationModal = document.getElementById('report-confirmation-modal');
            const confirmReportBtn = document.getElementById('confirm-report-btn');
            const cancelReportBtn = document.getElementById('cancel-report-btn');
            let itemToReport = { type: null, id: null, element: null };
            const commentForm = document.getElementById('comment-form');
            const commentContent = document.getElementById('comment-content');
            const commentList = document.getElementById('comment-list');
            const commentCounter = document.getElementById('comment-counter');
            const noCommentsMessage = document.getElementById('no-comments');
            const tabConfessions = document.getElementById('tab-confessions');
            const tabComments = document.getElementById('tab-comments');
            const contentConfessions = document.getElementById('content-confessions');
            const contentComments = document.getElementById('content-comments');
            const myConfessionsList = document.getElementById('my-confessions-list');
            const myCommentsList = document.getElementById('my-comments-list');
            const confirmationModal = document.getElementById('confirmation-modal');
            const confirmDeleteBtn = document.getElementById('confirm-delete-btn');
            const cancelDeleteBtn = document.getElementById('cancel-delete-btn');
            let itemToDelete = { type: null, id: null, element: null };
            const moderationList = document.getElementById('moderation-list');
            const tabPending = document.getElementById('tab-pending');
            const tabReported = document.getElementById('tab-reported');
            const pendingCountSpan = document.getElementById('pending-count');
            const reportedCountSpan = document.getElementById('reported-count');
            const emptyPendingDiv = document.getElementById('empty-pending');
            const emptyReportedDiv = document.getElementById('empty-reported');
            let allModerationItems = [];
            let currentModerationTab = 'pending';
            const popularUsersList = document.getElementById('popular-users-list');
            let currentPage = 1;
            let isLoading = false;
            const indexTabLatest = document.getElementById('tab-latest');
            const indexTabPopular = document.getElementById('tab-popular');
            let activeFlowTab = 'latest';
            const onIndexPage = !!indexTabLatest;

            if (userIsLoggedIn && window.innerWidth < 768) {
                document.body.classList.add('mobile-nav-padding');
            }

            function showToast(message, type = 'success') {
                const toastContainer = document.getElementById('toast-container');
                if (!toastContainer) return;
                const toast = document.createElement('div');
                toast.className = `toast ${type}`;
                const iconSvg = type === 'success'
                    ? `<svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>`
                    : `<svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>`;
                toast.innerHTML = `${iconSvg}<span>${message}</span>`;
                toastContainer.appendChild(toast);
                setTimeout(() => { toast.remove(); }, 4000);
            }

            function createConfessionCard(confession, delay, pageType) {
                const isLiked = confession.is_liked == 1;
                const likedClass = isLiked ? 'liked' : '';

                const usernameToShow = (confession.is_anonymous == 1 || !confession.username) ? 'Anonim' : confession.username;
                const avatarStyle = getAvatarStyle(usernameToShow);

                const isDiscover = (pageType === 'discover' || pageType === 'popular');
                const cardClass = isDiscover ? 'discover-card' : 'flow-card';
                const cardHoverClass = isDiscover ? 'hover:border-purple-200' : 'hover:border-emerald-200';

                const card = document.createElement('article');
                card.className = `${cardClass} bg-white p-4 sm:p-5 rounded-xl shadow-lg transition-all duration-300 transform hover:-translate-y-1 flex flex-col border border-transparent ${cardHoverClass}`;
                if (isDiscover) card.style.breakInside = 'avoid';
                card.style.animationDelay = `${delay}s`;

                const giftsHTML = (confession.gifts && Array.isArray(confession.gifts) && confession.gifts.length > 0)
                    ? `<div class="flex items-center space-x-2">
                        ${confession.gifts.map(gift => `
                            <div class="flex items-center" title="${gift.gift_count} x ${gift.gift_name}">
                                <div class="w-6 h-6 gift-icon">${gift.gift_image_url}</div>
                                <span class="text-xs text-slate-500 font-medium ml-1">${gift.gift_count}</span>
                            </div>
                        `).join('')}
                    </div>`
                    : '';

                card.innerHTML = `
                    <div class="flex-grow">
                        <div class="flex justify-between items-start">
                            <a href="view_confession.php?id=${confession.id}" class="flex items-center space-x-3 mb-3 group">
                                    <img src="https://api.dicebear.com/8.x/${avatarStyle}/svg?seed=${encodeURIComponent(usernameToShow)}" alt="avatar" class="w-10 h-10 rounded-full bg-emerald-100 flex-shrink-0">
                                    <div>
                                        <p class="font-semibold text-slate-800 group-hover:text-emerald-600 transition-colors">${usernameToShow}</p>
                                        <p class="text-xs text-slate-400">${confession.time_ago}</p>
                                    </div>
                            </a>
                            ${userIsLoggedIn ? `<div class="relative"><button class="options-btn p-2 text-slate-400 hover:text-slate-600 rounded-full transition-colors"><svg class="w-5 h-5" fill="currentColor" viewBox="0 0 20 20"><path d="M10 6a2 2 0 110-4 2 2 0 010 4zM10 12a2 2 0 110-4 2 2 0 010 4zM10 18a2 2 0 110-4 2 2 0 010 4z"></path></svg></button><div class="options-menu"><button class="report-btn block w-full text-left px-4 py-2 text-sm text-gray-700 hover:bg-gray-100" data-type="confession" data-id="${confession.id}">Bildir</button></div></div>` : ''}
                        </div>
                        <a href="view_confession.php?id=${confession.id}" class="block"><p class="text-slate-700 leading-relaxed whitespace-pre-wrap">${confession.content}</p></a>
                    </div>
                    ${isDiscover ? '<span class="discover-badge" title="Popüler Gönderi">🔥</span>' : ''}
                    <div class="mt-4 pt-4 border-t border-slate-100 flex justify-between items-center text-slate-500">
                        ${giftsHTML}
                        <div class="flex items-center space-x-4 sm:space-x-5">
                            <button class="like-btn flex items-center space-x-1 hover:text-pink-500 transition-colors group ${likedClass}" data-id="${confession.id}"><svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4.318 6.318a4.5 4.5 0 000 6.364L12 20.364l7.682-7.682a4.5 4.5 0 00-6.364-6.364L12 7.636l-1.318-1.318a4.5 4.5 0 00-6.364 0z"></path></svg><span class="text-sm font-medium">${confession.likes}</span></button>
                            <a href="view_confession.php?id=${confession.id}#comments-section" class="comment-link flex items-center space-x-1 hover:text-emerald-500 transition-colors group"><svg viewBox="0 0 24 24" aria-hidden="true" focusable="false" class="w-5 h-5"><defs><linearGradient id="commentGrad-${confession.id}" x1="0" y1="0" x2="1" y2="1"><stop offset="0%" stop-color="#FF6EC7"/><stop offset="50%" stop-color="#7367F0"/><stop offset="100%" stop-color="#32D3FF"/></linearGradient></defs><path fill="url(#commentGrad-${confession.id})" d="M20 2H4a2 2 0 0 0-2 2v9.6A2.4 2.4 0 0 0 4.4 16H8v3.25c0 .67.77 1.05 1.3 .65L14.5 16H20a2 2 0 0 0 2-2V4a2 2 0 0 0-2-2Z"/></svg><span class="text-sm font-medium comment-count">${confession.comments}</span></a>
                        </div>
                    </div>`;
                return card;
            }

            function showSkeletonLoaders(count = 5, pageType) {
                 if (!confessionGrid) return;
                if (loadMoreBtn) loadMoreBtn.style.display = 'none';
                const isDiscover = (pageType === 'discover' || pageType === 'popular');
                const skeletonClass = isDiscover ? 'skeleton-card pinterest-style' : 'skeleton-card';
                for (let i = 0; i < count; i++) {
                    let skeletonHTML = `
                    <div class="${skeletonClass} space-y-4">
                        <div class="flex items-center space-x-3"><div class="w-10 h-10 rounded-full skeleton-line"></div><div class="flex-1 space-y-2"><div class="h-3 w-2/5 skeleton-line"></div><div class="h-2 w-1/4 skeleton-line"></div></div></div>
                        <div class="space-y-2"><div class="h-3 skeleton-line"></div><div class="h-3 w-5/6 skeleton-line"></div></div>
                    </div>`;
                    if(confessionGrid) confessionGrid.insertAdjacentHTML('beforeend', skeletonHTML);
                }
            }

            function removeSkeletonLoaders() {
                if (!confessionGrid) return;
                const skeletons = confessionGrid.querySelectorAll('.skeleton-card');
                skeletons.forEach(sk => sk.remove());
                if (loadMoreBtn && loadMoreBtn.style.display !== 'none') {
                     loadMoreBtn.style.display = 'inline-flex';
                }
            }

             function handleIndexTabClick(newTab) {
                if (isLoading || newTab === activeFlowTab) return;
                activeFlowTab = newTab;
                currentPage = 1;
                if(confessionGrid) confessionGrid.innerHTML = '';
                if(loadMoreBtn) loadMoreBtn.style.display = 'inline-flex';
                if (newTab === 'latest') {
                    if (indexTabLatest) {
                         indexTabLatest.className = "w-full py-2 px-4 rounded-md font-bold text-sm transition-colors border-b-2 border-[#34D399] text-[#34D399] flex items-center justify-center space-x-2";
                    }
                    if (indexTabPopular) {
                         indexTabPopular.className = "w-full py-2 px-4 rounded-md font-bold text-sm transition-colors border-b-2 border-transparent text-slate-500 hover:text-slate-700 flex items-center justify-center space-x-2";
                    }
                } else if (newTab === 'popular') {
                    if (indexTabLatest) {
                         indexTabLatest.className = "w-full py-2 px-4 rounded-md font-bold text-sm transition-colors border-b-2 border-transparent text-slate-500 hover:text-slate-700 flex items-center justify-center space-x-2";
                    }
                    if (indexTabPopular) {
                         indexTabPopular.className = "w-full py-2 px-4 rounded-md font-bold text-sm transition-colors border-b-2 border-[#34D399] text-[#34D399] flex items-center justify-center space-x-2";
                    }
                }
                loadMoreConfessions();
            }

            async function loadMoreConfessions() {
                if (isLoading) return;
                isLoading = true;
                const pageType = onIndexPage ? activeFlowTab : (mainContent ? mainContent.dataset.page : 'latest');
                if (currentPage === 1 && confessionGrid) {
                    showSkeletonLoaders(5, pageType);
                } else if(loadMoreBtn) {
                    loadMoreBtn.disabled = true;
                    loadMoreBtn.innerHTML = `<svg class="animate-spin h-5 w-5 mx-auto text-[#34D399]" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path></svg>`;
                }
                let apiUrl = 'api/get_confessions.php';
                if (pageType === 'popular' || pageType === 'discover') apiUrl = 'api/get_popular_confessions.php';
                else if (pageType === 'search') apiUrl = `api/search.php?q=${mainContent.dataset.query}`;
                const pageParam = apiUrl.includes('?') ? '&page=' : '?page=';
                try {
                    const response = await fetch(`${apiUrl}${pageParam}${currentPage}`);
                    const data = await response.json();
                    if (currentPage === 1) removeSkeletonLoaders();
                    if (data.success && data.confessions && data.confessions.length > 0) {
                         if (onIndexPage && confessionGrid && currentPage === 1) {
                             confessionGrid.innerHTML = '';
                         }
                        data.confessions.forEach((confession, index) => {
                            const delay = index * 0.1;
                            if(confessionGrid) confessionGrid.appendChild(createConfessionCard(confession, delay, pageType));
                        });
                        currentPage++;
                    } else {
                        if (currentPage === 1 && confessionGrid) {
                            if (pageType === 'search') {
                                confessionGrid.innerHTML = `
                                    <div class="col-span-full text-center py-12">
                                        <svg class="mx-auto h-12 w-12 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path></svg>
                                        <h3 class="mt-2 text-sm font-medium text-gray-900">Sonuç bulunamadı</h3>
                                        <p class="mt-1 text-sm text-gray-500">Farklı bir anahtar kelimeyle tekrar aramayı dene.</p>
                                    </div>`;
                            } else if (onIndexPage || pageType === 'discover') {
                                const message = (onIndexPage && activeFlowTab === 'popular') || pageType === 'discover'
                                    ? 'Şu anda popüler bir itiraf bulunmuyor. İlk beğenen sen ol!'
                                    : 'Henüz hiç itiraf paylaşılmamış. İlk paylaşan sen ol!';
                                confessionGrid.innerHTML = `<div class="text-center py-12 col-span-full">
                                    <svg class="mx-auto h-12 w-12 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" /></svg>
                                    <h3 class="mt-2 text-sm font-medium text-gray-900">Gösterilecek bir şey yok</h3>
                                    <p class="mt-1 text-sm text-gray-500">${message}</p>
                                </div>`;
                            }
                        }
                        if(loadMoreBtn) loadMoreBtn.style.display = 'none';
                    }
                } catch (error) {
                    console.error("İçerik yüklenirken hata oluştu:", error);
                    if (currentPage === 1) removeSkeletonLoaders();
                     if (confessionGrid) confessionGrid.innerHTML = '<p class="text-center text-red-500 py-8 col-span-full">İçerikler yüklenirken bir hata oluştu. Lütfen sayfayı yenileyin.</p>';
                     if(loadMoreBtn) loadMoreBtn.style.display = 'none';
                } finally {
                    isLoading = false;
                    if(loadMoreBtn && loadMoreBtn.style.display !== 'none') {
                        loadMoreBtn.disabled = false;
                        loadMoreBtn.innerHTML = 'Daha Fazla Yükle';
                    }
                }
            }

            function openModal() {
                if(!confessionModal) return;
                if(errorMessage) errorMessage.classList.add('hidden');
                confessionModal.classList.remove('hidden');
                setTimeout(() => { if(modalContent) modalContent.classList.remove('-translate-y-20', 'opacity-0'); }, 50);
            }

            function closeModal() {
                 if(!confessionModal) return;
                if(modalContent) modalContent.classList.add('-translate-y-20', 'opacity-0');
                setTimeout(() => { confessionModal.classList.add('hidden'); }, 300);
            }

            async function loadMyConfessions() {
                if (!myConfessionsList) return;
                myConfessionsList.innerHTML = '<p class="text-center text-slate-500 py-8">Yükleniyor...</p>';
                try {
                    const response = await fetch('api/get_my_confessions.php');
                    const data = await response.json();
                    myConfessionsList.innerHTML = '';
                    if (data.success && data.confessions.length > 0) {
                        data.confessions.forEach(conf => {
                             const statusBadge = conf.status === 'pending'
                                ? '<span class="text-xs font-medium ml-2 px-2 py-0.5 rounded-full bg-yellow-100 text-yellow-800">Onay Bekliyor</span>'
                                : '';

                            myConfessionsList.innerHTML += `
                                <div class="bg-white p-4 rounded-lg shadow flex justify-between items-start" data-id="${conf.id}">
                                    <div>
                                        <a href="view_confession.php?id=${conf.id}" class="font-medium text-slate-800 hover:text-emerald-600">${conf.content.substring(0, 100)}...</a>
                                         ${statusBadge}
                                        <p class="text-sm text-slate-400 mt-1">${conf.time_ago}</p>
                                    </div>
                                    <button class="delete-btn text-red-500 hover:text-red-700 p-2 rounded-full transition-colors ml-4 flex-shrink-0" data-type="confession" data-id="${conf.id}">
                                        <svg class="w-5 h-5" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M9 2a1 1 0 00-.894.553L7.382 4H4a1 1 0 000 2v10a2 2 0 002 2h8a2 2 0 002-2V6a1 1 0 100-2h-3.382l-.724-1.447A1 1 0 0011 2H9zM7 8a1 1 0 012 0v6a1 1 0 11-2 0V8zm5-1a1 1 0 00-1 1v6a1 1 0 102 0V8a1 1 0 00-1-1z" clip-rule="evenodd"></path></svg>
                                    </button>
                                </div>`;
                        });
                    } else {
                        myConfessionsList.innerHTML = `
                            <div class="text-center py-12">
                                <svg class="mx-auto h-12 w-12 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path></svg>
                                <h3 class="mt-2 text-sm font-medium text-gray-900">Henüz hiç itirafın yok</h3>
                                <p class="mt-1 text-sm text-gray-500">İlk itirafını paylaşarak başla.</p>
                                <div class="mt-6">
                                    <button type="button" id="profile-add-confession" class="inline-flex items-center px-4 py-2 border border-transparent shadow-sm text-sm font-medium rounded-md text-white bg-[#34D399] hover:bg-emerald-500 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-emerald-500">
                                        İtiraf Et
                                    </button>
                                </div>
                            </div>`;
                    }
                } catch (error) {
                    myConfessionsList.innerHTML = '<p class="text-center text-red-500 py-8">İtiraflar yüklenemedi.</p>';
                }
            }

            async function loadMyComments() {
                if (!myCommentsList) return;
                myCommentsList.innerHTML = '<p class="text-center text-slate-500 py-8">Yükleniyor...</p>';
                try {
                    const response = await fetch('api/get_my_comments.php');
                    const data = await response.json();
                    myCommentsList.innerHTML = '';
                    if (data.success && data.comments.length > 0) {
                        data.comments.forEach(comment => {
                             const statusBadge = comment.status === 'pending'
                                ? '<span class="text-xs font-medium ml-2 px-2 py-0.5 rounded-full bg-yellow-100 text-yellow-800">Onay Bekliyor</span>'
                                : '';

                            myCommentsList.innerHTML += `
                                <div class="bg-white p-4 rounded-lg shadow" data-id="${comment.id}">
                                    <p class="text-slate-600 italic mb-2">"<a href="view_confession.php?id=${comment.confession_id}" class="hover:underline">${comment.confession_content}...</a>" gönderisine</p>
                                    <div class="bg-slate-50 p-3 rounded-md flex justify-between items-start">
                                        <div>
                                            <p class="text-slate-800">${comment.content} ${statusBadge}</p>
                                            <p class="text-sm text-slate-400 mt-1">${comment.time_ago}</p>
                                        </div>
                                        <button class="delete-btn text-red-500 hover:text-red-700 p-2 rounded-full transition-colors ml-4 flex-shrink-0" data-type="comment" data-id="${comment.id}">
                                             <svg class="w-5 h-5" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M9 2a1 1 0 00-.894.553L7.382 4H4a1 1 0 000 2v10a2 2 0 002 2h8a2 2 0 002-2V6a1 1 0 100-2h-3.382l-.724-1.447A1 1 0 0011 2H9zM7 8a1 1 0 012 0v6a1 1 0 11-2 0V8zm5-1a1 1 0 00-1 1v6a1 1 0 102 0V8a1 1 0 00-1-1z" clip-rule="evenodd"></path></svg>
                                        </button>
                                    </div>
                                </div>`;
                        });
                    } else {
                        myCommentsList.innerHTML = `
                            <div class="text-center py-12">
                                <svg class="mx-auto h-12 w-12 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 12h.01M12 12h.01M16 12h.01M21 12c0 5.523-4.477 10-10 10S1 17.523 1 12 5.477 2 11 2s10 4.477 10 10z"></path></svg>
                                <h3 class="mt-2 text-sm font-medium text-gray-900">Henüz hiç yorumun yok</h3>
                                <p class="mt-1 text-sm text-gray-500">Bir itirafa yorum yaparak sohbete katıl.</p>
                                <div class="mt-6">
                                     <a href="index.php" class="inline-flex items-center px-4 py-2 border border-transparent shadow-sm text-sm font-medium rounded-md text-white bg-[#34D399] hover:bg-emerald-500 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-emerald-500">
                                        Akış'a Göz At
                                    </a>
                                </div>
                            </div>`;
                    }
                } catch (error) {
                    myCommentsList.innerHTML = '<p class="text-center text-red-500 py-8">Yorumlar yüklenemedi.</p>';
                }
            }
            async function loadPopularUsers() {
                if (!popularUsersList) return;
                try {
                    const response = await fetch('api/get_popular_users.php');
                    const data = await response.json();

                    popularUsersList.innerHTML = '';

                    if (data.success && data.users.length > 0) {
                        data.users.forEach(user => {
                            const avatarStyle = getAvatarStyle(user.username);
                            const userHTML = `
                                <a href="#" class="flex items-center space-x-3 group p-2 -m-2 rounded-lg hover:bg-slate-100 transition-colors">
                                    <img src="https://api.dicebear.com/8.x/${avatarStyle}/svg?seed=${encodeURIComponent(user.username)}" alt="avatar" class="w-10 h-10 rounded-full bg-emerald-100 flex-shrink-0">
                                    <div class="flex-1 overflow-hidden">
                                        <p class="font-semibold text-slate-800 group-hover:text-emerald-600 truncate">${user.username}</p>
                                        <p class="text-xs text-slate-500">${user.total_likes} beğeni</p>
                                    </div>
                                </a>`;
                            popularUsersList.insertAdjacentHTML('beforeend', userHTML);
                        });
                    } else {
                        popularUsersList.innerHTML = '<p class="text-sm text-slate-500">Henüz popüler bir kullanıcı yok.</p>';
                    }
                } catch (error) {
                    console.error("Popüler kullanıcılar yüklenirken hata oluştu:", error);
                    popularUsersList.innerHTML = '<p class="text-sm text-red-500">Kullanıcılar yüklenemedi.</p>';
                }
            }
            function renderModerationList(items) {
                 if (!moderationList) return;
                moderationList.innerHTML = '';

                const filteredItems = items.filter(item => item.item_type === currentModerationTab);

                let pendingCount = 0;
                let reportedCount = 0;
                items.forEach(item => {
                    if (item.item_type === 'pending') pendingCount++;
                    else if (item.item_type === 'reported') reportedCount++;
                });
                if(pendingCountSpan) pendingCountSpan.textContent = pendingCount;
                if(reportedCountSpan) reportedCountSpan.textContent = reportedCount;

                if (filteredItems.length === 0) {
                     if (currentModerationTab === 'pending') {
                         if(emptyPendingDiv) emptyPendingDiv.classList.remove('hidden');
                         if(emptyReportedDiv) emptyReportedDiv.classList.add('hidden');
                     } else {
                         if(emptyReportedDiv) emptyReportedDiv.classList.remove('hidden');
                         if(emptyPendingDiv) emptyPendingDiv.classList.add('hidden');
                     }
                    return;
                }

                 if(emptyPendingDiv) emptyPendingDiv.classList.add('hidden');
                 if(emptyReportedDiv) emptyReportedDiv.classList.add('hidden');

                filteredItems.forEach(item => {
                    const itemTypeTR = item.content_type === 'confession' ? 'İtiraf' : 'Yorum';
                    const link = `view_confession.php?id=${item.content_type === 'confession' ? item.content_id : item.confession_id}` + (item.content_type === 'comment' ? '#comment-' + item.content_id : '');
                    const card = document.createElement('div');
                    card.className = "bg-white p-4 rounded-lg shadow-md";
                    card.dataset.contentType = item.content_type;
                    card.dataset.contentId = item.content_id;
                    if(item.item_type === 'reported') card.dataset.reportId = item.report_id;

                    let cardHTML = `
                        <div class="flex justify-between items-start">
                            <div>
                                <span class="text-xs font-bold uppercase px-2 py-1 rounded-full ${
                                    item.item_type === 'pending' ? 'bg-yellow-100 text-yellow-800' : (item.content_type === 'confession' ? 'bg-red-100 text-red-800' : 'bg-blue-100 text-blue-800')
                                }">${item.item_type === 'pending' ? 'Onay Bekliyor' : 'Bildirildi'} (${itemTypeTR})</span>
                                `;

                    if (item.item_type === 'reported') {
                        cardHTML += `<p class="text-slate-600 mt-2"><strong>${item.reporter_username}</strong> kullanıcısı bildirdi.</p>`;
                    }
                     cardHTML += `<p class="text-slate-600 ${item.item_type === 'pending' ? 'mt-2' : ''}">İçerik Sahibi: <strong>${item.content_author}</strong></p>`;
                    cardHTML += `<p class="text-xs text-slate-400 mt-1">${item.item_date_formatted}</p>
                            </div>
                            <div class="flex-shrink-0 ml-4">
                                <a href="${link}" target="_blank" class="text-sm font-medium text-emerald-600 hover:text-emerald-800">İçeriği Gör</a>
                            </div>
                        </div>
                        <div class="bg-slate-50 p-3 rounded-md mt-3">
                            <p class="text-slate-700 italic">"${item.content_text_short}"</p>
                        </div>
                        <div class="flex justify-end space-x-2 mt-3">`;

                    if (item.item_type === 'pending') {
                        cardHTML += `
                            <button class="moderate-btn text-sm bg-red-500 text-white px-3 py-1 rounded-md hover:bg-red-600" data-action="reject_content" data-content-id="${item.content_id}" data-content-type="${item.content_type}">Reddet (Sil)</button>
                            <button class="moderate-btn text-sm bg-green-500 text-white px-3 py-1 rounded-md hover:bg-green-600" data-action="approve_content" data-content-id="${item.content_id}" data-content-type="${item.content_type}">Onayla</button>
                        `;
                    } else if (item.item_type === 'reported') {
                        cardHTML += `
                            <button class="moderate-btn text-sm bg-gray-200 text-gray-800 px-3 py-1 rounded-md hover:bg-gray-300" data-action="dismiss_report" data-report-id="${item.report_id}">Raporu Reddet</button>
                            <button class="moderate-btn text-sm bg-red-500 text-white px-3 py-1 rounded-md hover:bg-red-600" data-action="delete_content" data-report-id="${item.report_id}">İçeriği Sil</button>
                        `;
                    }
                    cardHTML += `</div>`;
                    card.innerHTML = cardHTML;
                    if(moderationList) moderationList.appendChild(card);
                });
            }

            async function loadReportsAndPending() {
                if (!moderationList || !isAdmin) return;
                moderationList.innerHTML = '<p class="text-center text-slate-500 py-8">Yükleniyor...</p>';
                try {
                    const response = await fetch('api/get_reports.php');
                    const data = await response.json();
                    if (data.success && data.items) {
                        allModerationItems = data.items;
                        renderModerationList(allModerationItems);
                    } else {
                        moderationList.innerHTML = `<p class="text-center text-red-500 py-8">${data.message || 'Veriler yüklenemedi.'}</p>`;
                         if(emptyPendingDiv) emptyPendingDiv.classList.remove('hidden');
                    }
                } catch (error) {
                    moderationList.innerHTML = '<p class="text-center text-red-500 py-8">Moderasyon verileri yüklenirken bir hata oluştu.</p>';
                     if(emptyPendingDiv) emptyPendingDiv.classList.remove('hidden');
                }
            }

            function handleModerationTabClick(newTab) {
                 if (newTab === currentModerationTab) return;
                currentModerationTab = newTab;
                if (newTab === 'pending') {
                    if(tabPending) tabPending.className = "whitespace-nowrap pb-4 px-1 border-b-2 font-medium text-sm text-[#34D399] border-[#34D399] flex items-center justify-center space-x-2";
                    if(tabReported) tabReported.className = "whitespace-nowrap pb-4 px-1 border-b-2 font-medium text-sm text-gray-500 hover:text-gray-700 hover:border-gray-300 border-transparent flex items-center justify-center space-x-2";
                } else {
                    if(tabReported) tabReported.className = "whitespace-nowrap pb-4 px-1 border-b-2 font-medium text-sm text-[#34D399] border-[#34D399] flex items-center justify-center space-x-2";
                    if(tabPending) tabPending.className = "whitespace-nowrap pb-4 px-1 border-b-2 font-medium text-sm text-gray-500 hover:text-gray-700 hover:border-gray-300 border-transparent flex items-center justify-center space-x-2";
                }
                 renderModerationList(allModerationItems);
            }

            window.addEventListener('scroll', () => {
                if (window.scrollY > 10 && mainHeader) mainHeader.classList.add('scrolled');
                else if(mainHeader) mainHeader.classList.remove('scrolled');
            });

            if(onIndexPage) {
                if(indexTabLatest) indexTabLatest.addEventListener('click', () => handleIndexTabClick('latest'));
                if(indexTabPopular) indexTabPopular.addEventListener('click', () => handleIndexTabClick('popular'));
            }

            if(openModalBtn) {
                openModalBtn.addEventListener('click', () => {
                    modalTitle.textContent = 'İçini Dök, Rahatla...';
                    confessionInput.required = true;
                    submitBtn.textContent = 'Paylaş';
                    confessionInput.value = '';
                    submitBtn.disabled = false;
                    openModal();
                });
            }
            if(mobileOpenModalBtn) {
                mobileOpenModalBtn.addEventListener('click', () => {
                    if (openModalBtn) {
                        openModalBtn.click();
                    } else {
                        if (typeof modalTitle !== 'undefined' && modalTitle) modalTitle.textContent = 'İçini Dök, Rahatla...';
                        if (typeof confessionInput !== 'undefined' && confessionInput) {
                            confessionInput.required = true;
                            confessionInput.value = '';
                        }
                        if (typeof submitBtn !== 'undefined' && submitBtn) {
                            submitBtn.textContent = 'Paylaş';
                            submitBtn.disabled = false;
                        }
                        if (typeof errorMessage !== 'undefined' && errorMessage) errorMessage.classList.add('hidden');
                        if (typeof openModal === 'function') openModal();
                    }
                });
            }

            if(confessionModal){
                const closeModalBtn = document.getElementById('closeModalBtn');
                if(closeModalBtn) closeModalBtn.addEventListener('click', closeModal);
                confessionModal.addEventListener('click', (event) => {
                    if (event.target === confessionModal) closeModal();
                });
            }

            if (confessionForm) {
                confessionForm.addEventListener('submit', async (event) => {
                    event.preventDefault();
                    const newConfessionText = confessionInput.value.trim();
                    const isAnonymous = document.getElementById('confession-anonymous').checked;
                    if (newConfessionText === '') {
                        errorMessage.classList.remove('hidden');
                        return;
                    }
                    errorMessage.classList.add('hidden');
                    submitBtn.innerHTML = `<span>Gönderiliyor...</span>`;
                    submitBtn.disabled = true;
                    try {
                        const response = await fetch('api/add_confession.php', {
                            method: 'POST',
                            headers: { 'Content-Type': 'application/json' },
                            body: JSON.stringify({ confession: newConfessionText, is_anonymous: isAnonymous })
                        });
                        const result = await response.json();
                        if(result.success) {
                            if (result.status === 'pending') {
                                showToast('İtirafın yönetici onayı için gönderildi.', 'success');
                            } else {
                                if(onIndexPage && activeFlowTab === 'latest' && confessionGrid) {
                                    const usernameToShow = isAnonymous ? 'Anonim' : currentUsername;
                                    const newConfession = { id: result.id, username: usernameToShow, time_ago: 'az önce', content: newConfessionText, likes: 0, comments: 0, is_liked: 0, is_anonymous: isAnonymous ? 1: 0, status: 'approved' };
                                    const newCard = createConfessionCard(newConfession, 0, 'latest');
                                    confessionGrid.prepend(newCard);
                                }
                                showToast('İtirafın başarıyla paylaşıldı!', 'success');
                            }
                            closeModal();
                        } else {
                            showToast(result.message || 'Bir hata oluştu.', 'error');
                        }
                    } catch(error) {
                        console.error("İtiraf gönderilirken hata oluştu:", error);
                        showToast("Bir ağ hatası oluştu.", 'error');
                    } finally {
                        submitBtn.innerHTML = '<span>Paylaş</span>';
                        submitBtn.disabled = false;
                    }
                });
            }

            if(commentForm){
                commentForm.addEventListener('submit', async function(e){
                    e.preventDefault();
                    const commentText = commentContent.value.trim();
                    const isAnonymous = document.getElementById('comment-anonymous').checked;
                    const confessionId = mainContent ? mainContent.dataset.confessionId : null;
                    const submitButton = this.querySelector('button[type="submit"]');
                    if(commentText === '' || !confessionId){ return; }
                    submitButton.disabled = true;
                    submitButton.textContent = 'Gönderiliyor...';
                    try {
                        const response = await fetch('api/add_comment.php', {
                            method: 'POST',
                            headers: { 'Content-Type': 'application/json' },
                            body: JSON.stringify({ confession_id: confessionId, comment: commentText, is_anonymous: isAnonymous })
                        });
                        const result = await response.json();
                        if(result.success){
                            commentContent.value = '';
                            if (result.status === 'pending') {
                                showToast('Yorumun yönetici onayı için gönderildi.', 'success');
                            } else {
                                const commentUsernameToShow = isAnonymous ? 'Anonim' : currentUsername;
                                const commentAvatarStyle = getAvatarStyle(commentUsernameToShow);
                                const newCommentHTML = `
                                <div class="flex items-start space-x-3">
                                    <img src="https://api.dicebear.com/8.x/${commentAvatarStyle}/svg?seed=${encodeURIComponent(commentUsernameToShow)}" alt="avatar" class="w-10 h-10 rounded-full bg-slate-200 flex-shrink-0">
                                    <div class="flex-grow bg-slate-50 p-4 rounded-lg">
                                        <div class="flex justify-between items-center mb-1">
                                            <p class="font-semibold text-slate-800">${commentUsernameToShow}</p>
                                            <p class="text-xs text-slate-400">az önce</p>
                                        </div>
                                        <p class="text-slate-600">${result.comment.content}</p>
                                    </div>
                                </div>`;
                                if(commentList) commentList.insertAdjacentHTML('beforeend', newCommentHTML);
                                if(noCommentsMessage) noCommentsMessage.style.display = 'none';
                                if(commentCounter) {
                                    let currentCount = parseInt(commentCounter.textContent);
                                    commentCounter.textContent = currentCount + 1;
                                }
                                showToast('Yorumun başarıyla gönderildi.', 'success');
                            }
                        } else {
                            showToast(result.message || 'Yorum gönderilemedi.', 'error');
                        }
                    } catch (error) {
                        showToast('Yorum gönderilirken bir hata oluştu.', 'error');
                    } finally {
                        submitButton.disabled = false;
                        submitButton.textContent = 'Yorum Yap';
                    }
                });
            }

            if(loadMoreBtn){
                loadMoreBtn.addEventListener('click', loadMoreConfessions);
            }

            document.body.addEventListener('click', async function(event){
                const profileAddBtn = event.target.closest('#profile-add-confession');
                if (profileAddBtn) { if(openModalBtn) openModalBtn.click(); }

                const likeBtn = event.target.closest('.like-btn');
                if (likeBtn && !likeBtn.classList.contains('processing')) {
                    if (!userIsLoggedIn) {
                        showToast('Beğeni yapmak için giriş yapmalısınız.', 'error');
                        return;
                    }
                    likeBtn.classList.add('processing');
                    const confessionId = parseInt(likeBtn.dataset.id);
                    const isLiked = likeBtn.classList.contains('liked');
                    const action = isLiked ? 'unlike' : 'like';
                    try {
                        const response = await fetch('api/like_confession.php', {
                            method: 'POST',
                            headers: { 'Content-Type': 'application/json' },
                            body: JSON.stringify({ id: confessionId, action: action })
                        });
                        if (!response.ok) throw new Error(`Sunucu Hatası: ${response.status}`);
                        const result = await response.json();
                        if (result.success) {
                            const countSpan = likeBtn.querySelector('span');
                            if (countSpan) {
                                countSpan.textContent = result.newLikes;
                            }
                            if (result.liked) {
                                likeBtn.classList.add('liked');
                            } else {
                                likeBtn.classList.remove('liked');
                            }
                            likeBtn.classList.add('pop');
                            setTimeout(() => likeBtn.classList.remove('pop'), 300);
                        } else {
                            console.error("Beğeni API hatası:", result.message);
                            showToast(result.message || 'Beğeni işlemi başarısız.', 'error');
                        }
                    } catch (error) {
                        console.error('Beğenme işlemi sırasında ağ hatası:', error);
                        showToast('Hata: ' + error.message, 'error');
                    } finally {
                        likeBtn.classList.remove('processing');
                    }
                }

                const optionsBtn = event.target.closest('.options-btn');
                document.querySelectorAll('.options-menu.active').forEach(menu => {
                    if (!optionsBtn || !menu.previousElementSibling.isSameNode(optionsBtn)) {
                         menu.classList.remove('active');
                    }
                });
                if (optionsBtn) {
                    const menu = optionsBtn.nextElementSibling;
                    if (menu) menu.classList.toggle('active');
                } else if (!event.target.closest('.options-menu')) {
                     document.querySelectorAll('.options-menu.active').forEach(menu => menu.classList.remove('active'));
                }

                const reportBtn = event.target.closest('.report-btn');
                if (reportBtn) {
                    itemToReport.type = reportBtn.dataset.type;
                    itemToReport.id = reportBtn.dataset.id;
                    itemToReport.element = reportBtn;
                    if(reportConfirmationModal) reportConfirmationModal.classList.remove('hidden');
                }

                const moderateBtn = event.target.closest('.moderate-btn');
                if (moderateBtn && pageId === 'reports') {
                    const action = moderateBtn.dataset.action;
                    const reportId = moderateBtn.dataset.reportId;
                    const contentId = moderateBtn.dataset.contentId;
                    const contentType = moderateBtn.dataset.contentType;
                    const itemCard = moderateBtn.closest('div.bg-white');
                    let confirmationText = '';
                    let payload = { action: action };
                    if (action === 'approve_content') confirmationText = 'Bu içeriği onaylamak istediğinizden emin misiniz?';
                    else if (action === 'reject_content') confirmationText = 'Bu içeriği reddetmek (kalıcı olarak silmek) istediğinizden emin misiniz?';
                    else if (action === 'delete_content') confirmationText = 'Bu içeriği ve ilgili tüm raporları kalıcı olarak silmek istediğinizden emin misiniz?';
                    else if (action === 'dismiss_report') confirmationText = 'Bu raporu reddetmek istediğinizden emin misiniz? İçerik silinmeyecektir.';
                    if (reportId) payload.report_id = reportId;
                    if (contentId) payload.content_id = contentId;
                    if (contentType) payload.content_type = contentType;
                    if (!confirm(confirmationText)) return;
                    moderateBtn.disabled = true;
                    moderateBtn.textContent = 'İşleniyor...';
                    try {
                        const response = await fetch('api/moderate_content.php', {
                            method: 'POST',
                            headers: { 'Content-Type': 'application/json' },
                            body: JSON.stringify(payload)
                        });
                        const result = await response.json();
                        if (result.success) {
                            itemCard.style.transition = 'opacity 0.5s ease, transform 0.5s ease';
                            itemCard.style.opacity = '0';
                            itemCard.style.transform = 'translateX(20px)';
                            setTimeout(() => {
                                itemCard.remove();
                                allModerationItems = allModerationItems.filter(item => {
                                     if(reportId && item.report_id == reportId) return false;
                                     if(contentId && item.content_id == contentId && item.content_type == contentType && (action === 'approve_content' || action === 'reject_content')) return false;
                                     if (action === 'delete_content' && item.content_id == contentId && item.content_type == contentType) return false;
                                     return true;
                                });
                                renderModerationList(allModerationItems);
                            }, 500);
                            showToast('İşlem başarılı!', 'success');
                        } else {
                           showToast(result.message || 'İşlem başarısız oldu.', 'error');
                           moderateBtn.disabled = false;
                           if(action === 'approve_content') moderateBtn.textContent = 'Onayla';
                           else if(action === 'reject_content') moderateBtn.textContent = 'Reddet (Sil)';
                           else if(action === 'delete_content') moderateBtn.textContent = 'İçeriği Sil';
                           else if(action === 'dismiss_report') moderateBtn.textContent = 'Raporu Reddet';
                        }
                    } catch (error) {
                        showToast('Bir ağ hatası oluştu.', 'error');
                         moderateBtn.disabled = false;
                         if(action === 'approve_content') moderateBtn.textContent = 'Onayla';
                         else if(action === 'reject_content') moderateBtn.textContent = 'Reddet (Sil)';
                         else if(action === 'delete_content') moderateBtn.textContent = 'İçeriği Sil';
                         else if(action === 'dismiss_report') moderateBtn.textContent = 'Raporu Reddet';
                    }
                }
            });

            if(cancelReportBtn) {
                cancelReportBtn.addEventListener('click', () => {
                    if(reportConfirmationModal) reportConfirmationModal.classList.add('hidden');
                    itemToReport = { type: null, id: null, element: null };
                });
            }
            if(confirmReportBtn) {
                confirmReportBtn.addEventListener('click', async () => {
                    if (!itemToReport.id) return;
                    confirmReportBtn.disabled = true;
                    try {
                        const response = await fetch('api/report_content.php', {
                            method: 'POST',
                            headers: { 'Content-Type': 'application/json' },
                            body: JSON.stringify({ type: itemToReport.type, id: itemToReport.id })
                        });
                        const result = await response.json();
                        if (result.success) {
                            showToast('İçerik başarıyla bildirildi.', 'success');
                            if (itemToReport.element) {
                                itemToReport.element.textContent = 'Bildirildi';
                                itemToReport.element.disabled = true;
                            }
                        } else {
                            showToast(result.message || 'İçerik bildirilemedi.', 'error');
                            if (itemToReport.element) {
                                itemToReport.element.textContent = result.message.includes('zaten') ? 'Zaten Bildirildi' : 'Hata';
                                itemToReport.element.disabled = true;
                            }
                        }
                    } catch (error) {
                        showToast('Bildirme işlemi sırasında bir hata oluştu.', 'error');
                    } finally {
                        if(reportConfirmationModal) reportConfirmationModal.classList.add('hidden');
                        confirmReportBtn.disabled = false;
                        setTimeout(() => {
                           if (itemToReport.element && itemToReport.element.closest('.options-menu')) {
                               itemToReport.element.closest('.options-menu').classList.remove('active');
                           }
                           itemToReport = { type: null, id: null, element: null };
                        }, 300);
                    }
                });
            }

            if (pageId === 'profile') {
                if(tabConfessions) tabConfessions.addEventListener('click', () => {
                    if(contentConfessions) contentConfessions.classList.remove('hidden');
                    if(contentComments) contentComments.classList.add('hidden');
                    tabConfessions.className = "whitespace-nowrap py-4 px-1 border-b-2 font-medium text-sm text-[#34D399] border-[#34D399]";
                    tabComments.className = "whitespace-nowrap py-4 px-1 border-b-2 font-medium text-sm text-gray-500 hover:text-gray-700 hover:border-gray-300 border-transparent";
                });

                if(tabComments) tabComments.addEventListener('click', () => {
                    if(contentComments) contentComments.classList.remove('hidden');
                    if(contentConfessions) contentConfessions.classList.add('hidden');
                    tabComments.className = "whitespace-nowrap py-4 px-1 border-b-2 font-medium text-sm text-[#34D399] border-[#34D399]";
                    tabConfessions.className = "whitespace-nowrap py-4 px-1 border-b-2 font-medium text-sm text-gray-500 hover:text-gray-700 hover:border-gray-300 border-transparent";
                    if (myCommentsList && myCommentsList.children.length <= 1) {
                         loadMyComments();
                    }
                });

                document.body.addEventListener('click', function(e) {
                    const deleteBtn = e.target.closest('.delete-btn');
                    if(deleteBtn) {
                        itemToDelete.type = deleteBtn.dataset.type;
                        itemToDelete.id = deleteBtn.dataset.id;
                        itemToDelete.element = deleteBtn.closest('div[data-id]');
                        if(confirmationModal) confirmationModal.classList.remove('hidden');
                    }
                });

                if(cancelDeleteBtn) {
                    cancelDeleteBtn.addEventListener('click', () => {
                        if(confirmationModal) confirmationModal.classList.add('hidden');
                        itemToDelete = { type: null, id: null, element: null };
                    });
                }

                if(confirmDeleteBtn) {
                    confirmDeleteBtn.addEventListener('click', async () => {
                        if (!itemToDelete.id) return;
                        confirmDeleteBtn.disabled = true;
                        try {
                            const response = await fetch('api/delete_content.php', {
                                method: 'POST',
                                headers: { 'Content-Type': 'application/json' },
                                body: JSON.stringify({ type: itemToDelete.type, id: itemToDelete.id })
                            });
                            const result = await response.json();
                            if (result.success) {
                                showToast('İçerik başarıyla silindi.', 'success');
                                if (itemToDelete.element) {
                                    itemToDelete.element.style.transition = 'opacity 0.5s ease';
                                    itemToDelete.element.style.opacity = '0';
                                    setTimeout(() => {
                                        itemToDelete.element.remove();
                                        const listContainer = itemToDelete.type === 'confession'
                                            ? document.getElementById('my-confessions-list')
                                            : document.getElementById('my-comments-list');
                                        if(listContainer && listContainer.children.length === 0){
                                            if(itemToDelete.type === 'confession') loadMyConfessions();
                                            else loadMyComments();
                                        }
                                    }, 500);
                                }
                            } else {
                                showToast(result.message || 'İçerik silinemedi.', 'error');
                            }
                        } catch (error) {
                            showToast('Silme işlemi sırasında bir hata oluştu.', 'error');
                        } finally {
                            if(confirmationModal) confirmationModal.classList.add('hidden');
                            confirmDeleteBtn.disabled = false;
                            itemToDelete = { type: null, id: null, element: null };
                        }
                    });
                }
            }

            if (pageId === 'reports') {
                if(tabPending) tabPending.addEventListener('click', () => handleModerationTabClick('pending'));
                if(tabReported) tabReported.addEventListener('click', () => handleModerationTabClick('reported'));
            }

            if (userIsLoggedIn) {
                if(landingPage) landingPage.style.display = 'none';
                if(mainContent) mainContent.classList.remove('hidden');

                if(pageId === 'profile') {
                    loadMyConfessions();
                } else if (pageId === 'reports') {
                    loadReportsAndPending();
                } else if (pageId === 'latest' || pageId === 'discover' || pageId === 'search'){
                    loadMoreConfessions();
                    if(pageId === 'latest' || pageId === 'discover') {
                        loadPopularUsers();
                    }
                }
            } else {
                 if (pageId === 'view-confession' || pageId === 'login' || pageId === 'register' || pageId === 'forgot-password' || pageId === 'reset-password') {
                     if(mainContent) mainContent.classList.remove('hidden');
                     if(landingPage) landingPage.style.display = 'none';
                } else {
                    if(mainContent) mainContent.classList.add('hidden');
                    if(landingPage) {
                        landingPage.style.display = 'flex';
                        landingPage.classList.remove('hidden');
                    }
                }
            }
        });
    </script>
<script>
(function(){
  try{
    var anchors = Array.from(document.querySelectorAll('a'));
    var legalA = anchors.find(a => /Kullan[ıi]m|Gizlilik|KVKK/i.test(a.textContent || ''));
    if(!legalA){ return; }
    var container = legalA.parentElement;
    if(container && container.tagName && container.tagName.toLowerCase() === 'li' && container.parentElement){
      container = container.parentElement;
    }
    if(!container){ return; }
    var sample = container.querySelector('a');
    var cls = sample ? sample.className : '';
    function exists(re){
      return Array.from(container.querySelectorAll('a')).some(function(a){ return re.test(a.textContent || ''); });
    }
    function add(path, text){
      if(path.charAt(0) !== '/') path = '/' + path;
      var a = document.createElement('a');
      a.href = path;
      a.textContent = text;
      if(cls) a.className = cls;
      container.appendChild(document.createTextNode(' '));
      container.appendChild(a);
    }
    if(!exists(/Çerez/i)) add('cerez-politikasi.php','Çerez Politikası');
    if(!exists(/İçerik\s*Kaldırma/i)) add('icerik-kaldirma.php','İçerik Kaldırma');
    if(!exists(/Künye/i)) add('kunye.php','Künye');
  }catch(e){}
})();
</script>
</body>
</html>

<style>
  .comment-link .w-5.h-5 { transition: transform .15s ease, filter .2s ease, opacity .2s ease; opacity: .95; }
  .comment-link:hover .w-5.h-5 { transform: scale(1.08); filter: drop-shadow(0 0 8px rgba(115,103,240,.55)); opacity: 1; }
  .gift-icon { transition: transform .2s ease; }
  .gift-icon:hover { transform: scale(1.2); }
</style>
