// ========================================
// 메모장 관리
// ========================================

console.log('memos.js 로딩 중...');

class MemosManager {
    constructor() {
        this.memos = [];
        this.currentFilter = 'all';
        this.searchQuery = '';
        this.editingMemoId = null;
    }
    
    async init() {
        await this.loadMemos();
        this.setupEventListeners();
        this.render();
    }
    
    async loadMemos() {
        try {
            const data = await apiGet('memos', { limit: 1000, sort: '-created_at' });
            this.memos = data.data || [];
        } catch (error) {
            console.error('메모 데이터 로드 실패:', error);
            this.memos = [];
        }
    }
    
    setupEventListeners() {
        // 새 메모 버튼
        document.getElementById('new-memo-btn')?.addEventListener('click', () => {
            this.showMemoModal();
        });
        
        // 검색
        const searchInput = document.getElementById('memo-search');
        if (searchInput) {
            searchInput.addEventListener('input', debounce((e) => {
                this.searchQuery = e.target.value.toLowerCase();
                this.render();
            }, 300));
        }
        
        // 필터 버튼
        document.querySelectorAll('.memo-filters .filter-btn').forEach(btn => {
            btn.addEventListener('click', (e) => {
                document.querySelectorAll('.memo-filters .filter-btn').forEach(b => b.classList.remove('active'));
                e.currentTarget.classList.add('active');
                this.currentFilter = e.currentTarget.dataset.filter;
                this.render();
            });
        });
        
        // 메모 폼
        document.getElementById('memo-form')?.addEventListener('submit', (e) => {
            e.preventDefault();
            this.saveMemo();
        });
        
        // 색상 선택
        document.querySelectorAll('.color-btn').forEach(btn => {
            btn.addEventListener('click', (e) => {
                document.querySelectorAll('.color-btn').forEach(b => b.classList.remove('active'));
                e.currentTarget.classList.add('active');
                document.getElementById('memo-color').value = e.currentTarget.dataset.color;
            });
        });
    }
    
    showMemoModal(memo = null) {
        const modal = document.getElementById('memo-modal');
        if (!modal) return;
        
        // 폼 초기화
        const form = document.getElementById('memo-form');
        if (form) form.reset();
        
        if (memo) {
            // 수정 모드
            this.editingMemoId = memo.id;
            document.getElementById('memo-title').value = memo.title || '';
            document.getElementById('memo-category').value = memo.category || '일반';
            document.getElementById('memo-content').value = memo.content || '';
            document.getElementById('memo-color').value = memo.color || '#FFF9C4';
            document.getElementById('memo-tags').value = memo.tags ? memo.tags.join(', ') : '';
            document.getElementById('memo-pinned').checked = memo.pinned || false;
            
            // 색상 버튼 활성화
            document.querySelectorAll('.color-btn').forEach(btn => {
                btn.classList.toggle('active', btn.dataset.color === memo.color);
            });
            
            document.querySelector('#memo-modal .modal-header h3').textContent = '메모 수정';
        } else {
            // 새 메모 모드
            this.editingMemoId = null;
            document.getElementById('memo-color').value = '#FFF9C4';
            document.querySelectorAll('.color-btn').forEach(btn => {
                btn.classList.toggle('active', btn.dataset.color === '#FFF9C4');
            });
            document.querySelector('#memo-modal .modal-header h3').textContent = '메모 작성';
        }
        
        modal.classList.add('active');
    }
    
    async saveMemo() {
        const title = document.getElementById('memo-title')?.value.trim();
        const category = document.getElementById('memo-category')?.value;
        const content = document.getElementById('memo-content')?.value.trim();
        const color = document.getElementById('memo-color')?.value;
        const tagsInput = document.getElementById('memo-tags')?.value.trim();
        const pinned = document.getElementById('memo-pinned')?.checked;
        
        if (!title || !content) {
            showToast('제목과 내용을 입력해주세요.', 'error');
            return;
        }
        
        const tags = tagsInput ? tagsInput.split(',').map(t => t.trim()).filter(t => t) : [];
        
        try {
            showLoading('저장 중...');
            
            const memoData = {
                title,
                category,
                content,
                color,
                tags,
                pinned
            };
            
            if (this.editingMemoId) {
                // 수정
                await apiPatch('memos', this.editingMemoId, memoData);
                showToast('메모가 수정되었습니다.', 'success');
            } else {
                // 새로 추가
                memoData.id = generateUUID();
                await apiPost('memos', memoData);
                showToast('메모가 저장되었습니다.', 'success');
            }
            
            // 모달 닫기
            document.getElementById('memo-modal')?.classList.remove('active');
            
            // 목록 새로고침
            await this.loadMemos();
            this.render();
            
        } catch (error) {
            console.error('메모 저장 실패:', error);
            showToast('메모 저장에 실패했습니다.', 'error');
        } finally {
            hideLoading();
        }
    }
    
    render() {
        const container = document.getElementById('memos-grid');
        if (!container) return;
        
        let filteredMemos = this.memos;
        
        // 카테고리 필터
        if (this.currentFilter !== 'all') {
            filteredMemos = filteredMemos.filter(m => m.category === this.currentFilter);
        }
        
        // 검색 필터
        if (this.searchQuery) {
            filteredMemos = filteredMemos.filter(m =>
                m.title.toLowerCase().includes(this.searchQuery) ||
                m.content.toLowerCase().includes(this.searchQuery) ||
                (m.tags && m.tags.some(tag => tag.toLowerCase().includes(this.searchQuery)))
            );
        }
        
        // 고정된 메모를 먼저 표시
        filteredMemos.sort((a, b) => {
            if (a.pinned && !b.pinned) return -1;
            if (!a.pinned && b.pinned) return 1;
            return new Date(b.created_at) - new Date(a.created_at);
        });
        
        if (filteredMemos.length === 0) {
            container.innerHTML = `
                <div style="grid-column: 1/-1; text-align: center; padding: 3rem; color: var(--text-secondary);">
                    <i class="fas fa-sticky-note" style="font-size: 3rem; margin-bottom: 1rem; display: block;"></i>
                    <p>${this.searchQuery ? '검색 결과가 없습니다.' : '메모를 작성해보세요.'}</p>
                </div>
            `;
            return;
        }
        
        const html = filteredMemos.map(memo => this.renderMemoCard(memo)).join('');
        container.innerHTML = html;
        
        this.attachCardEventListeners();
    }
    
    renderMemoCard(memo) {
        const categoryIcons = {
            '일반': 'fa-sticky-note',
            '업무': 'fa-briefcase',
            '개인': 'fa-user',
            '아이디어': 'fa-lightbulb'
        };
        
        return `
            <div class="memo-card ${memo.pinned ? 'pinned' : ''}" style="background-color: ${memo.color || '#FFF9C4'};" data-id="${memo.id}">
                <div class="memo-header">
                    <span class="memo-category">
                        <i class="fas ${categoryIcons[memo.category] || 'fa-sticky-note'}"></i>
                        ${memo.category || '일반'}
                    </span>
                </div>
                <h3 class="memo-title">${memo.title}</h3>
                <div class="memo-content">${memo.content}</div>
                <div class="memo-footer">
                    <div class="memo-tags">
                        ${memo.tags && memo.tags.length > 0 ? memo.tags.slice(0, 3).map(tag => 
                            `<span class="memo-tag">#${tag}</span>`
                        ).join('') : ''}
                    </div>
                    <div class="memo-date">${formatRelativeTime(memo.created_at)}</div>
                </div>
                <div class="memo-actions">
                    <button class="memo-action-btn" onclick="window.memosManager.editMemo('${memo.id}'); event.stopPropagation();">
                        <i class="fas fa-edit"></i>
                    </button>
                    <button class="memo-action-btn" onclick="window.memosManager.deleteMemo('${memo.id}'); event.stopPropagation();">
                        <i class="fas fa-trash"></i>
                    </button>
                </div>
            </div>
        `;
    }
    
    attachCardEventListeners() {
        document.querySelectorAll('.memo-card').forEach(card => {
            card.addEventListener('click', (e) => {
                if (!e.target.closest('.memo-actions')) {
                    const id = card.dataset.id;
                    this.showMemoDetail(id);
                }
            });
        });
    }
    
    async showMemoDetail(id) {
        try {
            const memo = await apiGetById('memos', id);
            
            const modal = document.createElement('div');
            modal.className = 'modal active';
            modal.id = 'memo-detail-modal';
            
            modal.innerHTML = `
                <div class="modal-content">
                    <div class="modal-header">
                        <h3>${memo.title}</h3>
                        <button class="modal-close" onclick="this.closest('.modal').remove()">
                            <i class="fas fa-times"></i>
                        </button>
                    </div>
                    <div class="modal-body" style="background-color: ${memo.color}; border-radius: 8px; padding: 1.5rem;">
                        <div style="margin-bottom: 1rem;">
                            <span class="memo-category">
                                ${memo.category || '일반'}
                            </span>
                            ${memo.pinned ? '<span class="status-badge success"><i class="fas fa-thumbtack"></i> 고정됨</span>' : ''}
                        </div>
                        <div style="white-space: pre-wrap; line-height: 1.8; color: var(--text-primary); margin-bottom: 1.5rem;">
                            ${memo.content}
                        </div>
                        ${memo.tags && memo.tags.length > 0 ? `
                            <div class="memo-tags" style="margin-bottom: 1rem;">
                                ${memo.tags.map(tag => `<span class="memo-tag">#${tag}</span>`).join('')}
                            </div>
                        ` : ''}
                        <div style="font-size: 0.85rem; color: var(--text-secondary);">
                            작성일: ${formatDateKorean(memo.created_at)}
                        </div>
                        <div class="form-actions" style="margin-top: 1.5rem;">
                            <button class="btn-secondary" onclick="this.closest('.modal').remove()">닫기</button>
                            <button class="btn-primary" onclick="window.memosManager.editMemo('${memo.id}'); document.getElementById('memo-detail-modal').remove();">
                                <i class="fas fa-edit"></i> 수정
                            </button>
                        </div>
                    </div>
                </div>
            `;
            
            document.body.appendChild(modal);
            
            modal.addEventListener('click', (e) => {
                if (e.target === modal) {
                    modal.remove();
                }
            });
        } catch (error) {
            console.error('메모 상세 정보 로드 실패:', error);
            showToast('메모를 불러올 수 없습니다.', 'error');
        }
    }
    
    async editMemo(id) {
        try {
            const memo = await apiGetById('memos', id);
            this.showMemoModal(memo);
        } catch (error) {
            console.error('메모 로드 실패:', error);
            showToast('메모를 불러올 수 없습니다.', 'error');
        }
    }
    
    async deleteMemo(id) {
        if (!confirm('이 메모를 삭제하시겠습니까?')) {
            return;
        }
        
        try {
            showLoading('삭제 중...');
            await apiDelete('memos', id);
            showToast('메모가 삭제되었습니다.', 'success');
            
            await this.loadMemos();
            this.render();
        } catch (error) {
            console.error('메모 삭제 실패:', error);
            showToast('메모 삭제에 실패했습니다.', 'error');
        } finally {
            hideLoading();
        }
    }
    
    async refresh() {
        await this.loadMemos();
        this.render();
    }
}

console.log('MemosManager 클래스 정의 완료');

// 전역 인스턴스
let memosManager;
