// ========================================
// 메인 애플리케이션
// ========================================

class App {
    constructor() {
        this.currentPage = 'calendar';
        this.deferredPrompt = null;
    }
    
    async init() {
        try {
            console.log('앱 초기화 시작...');
            
            // Service Worker 등록
            try {
                await this.registerServiceWorker();
            } catch (error) {
                console.warn('Service Worker 등록 실패 (무시):', error);
            }
            
            // PWA 설치 프롬프트 설정
            try {
                this.setupInstallPrompt();
            } catch (error) {
                console.warn('설치 프롬프트 설정 실패 (무시):', error);
            }
            
            // 알림 권한 요청
            try {
                await this.setupNotifications();
            } catch (error) {
                console.warn('알림 설정 실패 (무시):', error);
            }
            
            // 페이지 매니저 초기화
            console.log('페이지 매니저 초기화...');
            if (typeof mobileLog === 'function') {
                mobileLog('페이지 매니저 초기화 시작');
            }
            updateMobileStatus('📋 페이지 매니저 초기화 중...', 5);
            
            // 클래스 존재 여부 확인
            const requiredClasses = ['CalendarManager', 'RecordingsManager', 'MeetingsManager', 'MemosManager'];
            for (const className of requiredClasses) {
                if (typeof window[className] === 'undefined') {
                    throw new Error(`${className} 클래스가 정의되지 않았습니다`);
                }
            }
            
            try {
                window.calendarManager = new CalendarManager();
                console.log('CalendarManager 인스턴스 생성 완료');
            } catch (error) {
                console.error('CalendarManager 생성 실패:', error);
                throw error;
            }
            
            try {
                window.recordingsManager = new RecordingsManager();
                console.log('RecordingsManager 인스턴스 생성 완료');
            } catch (error) {
                console.error('RecordingsManager 생성 실패:', error);
                throw error;
            }
            
            try {
                window.meetingsManager = new MeetingsManager();
                console.log('MeetingsManager 인스턴스 생성 완료');
            } catch (error) {
                console.error('MeetingsManager 생성 실패:', error);
                throw error;
            }
            
            try {
                window.memosManager = new MemosManager();
                console.log('MemosManager 인스턴스 생성 완료');
            } catch (error) {
                console.error('MemosManager 생성 실패:', error);
                throw error;
            }
            
            try {
                window.pricingManager = new PricingManager();
                console.log('PricingManager 인스턴스 생성 완료');
            } catch (error) {
                console.error('PricingManager 생성 실패:', error);
                throw error;
            }
            
            console.log('데이터 로드 중...');
            updateMobileStatus('📅 캘린더 데이터 로드 중...', 6);
            try {
                await window.calendarManager.init();
            } catch (error) {
                console.error('캘린더 초기화 실패:', error);
            }
            
            try {
                await window.recordingsManager.init();
            } catch (error) {
                console.error('녹음 관리 초기화 실패:', error);
            }
            
            try {
                await window.meetingsManager.init();
            } catch (error) {
                console.error('회의록 관리 초기화 실패:', error);
            }
            
            try {
                await window.memosManager.init();
            } catch (error) {
                console.error('메모 관리 초기화 실패:', error);
            }
            
            try {
                window.pricingManager.init();
            } catch (error) {
                console.error('결제 관리 초기화 실패:', error);
            }
            
            // 약속 리스트 렌더링
            try {
                await this.renderTasks();
            } catch (error) {
                console.error('약속 리스트 렌더링 실패:', error);
            }
            
            // 이벤트 리스너 설정
            try {
                this.setupEventListeners();
            } catch (error) {
                console.error('이벤트 리스너 설정 실패:', error);
            }
            
            // 알림 체크 시작
            try {
                this.startNotificationCheck();
            } catch (error) {
                console.warn('알림 체크 시작 실패 (무시):', error);
            }
            
            console.log('앱 초기화 완료!');
            updateMobileStatus('✅ 모든 초기화 완료!', 10);
            hideLoading();
        } catch (error) {
            console.error('앱 초기화 치명적 실패:', error);
            updateMobileStatus('❌ 초기화 실패: ' + error.message, 0);
            try {
                hideLoading();
            } catch (e) {
                console.log('hideLoading 함수 미존재 (무시)');
            }
            
            // 자세한 에러 정보 표시
            const errorDetails = `
에러 발생!
메시지: ${error.message}
위치: ${error.stack ? error.stack.split('\n')[0] : '알 수 없음'}
            `;
            
            showToast(errorDetails, 'error');
            
            // 에러가 있어도 앱은 표시되도록 함 - 하지만 경고 표시
            setTimeout(() => {
                if (confirm('앱 초기화에 실패했습니다.\n\n에러: ' + error.message + '\n\n그래도 계속하시겠습니까?')) {
                    hideLoading();
                } else {
                    location.reload();
                }
            }, 1000);
        }
    }
    
    async registerServiceWorker() {
        // Service Worker 일시 비활성화 (디버깅용)
        if ('serviceWorker' in navigator) {
            try {
                // 기존 Service Worker 제거
                const registrations = await navigator.serviceWorker.getRegistrations();
                for (let registration of registrations) {
                    await registration.unregister();
                    console.log('Service Worker 제거됨:', registration);
                }
                
                // 새로 등록 (일시 비활성화)
                // const registration = await navigator.serviceWorker.register('/service-worker.js');
                // console.log('Service Worker 등록 성공:', registration);
                
                console.log('Service Worker 비활성화됨 (디버깅용)');
            } catch (error) {
                console.error('Service Worker 처리 실패:', error);
            }
        }
    }
    
    setupInstallPrompt() {
        // PWA 설치 프롬프트 캐치
        window.addEventListener('beforeinstallprompt', (e) => {
            e.preventDefault();
            this.deferredPrompt = e;
            
            // 설치 배너 표시
            const installPrompt = document.getElementById('install-prompt');
            if (installPrompt) {
                installPrompt.classList.remove('hidden');
            }
        });
        
        // 설치 버튼 클릭
        document.getElementById('install-button')?.addEventListener('click', async () => {
            if (!this.deferredPrompt) return;
            
            this.deferredPrompt.prompt();
            const { outcome } = await this.deferredPrompt.userChoice;
            
            if (outcome === 'accepted') {
                showToast('앱이 설치되었습니다!', 'success');
            }
            
            this.deferredPrompt = null;
            document.getElementById('install-prompt')?.classList.add('hidden');
        });
        
        // 설치 프롬프트 닫기
        document.getElementById('install-close')?.addEventListener('click', () => {
            document.getElementById('install-prompt')?.classList.add('hidden');
        });
        
        // 설정에서 설치 트리거
        document.getElementById('trigger-install-btn')?.addEventListener('click', () => {
            if (this.deferredPrompt) {
                this.deferredPrompt.prompt();
            } else {
                showToast('이미 설치되었거나 설치할 수 없습니다.', 'info');
            }
        });
        
        // 앱이 설치되었을 때
        window.addEventListener('appinstalled', () => {
            showToast('앱이 성공적으로 설치되었습니다!', 'success');
            this.deferredPrompt = null;
        });
    }
    
    async setupNotifications() {
        const enableNotifications = localStorage.getItem('enableNotifications');
        if (enableNotifications !== 'false') {
            await requestNotificationPermission();
        }
        
        // 알림 설정 체크박스
        const notificationCheckbox = document.getElementById('enable-notifications');
        if (notificationCheckbox) {
            notificationCheckbox.checked = enableNotifications !== 'false';
            notificationCheckbox.addEventListener('change', async (e) => {
                localStorage.setItem('enableNotifications', e.target.checked.toString());
                if (e.target.checked) {
                    const granted = await requestNotificationPermission();
                    if (!granted) {
                        e.target.checked = false;
                        showToast('알림 권한이 거부되었습니다.', 'error');
                    }
                }
            });
        }
    }
    
    setupEventListeners() {
        // 로그아웃 버튼
        document.getElementById('logout-btn')?.addEventListener('click', () => {
            this.logout();
        });

        // 하단 네비게이션
        document.querySelectorAll('.bottom-nav .nav-item').forEach(item => {
            item.addEventListener('click', (e) => {
                const page = e.currentTarget.dataset.page;
                this.navigateTo(page);
            });
        });

        // 사이드 메뉴
        document.getElementById('menu-btn')?.addEventListener('click', () => {
            document.getElementById('side-menu')?.classList.add('active');
        });
        
        document.querySelector('.menu-close')?.addEventListener('click', () => {
            document.getElementById('side-menu')?.classList.remove('active');
        });
        
        document.querySelectorAll('.menu-nav a').forEach(link => {
            link.addEventListener('click', (e) => {
                e.preventDefault();
                const page = e.currentTarget.dataset.page;
                this.navigateTo(page);
                document.getElementById('side-menu')?.classList.remove('active');
            });
        });
        
        // 알림 패널
        document.getElementById('notification-btn')?.addEventListener('click', () => {
            this.showNotificationPanel();
        });
        
        document.querySelector('.panel-close')?.addEventListener('click', () => {
            document.getElementById('notification-panel')?.classList.remove('active');
        });
        
        // 모달 닫기 (이벤트 위임 방식으로 변경하여 중복 방지)
        document.addEventListener('click', (e) => {
            // X 버튼 클릭
            if (e.target.closest('.modal-close')) {
                const modal = e.target.closest('.modal');
                if (modal) {
                    modal.classList.remove('active');
                    // 다른 모달이 의도치 않게 열리는 것 방지
                    e.stopPropagation();
                }
            }
            // 모달 배경 클릭
            else if (e.target.classList.contains('modal')) {
                e.target.classList.remove('active');
            }
        });
        
        // 캐시 삭제
        document.getElementById('clear-cache-btn')?.addEventListener('click', async () => {
            if (confirm('캐시를 삭제하시겠습니까?')) {
                try {
                    const cacheNames = await caches.keys();
                    await Promise.all(cacheNames.map(name => caches.delete(name)));
                    showToast('캐시가 삭제되었습니다.', 'success');
                } catch (error) {
                    console.error('캐시 삭제 실패:', error);
                    showToast('캐시 삭제에 실패했습니다.', 'error');
                }
            }
        });
        
        // 미리 알림 시간 설정
        document.getElementById('reminder-time')?.addEventListener('change', (e) => {
            localStorage.setItem('reminderTime', JSON.stringify(e.target.value));
        });
        
        // 로드된 설정 적용
        try {
            const reminderTime = localStorage.getItem('reminderTime');
            if (reminderTime) {
                const parsed = JSON.parse(reminderTime);
                const select = document.getElementById('reminder-time');
                if (select) select.value = parsed;
            }
        } catch (e) {
            console.log('미리 알림 시간 설정 로드 실패 (무시)');
        }
    }
    
    navigateTo(page) {
        this.currentPage = page;
        
        // 모든 페이지 숨기기
        document.querySelectorAll('.page').forEach(p => {
            p.classList.remove('active');
        });
        
        // 선택된 페이지 표시
        const selectedPage = document.getElementById(`${page}-page`);
        if (selectedPage) {
            selectedPage.classList.add('active');
        }
        
        // 하단 네비게이션 활성화
        document.querySelectorAll('.bottom-nav .nav-item').forEach(item => {
            item.classList.toggle('active', item.dataset.page === page);
        });
    }
    
    async renderTasks() {
        try {
            const appointmentsData = await apiGet('appointments', { limit: 1000, sort: 'date' });
            const allAppointments = appointmentsData.data || [];
            
            // 회의록에서 자동으로 추가된 약속 제외 (recording_id가 없는 약속만)
            const appointments = allAppointments.filter(a => !a.recording_id);
            
            console.log('📋 약속 리스트:', {
                전체: allAppointments.length,
                회의록제외: appointments.length,
                제외된항목: allAppointments.length - appointments.length
            });
            
            const container = document.getElementById('tasks-list');
            if (!container) return;
            
            // 필터 카운트 업데이트
            const allCount = appointments.length;
            const pendingCount = appointments.filter(a => a.status === 'pending').length;
            const completedCount = appointments.filter(a => a.status === 'completed').length;
            
            document.querySelectorAll('.filter-btn').forEach(btn => {
                const filter = btn.dataset.filter;
                const count = btn.querySelector('.count');
                if (count) {
                    if (filter === 'all') count.textContent = allCount;
                    else if (filter === 'pending') count.textContent = pendingCount;
                    else if (filter === 'completed') count.textContent = completedCount;
                }
            });
            
            // 필터 버튼 이벤트
            document.querySelectorAll('.filter-btn').forEach(btn => {
                btn.addEventListener('click', (e) => {
                    document.querySelectorAll('.filter-btn').forEach(b => b.classList.remove('active'));
                    e.currentTarget.classList.add('active');
                    this.renderTasks();
                });
            });
            
            // 현재 활성 필터
            const activeFilter = document.querySelector('.filter-btn.active')?.dataset.filter || 'all';
            
            // 필터링
            let filteredAppointments = appointments;
            if (activeFilter !== 'all') {
                filteredAppointments = appointments.filter(a => a.status === activeFilter);
            }
            
            if (filteredAppointments.length === 0) {
                container.innerHTML = `
                    <div style="text-align: center; padding: 3rem; color: var(--text-secondary);">
                        <i class="fas fa-tasks" style="font-size: 3rem; margin-bottom: 1rem; display: block;"></i>
                        <p>약속이 없습니다.</p>
                    </div>
                `;
                return;
            }
            
            const html = filteredAppointments.map(apt => this.renderTaskItem(apt)).join('');
            container.innerHTML = html;
            
            // 이벤트 리스너 연결
            this.attachTaskEventListeners();
            
        } catch (error) {
            console.error('약속 로드 실패:', error);
        }
    }
    
    renderTaskItem(appointment) {
        const isCompleted = appointment.status === 'completed';
        
        return `
            <div class="task-item ${isCompleted ? 'completed' : ''}" data-id="${appointment.id}">
                <div class="task-checkbox">
                    <i class="fas fa-check"></i>
                </div>
                <div class="task-content">
                    <div class="task-title">${appointment.title}</div>
                    <div class="task-details">
                        <span class="task-date"><i class="fas fa-calendar"></i> ${formatDateKorean(appointment.date)}</span>
                        ${appointment.time ? `<span><i class="fas fa-clock"></i> ${appointment.time}</span>` : ''}
                        ${appointment.location ? `<span><i class="fas fa-map-marker-alt"></i> ${appointment.location}</span>` : ''}
                    </div>
                </div>
                <div class="task-actions">
                    <button class="action-btn secondary share-task-btn" data-id="${appointment.id}">
                        <i class="fas fa-share-alt"></i><span>공유</span>
                    </button>
                    <button class="action-btn secondary edit-task-btn" data-id="${appointment.id}">
                        <i class="fas fa-edit"></i><span>수정</span>
                    </button>
                    <button class="action-btn danger delete-task-btn" data-id="${appointment.id}">
                        <i class="fas fa-trash"></i><span>삭제</span>
                    </button>
                </div>
            </div>
        `;
    }
    
    attachTaskEventListeners() {
        // 공유 버튼
        document.querySelectorAll('.share-task-btn').forEach(btn => {
            btn.addEventListener('click', async (e) => {
                e.stopPropagation();
                const id = btn.dataset.id;
                await this.shareTask(id);
            });
        });
        
        // 수정 버튼
        document.querySelectorAll('.edit-task-btn').forEach(btn => {
            btn.addEventListener('click', async (e) => {
                e.stopPropagation();
                const id = btn.dataset.id;
                await this.editTask(id);
            });
        });
        
        // 삭제 버튼
        document.querySelectorAll('.delete-task-btn').forEach(btn => {
            btn.addEventListener('click', async (e) => {
                e.stopPropagation();
                const id = btn.dataset.id;
                await this.deleteTask(id);
            });
        });
        
        document.querySelectorAll('.task-item').forEach(item => {
            // 체크박스 클릭
            const checkbox = item.querySelector('.task-checkbox');
            checkbox?.addEventListener('click', async (e) => {
                e.stopPropagation();
                const id = item.dataset.id;
                const isCompleted = item.classList.contains('completed');
                await this.toggleTaskStatus(id, !isCompleted);
            });
            
            // 아이템 클릭 (상세보기)
            item.addEventListener('click', async (e) => {
                if (!e.target.closest('.task-checkbox') && !e.target.closest('button')) {
                    const id = item.dataset.id;
                    await window.calendarManager.showEventDetail(id, 'appointment');
                }
            });
        });
    }
    
    async toggleTaskStatus(id, completed) {
        try {
            await apiPatch('appointments', id, {
                status: completed ? 'completed' : 'pending'
            });
            
            showToast(completed ? '약속을 완료했습니다.' : '약속을 다시 활성화했습니다.', 'success');
            
            // 목록 갱신
            await this.renderTasks();
            
            // 캘린더도 갱신
            if (window.calendarManager) {
                await window.calendarManager.refresh();
            }
        } catch (error) {
            console.error('상태 변경 실패:', error);
            showToast('상태 변경에 실패했습니다.', 'error');
        }
    }
    
    async shareTask(id) {
        console.log('🔗 shareTask() 시작, ID:', id);
        try {
            showLoading('정보 로드 중...');
            const appointment = await apiGetById('appointments', id);
            hideLoading();
            
            // 공유할 텍스트 생성
            let shareText = `📅 약속: ${appointment.title}\n`;
            shareText += `📆 날짜: ${formatDateKorean(appointment.date)}\n`;
            if (appointment.time) shareText += `🕐 시간: ${appointment.time}\n`;
            if (appointment.location) shareText += `📍 장소: ${appointment.location}\n`;
            if (appointment.description) shareText += `\n📝 내용:\n${appointment.description}\n`;
            
            // Web Share API 지원 확인
            if (navigator.share) {
                // 모바일: 네이티브 공유
                await navigator.share({
                    title: appointment.title,
                    text: shareText
                });
                showToast('공유되었습니다.', 'success');
            } else {
                // PC: 클립보드에 복사
                await navigator.clipboard.writeText(shareText);
                showToast('클립보드에 복사되었습니다.', 'success');
            }
            
            console.log('✅ 공유 완료');
        } catch (error) {
            if (error.name !== 'AbortError') {
                console.error('공유 실패:', error);
                showToast('공유에 실패했습니다.', 'error');
            }
        }
    }
    
    async editTask(id) {
        console.log('✏️ editTask() 시작, ID:', id);
        try {
            // 수정 모달 표시 (캘린더 매니저의 편집 기능 사용)
            if (window.calendarManager) {
                await window.calendarManager.editAppointment(id);
            } else {
                showToast('편집 기능을 사용할 수 없습니다.', 'error');
            }
            
            console.log('✅ 편집 모달 표시 완료');
        } catch (error) {
            console.error('편집 실패:', error);
            showToast('편집에 실패했습니다.', 'error');
            hideLoading();
        }
    }
    
    async deleteTask(id) {
        console.log('🗑️ deleteTask() 시작, ID:', id);
        
        if (!confirm('이 약속을 삭제하시겠습니까?')) {
            return;
        }
        
        try {
            showLoading('삭제 중...');
            await apiDelete('appointments', id);
            hideLoading();
            showToast('삭제되었습니다.', 'success');
            
            // 목록 갱신
            await this.renderTasks();
            
            // 캘린더도 갱신
            if (window.calendarManager) {
                await window.calendarManager.refresh();
            }
            
            console.log('✅ 삭제 완료');
        } catch (error) {
            hideLoading();
            console.error('삭제 실패:', error);
            showToast('삭제에 실패했습니다.', 'error');
        }
    }
    
    async showNotificationPanel() {
        const panel = document.getElementById('notification-panel');
        if (!panel) return;
        
        try {
            // 알림 데이터 로드
            const data = await apiGet('notifications', { limit: 50, sort: '-created_at' });
            const notifications = data.data || [];
            
            const listContainer = document.getElementById('notifications-list');
            if (!listContainer) return;
            
            // 알림 뱃지 업데이트
            const unreadCount = notifications.filter(n => !n.is_read).length;
            const badge = document.getElementById('notification-badge');
            if (badge) {
                badge.textContent = unreadCount;
                badge.style.display = unreadCount > 0 ? 'block' : 'none';
            }
            
            if (notifications.length === 0) {
                listContainer.innerHTML = `
                    <div style="text-align: center; padding: 3rem; color: var(--text-secondary);">
                        <i class="fas fa-bell-slash" style="font-size: 3rem; margin-bottom: 1rem; display: block;"></i>
                        <p>알림이 없습니다.</p>
                    </div>
                `;
            } else {
                const html = notifications.map(n => this.renderNotificationItem(n)).join('');
                listContainer.innerHTML = html;
                
                // 알림 클릭 이벤트
                listContainer.querySelectorAll('.notification-item').forEach(item => {
                    item.addEventListener('click', async () => {
                        const id = item.dataset.id;
                        await this.markNotificationAsRead(id);
                    });
                });
            }
            
            panel.classList.add('active');
            
        } catch (error) {
            console.error('알림 로드 실패:', error);
        }
    }
    
    renderNotificationItem(notification) {
        return `
            <div class="notification-item ${!notification.is_read ? 'unread' : ''}" data-id="${notification.id}">
                <div class="notification-header">
                    <span class="notification-title">${notification.title}</span>
                    <span class="notification-time">${formatRelativeTime(notification.scheduled_time)}</span>
                </div>
                <div class="notification-message">${notification.message}</div>
            </div>
        `;
    }
    
    async markNotificationAsRead(id) {
        try {
            await apiPatch('notifications', id, { is_read: true });
            await this.showNotificationPanel(); // 갱신
        } catch (error) {
            console.error('알림 읽음 처리 실패:', error);
        }
    }
    
    startNotificationCheck() {
        // 1분마다 알림 체크
        setInterval(async () => {
            await this.checkAndSendNotifications();
        }, 60000);

        // 초기 체크
        this.checkAndSendNotifications();
    }

    // === 로그아웃 기능 ===
    logout() {
        if (confirm('정말 로그아웃하시겠습니까?')) {
            localStorage.removeItem('access_token');
            showToast('로그아웃되었습니다.', 'info');
            setTimeout(() => {
                window.location.href = 'auth.html';
            }, 500);
        }
    }
    
    async checkAndSendNotifications() {
        try {
            const now = new Date();
            
            // 약속 알림 체크
            const appointmentsData = await apiGet('appointments', { limit: 1000 });
            const appointments = appointmentsData.data || [];
            
            const reminderMinutes = parseInt(localStorage.getItem('reminderTime') || '15');
            
            for (const apt of appointments) {
                if (apt.is_reminded || apt.status === 'completed') continue;
                
                const aptDate = new Date(apt.date);
                const reminderTime = new Date(aptDate.getTime() - reminderMinutes * 60000);
                
                if (now >= reminderTime && now < aptDate) {
                    // 알림 전송
                    const enableNotifications = localStorage.getItem('enableNotifications');
                    if (enableNotifications !== 'false') {
                        showNotification(`약속 알림: ${apt.title}`, {
                            body: `${formatTime(apt.date)}에 ${apt.location || '약속'}이 있습니다.`,
                            tag: `appointment-${apt.id}`
                        });
                    }
                    
                    // 알림 기록
                    await apiPost('notifications', {
                        id: generateUUID(),
                        type: 'appointment',
                        related_id: apt.id,
                        title: `약속 알림: ${apt.title}`,
                        message: `${formatTime(apt.date)}에 ${apt.location || '약속'}이 있습니다.`,
                        scheduled_time: now.toISOString(),
                        is_sent: true,
                        is_read: false
                    });
                    
                    // 약속 업데이트
                    await apiPatch('appointments', apt.id, { is_reminded: true });
                }
            }
            
            // 알림 뱃지 업데이트
            const notificationsData = await apiGet('notifications', { limit: 1000 });
            const notifications = notificationsData.data || [];
            const unreadCount = notifications.filter(n => !n.is_read).length;
            
            const badge = document.getElementById('notification-badge');
            if (badge) {
                badge.textContent = unreadCount;
                badge.style.display = unreadCount > 0 ? 'block' : 'none';
            }
            
        } catch (error) {
            console.error('알림 체크 실패:', error);
        }
    }
}

// 앱 시작
document.addEventListener('DOMContentLoaded', async () => {
    console.log('DOM 로드 완료');
    updateMobileStatus('✅ DOM 로드 완료', 1);

    // === 인증 체크 ===
    const token = localStorage.getItem('accessToken');
    if (!token) {
        console.log('인증 토큰이 없습니다. 로그인 페이지로 이동합니다.');
        // auth.html로 리다이렉트
        setTimeout(() => {
            window.location.href = 'auth.html';
        }, 100);
        return;
    }

    // 토큰 검증 시도 (프로필 조회)
    try {
        try {
            showLoading('사용자 정보 확인 중...');
        } catch (e) {
            console.log('showLoading 함수 미존재 (무시)');
        }

        // apiClient 확인 (최대 20회, 200ms 대기)
        let retries = 0;
        const maxRetries = 20;

        while (typeof apiClient === 'undefined' && retries < maxRetries) {
            console.log(`apiClient 대기 중... (${retries + 1}/${maxRetries})`);
            await new Promise(r => setTimeout(r, 100));
            retries++;
        }

        if (typeof apiClient === 'undefined') {
            throw new Error('API 클라이언트(apiClient)가 초기화되지 않았습니다. api-config.js 로딩 확인 필요');
        }

        console.log('✅ apiClient 로드 확인됨');

        // apiClient의 토큰 설정
        try {
            apiClient.setToken(token);
            console.log('✅ 토큰이 apiClient에 설정되었습니다');
        } catch (e) {
            console.error('❌ setToken 실패:', e);
            throw e;
        }

        // 프로필 조회
        console.log('프로필 조회 중... (GET /api/users/me)');

        try {
            const user = await apiClient.getProfile();
            console.log('✅ 프로필 조회 성공:', user);
            window.currentUser = user;
            console.log('✅ 현재 사용자 저장됨:', user.username);
        } catch (profileError) {
            console.error('❌ 프로필 조회 실패:', profileError);
            console.error('에러 메시지:', profileError.message);
            console.error('상태 코드:', profileError.status);
            throw profileError;
        }

    } catch (error) {
        console.warn('⚠️ 토큰 검증 중 에러 (무시):', error);
        console.warn('에러 메시지:', error.message);
        // 프로필 조회 실패해도 앱은 계속 로드됨
        // 토큰은 유효할 수 있으니 localStorage에서 제거하지 않음
    }

    // 초기 로딩 표시
    try {
        showLoading('앱을 불러오는 중...');
    } catch (e) {
        console.log('showLoading 함수 미존재 (무시)');
        // 로딩 오버레이가 없으면 콘솔로만 표시
        console.log('앱을 불러오는 중...');
    }

    try {
        mobileLog('로딩 화면 표시');
        updateMobileStatus('⏳ 앱 로딩 중...', 2);
    } catch (e) {
        console.log('모바일 로그 함수 미존재 (무시)');
    }

    try {
        console.log('App 인스턴스 생성 시작');
        updateMobileStatus('🔧 App 인스턴스 생성 중...', 3);

        const app = new App();

        console.log('App 초기화 시작');
        updateMobileStatus('🚀 App 초기화 중...', 4);

        await app.init();

        // 전역 참조
        window.app = app;

        console.log('앱 초기화 완료');
        updateMobileStatus('🎉 앱 초기화 완료!', 10);

        try {
            hideLoading();
        } catch (e) {
            console.log('hideLoading 미존재 (무시)');
        }

        // 헤더에 사용자 정보 표시
        const userNameElement = document.querySelector('.user-name');
        if (userNameElement && window.currentUser) {
            userNameElement.textContent = window.currentUser.full_name || window.currentUser.username || '사용자';
        }

        console.log('✅ 앱 초기화 완료!');

    } catch (error) {
        console.error('❌ 앱 시작 실패:', error);
        console.error('에러 스택:', error.stack);

        console.error('앱 시작 실패:', error.message);
        updateMobileStatus('❌ 앱 시작 실패: ' + error.message, 0);

        try {
            hideLoading();
        } catch (e) {
            console.log('hideLoading 미존재 (무시)');
        }

        // 자세한 에러 정보
        const errorInfo = `
앱을 시작할 수 없습니다.

에러: ${error.message}

스택: ${error.stack ? error.stack.substring(0, 200) : '없음'}

페이지를 새로고침하시겠습니까?
        `;

        if (confirm(errorInfo)) {
            location.reload();
        }
    }
});
