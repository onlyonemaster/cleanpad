// ========================================
// 캘린더 관리
// ========================================

console.log('calendar.js 로딩 중...');

class CalendarManager {
    constructor() {
        // 2025년 12월로 초기화 (샘플 데이터가 있는 월)
        this.currentDate = new Date(2025, 11, 1); // 월은 0부터 시작하므로 11 = 12월
        this.view = 'month'; // 'month', 'week', 'day'
        this.appointments = [];
        this.meetings = [];
    }
    
    async init() {
        await this.loadData();
        this.setupEventListeners();
        this.render();
    }
    
    async loadData() {
        try {
            console.log('📡 캘린더 데이터 로드 시작...');
            
            // 약속 데이터 로드
            const appointmentsData = await apiGet('appointments', { limit: 1000 });
            this.appointments = appointmentsData.data || [];
            console.log('✅ 약속 데이터 로드:', this.appointments.length + '개');
            
            // 최신 약속 3개 로그
            if (this.appointments.length > 0) {
                console.log('📋 최신 약속:', 
                    this.appointments.slice(0, 3).map(a => ({
                        id: a.id ? a.id.substring(0, 8) : 'no-id',
                        title: a.title,
                        date: a.date
                    }))
                );
            }
            
            // 회의록 데이터 로드
            const meetingsData = await apiGet('meetings', { limit: 1000 });
            this.meetings = meetingsData.data || [];
            console.log('✅ 회의록 데이터 로드:', this.meetings.length + '개');
        } catch (error) {
            console.error('❌ 캘린더 데이터 로드 실패:', error);
            this.appointments = [];
            this.meetings = [];
        }
    }
    
    setupEventListeners() {
        // 뷰 전환 버튼
        document.querySelectorAll('.view-btn').forEach(btn => {
            btn.addEventListener('click', (e) => {
                const view = e.currentTarget.dataset.view;
                this.changeView(view);
            });
        });
        
        // 네비게이션 버튼
        document.getElementById('prev-period')?.addEventListener('click', () => {
            this.navigatePrevious();
        });
        
        document.getElementById('next-period')?.addEventListener('click', () => {
            this.navigateNext();
        });
        
        document.getElementById('today-btn')?.addEventListener('click', () => {
            this.goToToday();
        });
        
        // 일정 추가 버튼
        document.getElementById('add-event-btn')?.addEventListener('click', () => {
            this.showAddEventModal();
        });
        
        // 일정 추가 폼 제출
        document.getElementById('event-form')?.addEventListener('submit', (e) => {
            e.preventDefault();
            this.handleEventSubmit();
        });
    }
    
    changeView(view) {
        this.view = view;
        document.querySelectorAll('.view-btn').forEach(btn => {
            btn.classList.toggle('active', btn.dataset.view === view);
        });
        this.render();
    }
    
    navigatePrevious() {
        if (this.view === 'month') {
            this.currentDate.setMonth(this.currentDate.getMonth() - 1);
        } else if (this.view === 'week') {
            this.currentDate.setDate(this.currentDate.getDate() - 7);
        } else {
            this.currentDate.setDate(this.currentDate.getDate() - 1);
        }
        this.render();
    }
    
    navigateNext() {
        if (this.view === 'month') {
            this.currentDate.setMonth(this.currentDate.getMonth() + 1);
        } else if (this.view === 'week') {
            this.currentDate.setDate(this.currentDate.getDate() + 7);
        } else {
            this.currentDate.setDate(this.currentDate.getDate() + 1);
        }
        this.render();
    }
    
    goToToday() {
        this.currentDate = new Date();
        this.render();
    }
    
    render() {
        mobileLog('캘린더 render() 호출');
        this.updatePeriodLabel();
        const container = document.getElementById('calendar-view');
        if (!container) {
            console.error('캘린더 컨테이너를 찾을 수 없습니다.');
            mobileLog('캘린더 컨테이너 없음', 'error');
            return;
        }
        
        console.log(`캘린더 렌더링: ${this.view} 뷰`);
        mobileLog(`캘린더 렌더링: ${this.view} 뷰`);
        
        try {
            if (this.view === 'month') {
                container.innerHTML = this.renderMonthView();
            } else if (this.view === 'week') {
                container.innerHTML = this.renderWeekView();
            } else {
                container.innerHTML = this.renderDayView();
            }
            
            mobileLog('캘린더 HTML 생성 완료');
            this.attachEventHandlers();
            mobileLog('캘린더 렌더링 완료');
        } catch (error) {
            console.error('캘린더 렌더링 실패:', error);
            mobileLog('캘린더 렌더링 실패: ' + error.message, 'error');
            container.innerHTML = '<div style="padding: 2rem; text-align: center; color: #EF4444;">캘린더를 표시할 수 없습니다.</div>';
        }
    }
    
    updatePeriodLabel() {
        const label = document.getElementById('current-period');
        if (!label) return;
        
        if (this.view === 'month') {
            label.textContent = `${this.currentDate.getFullYear()}년 ${this.currentDate.getMonth() + 1}월`;
        } else if (this.view === 'week') {
            const weekStart = this.getWeekStart(this.currentDate);
            const weekEnd = new Date(weekStart);
            weekEnd.setDate(weekEnd.getDate() + 6);
            label.textContent = `${formatDate(weekStart)} - ${formatDate(weekEnd)}`;
        } else {
            label.textContent = formatDateKorean(this.currentDate);
        }
    }
    
    renderMonthView() {
        const year = this.currentDate.getFullYear();
        const month = this.currentDate.getMonth();
        const firstDay = new Date(year, month, 1);
        const lastDay = new Date(year, month + 1, 0);
        const startDate = new Date(firstDay);
        startDate.setDate(startDate.getDate() - firstDay.getDay());
        
        let html = '<div class="calendar-month">';
        
        // 헤더
        html += '<div class="calendar-header">';
        const dayNames = ['일', '월', '화', '수', '목', '금', '토'];
        dayNames.forEach((name, index) => {
            const className = index === 0 ? 'sunday' : index === 6 ? 'saturday' : '';
            html += `<div class="day-name ${className}">${name}</div>`;
        });
        html += '</div>';
        
        // 날짜 칸들 (5주만 표시)
        html += '<div class="calendar-body">';
        const currentDate = new Date(startDate);
        for (let i = 0; i < 35; i++) {
            const isOtherMonth = currentDate.getMonth() !== month;
            const isToday = this.isToday(currentDate);
            const dateStr = formatDate(currentDate);
            const events = this.getEventsForDate(currentDate);
            
            html += `<div class="calendar-day ${isOtherMonth ? 'other-month' : ''} ${isToday ? 'today' : ''}" data-date="${dateStr}">`;
            html += `<div class="day-number">${currentDate.getDate()}</div>`;
            
            if (events.length > 0) {
                html += '<div class="day-events">';
                events.slice(0, 2).forEach(event => {
                    html += `<div class="event-item" data-id="${event.id}" data-type="${event.type}">`;
                    html += `<div class="event-title-short">${event.title}</div>`;
                    html += '</div>';
                });
                if (events.length > 2) {
                    html += `<div class="event-more">+${events.length - 2}개 더보기</div>`;
                }
                html += '</div>';
            }
            
            html += '</div>';
            currentDate.setDate(currentDate.getDate() + 1);
        }
        html += '</div>';
        
        html += '</div>';
        return html;
    }
    
    renderWeekView() {
        const weekStart = this.getWeekStart(this.currentDate);
        const days = [];
        for (let i = 0; i < 7; i++) {
            const day = new Date(weekStart);
            day.setDate(day.getDate() + i);
            days.push(day);
        }
        
        let html = '<div class="calendar-week">';
        
        // 헤더
        html += '<div class="week-header">';
        html += '<div class="week-time-label">시간</div>';
        const dayNames = ['일', '월', '화', '수', '목', '금', '토'];
        days.forEach((day, index) => {
            html += '<div class="week-day-header">';
            html += `<div class="week-day-name">${dayNames[index]}</div>`;
            html += `<div class="week-day-number">${day.getDate()}</div>`;
            html += '</div>';
        });
        html += '</div>';
        
        // 시간대별 슬롯
        html += '<div class="week-body">';
        for (let hour = 0; hour < 24; hour++) {
            html += `<div class="time-slot">${hour.toString().padStart(2, '0')}:00</div>`;
            
            days.forEach(day => {
                const dateStr = formatDate(day);
                const events = this.getEventsForDate(day).filter(event => {
                    const eventHour = new Date(event.date).getHours();
                    return eventHour === hour;
                });
                
                html += `<div class="week-day-slot" data-date="${dateStr}" data-hour="${hour}">`;
                events.forEach(event => {
                    html += `<div class="week-event" data-id="${event.id}">${event.title}</div>`;
                });
                html += '</div>';
            });
        }
        html += '</div>';
        
        html += '</div>';
        return html;
    }
    
    renderDayView() {
        const events = this.getEventsForDate(this.currentDate);
        const dateStr = formatDate(this.currentDate);
        
        let html = '<div class="calendar-day-view">';
        
        html += '<div class="day-view-header">';
        html += `<div class="day-view-date">${formatDateKorean(this.currentDate)}</div>`;
        html += `<button class="btn-add-event-day" data-date="${dateStr}" title="일정 등록">
            <i class="fas fa-plus"></i>
            <span>일정 추가</span>
        </button>`;
        html += '</div>';
        
        html += '<div class="day-view-events">';
        
        if (events.length === 0) {
            html += '<div style="text-align: center; padding: 3rem; color: var(--text-secondary);">';
            html += '<i class="fas fa-calendar-times" style="font-size: 3rem; margin-bottom: 1rem; display: block;"></i>';
            html += '<p>예정된 일정이 없습니다.</p>';
            html += '</div>';
        } else {
            events.sort((a, b) => new Date(a.date) - new Date(b.date));
            events.forEach(event => {
                html += `<div class="day-event" data-id="${event.id}" data-type="${event.type}">`;
                html += `<div class="day-event-time">${formatTime(event.date)}</div>`;
                html += `<div class="day-event-title">${event.title}</div>`;
                if (event.location) {
                    html += `<div class="day-event-location"><i class="fas fa-map-marker-alt"></i> ${event.location}</div>`;
                }
                html += '</div>';
            });
        }
        
        html += '</div>';
        html += '</div>';
        
        return html;
    }
    
    getEventsForDate(date) {
        const dateStr = formatDate(date);
        const events = [];
        
        // 약속 (recording_id가 있으면 회의록)
        this.appointments.forEach(apt => {
            if (formatDate(apt.date) === dateStr) {
                // recording_id가 있으면 회의록, 없으면 일반 약속
                const hasRecordingId = apt.recording_id && apt.recording_id !== null;
                const type = hasRecordingId ? 'meeting' : 'appointment';
                
                // recording_id가 객체인 경우 처리
                let meetingId = apt.recording_id;
                if (meetingId && typeof meetingId === 'object') {
                    meetingId = meetingId.id || meetingId._id || meetingId;
                }
                
                events.push({
                    id: type === 'meeting' ? meetingId : apt.id,
                    type: type,
                    title: apt.title,
                    date: apt.date,
                    location: apt.location,
                    appointmentId: apt.id  // 원본 약속 ID 저장
                });
            }
        });
        
        // 회의 (meetings 테이블에서 직접 가져오는 경우)
        this.meetings.forEach(meeting => {
            if (formatDate(meeting.date) === dateStr) {
                // 이미 appointments에서 추가된 회의록인지 확인
                const alreadyAdded = events.some(e => 
                    e.type === 'meeting' && e.id === meeting.id
                );
                
                if (!alreadyAdded) {
                    events.push({
                        id: meeting.id,
                        type: 'meeting',
                        title: meeting.title,
                        date: meeting.date,
                        location: null
                    });
                }
            }
        });
        
        return events;
    }
    
    isToday(date) {
        const today = new Date();
        return date.getDate() === today.getDate() &&
               date.getMonth() === today.getMonth() &&
               date.getFullYear() === today.getFullYear();
    }
    
    getWeekStart(date) {
        const d = new Date(date);
        const day = d.getDay();
        d.setDate(d.getDate() - day);
        d.setHours(0, 0, 0, 0);
        return d;
    }
    
    attachEventHandlers() {
        // 날짜 클릭 (day view로 전환)
        document.querySelectorAll('.calendar-day').forEach(day => {
            day.addEventListener('click', (e) => {
                // 이벤트 아이템 클릭이 아닌 경우만 day view로 전환
                if (!e.target.closest('.event-item')) {
                    const dateStr = e.currentTarget.dataset.date;
                    this.currentDate = new Date(dateStr);
                    this.changeView('day');
                }
            });
        });
        
        // 일간 뷰의 일정 추가 버튼 클릭
        document.querySelectorAll('.btn-add-event-day').forEach(btn => {
            btn.addEventListener('click', (e) => {
                e.stopPropagation();
                const dateStr = e.currentTarget.dataset.date;
                console.log('📅 일간 뷰 일정 추가 버튼 클릭:', dateStr);
                this.showAddEventModal(new Date(dateStr));
            });
        });
        
        // 이벤트 클릭
        document.querySelectorAll('.day-event, .week-event, .event-item').forEach(event => {
            event.addEventListener('click', async (e) => {
                e.stopPropagation();
                const id = e.currentTarget.dataset.id;
                const type = e.currentTarget.dataset.type;
                if (id && type) {
                    await this.showEventDetail(id, type);
                }
            });
        });
    }
    
    async showEventDetail(id, type) {
        console.log('📅 이벤트 상세보기:', { id, type });
        
        try {
            showLoading('정보 로드 중...');
            
            // ID 유효성 검사
            if (!id) {
                throw new Error('이벤트 ID가 없습니다.');
            }
            
            // 회의록인 경우 회의록 매니저의 상세보기 호출
            if (type === 'meeting') {
                console.log('🔍 회의록 상세보기 시도:', id);
                console.log('📋 현재 로드된 회의록 수:', this.meetings.length);
                console.log('🔎 찾는 ID:', id, '타입:', typeof id);
                
                if (window.meetingsManager) {
                    // 회의록 매니저에서 API로 직접 가져오도록 위임
                    hideLoading();
                    await window.meetingsManager.showDetail(id);
                } else {
                    hideLoading();
                    console.error('❌ meetingsManager가 없습니다.');
                    showToast('회의록 관리자를 찾을 수 없습니다.', 'error');
                }
                return;
            }
            
            // 일반 약속인 경우
            console.log('🔍 약속 상세보기 시도:', id);
            let data;
            if (type === 'appointment') {
                data = await apiGetById('appointments', id);
            } else {
                data = await apiGetById('meetings', id);
            }
            
            console.log('✅ 데이터 로드 성공:', data);
            this.displayEventModal(data, type);
        } catch (error) {
            console.error('❌ 이벤트 상세 정보 로드 실패:', error);
            console.error('ID:', id, 'Type:', type);
            showToast(`정보를 불러올 수 없습니다: ${error.message}`, 'error');
        } finally {
            hideLoading();
        }
    }
    
    displayEventModal(data, type) {
        const modal = document.getElementById('appointment-modal');
        const detailDiv = document.getElementById('appointment-detail');
        if (!modal || !detailDiv) return;
        
        let html = '<div class="appointment-detail">';
        
        // 기본 정보
        html += '<div class="detail-section">';
        html += '<h4>기본 정보</h4>';
        
        html += '<div class="detail-item">';
        html += '<div class="detail-icon"><i class="fas fa-calendar"></i></div>';
        html += '<div class="detail-content">';
        html += '<div class="detail-label">날짜</div>';
        html += `<div class="detail-value">${formatDateKorean(data.date)}</div>`;
        html += '</div>';
        html += '</div>';
        
        if (data.time) {
            html += '<div class="detail-item">';
            html += '<div class="detail-icon"><i class="fas fa-clock"></i></div>';
            html += '<div class="detail-content">';
            html += '<div class="detail-label">시간</div>';
            html += `<div class="detail-value">${data.time}</div>`;
            html += '</div>';
            html += '</div>';
        }
        
        if (data.location) {
            html += '<div class="detail-item">';
            html += '<div class="detail-icon"><i class="fas fa-map-marker-alt"></i></div>';
            html += '<div class="detail-content">';
            html += '<div class="detail-label">장소</div>';
            html += `<div class="detail-value">${data.location}</div>`;
            html += `<button class="btn-naver-map" onclick="window.calendarManager.openNaverMap('${encodeURIComponent(data.location)}')">`;
            html += '<i class="fas fa-map-marked-alt"></i> 네이버 지도에서 보기';
            html += '</button>';
            html += '</div>';
            html += '</div>';
        }
        
        html += '</div>';
        
        // 상세 내용
        if (data.description || data.summary) {
            html += '<div class="detail-section">';
            html += '<h4>상세 내용</h4>';
            html += `<p>${data.description || data.summary || ''}</p>`;
            html += '</div>';
        }
        
        // 연락처 정보
        if (data.contact_name || data.contact) {
            html += '<div class="detail-section">';
            html += '<h4>연락처</h4>';
            
            if (data.contact_name) {
                html += '<div class="detail-item">';
                html += '<div class="detail-icon"><i class="fas fa-user"></i></div>';
                html += '<div class="detail-content">';
                html += '<div class="detail-label">이름</div>';
                html += `<div class="detail-value">${data.contact_name}</div>`;
                html += '</div>';
                html += '</div>';
            }
            
            if (data.contact) {
                html += '<div class="detail-item">';
                html += '<div class="detail-icon"><i class="fas fa-phone"></i></div>';
                html += '<div class="detail-content">';
                html += '<div class="detail-label">전화번호</div>';
                html += `<div class="detail-value">${data.contact}</div>`;
                html += '</div>';
                html += '</div>';
            }
            
            html += '</div>';
        }
        
        // 첨부 파일
        if (data.files && data.files.length > 0) {
            html += '<div class="detail-section">';
            html += '<h4>첨부 파일</h4>';
            html += '<div class="detail-files">';
            
            data.files.forEach(file => {
                html += '<div class="file-item">';
                html += `<div class="file-icon"><i class="fas ${getFileIcon(file.name)}"></i></div>`;
                html += '<div class="file-info">';
                html += `<div class="file-name">${file.name}</div>`;
                html += `<div class="file-size">${formatFileSize(file.size || 0)}</div>`;
                html += '</div>';
                html += '<div class="file-actions">';
                html += `<button class="btn-icon" onclick="window.calendarManager.downloadFile('${file.url}', '${file.name}')" title="다운로드"><i class="fas fa-download"></i></button>`;
                html += `<button class="btn-icon" onclick="window.calendarManager.shareFile('${file.url}', '${file.name}')" title="전송"><i class="fas fa-share-alt"></i></button>`;
                html += '</div>';
                html += '</div>';
            });
            
            html += '</div>';
            html += '</div>';
        }
        
        // 액션 버튼
        html += '<div class="detail-actions">';
        html += `<button class="btn-secondary" onclick="window.calendarManager.editAppointment('${data.id}')"><i class="fas fa-edit"></i> 수정</button>`;
        html += `<button class="btn-secondary" onclick="window.calendarManager.moveAppointment('${data.id}')"><i class="fas fa-calendar-alt"></i> 날짜 이동</button>`;
        html += `<button class="btn-secondary" onclick="window.calendarManager.showFileUploadDialog('${data.id}')"><i class="fas fa-paperclip"></i> 파일 추가</button>`;
        if (type === 'appointment' && data.contact) {
            html += `<button class="btn-primary" onclick="window.calendarManager.openSMSDialog('${data.id}', '${encodeURIComponent(data.contact)}', '${encodeURIComponent(data.contact_name || '')}', '${encodeURIComponent(data.title)}')"><i class="fas fa-sms"></i> 문자 전송</button>`;
        }
        html += '</div>';
        
        html += '</div>';
        
        detailDiv.innerHTML = html;
        modal.classList.add('active');
    }
    
    async moveAppointment(id) {
        try {
            // 현재 약속 정보 가져오기
            const appointment = await apiGetById('appointments', id);
            
            // 날짜 입력 모달 생성
            const modal = document.createElement('div');
            modal.className = 'modal active';
            modal.id = 'move-appointment-modal';
            
            const currentDate = new Date(appointment.date);
            const dateStr = formatDate(currentDate);
            
            modal.innerHTML = `
                <div class="modal-content">
                    <div class="modal-header">
                        <h3>약속 날짜 변경</h3>
                        <button class="modal-close" onclick="this.closest('.modal').remove()">
                            <i class="fas fa-times"></i>
                        </button>
                    </div>
                    <div class="modal-body">
                        <div class="form-group">
                            <label>약속 제목</label>
                            <input type="text" value="${appointment.title}" readonly style="background-color: var(--bg-tertiary);">
                        </div>
                        <div class="form-group">
                            <label>현재 날짜</label>
                            <input type="text" value="${formatDateKorean(appointment.date)}" readonly style="background-color: var(--bg-tertiary);">
                        </div>
                        <div class="form-group">
                            <label>새로운 날짜</label>
                            <input type="date" id="new-appointment-date" value="${dateStr}" required>
                        </div>
                        <div class="form-group">
                            <label>시간</label>
                            <input type="time" id="new-appointment-time" value="${appointment.time || '09:00'}" required>
                        </div>
                        <div class="form-actions">
                            <button class="btn-secondary" onclick="this.closest('.modal').remove()">취소</button>
                            <button class="btn-primary" onclick="window.calendarManager.confirmMoveAppointment('${id}')">
                                <i class="fas fa-check"></i> 변경 완료
                            </button>
                        </div>
                    </div>
                </div>
            `;
            document.body.appendChild(modal);
            
            // 배경 클릭 시 닫기
            modal.addEventListener('click', (e) => {
                if (e.target === modal) {
                    modal.remove();
                }
            });
        } catch (error) {
            console.error('약속 정보 로드 실패:', error);
            showToast('약속 정보를 불러올 수 없습니다.', 'error');
        }
    }
    
    async confirmMoveAppointment(id) {
        const newDateInput = document.getElementById('new-appointment-date');
        const newTimeInput = document.getElementById('new-appointment-time');
        
        if (!newDateInput || !newTimeInput) return;
        
        const newDate = newDateInput.value;
        const newTime = newTimeInput.value;
        
        if (!newDate || !newTime) {
            showToast('날짜와 시간을 모두 입력해주세요.', 'error');
            return;
        }
        
        try {
            showLoading('날짜 변경 중...');
            
            // 날짜와 시간 조합
            const dateTime = new Date(`${newDate}T${newTime}:00`);
            
            // 약속 업데이트
            await apiPatch('appointments', id, { 
                date: dateTime.toISOString(),
                time: newTime
            });
            
            showToast('약속 날짜가 변경되었습니다.', 'success');
            
            // 모달 닫기
            document.getElementById('move-appointment-modal')?.remove();
            document.getElementById('appointment-modal')?.classList.remove('active');
            
            // 데이터 새로고침
            await this.loadData();
            
            // 변경된 날짜로 이동
            this.currentDate = new Date(dateTime);
            this.render();
            
            // 약속 리스트도 새로고침
            if (window.app) {
                await window.app.renderTasks();
            }
            
        } catch (error) {
            console.error('날짜 변경 실패:', error);
            showToast('날짜 변경에 실패했습니다.', 'error');
        } finally {
            hideLoading();
        }
    }
    
    openNaverMap(location) {
        const decodedLocation = decodeURIComponent(location);
        // 네이버 지도 검색 URL
        const naverMapUrl = `https://map.naver.com/v5/search/${encodeURIComponent(decodedLocation)}`;
        window.open(naverMapUrl, '_blank');
        showToast('네이버 지도를 새 창에서 엽니다.', 'success');
    }
    
    async openSMSDialog(id, contact, contactName, title) {
        const decodedContact = decodeURIComponent(contact);
        const decodedName = decodeURIComponent(contactName);
        const decodedTitle = decodeURIComponent(title);
        
        // 약속 상세 정보 가져오기
        try {
            const appointment = await apiGetById('appointments', id);
            
            // 메시지 내용 구성 (위치와 네이버 지도 링크 포함)
            let locationText = '';
            if (appointment.location) {
                const mapUrl = `https://map.naver.com/v5/search/${encodeURIComponent(appointment.location)}`;
                locationText = `\n📍 위치: ${appointment.location}\n🗺️ 지도: ${mapUrl}`;
            }
            
            const messageContent = `[약속 알림]

📅 일정: ${appointment.title}

🕐 날짜: ${formatDateKorean(appointment.date)}
⏰ 시간: ${appointment.time || '시간 미정'}${locationText}

📝 상세내용:
${appointment.description || '상세 내용 없음'}`;
            
            // 모바일 기기 확인
            const isMobile = /Android|iPhone|iPad|iPod/i.test(navigator.userAgent);
            
            if (isMobile) {
                // 모바일: 바로 SMS 앱 열기
                const smsUrl = `sms:${decodedContact}${/iPhone|iPad|iPod/i.test(navigator.userAgent) ? '&' : '?'}body=${encodeURIComponent(messageContent)}`;
                window.location.href = smsUrl;
                showToast('문자 앱을 열었습니다.', 'success');
            } else {
                // 데스크톱: 모달로 메시지 확인 후 복사
                const modal = document.createElement('div');
                modal.className = 'modal active';
                modal.innerHTML = `
                    <div class="modal-content">
                        <div class="modal-header">
                            <h3>문자 메시지 전송</h3>
                            <button class="modal-close" onclick="this.closest('.modal').remove()">
                                <i class="fas fa-times"></i>
                            </button>
                        </div>
                        <div class="modal-body">
                            <div class="form-group">
                                <label>받는 사람</label>
                                <input type="text" value="${decodedName} (${decodedContact})" readonly style="background-color: var(--bg-tertiary);">
                            </div>
                            <div class="form-group">
                                <label>메시지 내용</label>
                                <textarea id="sms-message" rows="12" readonly style="background-color: var(--bg-secondary);">${messageContent}</textarea>
                            </div>
                            <div class="form-actions">
                                <button class="btn-secondary" onclick="this.closest('.modal').remove()">닫기</button>
                                <button class="btn-primary" onclick="window.calendarManager.copyMessage()">
                                    <i class="fas fa-copy"></i> 메시지 복사
                                </button>
                            </div>
                        </div>
                    </div>
                `;
                document.body.appendChild(modal);
                
                // 배경 클릭 시 닫기
                modal.addEventListener('click', (e) => {
                    if (e.target === modal) {
                        modal.remove();
                    }
                });
            }
        } catch (error) {
            console.error('약속 정보 로드 실패:', error);
            showToast('약속 정보를 불러올 수 없습니다.', 'error');
        }
    }
    
    copyMessage() {
        const message = document.getElementById('sms-message')?.value;
        if (message) {
            navigator.clipboard.writeText(message).then(() => {
                showToast('메시지가 클립보드에 복사되었습니다.', 'success');
            }).catch(() => {
                showToast('복사에 실패했습니다.', 'error');
            });
        }
    }
    

    
    async editAppointment(id) {
        try {
            // 현재 약속 정보 가져오기
            const appointment = await apiGetById('appointments', id);
            
            // 수정 모달 생성
            const modal = document.createElement('div');
            modal.className = 'modal active';
            modal.id = 'edit-appointment-modal';
            
            const dateStr = formatDate(new Date(appointment.date));
            
            // 기존 파일 목록 HTML 생성
            let filesHtml = '';
            if (appointment.files && appointment.files.length > 0) {
                filesHtml = '<div class="uploaded-files-list">';
                appointment.files.forEach((file, index) => {
                    const fileSize = this.formatFileSize(file.size || 0);
                    filesHtml += `
                        <div class="file-item" data-file-index="${index}">
                            <i class="fas fa-file"></i>
                            <div class="file-info-wrapper">
                                <span class="file-name">${file.name}</span>
                                <span class="file-size">${fileSize}</span>
                            </div>
                            <div class="file-actions">
                                <button type="button" class="btn-file-action btn-download" data-file-index="${index}" data-file-url="${file.url}" title="다운로드">
                                    <i class="fas fa-download"></i>
                                </button>
                                <button type="button" class="btn-file-action btn-share" data-file-index="${index}" data-file-url="${file.url}" data-file-name="${file.name}" title="공유">
                                    <i class="fas fa-share-alt"></i>
                                </button>
                                <button type="button" class="btn-file-action btn-remove-file" data-file-index="${index}" title="삭제">
                                    <i class="fas fa-times"></i>
                                </button>
                            </div>
                        </div>
                    `;
                });
                filesHtml += '</div>';
            }
            
            modal.innerHTML = `
                <div class="modal-content">
                    <div class="modal-header">
                        <h3>약속 수정</h3>
                        <button class="modal-close" onclick="this.closest('.modal').remove()">
                            <i class="fas fa-times"></i>
                        </button>
                    </div>
                    <div class="modal-body" style="max-height: 70vh; overflow-y: auto;">
                        <form id="edit-appointment-form">
                            <div class="form-group">
                                <label>약속 제목</label>
                                <input type="text" id="edit-title" value="${appointment.title}" required>
                            </div>
                            <div class="form-group">
                                <label>날짜</label>
                                <input type="date" id="edit-date" value="${dateStr}" required>
                            </div>
                            <div class="form-group">
                                <label>시간</label>
                                <input type="time" id="edit-time" value="${appointment.time || '09:00'}" required>
                            </div>
                            <div class="form-group">
                                <label>장소</label>
                                <input type="text" id="edit-location" value="${appointment.location || ''}" placeholder="예: 강남역 스타벅스">
                            </div>
                            <div class="form-group">
                                <label>상대방 이름</label>
                                <input type="text" id="edit-contact-name" value="${appointment.contact_name || ''}" placeholder="예: 홍길동">
                            </div>
                            <div class="form-group">
                                <label>연락처</label>
                                <input type="tel" id="edit-contact" value="${appointment.contact || ''}" placeholder="010-1234-5678">
                            </div>
                            <div class="form-group">
                                <label>상세 내용</label>
                                <textarea id="edit-description" rows="4" placeholder="약속에 대한 상세 내용을 입력하세요...">${appointment.description || ''}</textarea>
                            </div>
                            <div class="form-group">
                                <label>첨부 파일</label>
                                <div class="file-upload-area">
                                    <input type="file" id="appointment-file-input" multiple accept=".pdf,.doc,.docx,.xls,.xlsx,.ppt,.pptx,.jpg,.jpeg,.png,.txt">
                                    <button type="button" class="btn-file-upload">
                                        <i class="fas fa-paperclip"></i> 파일 선택
                                    </button>
                                    <span class="file-info">PDF, 이미지, 문서 등 (최대 10MB)</span>
                                </div>
                                ${filesHtml}
                                <div id="new-files-preview"></div>
                            </div>
                            <div class="form-actions">
                                <button type="button" class="btn-secondary" onclick="this.closest('.modal').remove()">취소</button>
                                <button type="submit" class="btn-primary">
                                    <i class="fas fa-save"></i> 저장
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            `;
            document.body.appendChild(modal);
            
            // 파일 업로드 관련 변수
            let newFiles = [];
            const existingFiles = appointment.files ? [...appointment.files] : [];
            const filesToRemove = [];
            
            // 파일 선택 버튼 클릭
            const fileInput = modal.querySelector('#appointment-file-input');
            const fileUploadBtn = modal.querySelector('.btn-file-upload');
            if (fileUploadBtn && fileInput) {
                fileUploadBtn.addEventListener('click', () => fileInput.click());
                
                // 파일 선택 이벤트
                fileInput.addEventListener('change', (e) => {
                    const files = Array.from(e.target.files);
                    const MAX_FILE_SIZE = 5 * 1024 * 1024; // 5MB (base64 인코딩 시 약 6.6MB)
                    
                    files.forEach(file => {
                        if (file.size > MAX_FILE_SIZE) {
                            showToast(`${file.name}은(는) 10MB를 초과합니다.`, 'error');
                            return;
                        }
                        newFiles.push(file);
                    });
                    
                    // 새 파일 미리보기 표시
                    const preview = modal.querySelector('#new-files-preview');
                    preview.innerHTML = '';
                    if (newFiles.length > 0) {
                        newFiles.forEach((file, index) => {
                            preview.innerHTML += `
                                <div class="file-item new-file" data-new-file-index="${index}">
                                    <i class="fas fa-file"></i>
                                    <span class="file-name">${file.name}</span>
                                    <span class="file-size">(${this.formatFileSize(file.size)})</span>
                                    <button type="button" class="btn-remove-new-file" data-new-file-index="${index}">
                                        <i class="fas fa-times"></i>
                                    </button>
                                </div>
                            `;
                        });
                        
                        // 새 파일 삭제 버튼 이벤트
                        preview.querySelectorAll('.btn-remove-new-file').forEach(btn => {
                            btn.addEventListener('click', (e) => {
                                const idx = parseInt(e.currentTarget.dataset.newFileIndex);
                                newFiles.splice(idx, 1);
                                fileInput.value = '';
                                e.currentTarget.closest('.file-item').remove();
                            });
                        });
                    }
                });
            }
            
            // 기존 파일 다운로드 버튼 이벤트
            modal.querySelectorAll('.btn-download').forEach(btn => {
                btn.addEventListener('click', async (e) => {
                    e.preventDefault();
                    e.stopPropagation();
                    const fileUrl = e.currentTarget.dataset.fileUrl;
                    const fileIndex = parseInt(e.currentTarget.dataset.fileIndex);
                    const file = existingFiles[fileIndex];
                    
                    if (!fileUrl || fileUrl === 'undefined') {
                        showToast('파일 URL이 유효하지 않습니다.', 'error');
                        return;
                    }
                    
                    try {
                        showLoading('다운로드 중...');
                        
                        if (fileUrl.startsWith('blob:') || fileUrl.startsWith('data:')) {
                            const a = document.createElement('a');
                            a.href = fileUrl;
                            a.download = file.name;
                            document.body.appendChild(a);
                            a.click();
                            document.body.removeChild(a);
                            hideLoading();
                            showToast('다운로드되었습니다.', 'success');
                            return;
                        }
                        
                        const response = await fetch(fileUrl, { mode: 'cors', credentials: 'omit' });
                        if (!response.ok) throw new Error(`HTTP ${response.status}`);
                        const blob = await response.blob();
                        const url = window.URL.createObjectURL(blob);
                        const a = document.createElement('a');
                        a.href = url;
                        a.download = file.name;
                        document.body.appendChild(a);
                        a.click();
                        document.body.removeChild(a);
                        window.URL.revokeObjectURL(url);
                        hideLoading();
                        showToast('다운로드되었습니다.', 'success');
                    } catch (error) {
                        hideLoading();
                        console.error('다운로드 실패:', error);
                        showToast(`다운로드에 실패했습니다: ${error.message}`, 'error');
                    }
                });
            });
            
            // 기존 파일 공유 버튼 이벤트
            modal.querySelectorAll('.btn-share').forEach(btn => {
                btn.addEventListener('click', async (e) => {
                    e.preventDefault();
                    e.stopPropagation();
                    const fileUrl = e.currentTarget.dataset.fileUrl;
                    const fileName = e.currentTarget.dataset.fileName;
                    
                    if (!fileUrl || fileUrl === 'undefined') {
                        showToast('파일 URL이 유효하지 않습니다.', 'error');
                        return;
                    }
                    
                    try {
                        if (navigator.share) {
                            try {
                                if (fileUrl.startsWith('data:')) {
                                    showLoading('파일 준비 중...');
                                    const response = await fetch(fileUrl);
                                    const blob = await response.blob();
                                    const fileObj = new File([blob], fileName, { type: blob.type });
                                    hideLoading();
                                    
                                    if (navigator.canShare && navigator.canShare({ files: [fileObj] })) {
                                        await navigator.share({
                                            title: fileName,
                                            text: `📎 ${fileName}`,
                                            files: [fileObj]
                                        });
                                        showToast('공유되었습니다.', 'success');
                                    } else {
                                        await navigator.share({
                                            title: fileName,
                                            text: `📎 ${fileName}`
                                        });
                                        showToast('파일 정보가 공유되었습니다.', 'info');
                                    }
                                    return;
                                }
                                
                                if (fileUrl.startsWith('blob:')) {
                                    await navigator.share({
                                        title: fileName,
                                        text: `📎 ${fileName}\n\n※ 파일이 임시 저장되어 있어 링크로 공유할 수 없습니다.`
                                    });
                                    showToast('정보가 공유되었습니다.', 'info');
                                    return;
                                }
                                
                                showLoading('파일 준비 중...');
                                const response = await fetch(fileUrl, { mode: 'cors', credentials: 'omit' });
                                if (!response.ok) throw new Error(`HTTP ${response.status}`);
                                const blob = await response.blob();
                                const fileObj = new File([blob], fileName, { type: blob.type });
                                hideLoading();
                                
                                if (navigator.canShare && navigator.canShare({ files: [fileObj] })) {
                                    await navigator.share({
                                        title: fileName,
                                        text: `📎 ${fileName}`,
                                        files: [fileObj]
                                    });
                                    showToast('공유되었습니다.', 'success');
                                } else {
                                    await navigator.share({
                                        title: fileName,
                                        text: `📎 ${fileName}\n🔗 ${fileUrl}`
                                    });
                                    showToast('링크가 공유되었습니다.', 'success');
                                }
                            } catch (shareError) {
                                hideLoading();
                                if (shareError.name === 'AbortError') return;
                                throw shareError;
                            }
                        } else {
                            await navigator.clipboard.writeText(fileUrl);
                            showToast('파일 링크가 클립보드에 복사되었습니다.', 'success');
                        }
                    } catch (error) {
                        hideLoading();
                        console.error('공유 실패:', error);
                        showToast(`공유에 실패했습니다: ${error.message}`, 'error');
                    }
                });
            });
            
            // 기존 파일 삭제 버튼 이벤트
            modal.querySelectorAll('.btn-remove-file').forEach(btn => {
                btn.addEventListener('click', (e) => {
                    e.preventDefault();
                    const fileIndex = parseInt(e.currentTarget.dataset.fileIndex);
                    if (confirm('이 파일을 삭제하시겠습니까?')) {
                        filesToRemove.push(fileIndex);
                        e.currentTarget.closest('.file-item').style.display = 'none';
                        showToast('저장 시 삭제됩니다.', 'info');
                    }
                });
            });
            
            // 폼 제출 이벤트
            document.getElementById('edit-appointment-form').addEventListener('submit', async (e) => {
                e.preventDefault();
                await this.saveEditedAppointment(id, existingFiles, newFiles, filesToRemove);
            });
            
            // 배경 클릭 시 닫기
            modal.addEventListener('click', (e) => {
                if (e.target === modal) {
                    modal.remove();
                }
            });
        } catch (error) {
            console.error('약속 정보 로드 실패:', error);
            showToast('약속 정보를 불러올 수 없습니다.', 'error');
        }
    }
    
    async saveEditedAppointment(id, existingFiles = [], newFiles = [], filesToRemove = []) {
        const title = document.getElementById('edit-title')?.value;
        const date = document.getElementById('edit-date')?.value;
        const time = document.getElementById('edit-time')?.value;
        const location = document.getElementById('edit-location')?.value;
        const contactName = document.getElementById('edit-contact-name')?.value;
        const contact = document.getElementById('edit-contact')?.value;
        const description = document.getElementById('edit-description')?.value;
        
        if (!title || !date || !time) {
            showToast('제목, 날짜, 시간은 필수 입력 항목입니다.', 'error');
            return;
        }
        
        try {
            showLoading('저장 중...');
            
            // 기존 파일에서 삭제할 파일 제외
            const remainingFiles = existingFiles.filter((file, index) => !filesToRemove.includes(index));
            
            // 새 파일을 base64 데이터 URL로 변환
            const uploadedNewFiles = [];
            for (const file of newFiles) {
                console.log(`📤 파일 변환 중: ${file.name}`);
                try {
                    const dataUrl = await this.fileToDataUrl(file);
                    uploadedNewFiles.push({
                        name: file.name,
                        size: file.size,
                        type: file.type,
                        url: dataUrl,
                        uploadDate: new Date().toISOString()
                    });
                    console.log(`✅ 변환 완료: ${file.name}`);
                } catch (error) {
                    console.error(`❌ 파일 변환 실패: ${file.name}`, error);
                    showToast(`${file.name} 변환에 실패했습니다.`, 'error');
                }
            }
            
            // 날짜와 시간 조합
            const dateTime = new Date(`${date}T${time}:00`);
            
            // 약속 업데이트
            await apiPatch('appointments', id, {
                title: title,
                date: dateTime.toISOString(),
                time: time,
                location: location,
                contact_name: contactName,
                contact: contact,
                description: description,
                files: [...remainingFiles, ...uploadedNewFiles]
            });
            
            showToast('약속이 수정되었습니다.', 'success');
            
            // 모달 닫기
            document.getElementById('edit-appointment-modal')?.remove();
            document.getElementById('appointment-modal')?.classList.remove('active');
            
            // 데이터 새로고침
            await this.loadData();
            this.render();
            
            // 약속 리스트도 새로고침
            if (window.app) {
                await window.app.renderTasks();
            }
            
        } catch (error) {
            console.error('약속 수정 실패:', error);
            showToast('약속 수정에 실패했습니다.', 'error');
        } finally {
            hideLoading();
        }
    }
    
    async refresh() {
        console.log('📅 캘린더 refresh() 시작');
        await this.loadData();
        console.log('📊 데이터 로드 완료 - 약속:', this.appointments.length + '개, 회의:', this.meetings.length + '개');
        this.render();
        console.log('✅ 캘린더 렌더링 완료');
    }
    
    async showAddEventModal(date = null, appointmentId = null) {
        const modal = document.getElementById('add-event-modal');
        const form = document.getElementById('event-form');
        if (!modal || !form) return;
        
        // 폼 초기화
        form.reset();
        document.getElementById('event-id').value = '';
        
        // 파일 관련 초기화
        document.getElementById('event-existing-files').innerHTML = '';
        document.getElementById('event-new-files-preview').innerHTML = '';
        this.eventExistingFiles = [];
        this.eventNewFiles = [];
        this.eventFilesToRemove = [];
        
        // 수정 모드인 경우
        if (appointmentId) {
            try {
                const appointment = await apiGetById('appointments', appointmentId);
                document.getElementById('event-modal-title').textContent = '일정 수정';
                document.getElementById('event-id').value = appointmentId;
                document.getElementById('event-title').value = appointment.title || '';
                document.getElementById('event-date').value = formatDate(new Date(appointment.date));
                document.getElementById('event-time').value = appointment.time || '';
                document.getElementById('event-location').value = appointment.location || '';
                document.getElementById('event-description').value = appointment.description || '';
                document.getElementById('event-contact').value = appointment.contact || '';
                document.getElementById('event-contact-name').value = appointment.contact_name || '';
                
                // 기존 파일 표시
                if (appointment.files && appointment.files.length > 0) {
                    this.renderEventExistingFiles(appointment.files);
                }
            } catch (error) {
                console.error('약속 정보 로드 실패:', error);
                showToast('약속 정보를 불러올 수 없습니다.', 'error');
                return;
            }
        } else {
            // 추가 모드
            document.getElementById('event-modal-title').textContent = '일정 추가';
            
            // 날짜가 지정된 경우 설정
            if (date) {
                const dateStr = date.toISOString().split('T')[0];
                document.getElementById('event-date').value = dateStr;
            } else {
                // 오늘 날짜로 설정
                const today = new Date().toISOString().split('T')[0];
                document.getElementById('event-date').value = today;
            }
        }
        
        // 파일 업로드 이벤트 리스너 설정
        this.setupEventFileUpload();
        
        modal.classList.add('active');
    }
    
    async handleEventSubmit() {
        const id = document.getElementById('event-id').value;
        const title = document.getElementById('event-title').value.trim();
        const date = document.getElementById('event-date').value;
        const time = document.getElementById('event-time').value;
        const location = document.getElementById('event-location').value.trim();
        const description = document.getElementById('event-description').value.trim();
        const contact = document.getElementById('event-contact').value.trim();
        const contactName = document.getElementById('event-contact-name').value.trim();
        
        if (!title || !date) {
            showToast('제목과 날짜는 필수 입력 항목입니다.', 'error');
            return;
        }
        
        try {
            showLoading(id ? '수정 중...' : '저장 중...');
            
            // 기존 파일 처리 (삭제할 파일 제외)
            const remainingFiles = (this.eventExistingFiles || []).filter((file, index) => 
                !(this.eventFilesToRemove || []).includes(index)
            );
            
            // 새 파일을 base64로 변환
            const uploadedNewFiles = [];
            for (const file of (this.eventNewFiles || [])) {
                console.log(`📤 파일 변환 중: ${file.name}`);
                try {
                    const dataUrl = await this.fileToDataUrl(file);
                    uploadedNewFiles.push({
                        name: file.name,
                        size: file.size,
                        type: file.type,
                        url: dataUrl,
                        uploadDate: new Date().toISOString()
                    });
                    console.log(`✅ 변환 완료: ${file.name}`);
                } catch (error) {
                    console.error(`❌ 파일 변환 실패: ${file.name}`, error);
                    showToast(`${file.name} 변환에 실패했습니다.`, 'error');
                }
            }
            
            // 날짜와 시간 조합
            let dateTime;
            if (time) {
                dateTime = new Date(`${date}T${time}:00`);
            } else {
                dateTime = new Date(`${date}T00:00:00`);
            }
            
            const eventData = {
                title: title,
                date: dateTime.toISOString(),
                time: time || '',
                location: location,
                description: description,
                contact: contact,
                contact_name: contactName,
                recording_id: null,
                status: 'pending',
                reminder_time: null,
                is_reminded: false,
                files: [...remainingFiles, ...uploadedNewFiles]
            };
            
            if (id) {
                // 수정
                await apiPatch('appointments', id, eventData);
                showToast('일정이 수정되었습니다.', 'success');
            } else {
                // 추가
                eventData.id = generateUUID();
                await apiPost('appointments', eventData);
                showToast('일정이 추가되었습니다.', 'success');
            }
            
            // 모달 닫기
            document.getElementById('add-event-modal').classList.remove('active');
            
            // 데이터 새로고침
            await this.loadData();
            this.render();
            
            // 약속 리스트도 새로고침
            if (window.app) {
                await window.app.renderTasks();
            }
            
        } catch (error) {
            console.error('일정 저장 실패:', error);
            showToast('일정 저장에 실패했습니다.', 'error');
        } finally {
            hideLoading();
        }
    }
    
    // 파일 다운로드
    downloadFile(url, filename) {
        try {
            const a = document.createElement('a');
            a.href = url;
            a.download = filename;
            document.body.appendChild(a);
            a.click();
            document.body.removeChild(a);
            showToast('파일 다운로드를 시작합니다.', 'success');
        } catch (error) {
            console.error('다운로드 실패:', error);
            showToast('파일 다운로드에 실패했습니다.', 'error');
        }
    }
    
    // 파일 공유
    async shareFile(url, filename) {
        try {
            // Web Share API 지원 확인
            if (navigator.share) {
                // 파일을 Blob으로 가져오기
                const response = await fetch(url);
                const blob = await response.blob();
                const file = new File([blob], filename, { type: blob.type });
                
                await navigator.share({
                    title: filename,
                    files: [file]
                });
                showToast('파일이 공유되었습니다.', 'success');
            } else {
                // Web Share API 미지원 시 URL 복사
                await navigator.clipboard.writeText(url);
                showToast('파일 URL이 클립보드에 복사되었습니다.', 'info');
            }
        } catch (error) {
            if (error.name !== 'AbortError') {
                console.error('공유 실패:', error);
                showToast('파일 공유에 실패했습니다.', 'error');
            }
        }
    }
    
    // 파일 업로드 다이얼로그
    showFileUploadDialog(appointmentId) {
        const modal = document.createElement('div');
        modal.className = 'modal active';
        modal.id = 'file-upload-modal';
        
        modal.innerHTML = `
            <div class="modal-content">
                <div class="modal-header">
                    <h3>파일 추가</h3>
                    <button class="modal-close" onclick="this.closest('.modal').remove()">
                        <i class="fas fa-times"></i>
                    </button>
                </div>
                <div class="modal-body">
                    <div class="form-group">
                        <label>파일 선택</label>
                        <input type="file" id="upload-files" multiple accept="*/*">
                        <small>모든 파일 형식을 업로드할 수 있습니다.</small>
                    </div>
                    <div id="file-preview" class="file-preview"></div>
                    <div class="form-actions">
                        <button class="btn-secondary" onclick="this.closest('.modal').remove()">취소</button>
                        <button class="btn-primary" onclick="window.calendarManager.uploadFiles('${appointmentId}')">
                            <i class="fas fa-upload"></i> 업로드
                        </button>
                    </div>
                </div>
            </div>
        `;
        
        document.body.appendChild(modal);
        
        // 파일 선택 시 미리보기
        const fileInput = document.getElementById('upload-files');
        fileInput.addEventListener('change', (e) => {
            this.showFilePreview(e.target.files);
        });
        
        // 배경 클릭 시 닫기
        modal.addEventListener('click', (e) => {
            if (e.target === modal) {
                modal.remove();
            }
        });
    }
    
    showFilePreview(files) {
        const preview = document.getElementById('file-preview');
        if (!preview || files.length === 0) return;
        
        let html = '<h4>선택된 파일:</h4><div class="files-list">';
        
        for (let i = 0; i < files.length; i++) {
            const file = files[i];
            html += `
                <div class="file-preview-item">
                    <i class="fas ${getFileIcon(file.name)}"></i>
                    <div class="file-preview-info">
                        <div class="file-preview-name">${file.name}</div>
                        <div class="file-preview-size">${formatFileSize(file.size)}</div>
                    </div>
                </div>
            `;
        }
        
        html += '</div>';
        preview.innerHTML = html;
    }
    
    async uploadFiles(appointmentId) {
        const fileInput = document.getElementById('upload-files');
        if (!fileInput || fileInput.files.length === 0) {
            showToast('파일을 선택해주세요.', 'error');
            return;
        }
        
        try {
            showLoading('파일 업로드 중...');
            
            // 현재 약속 정보 가져오기
            const appointment = await apiGetById('appointments', appointmentId);
            const currentFiles = appointment.files || [];
            
            // 새 파일 추가
            const newFiles = [];
            for (let i = 0; i < fileInput.files.length; i++) {
                const file = fileInput.files[i];
                newFiles.push({
                    name: file.name,
                    size: file.size,
                    type: file.type,
                    url: URL.createObjectURL(file) // 실제로는 서버 업로드 필요
                });
            }
            
            // 파일 목록 업데이트
            const updatedFiles = [...currentFiles, ...newFiles];
            await apiPatch('appointments', appointmentId, { files: updatedFiles });
            
            showToast('파일이 추가되었습니다.', 'success');
            
            // 모달 닫기
            document.getElementById('file-upload-modal')?.remove();
            document.getElementById('appointment-modal')?.classList.remove('active');
            
            // 데이터 새로고침
            await this.loadData();
            
        } catch (error) {
            console.error('파일 업로드 실패:', error);
            showToast('파일 업로드에 실패했습니다.', 'error');
        } finally {
            hideLoading();
        }
    }
    
    formatFileSize(bytes) {
        if (!bytes) return '알 수 없음';
        if (bytes < 1024) return bytes + ' B';
        if (bytes < 1024 * 1024) return (bytes / 1024).toFixed(1) + ' KB';
        return (bytes / (1024 * 1024)).toFixed(1) + ' MB';
    }
    
    // 파일을 Data URL(base64)로 변환
    fileToDataUrl(file) {
        return new Promise((resolve, reject) => {
            const reader = new FileReader();
            reader.onload = (e) => resolve(e.target.result);
            reader.onerror = (e) => reject(e);
            reader.readAsDataURL(file);
        });
    }
    
    // 일정 추가/수정 모달의 파일 업로드 설정
    setupEventFileUpload() {
        const fileInput = document.getElementById('event-file-input');
        const existingFilesDiv = document.getElementById('event-existing-files');
        const newFilesPreview = document.getElementById('event-new-files-preview');
        
        if (!fileInput) return;
        
        // 파일 선택 이벤트
        fileInput.addEventListener('change', (e) => {
            const files = Array.from(e.target.files);
            const MAX_FILE_SIZE = 5 * 1024 * 1024; // 5MB
            
            files.forEach(file => {
                if (file.size > MAX_FILE_SIZE) {
                    showToast(`파일 크기는 5MB를 초과할 수 없습니다. (${this.formatFileSize(file.size)})`, 'error');
                    return;
                }
                this.eventNewFiles.push(file);
            });
            
            // 미리보기 업데이트
            this.renderEventNewFiles();
            fileInput.value = ''; // 입력 초기화
        });
        
        // 기존 파일 이벤트 설정
        this.setupEventExistingFilesEvents();
    }
    
    // 기존 파일 목록 렌더링
    renderEventExistingFiles(files) {
        const existingFilesDiv = document.getElementById('event-existing-files');
        if (!existingFilesDiv) return;
        
        this.eventExistingFiles = files || [];
        existingFilesDiv.innerHTML = '';
        
        if (this.eventExistingFiles.length === 0) return;
        
        this.eventExistingFiles.forEach((file, index) => {
            if (this.eventFilesToRemove.includes(index)) return;
            
            const fileItem = document.createElement('div');
            fileItem.className = 'file-item';
            fileItem.innerHTML = `
                <i class="fas fa-file"></i>
                <div class="file-info-wrapper">
                    <span class="file-name">${file.name}</span>
                    <span class="file-size">${this.formatFileSize(file.size || 0)}</span>
                </div>
                <div class="file-actions">
                    <button type="button" class="btn-file-action btn-download" data-file-index="${index}" title="다운로드">
                        <i class="fas fa-download"></i>
                    </button>
                    <button type="button" class="btn-file-action btn-share" data-file-index="${index}" title="공유">
                        <i class="fas fa-share-alt"></i>
                    </button>
                    <button type="button" class="btn-file-action btn-remove-file" data-file-index="${index}" title="삭제">
                        <i class="fas fa-trash"></i>
                    </button>
                </div>
            `;
            existingFilesDiv.appendChild(fileItem);
        });
        
        this.setupEventExistingFilesEvents();
    }
    
    // 새 파일 미리보기 렌더링
    renderEventNewFiles() {
        const newFilesPreview = document.getElementById('event-new-files-preview');
        if (!newFilesPreview) return;
        
        newFilesPreview.innerHTML = '';
        
        if (this.eventNewFiles.length === 0) return;
        
        const previewList = document.createElement('div');
        previewList.className = 'uploaded-files-list';
        
        this.eventNewFiles.forEach((file, index) => {
            const fileItem = document.createElement('div');
            fileItem.className = 'file-item new-file';
            fileItem.innerHTML = `
                <i class="fas fa-file"></i>
                <div class="file-info-wrapper">
                    <span class="file-name">${file.name}</span>
                    <span class="file-size">${this.formatFileSize(file.size)}</span>
                </div>
                <button type="button" class="btn-remove-new-file" data-new-file-index="${index}">
                    <i class="fas fa-times"></i>
                </button>
            `;
            previewList.appendChild(fileItem);
        });
        
        newFilesPreview.appendChild(previewList);
        
        // 새 파일 삭제 버튼 이벤트
        newFilesPreview.querySelectorAll('.btn-remove-new-file').forEach(btn => {
            btn.addEventListener('click', (e) => {
                const idx = parseInt(e.currentTarget.dataset.newFileIndex);
                this.eventNewFiles.splice(idx, 1);
                this.renderEventNewFiles();
            });
        });
    }
    
    // 기존 파일 이벤트 설정
    setupEventExistingFilesEvents() {
        const existingFilesDiv = document.getElementById('event-existing-files');
        if (!existingFilesDiv) return;
        
        // 다운로드 버튼
        existingFilesDiv.querySelectorAll('.btn-download').forEach(btn => {
            btn.addEventListener('click', async (e) => {
                e.preventDefault();
                e.stopPropagation();
                const fileIndex = parseInt(e.currentTarget.dataset.fileIndex);
                const file = this.eventExistingFiles[fileIndex];
                
                if (!file || !file.url) {
                    showToast('파일 URL이 유효하지 않습니다.', 'error');
                    return;
                }
                
                try {
                    showLoading('다운로드 중...');
                    
                    if (file.url.startsWith('blob:') || file.url.startsWith('data:')) {
                        const a = document.createElement('a');
                        a.href = file.url;
                        a.download = file.name;
                        document.body.appendChild(a);
                        a.click();
                        document.body.removeChild(a);
                        hideLoading();
                        showToast('다운로드되었습니다.', 'success');
                        return;
                    }
                    
                    const response = await fetch(file.url, { mode: 'cors', credentials: 'omit' });
                    if (!response.ok) throw new Error(`HTTP ${response.status}`);
                    const blob = await response.blob();
                    const url = window.URL.createObjectURL(blob);
                    const a = document.createElement('a');
                    a.href = url;
                    a.download = file.name;
                    document.body.appendChild(a);
                    a.click();
                    document.body.removeChild(a);
                    window.URL.revokeObjectURL(url);
                    hideLoading();
                    showToast('다운로드되었습니다.', 'success');
                } catch (error) {
                    hideLoading();
                    console.error('다운로드 실패:', error);
                    showToast(`다운로드에 실패했습니다: ${error.message}`, 'error');
                }
            });
        });
        
        // 공유 버튼
        existingFilesDiv.querySelectorAll('.btn-share').forEach(btn => {
            btn.addEventListener('click', async (e) => {
                e.preventDefault();
                e.stopPropagation();
                const fileIndex = parseInt(e.currentTarget.dataset.fileIndex);
                const file = this.eventExistingFiles[fileIndex];
                
                if (!file || !file.url) {
                    showToast('파일 URL이 유효하지 않습니다.', 'error');
                    return;
                }
                
                try {
                    if (navigator.share) {
                        if (file.url.startsWith('data:')) {
                            showLoading('파일 준비 중...');
                            const response = await fetch(file.url);
                            const blob = await response.blob();
                            const fileObj = new File([blob], file.name, { type: blob.type });
                            hideLoading();
                            
                            if (navigator.canShare && navigator.canShare({ files: [fileObj] })) {
                                await navigator.share({
                                    title: file.name,
                                    text: `📎 ${file.name}`,
                                    files: [fileObj]
                                });
                                showToast('공유되었습니다.', 'success');
                            } else {
                                await navigator.share({
                                    title: file.name,
                                    text: `📎 ${file.name}`
                                });
                                showToast('파일 정보가 공유되었습니다.', 'info');
                            }
                            return;
                        }
                        
                        if (file.url.startsWith('blob:')) {
                            await navigator.share({
                                title: file.name,
                                text: `📎 ${file.name}\n\n※ 파일이 임시 저장되어 있어 링크로 공유할 수 없습니다.`
                            });
                            showToast('정보가 공유되었습니다.', 'info');
                            return;
                        }
                        
                        showLoading('파일 준비 중...');
                        const response = await fetch(file.url, { mode: 'cors', credentials: 'omit' });
                        if (!response.ok) throw new Error(`HTTP ${response.status}`);
                        const blob = await response.blob();
                        const fileObj = new File([blob], file.name, { type: blob.type });
                        hideLoading();
                        
                        if (navigator.canShare && navigator.canShare({ files: [fileObj] })) {
                            await navigator.share({
                                title: file.name,
                                text: `📎 ${file.name}`,
                                files: [fileObj]
                            });
                            showToast('공유되었습니다.', 'success');
                        } else {
                            await navigator.share({
                                title: file.name,
                                text: `📎 ${file.name}\n다운로드 링크: ${file.url}`
                            });
                            showToast('링크가 공유되었습니다.', 'info');
                        }
                    } else {
                        await navigator.clipboard.writeText(`📎 ${file.name}\n다운로드 링크: ${file.url}`);
                        showToast('파일 링크가 복사되었습니다.', 'success');
                    }
                } catch (error) {
                    if (error.name !== 'AbortError') {
                        hideLoading();
                        console.error('공유 실패:', error);
                        showToast(`공유에 실패했습니다: ${error.message}`, 'error');
                    }
                }
            });
        });
        
        // 삭제 버튼
        existingFilesDiv.querySelectorAll('.btn-remove-file').forEach(btn => {
            btn.addEventListener('click', (e) => {
                e.preventDefault();
                e.stopPropagation();
                const fileIndex = parseInt(e.currentTarget.dataset.fileIndex);
                
                if (confirm('이 파일을 삭제하시겠습니까?')) {
                    this.eventFilesToRemove.push(fileIndex);
                    this.renderEventExistingFiles(this.eventExistingFiles);
                    showToast('저장 시 파일이 삭제됩니다.', 'info');
                }
            });
        });
    }
}

console.log('CalendarManager 클래스 정의 완료');

// 전역 인스턴스
let calendarManager;
