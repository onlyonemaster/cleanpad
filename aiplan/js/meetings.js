// ========================================
// 회의록 관리
// ========================================

console.log('meetings.js 로딩 중...');

class MeetingsManager {
    constructor() {
        this.meetings = [];
        this.searchQuery = '';
        this.currentRecording = null;
        this.mediaRecorder = null;
        this.audioChunks = [];
    }
    
    async init() {
        await this.loadMeetings();
        this.setupEventListeners();
        this.render();
    }
    
    async loadMeetings() {
        try {
            console.log('📡 회의록 데이터 로드 시작...');
            const data = await apiGet('meetings', { limit: 100, sort: '-created_at' });
            console.log('📡 API 응답 받음:', {
                total: data.total,
                dataLength: data.data ? data.data.length : 0
            });
            this.meetings = data.data || [];
            console.log('✅ 회의록 데이터 로드 완료:', this.meetings.length + '개');
            
            // 최신 회의록 3개 로그
            if (this.meetings.length > 0) {
                console.log('📋 최신 회의록:', 
                    this.meetings.slice(0, 3).map(m => ({
                        id: m.id.substring(0, 8),
                        title: m.title,
                        date: m.date
                    }))
                );
            }
        } catch (error) {
            console.error('❌ 회의록 데이터 로드 실패:', error);
            this.meetings = [];
        }
    }
    
    setupEventListeners() {
        // 기존 이벤트 리스너 제거 후 재등록 (중복 방지)
        const newMeetingBtn = document.getElementById('new-meeting-btn');
        const quickRecordingBtn = document.getElementById('quick-recording-btn');
        const selectMeetingFileBtn = document.getElementById('select-meeting-file-btn');
        const meetingRecordingInput = document.getElementById('meeting-recording');
        const meetingForm = document.getElementById('meeting-form');
        const startRecordingBtn = document.getElementById('start-recording-btn');
        const searchInput = document.getElementById('meeting-search');
        
        // 새 회의록 버튼 - 녹음 선택 모달 표시
        if (newMeetingBtn) {
            const newBtn = newMeetingBtn.cloneNode(true);
            newMeetingBtn.replaceWith(newBtn);
            newBtn.addEventListener('click', () => {
                this.showRecordingSelectModal();
            });
        }
        
        // 빠른 녹음 버튼
        if (quickRecordingBtn) {
            const newBtn = quickRecordingBtn.cloneNode(true);
            quickRecordingBtn.replaceWith(newBtn);
            newBtn.addEventListener('click', () => {
                this.showQuickRecordingModal();
            });
        }
        
        // 회의록 파일 선택 버튼 (NEW!)
        if (selectMeetingFileBtn && meetingRecordingInput) {
            selectMeetingFileBtn.addEventListener('click', () => {
                console.log('회의록 파일 선택 버튼 클릭');
                meetingRecordingInput.click();
            });
            
            // 파일 선택 시
            meetingRecordingInput.addEventListener('change', (e) => {
                const file = e.target.files[0];
                const fileNameDisplay = document.getElementById('selected-meeting-file-name');
                const fileNameText = document.getElementById('meeting-file-name-text');
                
                if (file) {
                    // 파일 타입 검증
                    const allowedExtensions = ['.mp3', '.wav', '.m4a', '.webm', '.ogg'];
                    const fileExtension = '.' + file.name.split('.').pop().toLowerCase();
                    
                    if (!allowedExtensions.includes(fileExtension)) {
                        showToast('MP3, WAV, M4A 파일만 업로드 가능합니다.', 'error');
                        meetingRecordingInput.value = '';
                        return;
                    }
                    
                    // 파일명 표시
                    if (fileNameDisplay && fileNameText) {
                        fileNameText.textContent = file.name;
                        fileNameDisplay.style.display = 'block';
                    }
                    console.log('회의록 파일 선택됨:', file.name);
                    showToast(`파일 선택됨: ${file.name}`, 'success');
                } else {
                    if (fileNameDisplay) {
                        fileNameDisplay.style.display = 'none';
                    }
                }
            });
        }
        
        // 검색
        if (searchInput) {
            searchInput.addEventListener('input', debounce((e) => {
                this.searchQuery = e.target.value.toLowerCase();
                this.render();
            }, 300));
        }
        
        // 회의록 폼
        if (meetingForm) {
            meetingForm.addEventListener('submit', (e) => {
                e.preventDefault();
                this.handleSaveMeeting();
            });
        }
        
        // 녹음 시작 버튼
        if (startRecordingBtn) {
            startRecordingBtn.addEventListener('click', () => {
                this.toggleRecording();
            });
        }
        
        // 녹음 선택 모달 이벤트 - "새 파일 업로드" 버튼
        // 주의: select-new-file-btn은 다른 곳에서도 사용되므로 RecordingsManager에서 처리
    }
    
    async showRecordingSelectModal() {
        const modal = document.getElementById('recording-select-modal');
        if (modal) {
            // 녹음 선택 콜백 설정
            if (window.recordingsManager) {
                window.recordingsManager.onRecordingSelected = (recording) => {
                    this.onRecordingSelected(recording);
                };
                
                // 녹음 리스트 렌더링
                await window.recordingsManager.renderRecordingsList();
            }
            modal.classList.add('active');
        }
    }
    
    closeRecordingSelectModal() {
        const modal = document.getElementById('recording-select-modal');
        if (modal) {
            modal.classList.remove('active');
            console.log('녹음 선택 모달 닫힘 (회의록)');
        }
    }
    

    onRecordingSelected(recording) {
        // 선택된 녹음으로 회의록 작성 모달 열기
        this.showNewMeetingModal();
        
        // 녹음 정보를 회의록 폼에 자동 입력
        const titleInput = document.getElementById('meeting-title');
        const contentInput = document.getElementById('meeting-content');
        
        if (titleInput) {
            titleInput.value = recording.title || '회의록';
        }
        
        if (contentInput && recording.transcription) {
            contentInput.value = recording.transcription;
        }
        
        // 녹음 ID 저장
        this.selectedRecordingId = recording.id;
        
        showToast('녹음 파일이 선택되었습니다. 회의록을 작성하세요.', 'info');
    }
    
    showNewMeetingModal() {
        const modal = document.getElementById('meeting-modal');
        if (modal) {
            // 폼 초기화
            document.getElementById('meeting-form')?.reset();
            // 현재 날짜/시간 설정
            const now = new Date();
            const dateTimeInput = document.getElementById('meeting-date');
            if (dateTimeInput) {
                dateTimeInput.value = now.toISOString().slice(0, 16);
            }
            modal.classList.add('active');
        }
    }
    
    async toggleRecording() {
        const btn = document.getElementById('start-recording-btn');
        
        if (!this.mediaRecorder || this.mediaRecorder.state === 'inactive') {
            // 녹음 시작
            try {
                const stream = await navigator.mediaDevices.getUserMedia({ audio: true });
                this.mediaRecorder = new MediaRecorder(stream);
                this.audioChunks = [];
                
                this.mediaRecorder.ondataavailable = (event) => {
                    this.audioChunks.push(event.data);
                };
                
                this.mediaRecorder.onstop = () => {
                    const audioBlob = new Blob(this.audioChunks, { type: 'audio/webm' });
                    this.currentRecording = audioBlob;
                    showToast('녹음이 저장되었습니다.', 'success');
                    
                    // 스트림 정지
                    stream.getTracks().forEach(track => track.stop());
                };
                
                this.mediaRecorder.start();
                btn.innerHTML = '<i class="fas fa-stop"></i> 녹음 중지';
                btn.classList.add('recording');
                showToast('녹음을 시작합니다.', 'success');
                
            } catch (error) {
                console.error('녹음 시작 실패:', error);
                showToast('마이크 접근 권한이 필요합니다.', 'error');
            }
        } else {
            // 녹음 중지
            this.mediaRecorder.stop();
            btn.innerHTML = '<i class="fas fa-microphone"></i> 녹음 시작';
            btn.classList.remove('recording');
        }
    }
    
    async handleSaveMeeting() {
        console.log('📝 handleSaveMeeting() 시작');
        
        const titleInput = document.getElementById('meeting-title');
        const dateInput = document.getElementById('meeting-date');
        const participantsInput = document.getElementById('meeting-participants');
        const contentInput = document.getElementById('meeting-content');
        const filesInput = document.getElementById('meeting-files');
        const recordingInput = document.getElementById('meeting-recording');
        
        console.log('📋 폼 요소 확인:', {
            titleInput: !!titleInput,
            dateInput: !!dateInput,
            participantsInput: !!participantsInput,
            contentInput: !!contentInput,
            filesInput: !!filesInput,
            recordingInput: !!recordingInput
        });
        
        const title = titleInput.value.trim();
        const date = dateInput.value;
        const participants = participantsInput.value.trim();
        const content = contentInput.value.trim();
        
        console.log('📊 입력값:', {
            title: title,
            date: date,
            participants: participants,
            content: content,
            filesCount: filesInput ? filesInput.files.length : 0,
            recordingFile: recordingInput && recordingInput.files[0] ? recordingInput.files[0].name : '없음',
            currentRecording: !!this.currentRecording
        });
        
        if (!title || !date) {
            console.error('❌ 필수 입력값 누락');
            showToast('제목과 날짜를 입력해주세요.', 'error');
            return;
        }
        
        try {
            showLoading('회의록 저장 중...');
            console.log('⏳ 로딩 시작...');
            
            // 파일 처리
            const files = [];
            if (filesInput && filesInput.files.length > 0) {
                console.log('📎 첨부 파일 처리 중...', filesInput.files.length + '개');
                for (let i = 0; i < filesInput.files.length; i++) {
                    const file = filesInput.files[i];
                    files.push({
                        name: file.name,
                        size: file.size,
                        type: file.type,
                        url: URL.createObjectURL(file) // 실제로는 서버 업로드 필요
                    });
                    console.log(`  - 파일 ${i+1}: ${file.name} (${file.size} bytes)`);
                }
            }
            
            // 녹음 파일 처리
            let recordingUrl = null;
            let transcription = content;
            
            if (this.currentRecording) {
                console.log('🎤 현재 녹음 파일 처리 중...');
                recordingUrl = URL.createObjectURL(this.currentRecording);
                console.log('🔗 녹음 URL 생성:', recordingUrl);
                
                // 음성→텍스트 변환 (Whisper STT API 사용)
                if (!content) {
                    console.log('🤖 Whisper STT API로 음성→텍스트 변환 시작...');
                    showLoading('음성을 텍스트로 변환 중...');
                    
                    try {
                        // 파일을 FormData로 준비하여 서버의 Whisper STT API 호출
                        const formData = new FormData();
                        formData.append('file', this.currentRecording);
                        
                        const response = await fetch('/aiplan/api/stt/transcribe', {
                            method: 'POST',
                            body: formData,
                            headers: {
                                'Authorization': `Bearer ${localStorage.getItem('token')}`
                            }
                        });
                        
                        if (response.ok) {
                            const result = await response.json();
                            transcription = result.transcription || '음성 인식 결과가 없습니다.';
                            console.log('✅ Whisper STT 변환 완료:', {
                                textLength: transcription.length,
                                preview: transcription.substring(0, 100) + '...'
                            });
                        } else {
                            throw new Error('STT API 호출 실패');
                        }
                    } catch (apiError) {
                        console.error('❌ Whisper STT API 실패:', apiError);
                        transcription = '회의 내용: (음성 인식 실패로 기본 텍스트 사용) 프로젝트 진행 상황에 대해 논의했습니다. 다음 주까지 디자인을 완료하기로 했습니다.';
                    }
                    
                    hideLoading();
                }
            } else if (recordingInput && recordingInput.files[0]) {
                const file = recordingInput.files[0];
                console.log('📁 업로드된 녹음 파일 처리 중:', file.name);
                
                // 파일 타입 검증
                const allowedTypes = ['audio/mpeg', 'audio/wav', 'audio/mp3', 'audio/m4a', 'audio/x-m4a', 'audio/webm', 'audio/ogg'];
                const allowedExtensions = ['.mp3', '.wav', '.m4a', '.webm', '.ogg'];
                const fileExtension = '.' + file.name.split('.').pop().toLowerCase();
                
                const isValidType = allowedTypes.some(type => file.type === type || file.type.includes(type.split('/')[1]));
                const isValidExtension = allowedExtensions.includes(fileExtension);
                
                console.log('🔍 파일 검증:', {
                    fileType: file.type,
                    fileExtension: fileExtension,
                    isValidType: isValidType,
                    isValidExtension: isValidExtension
                });
                
                if (!isValidType && !isValidExtension) {
                    hideLoading();
                    console.error('❌ 지원되지 않는 파일 형식');
                    showToast('MP3, WAV, M4A, WebM, OGG 파일만 업로드 가능합니다.', 'error');
                    return;
                }
                
                recordingUrl = URL.createObjectURL(file);
                console.log('🔗 녹음 URL 생성:', recordingUrl);
                
                // 음성→텍스트 변환 (Whisper STT API 사용)
                if (!content) {
                    console.log('🤖 Whisper STT API로 음성→텍스트 변환 시작...');
                    showLoading('음성을 텍스트로 변환 중...');
                    
                    try {
                        // 파일을 FormData로 준비하여 서버의 Whisper STT API 호출
                        const formData = new FormData();
                        formData.append('file', file);
                        
                        const response = await fetch('/aiplan/api/stt/transcribe', {
                            method: 'POST',
                            body: formData,
                            headers: {
                                'Authorization': `Bearer ${localStorage.getItem('token')}`
                            }
                        });
                        
                        if (response.ok) {
                            const result = await response.json();
                            transcription = result.transcription || '음성 인식 결과가 없습니다.';
                            console.log('✅ Whisper STT 변환 완료:', {
                                textLength: transcription.length,
                                preview: transcription.substring(0, 100) + '...'
                            });
                        } else {
                            throw new Error('STT API 호출 실패');
                        }
                    } catch (apiError) {
                        console.error('❌ Whisper STT API 실패:', apiError);
                        transcription = '회의 내용: (음성 인식 실패로 기본 텍스트 사용) 업로드된 녹음 파일의 내용입니다.';
                    }
                    
                    hideLoading();
                }
            }
            
            // AI 요약 생성
            console.log('🤖 AI 요약 생성 시작...');
            showLoading('AI 요약 생성 중...');
            const analysisResult = await (typeof analyzeWithAI === 'function' ? analyzeWithAI(transcription, 'recording') : simulateAIAnalysis(transcription));
            console.log('✅ AI 요약 완료:', analysisResult);
            
            // 회의록 데이터 저장
            const meetingData = {
                title: title,
                date: new Date(date).toISOString(),
                recording_url: recordingUrl,
                transcription: transcription,
                summary: analysisResult.summary,
                participants: participants,
                files: files,
                calendar_added: false
            };
            
            console.log('💾 회의록 데이터 저장 시도:', meetingData);
            const savedMeeting = await apiPost('meetings', meetingData);
            console.log('✅ 회의록 저장 완료:', savedMeeting);
            
            // 캘린더에 자동 추가
            console.log('📅 캘린더에 추가 중...');
            const calendarData = {
                title: `회의: ${title}`,
                date: new Date(date).toISOString(),
                time: formatTime(new Date(date)),
                location: '회의실',
                description: analysisResult.summary,
                contact: participants,
                contact_name: participants.split(',')[0],
                recording_id: null,
                status: 'completed',
                reminder_time: null,
                is_reminded: true,
                files: files
            };
            
            await apiPost('appointments', calendarData);
            console.log('✅ 캘린더 추가 완료');
            
            // 회의록 업데이트 (캘린더 추가 플래그)
            await apiPatch('meetings', savedMeeting.id, { calendar_added: true });
            console.log('✅ 회의록 업데이트 완료');
            
            hideLoading();
            showToast('회의록이 저장되고 캘린더에 추가되었습니다!', 'success');
            console.log('✅ 회의록 저장 완료!');
            
            // 캘린더 갱신
            console.log('📅 캘린더 갱신 시작...');
            if (window.calendarManager) {
                console.log('✅ calendarManager 찾음');
                await window.calendarManager.refresh();
                console.log('✅ 캘린더 갱신 완료');
            } else {
                console.error('❌ calendarManager를 찾을 수 없음!');
            }
            
            // 모달 닫기
            const meetingModal = document.getElementById('meeting-modal');
            if (meetingModal) {
                meetingModal.classList.remove('active');
            }
            
            const meetingForm = document.getElementById('meeting-form');
            if (meetingForm) {
                meetingForm.reset();
            }
            
            // 파일명 표시 숨기기
            const fileNameDisplay = document.getElementById('selected-meeting-file-name');
            if (fileNameDisplay) {
                fileNameDisplay.style.display = 'none';
            }
            
            this.currentRecording = null;
            
            // 목록 갱신 (강제 새로고침)
            console.log('🔄 회의록 목록 갱신 시작...');
            await this.loadMeetings();
            console.log('📊 갱신된 회의록 개수:', this.meetings.length);
            
            // 렌더링 전 DOM 확인
            const container = document.getElementById('meetings-list');
            console.log('🎨 렌더링 컨테이너 확인:', !!container);
            
            this.render();
            
            // 렌더링 후 확인
            if (container) {
                console.log('✅ 렌더링 완료 - HTML 길이:', container.innerHTML.length);
            }
            
            console.log('🔄 회의록 목록 갱신 완료');
            
            // 모바일에서 페이지가 다른 탭에 있을 수 있으므로 강제로 회의록 탭으로 전환
            const isMobile = window.innerWidth <= 768;
            if (isMobile) {
                console.log('📱 모바일 감지 - 회의록 탭으로 전환 시도');
                const navButton = document.querySelector('[data-page="meetings"]');
                if (navButton && window.pageManager) {
                    console.log('🔘 회의록 탭 버튼 찾음, 페이지 전환 중...');
                    window.pageManager.showPage('meetings');
                    console.log('✅ 회의록 탭으로 전환 완료');
                }
            }
            
        } catch (error) {
            console.error('❌ 회의록 저장 실패:', error);
            console.error('에러 상세:', {
                message: error.message,
                stack: error.stack,
                name: error.name
            });
            
            hideLoading();
            
            // 에러 타입에 따라 다른 메시지 표시
            let errorMessage = '저장에 실패했습니다.';
            if (error.message.includes('network') || error.message.includes('fetch')) {
                errorMessage = '네트워크 오류가 발생했습니다. 인터넷 연결을 확인해주세요.';
            } else if (error.message.includes('timeout')) {
                errorMessage = '저장 시간이 초과되었습니다. 다시 시도해주세요.';
            } else if (error.message.includes('file')) {
                errorMessage = '파일을 읽을 수 없습니다. 다른 파일을 선택해주세요.';
            }
            
            showToast(errorMessage, 'error');
        } finally {
            hideLoading();
        }
    }
    
    render() {
        const container = document.getElementById('meetings-list');
        if (!container) return;
        
        let filteredMeetings = this.meetings;
        
        // 검색 필터
        if (this.searchQuery) {
            filteredMeetings = this.meetings.filter(m => 
                m.title.toLowerCase().includes(this.searchQuery) ||
                (m.participants && m.participants.toLowerCase().includes(this.searchQuery)) ||
                (m.summary && m.summary.toLowerCase().includes(this.searchQuery))
            );
        }
        
        if (filteredMeetings.length === 0) {
            container.innerHTML = `
                <div style="text-align: center; padding: 3rem; color: var(--text-secondary);">
                    <i class="fas fa-file-alt" style="font-size: 3rem; margin-bottom: 1rem; display: block;"></i>
                    <p>${this.searchQuery ? '검색 결과가 없습니다.' : '회의록을 작성해보세요.'}</p>
                </div>
            `;
            return;
        }
        
        const html = filteredMeetings.map(meeting => this.renderMeetingCard(meeting)).join('');
        container.innerHTML = html;
        
        this.attachCardEventListeners();
    }
    
    renderMeetingCard(meeting) {
        const hasSummary = meeting.summary && meeting.summary.length > 0;
        const hasFiles = meeting.files && meeting.files.length > 0;
        
        return `
            <div class="meeting-card" data-id="${meeting.id}">
                <div class="meeting-header">
                    <div class="meeting-info">
                        <h3>${meeting.title}</h3>
                        <div class="meeting-meta">
                            <span><i class="fas fa-calendar"></i> ${formatDateKorean(meeting.date)}</span>
                            ${meeting.participants ? `<span><i class="fas fa-users"></i> ${meeting.participants}</span>` : ''}
                            ${meeting.calendar_added ? '<span class="status-badge success"><i class="fas fa-check"></i> 캘린더 등록됨</span>' : ''}
                        </div>
                    </div>
                    <div class="meeting-actions">
                        <button class="share-btn" data-id="${meeting.id}" title="공유">
                            <i class="fas fa-share-alt"></i>
                        </button>
                        <button class="edit-btn" data-id="${meeting.id}" title="수정">
                            <i class="fas fa-edit"></i>
                        </button>
                        <button class="delete-btn" data-id="${meeting.id}" title="삭제">
                            <i class="fas fa-trash-alt"></i>
                        </button>
                    </div>
                </div>
                
                ${hasSummary ? `
                    <div class="meeting-summary">
                        <h4>요약</h4>
                        <p>${meeting.summary}</p>
                    </div>
                ` : ''}
                
                ${hasFiles ? `
                    <div class="meeting-files">
                        ${meeting.files.slice(0, 3).map(file => `
                            <span class="file-badge">
                                <i class="fas ${getFileIcon(file.name)}"></i>
                                ${file.name}
                            </span>
                        `).join('')}
                        ${meeting.files.length > 3 ? `<span class="file-badge">+${meeting.files.length - 3}개</span>` : ''}
                    </div>
                ` : ''}
            </div>
        `;
    }
    
    attachCardEventListeners() {
        // 회의록 카드의 버튼들 선택
        const meetingsList = document.getElementById('meetings-list');
        if (!meetingsList) return;
        
        // 공유 버튼 이벤트
        meetingsList.querySelectorAll('.share-btn').forEach(btn => {
            btn.addEventListener('click', (e) => {
                e.stopPropagation(); // 카드 클릭 이벤트 전파 방지
                const id = btn.dataset.id;
                this.shareMeeting(id);
            });
        });
        
        // 수정 버튼 이벤트
        meetingsList.querySelectorAll('.edit-btn').forEach(btn => {
            btn.addEventListener('click', (e) => {
                e.stopPropagation(); // 카드 클릭 이벤트 전파 방지
                const id = btn.dataset.id;
                this.editMeeting(id);
            });
        });
        
        // 삭제 버튼 이벤트
        meetingsList.querySelectorAll('.delete-btn').forEach(btn => {
            btn.addEventListener('click', (e) => {
                e.stopPropagation(); // 카드 클릭 이벤트 전파 방지
                const id = btn.dataset.id;
                this.deleteMeeting(id);
            });
        });
        
        // 카드 클릭 이벤트
        meetingsList.querySelectorAll('.meeting-card').forEach(card => {
            card.addEventListener('click', (e) => {
                // 버튼 클릭이 아닐 때만 상세보기
                if (!e.target.closest('.edit-btn') && !e.target.closest('.delete-btn')) {
                    const id = card.dataset.id;
                    this.showDetail(id);
                }
            });
        });
    }
    
    showQuickRecordingModal() {
        // 다른 모달이 열려있으면 먼저 닫기
        const recordingSelectModal = document.getElementById('recording-select-modal');
        if (recordingSelectModal && recordingSelectModal.classList.contains('active')) {
            recordingSelectModal.classList.remove('active');
        }
        
        const modal = document.getElementById('quick-recording-modal');
        if (!modal) return;
        
        // 모달 열기
        modal.classList.add('active');
        console.log('빠른 녹음 모달 열림');
        
        // 상태 초기화
        this.resetQuickRecordingUI();
        
        // 이벤트 리스너 설정
        this.setupQuickRecordingListeners();
    }
    
    resetQuickRecordingUI() {
        document.getElementById('recording-title').textContent = '녹음 준비 중...';
        document.getElementById('recording-timer').textContent = '00:00';
        document.getElementById('recording-controls').classList.remove('hidden');
        document.getElementById('recording-actions').classList.add('hidden');
        document.getElementById('recording-complete').classList.add('hidden');
    }
    
    setupQuickRecordingListeners() {
        // 녹음 시작 버튼
        const startBtn = document.getElementById('quick-start-recording');
        if (startBtn) {
            startBtn.onclick = () => this.startQuickRecording();
        }
        
        // 녹음 중지 버튼
        const stopBtn = document.getElementById('quick-stop-recording');
        if (stopBtn) {
            stopBtn.onclick = () => this.stopQuickRecording();
        }
        
        // AI 요약 버튼
        const aiBtn = document.getElementById('generate-ai-summary');
        if (aiBtn) {
            aiBtn.onclick = () => this.generateAISummary();
        }
    }
    
    async startQuickRecording() {
        try {
            const stream = await navigator.mediaDevices.getUserMedia({ audio: true });
            this.mediaRecorder = new MediaRecorder(stream);
            this.audioChunks = [];
            this.recordingStartTime = Date.now();
            
            this.mediaRecorder.ondataavailable = (event) => {
                this.audioChunks.push(event.data);
            };
            
            this.mediaRecorder.onstop = () => {
                const audioBlob = new Blob(this.audioChunks, { type: 'audio/webm' });
                this.currentRecording = audioBlob;
                
                // 스트림 정지
                stream.getTracks().forEach(track => track.stop());
                
                // UI 업데이트
                this.showRecordingComplete();
            };
            
            this.mediaRecorder.start();
            
            // UI 업데이트
            document.getElementById('recording-title').textContent = '녹음 중...';
            document.getElementById('recording-controls').classList.add('hidden');
            document.getElementById('recording-actions').classList.remove('hidden');
            
            // 타이머 시작
            this.startTimer();
            
            showToast('녹음을 시작합니다.', 'success');
            
        } catch (error) {
            console.error('녹음 시작 실패:', error);
            showToast('마이크 접근 권한이 필요합니다.', 'error');
        }
    }
    
    startTimer() {
        this.timerInterval = setInterval(() => {
            const elapsed = Math.floor((Date.now() - this.recordingStartTime) / 1000);
            const minutes = Math.floor(elapsed / 60).toString().padStart(2, '0');
            const seconds = (elapsed % 60).toString().padStart(2, '0');
            document.getElementById('recording-timer').textContent = `${minutes}:${seconds}`;
        }, 1000);
    }
    
    stopQuickRecording() {
        if (this.mediaRecorder && this.mediaRecorder.state === 'recording') {
            this.mediaRecorder.stop();
            clearInterval(this.timerInterval);
        }
    }
    
    showRecordingComplete() {
        document.getElementById('recording-title').textContent = '녹음 완료';
        document.getElementById('recording-actions').classList.add('hidden');
        document.getElementById('recording-complete').classList.remove('hidden');
        
        // 자동 저장
        this.autoSaveRecording();
    }
    
    async autoSaveRecording() {
        try {
            showLoading('녹음 파일 저장 중...');
            
            const recordingUrl = URL.createObjectURL(this.currentRecording);
            const now = new Date();
            
            // 녹음 데이터 저장
            const meetingData = {
                id: generateUUID(),
                title: `회의 녹음 - ${formatDateKorean(now)}`,
                date: now.toISOString(),
                recording_url: recordingUrl,
                transcription: '',
                summary: '',
                participants: '',
                files: [],
                calendar_added: false
            };
            
            this.savedRecordingId = await apiPost('meetings', meetingData);
            
            // 캘린더에 자동 추가
            await this.addToCalendar(this.savedRecordingId, now, `회의 녹음 - ${formatDateKorean(now)}`, '');
            
            hideLoading();
            showToast('녹음이 저장되고 캘린더에 추가되었습니다.', 'success');
            
        } catch (error) {
            console.error('자동 저장 실패:', error);
            hideLoading();
            showToast('저장에 실패했습니다.', 'error');
        }
    }
    
    async addToCalendar(meetingId, date, title, summary) {
        try {
            // 캘린더에 자동 추가
            const calendarData = {
                id: generateUUID(),
                title: `📝 ${title}`,
                date: new Date(date).toISOString(),
                time: formatTime(new Date(date)),
                location: '회의실',
                description: summary || '회의록 참조',
                contact: '',
                contact_name: '',
                recording_id: meetingId.id || meetingId,
                status: 'completed',
                reminder_time: null,
                is_reminded: true,
                files: []
            };
            
            await apiPost('appointments', calendarData);
            
            // 회의록 업데이트 (캘린더 추가 플래그)
            if (meetingId.id) {
                await apiPatch('meetings', meetingId.id, { calendar_added: true });
            } else {
                await apiPatch('meetings', meetingId, { calendar_added: true });
            }
            
            // 캘린더 갱신
            if (window.calendarManager) {
                await window.calendarManager.refresh();
            }
            
        } catch (error) {
            console.error('캘린더 추가 실패:', error);
            // 에러가 나도 녹음 저장은 성공했으므로 계속 진행
        }
    }
    
    async updateCalendarWithSummary(meetingId, summary) {
        try {
            // 해당 회의록과 연결된 캘린더 항목 찾기
            const appointmentsData = await apiGet('appointments', { limit: 1000 });
            const appointments = appointmentsData.data || [];
            
            // recording_id가 meetingId와 일치하는 항목 찾기
            const relatedAppointment = appointments.find(apt => apt.recording_id === meetingId);
            
            if (relatedAppointment) {
                // 캘린더 항목의 설명 업데이트
                await apiPatch('appointments', relatedAppointment.id, {
                    description: summary
                });
                
                // 캘린더 갱신
                if (window.calendarManager) {
                    await window.calendarManager.refresh();
                }
            }
            
        } catch (error) {
            console.error('캘린더 업데이트 실패:', error);
            // 에러가 나도 AI 요약은 성공했으므로 계속 진행
        }
    }
    
    async generateAISummary() {
        if (!this.savedRecordingId) {
            showToast('저장된 녹음이 없습니다.', 'error');
            return;
        }
        
        try {
            showLoading('AI 요약 생성 중...');
            
            // 음성→텍스트 변환 시뮬레이션
            await new Promise(resolve => setTimeout(resolve, 2000));
            const mockTranscription = '회의 내용: (음성 인식으로 자동 변환된 내용입니다) 프로젝트 진행 상황에 대해 논의했습니다. 다음 주까지 디자인을 완료하기로 했습니다. 개발팀과 협의하여 일정을 조정할 예정입니다.';
            
            // AI 요약 생성
            const analysisResult = await simulateAIAnalysis(mockTranscription);
            
            // 회의록 업데이트
            await apiPatch('meetings', this.savedRecordingId.id, {
                transcription: mockTranscription,
                summary: analysisResult.summary
            });
            
            // 캘린더 항목도 업데이트 (AI 요약 반영)
            await this.updateCalendarWithSummary(this.savedRecordingId.id, analysisResult.summary);
            
            hideLoading();
            showToast('AI 요약이 생성되고 캘린더에 반영되었습니다!', 'success');
            
            // 모달 닫기
            document.getElementById('quick-recording-modal')?.classList.remove('active');
            
            // 목록 새로고침
            await this.loadMeetings();
            this.render();
            
        } catch (error) {
            console.error('AI 요약 생성 실패:', error);
            hideLoading();
            showToast('AI 요약 생성에 실패했습니다.', 'error');
        }
    }
    
    async showDetail(id) {
        console.log('🔍 [MeetingsManager] showDetail 호출:', id);
        console.log('📋 현재 로드된 회의록:', this.meetings.length + '개');
        
        try {
            showLoading('회의록 로드 중...');
            console.log('🌐 API 요청 시작: meetings/' + id);
            
            const meeting = await apiGetById('meetings', id);
            console.log('✅ 회의록 로드 성공:', meeting);
            
            // 팝업 창으로 상세 내용 표시
            this.openDetailPopup(meeting);
        } catch (error) {
            console.error('❌ 회의록 로드 실패:', error);
            console.error('❌ 에러 상세:', error.message, error.stack);
            showToast('회의록을 불러올 수 없습니다: ' + error.message, 'error');
        } finally {
            hideLoading();
        }
    }
    
    openDetailPopup(meeting) {
        // 모달로 표시 (팝업 대신)
        this.showDetailModal(meeting);
    }
    
    showDetailModal(meeting) {
        // 기존 모달 제거
        const existingModal = document.getElementById('meeting-detail-modal');
        if (existingModal) {
            existingModal.remove();
        }
        
        // 모달 생성
        const modal = document.createElement('div');
        modal.id = 'meeting-detail-modal';
        modal.className = 'modal active';
        modal.innerHTML = `
            <div class="modal-content" style="max-width: 900px; max-height: 90vh; overflow-y: auto;">
                <div class="modal-header">
                    <h3>${meeting.title}</h3>
                    <button class="modal-close">
                        <i class="fas fa-times"></i>
                    </button>
                </div>
                <div class="modal-body">
                    ${this.generateMeetingDetailHTML(meeting)}
                </div>
            </div>
        `;
        
        document.body.appendChild(modal);
        
        // 닫기 버튼 이벤트
        modal.querySelector('.modal-close').addEventListener('click', () => {
            modal.remove();
        });
        
        // 배경 클릭 시 닫기
        modal.addEventListener('click', (e) => {
            if (e.target === modal) {
                modal.remove();
            }
        });
    }
    
    generateMeetingDetailHTML(meeting) {
        return `
            <div style="padding: 1rem;">
                <div style="margin-bottom: 2rem; padding-bottom: 2rem; border-bottom: 1px solid #eee;">
                    <h4 style="color: #667eea; margin-bottom: 1rem; display: flex; align-items: center; gap: 0.5rem;">
                        <i class="fas fa-info-circle"></i> 기본 정보
                    </h4>
                    <div style="display: grid; gap: 0.75rem;">
                        <div style="display: flex; align-items: start; gap: 1rem;">
                            <i class="fas fa-calendar" style="color: #667eea; margin-top: 0.25rem;"></i>
                            <div>
                                <div style="font-size: 0.85rem; color: #666; margin-bottom: 0.25rem;">날짜</div>
                                <div style="font-weight: 500;">${formatDateKorean(meeting.date)}</div>
                            </div>
                        </div>
                        ${meeting.participants ? `
                        <div style="display: flex; align-items: start; gap: 1rem;">
                            <i class="fas fa-users" style="color: #667eea; margin-top: 0.25rem;"></i>
                            <div>
                                <div style="font-size: 0.85rem; color: #666; margin-bottom: 0.25rem;">참석자</div>
                                <div style="font-weight: 500;">${meeting.participants}</div>
                            </div>
                        </div>
                        ` : ''}
                    </div>
                </div>
                
                ${meeting.summary ? `
                <div style="margin-bottom: 2rem; padding-bottom: 2rem; border-bottom: 1px solid #eee;">
                    <h4 style="color: #667eea; margin-bottom: 1rem; display: flex; align-items: center; gap: 0.5rem;">
                        <i class="fas fa-file-alt"></i> 요약
                    </h4>
                    <div style="white-space: pre-wrap; line-height: 1.8; color: #333;">${meeting.summary}</div>
                </div>
                ` : ''}
                
                ${meeting.content ? `
                <div style="margin-bottom: 2rem;">
                    <h4 style="color: #667eea; margin-bottom: 1rem; display: flex; align-items: center; gap: 0.5rem;">
                        <i class="fas fa-align-left"></i> 내용
                    </h4>
                    <div style="white-space: pre-wrap; line-height: 1.8; color: #333;">${meeting.content}</div>
                </div>
                ` : ''}
                
                ${meeting.files && meeting.files.length > 0 ? `
                <div>
                    <h4 style="color: #667eea; margin-bottom: 1rem; display: flex; align-items: center; gap: 0.5rem;">
                        <i class="fas fa-paperclip"></i> 첨부 파일 (${meeting.files.length}개)
                    </h4>
                    <div style="display: grid; gap: 1rem;">
                        ${meeting.files.map(file => `
                            <div style="display: flex; align-items: center; gap: 1rem; padding: 1rem; background: #f8f9fa; border-radius: 8px; border: 2px solid #e9ecef;">
                                <i class="fas ${this.getFileIcon(file.name)}" style="font-size: 2rem; color: #667eea;"></i>
                                <div style="flex: 1; min-width: 0;">
                                    <div style="font-weight: 500; margin-bottom: 0.25rem; overflow: hidden; text-overflow: ellipsis; white-space: nowrap;">${file.name}</div>
                                    <div style="font-size: 0.85rem; color: #666;">${this.formatFileSize(file.size)}</div>
                                </div>
                                <a href="${file.url}" download="${file.name}" style="padding: 0.5rem 1rem; background: #667eea; color: white; border-radius: 6px; text-decoration: none; white-space: nowrap;">
                                    <i class="fas fa-download"></i> 다운로드
                                </a>
                            </div>
                        `).join('')}
                    </div>
                </div>
                ` : ''}
            </div>
        `;
    }
    
    getFileIcon(filename) {
        const ext = filename.split('.').pop().toLowerCase();
        const iconMap = {
            'pdf': 'fa-file-pdf',
            'doc': 'fa-file-word',
            'docx': 'fa-file-word',
            'xls': 'fa-file-excel',
            'xlsx': 'fa-file-excel',
            'ppt': 'fa-file-powerpoint',
            'pptx': 'fa-file-powerpoint',
            'txt': 'fa-file-alt',
            'zip': 'fa-file-archive',
            'rar': 'fa-file-archive',
            'jpg': 'fa-file-image',
            'jpeg': 'fa-file-image',
            'png': 'fa-file-image',
            'gif': 'fa-file-image',
            'mp4': 'fa-file-video',
            'avi': 'fa-file-video',
            'mp3': 'fa-file-audio',
            'wav': 'fa-file-audio'
        };
        return iconMap[ext] || 'fa-file';
    }
    
    formatFileSize(bytes) {
        if (!bytes) return '알 수 없음';
        if (bytes < 1024) return bytes + ' B';
        if (bytes < 1024 * 1024) return (bytes / 1024).toFixed(1) + ' KB';
        return (bytes / (1024 * 1024)).toFixed(1) + ' MB';
    }
    
    oldOpenDetailPopup(meeting) {
        // 기존 팝업 코드 (사용 안 함)
        // 팝업 창 생성
        popup.document.write(`
            <!DOCTYPE html>
            <html lang="ko">
            <head>
                <meta charset="UTF-8">
                <meta name="viewport" content="width=device-width, initial-scale=1.0">
                <title>${meeting.title} - 회의록</title>
                <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@fortawesome/fontawesome-free@6.4.0/css/all.min.css">
                <style>
                    * { margin: 0; padding: 0; box-sizing: border-box; }
                    body {
                        font-family: 'Noto Sans KR', sans-serif;
                        line-height: 1.6;
                        color: #333;
                        padding: 2rem;
                        background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
                    }
                    .container {
                        max-width: 900px;
                        margin: 0 auto;
                        background: white;
                        border-radius: 16px;
                        box-shadow: 0 20px 60px rgba(0,0,0,0.3);
                        overflow: hidden;
                    }
                    .header {
                        background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
                        color: white;
                        padding: 2rem;
                        text-align: center;
                    }
                    .header h1 {
                        font-size: 2rem;
                        margin-bottom: 0.5rem;
                    }
                    .header .meta {
                        opacity: 0.9;
                        font-size: 0.95rem;
                    }
                    .content {
                        padding: 2rem;
                    }
                    .section {
                        margin-bottom: 2rem;
                        padding-bottom: 2rem;
                        border-bottom: 1px solid #eee;
                    }
                    .section:last-child { border-bottom: none; }
                    .section h2 {
                        color: #667eea;
                        margin-bottom: 1rem;
                        display: flex;
                        align-items: center;
                        gap: 0.5rem;
                    }
                    .section-content {
                        white-space: pre-wrap;
                        line-height: 1.8;
                    }
                    .files {
                        display: grid;
                        gap: 1rem;
                        margin-top: 1rem;
                    }
                    .file-item {
                        display: flex;
                        align-items: center;
                        gap: 1rem;
                        padding: 1rem;
                        background: #f8f9fa;
                        border-radius: 8px;
                        border: 2px solid #e9ecef;
                    }
                    .file-icon {
                        font-size: 2rem;
                        color: #667eea;
                    }
                    .file-info {
                        flex: 1;
                    }
                    .file-name {
                        font-weight: 600;
                        margin-bottom: 0.25rem;
                    }
                    .file-size {
                        font-size: 0.85rem;
                        color: #6c757d;
                    }
                    .file-actions {
                        display: flex;
                        gap: 0.5rem;
                    }
                    .btn {
                        padding: 0.5rem 1rem;
                        border: none;
                        border-radius: 6px;
                        cursor: pointer;
                        font-size: 0.9rem;
                        display: inline-flex;
                        align-items: center;
                        gap: 0.5rem;
                        transition: all 0.3s;
                    }
                    .btn-primary {
                        background: #667eea;
                        color: white;
                    }
                    .btn-primary:hover {
                        background: #5568d3;
                        transform: translateY(-2px);
                    }
                    .btn-secondary {
                        background: #6c757d;
                        color: white;
                    }
                    .btn-secondary:hover {
                        background: #5a6268;
                        transform: translateY(-2px);
                    }
                    .btn-danger {
                        background: #dc3545;
                        color: white;
                    }
                    .btn-danger:hover {
                        background: #c82333;
                        transform: translateY(-2px);
                    }
                    .actions {
                        display: flex;
                        gap: 1rem;
                        justify-content: center;
                        padding: 2rem;
                        background: #f8f9fa;
                    }
                    .badge {
                        display: inline-block;
                        padding: 0.25rem 0.75rem;
                        background: #28a745;
                        color: white;
                        border-radius: 12px;
                        font-size: 0.85rem;
                        margin-left: 1rem;
                    }
                    @media print {
                        body { padding: 0; background: white; }
                        .actions { display: none; }
                    }
                </style>
            </head>
            <body>
                <div class="container">
                    <div class="header">
                        <h1><i class="fas fa-file-alt"></i> ${meeting.title}</h1>
                        <div class="meta">
                            <i class="fas fa-calendar"></i> ${this.formatDateKorean(meeting.date)}
                            ${meeting.participants ? `<span style="margin-left: 1rem;"><i class="fas fa-users"></i> ${meeting.participants}</span>` : ''}
                            ${meeting.calendar_added ? '<span class="badge"><i class="fas fa-check"></i> 캘린더 등록됨</span>' : ''}
                        </div>
                    </div>
                    
                    <div class="content">
                        ${meeting.summary ? `
                            <div class="section">
                                <h2><i class="fas fa-lightbulb"></i> AI 요약</h2>
                                <div class="section-content">${meeting.summary}</div>
                            </div>
                        ` : ''}
                        
                        ${meeting.transcription ? `
                            <div class="section">
                                <h2><i class="fas fa-align-left"></i> 회의 내용</h2>
                                <div class="section-content">${meeting.transcription}</div>
                            </div>
                        ` : ''}
                        
                        ${meeting.recording_url ? `
                            <div class="section">
                                <h2><i class="fas fa-microphone"></i> 녹음 파일</h2>
                                <audio controls style="width: 100%; margin-top: 1rem;">
                                    <source src="${meeting.recording_url}" type="audio/webm">
                                    브라우저가 오디오를 지원하지 않습니다.
                                </audio>
                            </div>
                        ` : ''}
                        
                        ${meeting.files && meeting.files.length > 0 ? `
                            <div class="section">
                                <h2><i class="fas fa-paperclip"></i> 첨부 파일 (${meeting.files.length})</h2>
                                <div class="files">
                                    ${meeting.files.map(file => `
                                        <div class="file-item">
                                            <div class="file-icon">
                                                <i class="fas ${this.getFileIcon(file.name)}"></i>
                                            </div>
                                            <div class="file-info">
                                                <div class="file-name">${file.name}</div>
                                                <div class="file-size">${this.formatFileSize(file.size || 0)}</div>
                                            </div>
                                            <div class="file-actions">
                                                <button class="btn btn-primary" onclick="window.downloadFile('${file.url}', '${file.name}')">
                                                    <i class="fas fa-download"></i> 다운로드
                                                </button>
                                                <button class="btn btn-secondary" onclick="window.shareFile('${file.url}', '${file.name}')">
                                                    <i class="fas fa-share-alt"></i> 전송
                                                </button>
                                            </div>
                                        </div>
                                    `).join('')}
                                </div>
                            </div>
                        ` : ''}
                    </div>
                    
                    <div class="actions">
                        <button class="btn btn-primary" onclick="window.print()">
                            <i class="fas fa-print"></i> 인쇄
                        </button>
                        <button class="btn btn-secondary" onclick="window.close()">
                            <i class="fas fa-times"></i> 닫기
                        </button>
                    </div>
                </div>
                
                <script>
                    // 파일 다운로드
                    window.downloadFile = function(url, filename) {
                        const a = document.createElement('a');
                        a.href = url;
                        a.download = filename;
                        document.body.appendChild(a);
                        a.click();
                        document.body.removeChild(a);
                    };
                    
                    // 파일 공유
                    window.shareFile = async function(url, filename) {
                        if (navigator.share) {
                            try {
                                // 파일을 Blob으로 가져오기
                                const response = await fetch(url);
                                const blob = await response.blob();
                                const file = new File([blob], filename, { type: blob.type });
                                
                                await navigator.share({
                                    title: filename,
                                    files: [file]
                                });
                            } catch (error) {
                                console.error('공유 실패:', error);
                                alert('파일 공유에 실패했습니다.');
                            }
                        } else {
                            alert('이 브라우저는 파일 공유를 지원하지 않습니다.\n\n파일 URL: ' + url);
                        }
                    };
                </script>
            </body>
            </html>
        `);
        
        popup.document.close();
    }
    
    formatDateKorean(dateStr) {
        const date = new Date(dateStr);
        return `${date.getFullYear()}년 ${date.getMonth() + 1}월 ${date.getDate()}일`;
    }
    
    getFileIcon(filename) {
        const ext = filename.split('.').pop().toLowerCase();
        const iconMap = {
            'pdf': 'fa-file-pdf',
            'doc': 'fa-file-word',
            'docx': 'fa-file-word',
            'xls': 'fa-file-excel',
            'xlsx': 'fa-file-excel',
            'ppt': 'fa-file-powerpoint',
            'pptx': 'fa-file-powerpoint',
            'jpg': 'fa-file-image',
            'jpeg': 'fa-file-image',
            'png': 'fa-file-image',
            'gif': 'fa-file-image',
            'zip': 'fa-file-archive',
            'rar': 'fa-file-archive',
            'txt': 'fa-file-alt',
            'mp3': 'fa-file-audio',
            'wav': 'fa-file-audio',
            'mp4': 'fa-file-video',
            'avi': 'fa-file-video'
        };
        return iconMap[ext] || 'fa-file';
    }
    
    formatFileSize(bytes) {
        if (bytes === 0) return '0 Bytes';
        const k = 1024;
        const sizes = ['Bytes', 'KB', 'MB', 'GB'];
        const i = Math.floor(Math.log(bytes) / Math.log(k));
        return Math.round(bytes / Math.pow(k, i) * 100) / 100 + ' ' + sizes[i];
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
    
    async editMeeting(id) {
        console.log('✏️ editMeeting() 시작, ID:', id);
        try {
            showLoading('정보 로드 중...');
            const meeting = await apiGetById('meetings', id);
            hideLoading();
            
            // 수정 모달 표시
            const modal = document.createElement('div');
            modal.className = 'modal active';
            // 기존 파일 목록 HTML 생성
            let filesHtml = '';
            console.log('📎 회의록 파일 개수:', meeting.files ? meeting.files.length : 0);
            if (meeting.files && meeting.files.length > 0) {
                console.log('✅ 파일 목록 HTML 생성 시작');
                filesHtml = '<div class="uploaded-files-list">';
                meeting.files.forEach((file, index) => {
                    const fileSize = this.formatFileSize(file.size || 0);
                    console.log(`  - 파일 ${index + 1}: ${file.name} (${fileSize})`);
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
                console.log('✅ 파일 목록 HTML 생성 완료');
            } else {
                console.log('⚠️ 파일이 없음');
            }
            
            modal.innerHTML = `
                <div class="modal-content">
                    <div class="modal-header">
                        <h3>회의록 수정</h3>
                        <button class="modal-close">
                            <i class="fas fa-times"></i>
                        </button>
                    </div>
                    <div class="modal-body">
                        <form id="edit-meeting-form">
                            <div class="form-group">
                                <label>회의 제목</label>
                                <input type="text" id="edit-meeting-title" value="${meeting.title}" required>
                            </div>
                            <div class="form-group">
                                <label>회의 날짜</label>
                                <input type="date" id="edit-meeting-date" value="${formatDate(meeting.date)}" required>
                            </div>
                            <div class="form-group">
                                <label>참석자</label>
                                <input type="text" id="edit-participants" value="${meeting.participants || ''}" placeholder="홍길동, 김철수">
                            </div>
                            <div class="form-group">
                                <label>회의 내용</label>
                                <textarea id="edit-transcription" rows="8">${meeting.transcription || ''}</textarea>
                            </div>
                            <div class="form-group">
                                <label>요약</label>
                                <textarea id="edit-meeting-summary" rows="5">${meeting.summary || ''}</textarea>
                            </div>
                            <div class="form-group">
                                <label>첨부 파일</label>
                                <div class="file-upload-area">
                                    <input type="file" id="meeting-file-input" multiple accept=".pdf,.doc,.docx,.xls,.xlsx,.ppt,.pptx,.jpg,.jpeg,.png,.txt">
                                    <button type="button" class="btn-file-upload">
                                        <i class="fas fa-paperclip"></i> 파일 선택
                                    </button>
                                    <span class="file-info">PDF, 이미지, 문서 등 (최대 10MB)</span>
                                </div>
                                ${filesHtml}
                                <div id="new-files-preview"></div>
                            </div>
                            <div class="form-actions">
                                <button type="button" class="btn-secondary modal-close">취소</button>
                                <button type="submit" class="btn-primary">
                                    <i class="fas fa-save"></i> 저장
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            `;
            document.body.appendChild(modal);
            
            // 모달 닫기 이벤트
            modal.querySelectorAll('.modal-close').forEach(btn => {
                btn.addEventListener('click', () => modal.remove());
            });
            
            modal.addEventListener('click', (e) => {
                if (e.target === modal) modal.remove();
            });
            
            // 파일 업로드 관련 변수
            let newFiles = [];
            const existingFiles = meeting.files ? [...meeting.files] : [];
            const filesToRemove = [];
            
            // 파일 선택 버튼 클릭
            const fileInput = modal.querySelector('#meeting-file-input');
            const fileUploadBtn = modal.querySelector('.btn-file-upload');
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
                    const previewHtml = '<div class="uploaded-files-list">';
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
                    preview.innerHTML += '</div>';
                    
                    // 새 파일 삭제 버튼 이벤트
                    preview.querySelectorAll('.btn-remove-new-file').forEach(btn => {
                        btn.addEventListener('click', (e) => {
                            const idx = parseInt(e.currentTarget.dataset.newFileIndex);
                            newFiles.splice(idx, 1);
                            fileInput.value = ''; // input 초기화
                            // 미리보기 다시 렌더링
                            e.currentTarget.closest('.file-item').remove();
                        });
                    });
                }
            });
            
            // 기존 파일 다운로드 버튼 이벤트
            const downloadButtons = modal.querySelectorAll('.btn-download');
            console.log('📥 다운로드 버튼 개수:', downloadButtons.length);
            downloadButtons.forEach(btn => {
                btn.addEventListener('click', async (e) => {
                    e.preventDefault();
                    e.stopPropagation();
                    console.log('📥 다운로드 버튼 클릭됨');
                    const fileUrl = e.currentTarget.dataset.fileUrl;
                    const fileIndex = parseInt(e.currentTarget.dataset.fileIndex);
                    const file = existingFiles[fileIndex];
                    
                    console.log('📥 다운로드 시도:', {
                        fileIndex,
                        fileName: file.name,
                        fileUrl: fileUrl,
                        fileUrlType: typeof fileUrl,
                        fileUrlValid: fileUrl && fileUrl !== 'undefined'
                    });
                    
                    if (!fileUrl || fileUrl === 'undefined' || fileUrl === 'null') {
                        console.error('❌ 유효하지 않은 파일 URL:', fileUrl);
                        showToast('파일 URL이 유효하지 않습니다.', 'error');
                        return;
                    }
                    
                    try {
                        showLoading('다운로드 중...');
                        
                        // blob: URL 또는 data: URL인 경우 (직접 다운로드 가능)
                        if (fileUrl.startsWith('blob:') || fileUrl.startsWith('data:')) {
                            console.log('⚠️ Blob/Data URL 감지 - 직접 다운로드');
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
                        
                        // 일반 HTTP URL인 경우
                        console.log('🌐 HTTP URL 감지 - fetch 후 다운로드');
                        const response = await fetch(fileUrl, {
                            mode: 'cors',
                            credentials: 'omit'
                        });
                        
                        if (!response.ok) {
                            throw new Error(`HTTP ${response.status}: ${response.statusText}`);
                        }
                        
                        const blob = await response.blob();
                        console.log('✅ Blob 생성 완료:', blob.type, blob.size);
                        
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
                        console.error('❌ 다운로드 실패:', error);
                        console.error('에러 상세:', {
                            message: error.message,
                            stack: error.stack,
                            fileUrl: fileUrl
                        });
                        showToast(`다운로드에 실패했습니다: ${error.message}`, 'error');
                    }
                });
            });
            
            // 기존 파일 공유 버튼 이벤트
            const shareButtons = modal.querySelectorAll('.btn-share');
            console.log('🔗 공유 버튼 개수:', shareButtons.length);
            shareButtons.forEach(btn => {
                btn.addEventListener('click', async (e) => {
                    e.preventDefault();
                    e.stopPropagation();
                    console.log('🔗 공유 버튼 클릭됨');
                    const fileUrl = e.currentTarget.dataset.fileUrl;
                    const fileName = e.currentTarget.dataset.fileName;
                    const fileIndex = parseInt(e.currentTarget.dataset.fileIndex);
                    const file = existingFiles[fileIndex];
                    
                    console.log('🔗 공유 시도:', {
                        fileIndex,
                        fileName: fileName,
                        fileUrl: fileUrl,
                        fileUrlValid: fileUrl && fileUrl !== 'undefined'
                    });
                    
                    if (!fileUrl || fileUrl === 'undefined' || fileUrl === 'null') {
                        console.error('❌ 유효하지 않은 파일 URL:', fileUrl);
                        showToast('파일 URL이 유효하지 않습니다.', 'error');
                        return;
                    }
                    
                    try {
                        if (navigator.share) {
                            console.log('✅ Web Share API 지원됨');
                            // Web Share API 사용
                            try {
                                // data: URL인 경우 - 파일 객체로 변환하여 공유
                                if (fileUrl.startsWith('data:')) {
                                    console.log('✅ Data URL 감지 - 파일로 변환하여 공유');
                                    showLoading('파일 준비 중...');
                                    
                                    // data: URL을 Blob으로 변환
                                    const response = await fetch(fileUrl);
                                    const blob = await response.blob();
                                    const fileObj = new File([blob], fileName, { type: blob.type || file.type });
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
                                
                                // blob: URL인 경우
                                if (fileUrl.startsWith('blob:')) {
                                    console.log('⚠️ Blob URL - URL만 공유');
                                    await navigator.share({
                                        title: fileName,
                                        text: `📎 ${fileName}\n\n※ 파일이 임시 저장되어 있어 링크로 공유할 수 없습니다.`
                                    });
                                    showToast('정보가 공유되었습니다.', 'info');
                                    return;
                                }
                                
                                // HTTP URL인 경우 파일 다운로드 후 공유
                                showLoading('파일 준비 중...');
                                const response = await fetch(fileUrl, {
                                    mode: 'cors',
                                    credentials: 'omit'
                                });
                                
                                if (!response.ok) {
                                    throw new Error(`HTTP ${response.status}`);
                                }
                                
                                const blob = await response.blob();
                                const fileObj = new File([blob], fileName, { type: blob.type });
                                hideLoading();
                                
                                console.log('✅ 파일 객체 생성:', fileObj.name, fileObj.size);
                                
                                if (navigator.canShare && navigator.canShare({ files: [fileObj] })) {
                                    console.log('✅ 파일 공유 가능');
                                    await navigator.share({
                                        title: fileName,
                                        text: `📎 ${fileName}`,
                                        files: [fileObj]
                                    });
                                    showToast('공유되었습니다.', 'success');
                                } else {
                                    console.log('⚠️ 파일 공유 불가 - URL 공유');
                                    // 파일 공유 불가 시 URL 공유
                                    await navigator.share({
                                        title: fileName,
                                        text: `📎 ${fileName}\n🔗 ${fileUrl}`
                                    });
                                    showToast('링크가 공유되었습니다.', 'success');
                                }
                            } catch (shareError) {
                                hideLoading();
                                if (shareError.name === 'AbortError') {
                                    console.log('ℹ️ 사용자가 공유를 취소함');
                                    return;
                                }
                                throw shareError;
                            }
                        } else {
                            console.log('⚠️ Web Share API 미지원 - 클립보드 복사');
                            // 클립보드에 URL 복사
                            await navigator.clipboard.writeText(fileUrl);
                            showToast('파일 링크가 클립보드에 복사되었습니다.', 'success');
                        }
                    } catch (error) {
                        hideLoading();
                        console.error('❌ 공유 실패:', error);
                        console.error('에러 상세:', {
                            message: error.message,
                            stack: error.stack,
                            fileUrl: fileUrl
                        });
                        showToast(`공유에 실패했습니다: ${error.message}`, 'error');
                    }
                });
            });
            
            // 기존 파일 삭제 버튼 이벤트
            const removeButtons = modal.querySelectorAll('.btn-remove-file');
            console.log('🗑️ 삭제 버튼 개수:', removeButtons.length);
            removeButtons.forEach(btn => {
                btn.addEventListener('click', (e) => {
                    e.preventDefault();
                    console.log('🗑️ 삭제 버튼 클릭됨');
                    const fileIndex = parseInt(e.currentTarget.dataset.fileIndex);
                    if (confirm('이 파일을 삭제하시겠습니까?')) {
                        filesToRemove.push(fileIndex);
                        e.currentTarget.closest('.file-item').style.display = 'none';
                        showToast('저장 시 삭제됩니다.', 'info');
                    }
                });
            });
            console.log('✅ 모든 파일 이벤트 리스너 등록 완료');
            
            // 폼 제출 이벤트
            const form = modal.querySelector('#edit-meeting-form');
            form.addEventListener('submit', async (e) => {
                e.preventDefault();
                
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
                                url: dataUrl, // data: URL로 저장
                                uploadDate: new Date().toISOString()
                            });
                            console.log(`✅ 변환 완료: ${file.name}`);
                        } catch (error) {
                            console.error(`❌ 파일 변환 실패: ${file.name}`, error);
                            showToast(`${file.name} 변환에 실패했습니다.`, 'error');
                        }
                    }
                    
                    const updateData = {
                        title: document.getElementById('edit-meeting-title').value,
                        date: new Date(document.getElementById('edit-meeting-date').value).toISOString(),
                        participants: document.getElementById('edit-participants').value,
                        transcription: document.getElementById('edit-transcription').value,
                        summary: document.getElementById('edit-meeting-summary').value,
                        files: [...remainingFiles, ...uploadedNewFiles]
                    };
                    
                    await apiPatch('meetings', id, updateData);
                    
                    // 연관된 캘린더 항목도 업데이트
                    if (meeting.calendar_added) {
                        try {
                            const appointmentsData = await apiGet('appointments', { limit: 1000 });
                            const appointments = appointmentsData.data || [];
                            const relatedAppointment = appointments.find(apt => apt.recording_id === id);
                            
                            if (relatedAppointment) {
                                await apiPatch('appointments', relatedAppointment.id, {
                                    title: updateData.title,
                                    date: updateData.date,
                                    description: updateData.summary
                                });
                                console.log('연관된 캘린더 항목도 업데이트됨');
                            }
                        } catch (error) {
                            console.error('캘린더 항목 업데이트 실패:', error);
                        }
                    }
                    
                    hideLoading();
                    showToast('수정되었습니다.', 'success');
                    modal.remove();
                    
                    // 목록 갱신
                    await this.loadMeetings();
                    this.render();
                    
                    // 캘린더 갱신
                    if (window.calendarManager) {
                        await window.calendarManager.refresh();
                    }
                } catch (error) {
                    hideLoading();
                    console.error('수정 실패:', error);
                    showToast('수정에 실패했습니다.', 'error');
                }
            });
            
        } catch (error) {
            hideLoading();
            console.error('회의록 로드 실패:', error);
            showToast('정보를 불러올 수 없습니다.', 'error');
        }
    }
    
    async shareMeeting(id) {
        console.log('🔗 shareMeeting() 시작, ID:', id);
        try {
            showLoading('정보 로드 중...');
            const meeting = await apiGetById('meetings', id);
            hideLoading();
            
            // 공유할 텍스트 생성
            let shareText = `📝 회의록: ${meeting.title}\n`;
            shareText += `📅 날짜: ${formatDateKorean(meeting.date)}\n`;
            if (meeting.participants) shareText += `👥 참석자: ${meeting.participants}\n`;
            if (meeting.summary) shareText += `\n📋 요약:\n${meeting.summary}\n`;
            if (meeting.content) shareText += `\n📄 내용:\n${meeting.content}\n`;
            
            console.log('📎 첨부 파일 개수:', meeting.files ? meeting.files.length : 0);
            console.log('📁 파일 상세:', meeting.files);
            
            // Web Share API 지원 확인
            if (navigator.share) {
                try {
                    // 파일이 있으면 실제 파일 다운로드 및 공유
                    if (meeting.files && meeting.files.length > 0) {
                        showLoading('파일 다운로드 중... (최대 10MB)');
                        
                        const MAX_FILE_SIZE = 10 * 1024 * 1024; // 10MB 제한
                        const fileObjects = [];
                        const failedFiles = [];
                        
                        for (const file of meeting.files) {
                            try {
                                console.log(`📥 파일 다운로드 시도: ${file.name}, URL: ${file.url}`);
                                
                                // URL 유효성 체크
                                if (!file.url || !file.url.startsWith('http')) {
                                    console.warn('❌ 유효하지 않은 URL:', file.url);
                                    failedFiles.push(file.name);
                                    continue;
                                }
                                
                                // 파일 크기 체크
                                if (file.size && file.size > MAX_FILE_SIZE) {
                                    console.warn('❌ 파일이 너무 큼:', file.name, this.formatFileSize(file.size));
                                    failedFiles.push(file.name + ' (크기 초과)');
                                    continue;
                                }
                                
                                // 파일 다운로드 (CORS 허용된 경우에만 가능)
                                const response = await fetch(file.url, { 
                                    mode: 'cors',
                                    credentials: 'omit'
                                });
                                
                                if (!response.ok) {
                                    throw new Error(`HTTP ${response.status}`);
                                }
                                
                                const blob = await response.blob();
                                console.log('✅ 파일 다운로드 성공:', file.name, blob.type, blob.size);
                                
                                // Blob에서 File 객체 생성
                                const fileObj = new File([blob], file.name, { 
                                    type: blob.type || 'application/octet-stream'
                                });
                                fileObjects.push(fileObj);
                                
                            } catch (fileError) {
                                console.error('❌ 파일 다운로드 실패:', file.name, fileError);
                                failedFiles.push(file.name);
                            }
                        }
                        
                        hideLoading();
                        console.log(`✅ 다운로드 성공: ${fileObjects.length}개, 실패: ${failedFiles.length}개`);
                        
                        // 파일 공유 시도
                        if (fileObjects.length > 0) {
                            // 파일 정보를 텍스트에 추가
                            shareText += `\n📎 첨부 파일 (${fileObjects.length}개):\n`;
                            fileObjects.forEach((file, index) => {
                                shareText += `${index + 1}. ${file.name} (${this.formatFileSize(file.size)})\n`;
                            });
                            
                            if (failedFiles.length > 0) {
                                shareText += `\n⚠️ 다운로드 실패 (${failedFiles.length}개): ${failedFiles.join(', ')}\n`;
                            }
                            
                            // 파일과 함께 공유
                            const shareData = {
                                title: meeting.title,
                                text: shareText,
                                files: fileObjects
                            };
                            
                            console.log('📤 공유 데이터:', shareData);
                            
                            // 공유 가능한지 확인 (canShare 메서드로 체크)
                            if (navigator.canShare && navigator.canShare(shareData)) {
                                console.log('✅ 파일 공유 가능');
                                await navigator.share(shareData);
                                showToast(`파일 ${fileObjects.length}개와 함께 공유되었습니다!`, 'success');
                            } else {
                                console.warn('⚠️ 파일 공유 불가능 - URL로 대체');
                                // 파일 공유 불가능하면 URL만 포함
                                shareText = shareText.replace(/📎 첨부 파일[^\n]*\n[\s\S]*?(⚠️|$)/, '');
                                shareText += `\n📎 첨부 파일 다운로드 링크:\n`;
                                meeting.files.forEach((file, index) => {
                                    shareText += `${index + 1}. ${file.name}\n`;
                                    shareText += `   🔗 ${file.url}\n`;
                                });
                                await navigator.share({
                                    title: meeting.title,
                                    text: shareText
                                });
                                showToast('공유되었습니다. (파일 다운로드 링크 포함)', 'success');
                            }
                        } else {
                            // 모든 파일 다운로드 실패 시 URL만 제공
                            console.warn('⚠️ 모든 파일 다운로드 실패 - URL로 대체');
                            shareText += `\n📎 첨부 파일 다운로드 링크 (${meeting.files.length}개):\n`;
                            meeting.files.forEach((file, index) => {
                                shareText += `${index + 1}. ${file.name}\n`;
                                shareText += `   🔗 ${file.url}\n`;
                            });
                            await navigator.share({
                                title: meeting.title,
                                text: shareText
                            });
                            showToast('공유되었습니다. (파일 다운로드 링크 포함)', 'info');
                        }
                    } else {
                        // 파일 없으면 텍스트만 공유
                        console.log('📝 텍스트만 공유');
                        await navigator.share({
                            title: meeting.title,
                            text: shareText
                        });
                        showToast('공유되었습니다.', 'success');
                    }
                } catch (shareError) {
                    if (shareError.name !== 'AbortError') {
                        console.error('❌ 공유 실패:', shareError);
                        hideLoading();
                        // 폴백: URL만 포함해서 다시 시도
                        if (meeting.files && meeting.files.length > 0) {
                            shareText += `\n📎 첨부 파일 다운로드 링크:\n`;
                            meeting.files.forEach((file, index) => {
                                shareText += `${index + 1}. ${file.name}\n`;
                                shareText += `   🔗 ${file.url}\n`;
                            });
                        }
                        try {
                            await navigator.share({
                                title: meeting.title,
                                text: shareText
                            });
                            showToast('공유되었습니다. (다운로드 링크 포함)', 'success');
                        } catch (fallbackError) {
                            if (fallbackError.name !== 'AbortError') {
                                // 클립보드 복사로 최종 폴백
                                await navigator.clipboard.writeText(shareText);
                                showToast('클립보드에 복사되었습니다.', 'success');
                            }
                        }
                    }
                }
            } else {
                // PC 또는 구형 브라우저: 클립보드에 복사
                console.log('💻 PC 모드 - 클립보드 복사');
                if (meeting.files && meeting.files.length > 0) {
                    shareText += `\n📎 첨부 파일 (${meeting.files.length}개):\n`;
                    meeting.files.forEach((file, index) => {
                        const fileSize = this.formatFileSize(file.size);
                        shareText += `${index + 1}. ${file.name} (${fileSize})\n`;
                        shareText += `   🔗 다운로드: ${file.url}\n`;
                    });
                }
                await navigator.clipboard.writeText(shareText);
                showToast('클립보드에 복사되었습니다. (파일 URL 포함)', 'success');
            }
            
            console.log('✅ 공유 완료');
        } catch (error) {
            hideLoading();
            if (error.name !== 'AbortError') {
                console.error('공유 실패:', error);
                showToast('공유에 실패했습니다.', 'error');
            }
        }
    }
    
    async deleteMeeting(id) {
        if (!confirm('이 회의록을 삭제하시겠습니까?\n\n연관된 캘린더 항목도 함께 삭제됩니다.')) {
            return;
        }
        
        try {
            showLoading('삭제 중...');
            
            // 회의록 데이터 가져오기
            const meeting = await apiGetById('meetings', id);
            console.log('삭제할 회의록:', meeting);
            
            // 연관된 캘린더 항목 찾아서 삭제
            try {
                const appointmentsData = await apiGet('appointments', { limit: 1000 });
                const appointments = appointmentsData.data || [];
                console.log('전체 약속 목록:', appointments);
                
                // recording_id가 현재 회의록 ID와 일치하는 항목 찾기
                const relatedAppointments = appointments.filter(apt => 
                    apt.recording_id === id || 
                    apt.recording_id === meeting.id ||
                    (apt.recording_id && apt.recording_id.id === id)
                );
                
                console.log('연관된 약속:', relatedAppointments);
                
                // 연관된 모든 약속 삭제
                for (const appointment of relatedAppointments) {
                    console.log('약속 삭제:', appointment.id);
                    await apiDelete('appointments', appointment.id);
                }
                
                if (relatedAppointments.length > 0) {
                    console.log(`${relatedAppointments.length}개의 연관 약속 삭제 완료`);
                }
            } catch (error) {
                console.error('캘린더 항목 삭제 실패:', error);
            }
            
            // 회의록 삭제
            await apiDelete('meetings', id);
            console.log('회의록 삭제 완료:', id);
            
            // 캘린더 갱신
            if (window.calendarManager) {
                await window.calendarManager.refresh();
                console.log('캘린더 갱신 완료');
            }
            
            // 약속 목록 갱신
            if (window.app && window.app.renderTasks) {
                await window.app.renderTasks();
                console.log('약속 목록 갱신 완료');
            }
            
            // 회의록 목록 갱신
            await this.loadMeetings();
            this.render();
            console.log('회의록 목록 갱신 완료');
            
            hideLoading();
            showToast('회의록이 삭제되었습니다.', 'success');
            
        } catch (error) {
            console.error('회의록 삭제 실패:', error);
            hideLoading();
            showToast('삭제에 실패했습니다.', 'error');
        }
    }
    
    async refresh() {
        await this.loadMeetings();
        this.render();
    }
}

console.log('MeetingsManager 클래스 정의 완료');

// 전역 인스턴스
let meetingsManager;
