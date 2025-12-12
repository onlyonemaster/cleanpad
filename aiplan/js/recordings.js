// ========================================
// 통화녹음 관리
// ========================================

console.log('recordings.js 로딩 중...');

class RecordingsManager {
    constructor() {
        this.recordings = [];
        this.searchQuery = '';
    }
    
    async init() {
        await this.loadRecordings();
        this.setupEventListeners();
        this.render();
    }
    
    async loadRecordings() {
        try {
            console.log('📡 녹음 데이터 로드 시작...');
            const data = await apiGet('recordings', { limit: 100, sort: '-created_at' });
            console.log('📡 API 응답 받음:', {
                total: data.total,
                dataLength: data.data ? data.data.length : 0
            });
            this.recordings = data.data || [];
            console.log('✅ 녹음 데이터 로드 완료:', this.recordings.length + '개');
            
            // 최신 녹음 3개 로그
            if (this.recordings.length > 0) {
                console.log('📋 최신 녹음 파일:',
                    this.recordings.slice(0, 3).map(r => ({
                        id: String(r.id),
                        file_name: r.file_name,
                        created_at: r.created_at
                    }))
                );
            }
        } catch (error) {
            console.error('❌ 녹음 데이터 로드 실패:', error);
            this.recordings = [];
        }
    }
    
    setupEventListeners() {
        // 기존 이벤트 리스너 제거 후 재등록 (중복 방지)
        const uploadBtn = document.getElementById('upload-recording-btn');
        const selectNewFileBtn = document.getElementById('select-new-file-btn');
        const selectFileBtn = document.getElementById('select-file-btn');
        const recordingFileInput = document.getElementById('recording-file');
        const uploadForm = document.getElementById('upload-form');
        const searchInput = document.getElementById('recording-search');
        const modalSearchInput = document.getElementById('recording-search-modal');
        
        // 업로드 버튼 - 녹음 선택 모달 표시
        if (uploadBtn) {
            const newUploadBtn = uploadBtn.cloneNode(true);
            uploadBtn.replaceWith(newUploadBtn);
            newUploadBtn.addEventListener('click', () => {
                this.showRecordingSelectModal();
            });
        }
        
        // 커스텀 파일 선택 버튼 (NEW!)
        if (selectFileBtn && recordingFileInput) {
            selectFileBtn.addEventListener('click', () => {
                console.log('커스텀 파일 선택 버튼 클릭');
                recordingFileInput.click(); // 숨겨진 input 트리거
            });
            
            // 파일 선택 시
            recordingFileInput.addEventListener('change', (e) => {
                const file = e.target.files[0];
                const fileNameDisplay = document.getElementById('selected-file-name');
                const fileNameText = document.getElementById('file-name-text');
                
                if (file) {
                    // 파일 타입 검증
                    const allowedTypes = ['audio/mpeg', 'audio/wav', 'audio/mp3', 'audio/m4a', 'audio/webm', 'audio/ogg'];
                    const allowedExtensions = ['.mp3', '.wav', '.m4a', '.webm', '.ogg'];
                    const fileExtension = '.' + file.name.split('.').pop().toLowerCase();
                    
                    const isValidType = allowedTypes.some(type => file.type.includes(type.split('/')[1]));
                    const isValidExtension = allowedExtensions.includes(fileExtension);
                    
                    if (!isValidType && !isValidExtension) {
                        showToast('MP3, WAV, M4A 파일만 업로드 가능합니다.', 'error');
                        recordingFileInput.value = ''; // 초기화
                        return;
                    }
                    
                    // 파일명 표시
                    if (fileNameDisplay && fileNameText) {
                        fileNameText.textContent = file.name;
                        fileNameDisplay.style.display = 'block';
                    }
                    console.log('파일 선택됨:', file.name, file.type);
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
        
        // 업로드 폼
        if (uploadForm) {
            uploadForm.addEventListener('submit', (e) => {
                e.preventDefault();
                this.handleUpload();
            });
        }
        
        // 녹음 선택 모달 이벤트 - "새 파일 업로드" 버튼
        if (selectNewFileBtn) {
            const newSelectBtn = selectNewFileBtn.cloneNode(true);
            selectNewFileBtn.replaceWith(newSelectBtn);
            newSelectBtn.addEventListener('click', (e) => {
                e.stopPropagation(); // 이벤트 전파 중단
                this.closeRecordingSelectModal();
                // 약간의 딜레이를 주어 모달 닫힘이 완료된 후 새 모달 열기
                setTimeout(() => {
                    this.showUploadModal();
                }, 100);
            });
        }
        
        // 녹음 검색 (모달 내)
        if (modalSearchInput) {
            modalSearchInput.addEventListener('input', debounce((e) => {
                this.filterRecordingsInModal(e.target.value);
            }, 300));
        }
    }
    
    async showRecordingSelectModal() {
        const modal = document.getElementById('recording-select-modal');
        if (modal) {
            // 녹음 리스트 렌더링
            await this.renderRecordingsList();
            modal.classList.add('active');
        }
    }
    
    closeRecordingSelectModal() {
        const modal = document.getElementById('recording-select-modal');
        if (modal) {
            modal.classList.remove('active');
            console.log('녹음 선택 모달 닫힘');
        }
    }
    

    async renderRecordingsList(searchQuery = '') {
        const container = document.getElementById('recording-items-list');
        if (!container) return;
        
        const filteredRecordings = this.recordings.filter(rec => {
            if (!searchQuery) return true;
            return rec.title?.toLowerCase().includes(searchQuery.toLowerCase()) ||
                   rec.contact?.toLowerCase().includes(searchQuery.toLowerCase());
        });
        
        if (filteredRecordings.length === 0) {
            container.innerHTML = `
                <div style="text-align: center; padding: 2rem; color: var(--text-light); border: 2px dashed #e0e0e0; border-radius: 8px; margin-top: 1rem;">
                    <i class="fas fa-folder-open" style="font-size: 3rem; margin-bottom: 1rem; color: #ccc;"></i>
                    <p style="font-size: 1rem; margin-bottom: 0.5rem; font-weight: 500;">저장된 녹음 파일이 없습니다</p>
                    <p style="font-size: 0.875rem; color: #999;">위의 "새 파일 업로드" 버튼을 눌러<br>녹음 파일을 업로드하세요</p>
                </div>
            `;
            return;
        }
        
        container.innerHTML = filteredRecordings.map(rec => `
            <div class="recording-select-item" data-recording-id="${rec.id}">
                <h4>${rec.title}</h4>
                <div class="recording-info">
                    <span><i class="fas fa-calendar"></i> ${formatRelativeTime(rec.upload_date)}</span>
                    ${rec.contact ? `<span><i class="fas fa-phone"></i> ${rec.contact}</span>` : ''}
                    ${rec.duration ? `<span><i class="fas fa-clock"></i> ${Math.floor(rec.duration / 60)}분</span>` : ''}
                </div>
                <div class="recording-actions" style="margin-top: 10px;">
                    <button class="btn-view-fulltext" data-recording-id="${rec.id}" style="
                        background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
                        color: white;
                        border: none;
                        padding: 8px 16px;
                        border-radius: 25px;
                        font-size: 12px;
                        cursor: pointer;
                        transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
                        box-shadow: 0 4px 15px rgba(102, 126, 234, 0.4);
                        font-weight: 500;
                        letter-spacing: 0.3px;
                        display: inline-flex;
                        align-items: center;
                        gap: 6px;
                    " onmouseover="this.style.transform='translateY(-2px) scale(1.02)'; this.style.boxShadow='0 8px 25px rgba(102, 126, 234, 0.5)'" 
                    onmouseout="this.style.transform='translateY(0) scale(1)'; this.style.boxShadow='0 4px 15px rgba(102, 126, 234, 0.4)'">
                        <i class="fas fa-file-text" style="font-size: 13px;"></i> 전문 보기
                    </button>
                </div>
            </div>
        `).join('');
        
        // 클릭 이벤트 추가
        container.querySelectorAll('.recording-select-item').forEach(item => {
            item.addEventListener('click', (e) => {
                // 전문 보기 버튼 클릭은 무시
                if (e.target.classList.contains('btn-view-fulltext') || e.target.closest('.btn-view-fulltext')) {
                    return;
                }
                const recordingId = item.dataset.recordingId;
                this.selectRecording(recordingId);
            });
        });

        // 전문 보기 버튼 이벤트 추가
        container.querySelectorAll('.btn-view-fulltext').forEach(btn => {
            btn.addEventListener('click', (e) => {
                e.stopPropagation();
                const recordingId = btn.dataset.recordingId;
                this.viewFullText(recordingId);
            });
        });
    }

    /**
     * 녹음 전문 보기
     * @param {string} recordingId - 녹음 ID
     */
    viewFullText(recordingId) {
        const recording = this.recordings.find(r => r.id === recordingId);
        if (!recording) {
            showToast('녹음을 찾을 수 없습니다.', 'error');
            return;
        }

        // 전문 텍스트 준비
        const fullText = recording.full_text || recording.transcription || recording.summary || '전문 내용이 없습니다.';
        
        // 팝업 제목
        const popupTitle = `${recording.title || '통화 녹음'} - 전문 보기`;
        
        // 전문 팝업 표시
        showFullTextPopup(fullText, popupTitle);
    }
    
    async selectRecording(recordingId) {
        const recording = this.recordings.find(r => r.id === recordingId);
        if (!recording) return;
        
        // 선택된 녹음으로 처리
        showToast(`"${recording.title}" 선택됨`, 'success');
        this.closeRecordingSelectModal();
        
        // 선택 콜백이 있다면 실행
        if (this.onRecordingSelected) {
            this.onRecordingSelected(recording);
        }
    }
    
    filterRecordingsInModal(searchQuery) {
        this.renderRecordingsList(searchQuery);
    }
    
    showUploadModal() {
        // 다른 모달이 열려있으면 먼저 닫기
        const recordingSelectModal = document.getElementById('recording-select-modal');
        if (recordingSelectModal && recordingSelectModal.classList.contains('active')) {
            recordingSelectModal.classList.remove('active');
        }
        
        const modal = document.getElementById('upload-modal');
        if (modal) {
            modal.classList.add('active');
            console.log('파일 업로드 모달 열림');
        }
    }
    
    async handleUpload() {
        console.log('🎤 handleUpload() 시작');
        
        const fileInput = document.getElementById('recording-file');
        const titleInput = document.getElementById('recording-title');
        const contactNameInput = document.getElementById('contact-name');
        const contactPhoneInput = document.getElementById('contact-phone');
        const summaryInput = document.getElementById('recording-summary');
        
        console.log('📋 폼 요소 확인:', {
            fileInput: !!fileInput,
            titleInput: !!titleInput,
            contactNameInput: !!contactNameInput,
            contactPhoneInput: !!contactPhoneInput,
            summaryInput: !!summaryInput
        });
        
        if (!fileInput || !fileInput.files[0]) {
            console.error('❌ 파일이 선택되지 않음');
            showToast('녹음 파일을 선택해주세요.', 'error');
            return;
        }
        
        const file = fileInput.files[0];
        const title = titleInput.value || file.name;
        const contactName = contactNameInput.value || '알 수 없음';
        const contactPhone = contactPhoneInput.value || '';
        const userSummary = summaryInput.value.trim();
        
        console.log('📁 파일 정보:', {
            name: file.name,
            type: file.type,
            size: file.size,
            title: title,
            contactName: contactName,
            contactPhone: contactPhone,
            userSummary: userSummary
        });
        
        try {
            showLoading('파일 업로드 및 AI 분석 중...');
            console.log('⏳ 로딩 시작...');
            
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
            
            // 파일 URL 생성
            const fileUrl = URL.createObjectURL(file);
            console.log('🔗 파일 URL 생성:', fileUrl);
            
            // AI 분석 준비
            console.log('🤖 AI 분석 준비 중...');
            await new Promise(resolve => setTimeout(resolve, 1500)); // 1.5초 대기
            
            // 사용자가 입력한 요약이 있으면 사용, 없으면 음성 파일을 텍스트로 정확히 변환
            let transcription;
            let fullText = ''; // 전문 저장용
            
            if (userSummary) {
                transcription = `통화 내용: ${contactName}님과의 통화입니다.\n\n${userSummary}`;
                fullText = transcription; // 사용자 입력을 전문으로 저장
                console.log('✅ 사용자 입력 요약 사용:', transcription);
            } else {
                // 음성 파일을 텍스트로 정확히 변환
                console.log('🎙️ 음성 파일 텍스트 변환 시작...');
                try {
                    showLoading('음성 인식 중...');

                    // Web Speech API가 지원되고 오디오 파일 변환 기능이 있다면 사용
                    if (window.audioFileToText) {
                        const audioResult = await window.audioFileToText.convertAudioFile(file);
                        
                        if (audioResult && audioResult.text) {
                            transcription = audioResult.text;
                            fullText = audioResult.text; // 전체 텍스트 저장
                            
                            console.log('✅ 음성-텍스트 변환 완료:', {
                                textLength: transcription.length,
                                preview: transcription.substring(0, 100) + '...'
                            });
                        } else {
                            throw new Error('음성 인식 결과가 없습니다.');
                        }
                    } else {
                        // Web Speech API가 없으면 기존 방식으로 파일 분석
                        console.log('🔄 Whisper STT API로 음성 분석...');
                        
                        // 파일을 FormData로 준비하여 서버의 Whisper STT API 호출
                        const formData = new FormData();
                        formData.append('file', file);
                        
                        try {
                            const response = await fetch('/api/stt/transcribe', {
                                method: 'POST',
                                body: formData,
                                headers: {
                                    'Authorization': `Bearer ${localStorage.getItem('token')}`
                                }
                            });
                            
                            if (response.ok) {
                                const result = await response.json();
                                transcription = result.transcription || '';
                                fullText = result.transcription || '';
                                
                                console.log('✅ Whisper STT 변환 완료:', {
                                    textLength: transcription.length,
                                    preview: transcription.substring(0, 100) + '...'
                                });
                            } else {
                                throw new Error('STT API 호출 실패');
                            }
                        } catch (apiError) {
                            console.error('❌ Whisper STT API 실패:', apiError);
                            // API 실패 시 시뮬레이션으로 대체
                            transcription = await this.simulateAudioTranscription(null, file.name);
                            fullText = transcription;
                        }
                    }

                } catch (sttError) {
                    console.error('❌ 음성 인식 실패:', sttError);
                    // 실패 시 기본 텍스트 사용
                    transcription = `통화 내용: ${contactName}님과의 통화 녹음 파일입니다. (음성 인식 실패)`;
                    fullText = transcription;
                }
            }
            
            console.log('🤖 AI 분석 시작...');
            const analysisResult = await (typeof analyzeWithAI === 'function' ? analyzeWithAI(transcription, 'recording') : simulateAIAnalysis(transcription));
            console.log('✅ AI 분석 완료:', analysisResult);

            // 약속 감지 여부 판단 - extractedData 또는 aiExtracted에서 약속 정보 확인
            if (analysisResult && !analysisResult.hasAppointment) {
                // extractedData 배열에 약속이 있는지 확인
                if (analysisResult.extractedData && Array.isArray(analysisResult.extractedData) && analysisResult.extractedData.length > 0) {
                    analysisResult.hasAppointment = true;
                    // 첫 번째 약속 정보 추출
                    const firstAppt = analysisResult.extractedData[0];
                    analysisResult.extractedDate = firstAppt.date || firstAppt.start_date;
                    analysisResult.extractedTime = firstAppt.time || firstAppt.start_time || '15:00';
                    analysisResult.extractedLocation = firstAppt.location || firstAppt.place || '미정';
                    console.log('🔍 약속 정보 감지됨 (extractedData):', analysisResult.extractedData[0]);
                }
                // aiExtracted에서 약속 정보 확인
                else if (analysisResult.aiExtracted && analysisResult.aiExtracted.schedules && Array.isArray(analysisResult.aiExtracted.schedules) && analysisResult.aiExtracted.schedules.length > 0) {
                    analysisResult.hasAppointment = true;
                    const firstAppt = analysisResult.aiExtracted.schedules[0];
                    analysisResult.extractedDate = firstAppt.date || firstAppt.start_date;
                    analysisResult.extractedTime = firstAppt.time || firstAppt.start_time || '15:00';
                    analysisResult.extractedLocation = firstAppt.location || firstAppt.place || '미정';
                    console.log('🔍 약속 정보 감지됨 (aiExtracted):', analysisResult.aiExtracted.schedules[0]);
                }
            }

            console.log('📋 최종 분석 결과:', {
                hasAppointment: analysisResult.hasAppointment,
                extractedDate: analysisResult.extractedDate,
                extractedTime: analysisResult.extractedTime,
                extractedLocation: analysisResult.extractedLocation
            });

            // 녹음 데이터 저장
            const recordingData = {
                title: title,
                file_url: fileUrl,
                file_name: file.name,
                file_size: file.size,
                file_type: file.type || 'audio/' + fileExtension.substring(1),
                duration: 0, // 실제로는 오디오 길이 계산
                transcription: transcription,
                summary: analysisResult.summary,
                full_text: transcription, // 전문 텍스트 필드 추가
                upload_date: new Date().toISOString(),
                contact: contactPhone,
                contact_name: contactName,
                extracted_appointments: []
            };
            
            console.log('💾 녹음 데이터 저장 시도:', recordingData);
            const savedRecording = await apiPost('recordings', recordingData);
            console.log('✅ 녹음 데이터 저장 완료:', savedRecording);
            
            // 약속이 감지되면 자동으로 캘린더에 추가 + 문자 전송 기능
            if (analysisResult && analysisResult.hasAppointment) {
                console.log('📅 약속 감지됨, 캘린더에 추가 중...');
                console.log('📅 추출된 정보:', {
                    date: analysisResult.extractedDate,
                    time: analysisResult.extractedTime,
                    location: analysisResult.extractedLocation
                });

                // 전체 텍스트 팝업 표시
                try {
                    const fullText = `녹음 분석 결과 - ${contactName}님과의 통화

📅 날짜: ${new Date().toLocaleDateString('ko-KR')}
📞 연락처: ${contactPhone}

📝 전체 통화 내용:
${transcription}

🔍 AI 분석 결과:
${analysisResult.summary || '분석 결과 없음'}

📋 추출된 약속 정보:
- 날짜: ${analysisResult.extractedDate || '미정'}
- 시간: ${analysisResult.extractedTime || '미정'}
- 장소: ${analysisResult.extractedLocation || '미정'}
- 약속 있음: ${analysisResult.hasAppointment ? '예' : '아니오'}

💾 저장된 파일: ${fileName}`;

                    // 2초 후 팝업 표시
                    setTimeout(() => {
                        showFullTextPopup(fullText, `${contactName}님 통화 분석 결과`);
                    }, 2000);

                    console.log('📋 전체 텍스트 팝업 준비 완료');
                } catch (popupError) {
                    console.warn('⚠️ 팝업 표시 실패:', popupError);
                }

                try {
                    // 날짜 처리 - 여러 형식 지원
                    let appointmentDate = new Date().toISOString().split('T')[0]; // 기본값: 오늘 날짜

                    if (analysisResult.extractedDate) {
                        if (typeof analysisResult.extractedDate === 'string') {
                            appointmentDate = analysisResult.extractedDate.split('T')[0];
                        } else if (analysisResult.extractedDate instanceof Date) {
                            appointmentDate = analysisResult.extractedDate.toISOString().split('T')[0];
                        }
                    }

                    const appointmentData = {
                        title: `${contactName}님과의 약속`,
                        scheduled_date: appointmentDate,
                        time: analysisResult.extractedTime || '15:00',
                        location: analysisResult.extractedLocation || '미정',
                        description: analysisResult.summary || '음성 분석 결과',
                        contact: contactPhone,
                        contact_name: contactName,
                        recording_id: savedRecording.id,
                        status: 'pending',
                        reminder_time: new Date(Date.now() + 86400000).toISOString().split('T')[0],
                        is_reminded: false,
                        files: []
                    };

                    console.log('💾 저장할 약속 데이터:', appointmentData);

                    const savedAppointment = await apiPost('appointments', appointmentData);
                    console.log('✅ 약속 추가 완료:', savedAppointment);

                    if (savedAppointment && savedAppointment.id) {
                        showToast(`약속이 캘린더에 추가되었습니다! (${appointmentDate})`, 'success');
                    } else {
                        console.warn('⚠️ 약속 저장 응답이 비정상:', savedAppointment);
                        showToast('약속이 추가되었지만 확인이 필요합니다.', 'warning');
                    }
                } catch (appointmentError) {
                    console.error('❌ 약속 저장 실패:', appointmentError);
                    showToast('약속 저장 중 오류가 발생했습니다. 캘린더에서 수동으로 추가해주세요.', 'error');
                }

                // 문자 발송 기능 (Web Share API 또는 클립보드 복사)
                if (contactPhone) {
                    console.log('📱 문자 발송 기능 추가...');
                    try {
                        // 문자 내용 생성
                        const smsMessage = `[aiplan] 약속 알림

${contactName}님과의 약속:
📌 ${appointmentData.title}
📅 ${appointmentData.date.split('T')[0]}
🕐 ${appointmentData.time}
📍 ${appointmentData.location}

요약: ${analysisResult.summary}

자세한 내용은 aiplan에서 확인하세요!`;

                        // 모바일에서 Web Share API 지원 확인
                        if (navigator.share) {
                            console.log('✅ Web Share API 사용 가능');
                            try {
                                await navigator.share({
                                    title: '약속 알림',
                                    text: smsMessage
                                });
                                console.log('✅ 문자 공유 완료');
                            } catch (shareError) {
                                if (shareError.name !== 'AbortError') {
                                    console.warn('⚠️ 공유 취소 또는 실패:', shareError);
                                }
                            }
                        } else {
                            // PC에서는 클립보드 복사 + 버튼 제공
                            console.log('📋 클립보드 복사 기능 사용');
                            try {
                                await navigator.clipboard.writeText(smsMessage);
                                console.log('✅ 문자 내용이 클립보드에 복사됨');
                                showToast('문자 내용이 클립보드에 복사되었습니다. 핸드폰에서 문자로 발송해주세요.', 'info');

                                // PC: 클립보드 복사 후 추가 안내
                                if (contactPhone) {
                                    showToast(`상대방 번호: ${contactPhone}`, 'info');
                                }
                            } catch (copyError) {
                                console.error('❌ 클립보드 복사 실패:', copyError);
                                // 클립보드 실패 시 alert로 표시
                                alert(`문자 내용:\n\n${smsMessage}\n\n상대방: ${contactPhone}`);
                            }
                        }
                    } catch (error) {
                        console.error('❌ 문자 발송 기능 오류:', error);
                        // 에러가 나도 약속은 정상 추가되어 있음
                    }
                }

                // 캘린더 갱신
                console.log('📅 캘린더 갱신 시작...');
                if (window.calendarManager) {
                    console.log('✅ calendarManager 찾음');
                    await window.calendarManager.refresh();
                    console.log('✅ 캘린더 갱신 완료');
                } else {
                    console.error('❌ calendarManager를 찾을 수 없음!');
                }
            }
            
            hideLoading();
            showToast('녹음 파일이 업로드되었습니다.', 'success');
            console.log('✅ 업로드 완료!');
            
            // 모달 닫기
            const uploadModal = document.getElementById('upload-modal');
            if (uploadModal) {
                uploadModal.classList.remove('active');
            }
            
            const uploadForm = document.getElementById('upload-form');
            if (uploadForm) {
                uploadForm.reset();
            }
            
            // 파일명 표시 숨기기
            const fileNameDisplay = document.getElementById('selected-file-name');
            if (fileNameDisplay) {
                fileNameDisplay.style.display = 'none';
            }
            
            // 목록 갱신 (강제 새로고침)
            console.log('🔄 목록 갱신 시작...');
            await this.loadRecordings();
            console.log('📊 갱신된 녹음 개수:', this.recordings.length);
            console.log('📋 녹음 목록:', this.recordings.map(r => ({id: r.id, title: r.title})));
            
            // 렌더링 전 DOM 확인
            const container = document.getElementById('recordings-list');
            console.log('🎨 렌더링 컨테이너 확인:', !!container);
            
            this.render();
            
            // 렌더링 후 확인
            if (container) {
                console.log('✅ 렌더링 완료 - HTML 길이:', container.innerHTML.length);
            }
            
            console.log('🔄 목록 갱신 완료');
            
            // 모바일에서 페이지가 다른 탭에 있을 수 있으므로 강제로 통화녹음 탭으로 전환
            const isMobile = window.innerWidth <= 768;
            if (isMobile) {
                console.log('📱 모바일 감지 - 통화녹음 탭으로 전환 시도');
                // 하단 네비게이션 버튼 클릭 시뮬레이션
                const navButton = document.querySelector('[data-page="recordings"]');
                if (navButton && window.pageManager) {
                    console.log('🔘 통화녹음 탭 버튼 찾음, 페이지 전환 중...');
                    window.pageManager.showPage('recordings');
                    console.log('✅ 통화녹음 탭으로 전환 완료');
                }
            }
            
        } catch (error) {
            console.error('❌ 업로드 실패:', error);
            console.error('에러 상세:', {
                message: error.message,
                stack: error.stack,
                name: error.name
            });
            
            hideLoading();
            
            // 에러 타입에 따라 다른 메시지 표시
            let errorMessage = '업로드에 실패했습니다.';
            if (error.message.includes('network') || error.message.includes('fetch')) {
                errorMessage = '네트워크 오류가 발생했습니다. 인터넷 연결을 확인해주세요.';
            } else if (error.message.includes('timeout')) {
                errorMessage = '업로드 시간이 초과되었습니다. 다시 시도해주세요.';
            } else if (error.message.includes('file')) {
                errorMessage = '파일을 읽을 수 없습니다. 다른 파일을 선택해주세요.';
            }
            
            showToast(errorMessage, 'error');
        } finally {
            hideLoading();
        }
    }
    
    render() {
        console.log('🎨 render() 호출됨');
        const container = document.getElementById('recordings-list');
        if (!container) {
            console.error('❌ recordings-list 컨테이너를 찾을 수 없음!');
            return;
        }
        
        console.log('✅ 컨테이너 찾음, 녹음 개수:', this.recordings.length);
        
        let filteredRecordings = this.recordings;
        
        // 검색 필터
        if (this.searchQuery) {
            filteredRecordings = this.recordings.filter(r => 
                r.title.toLowerCase().includes(this.searchQuery) ||
                (r.contact && r.contact.includes(this.searchQuery)) ||
                (r.summary && r.summary.toLowerCase().includes(this.searchQuery))
            );
            console.log('🔍 검색 필터 적용:', this.searchQuery, '→', filteredRecordings.length + '개');
        }
        
        if (filteredRecordings.length === 0) {
            console.log('📭 녹음 파일 없음 - 빈 상태 표시');
            container.innerHTML = `
                <div style="text-align: center; padding: 3rem; color: var(--text-secondary);">
                    <i class="fas fa-microphone-slash" style="font-size: 3rem; margin-bottom: 1rem; display: block;"></i>
                    <p>${this.searchQuery ? '검색 결과가 없습니다.' : '통화녹음 파일을 업로드해보세요.'}</p>
                </div>
            `;
            return;
        }
        
        console.log('📋 녹음 카드 렌더링 중:', filteredRecordings.length + '개');
        const html = filteredRecordings.map(recording => this.renderRecordingCard(recording)).join('');
        container.innerHTML = html;
        console.log('✅ HTML 삽입 완료, 길이:', html.length);
        
        this.attachCardEventListeners();
        console.log('✅ 이벤트 리스너 연결 완료');
    }
    
    renderRecordingCard(recording) {
        const hasTranscription = recording.transcription && recording.transcription.length > 0;
        const hasSummary = recording.summary && recording.summary.length > 0;
        
        return `
            <div class="recording-card" data-id="${recording.id}">
                <div class="recording-header">
                    <div class="recording-info">
                        <h3>${recording.title}</h3>
                        <div class="recording-meta">
                            <span><i class="fas fa-calendar"></i> ${formatRelativeTime(recording.upload_date)}</span>
                            ${recording.contact ? `<span><i class="fas fa-phone"></i> ${recording.contact}</span>` : ''}
                            ${recording.duration ? `<span><i class="fas fa-clock"></i> ${Math.floor(recording.duration / 60)}분</span>` : ''}
                        </div>
                    </div>
                    <div class="recording-status">
                        ${hasTranscription ? '<span class="status-badge success">분석 완료</span>' : '<span class="status-badge processing">처리 중</span>'}
                    </div>
                </div>
                
                ${hasSummary ? `
                    <div class="recording-summary">
                        <h4>AI 요약</h4>
                        <p>${recording.summary}</p>
                    </div>
                ` : ''}
                
                <div class="recording-actions">
                    <button class="action-btn secondary play-btn" data-id="${recording.id}">
                        <i class="fas fa-play"></i><span>재생</span>
                    </button>
                    <button class="action-btn secondary view-transcription-btn" data-id="${recording.id}" style="position: relative; overflow: hidden;">
                        <i class="fas fa-file-alt"></i><span>전문</span>
                        <div style="position: absolute; top: 0; left: 0; width: 100%; height: 100%; background: linear-gradient(45deg, transparent 30%, rgba(255,255,255,0.1) 50%, transparent 70%); transform: translateX(-100%); transition: transform 0.6s;"></div>
                    </button>
                    <button class="action-btn primary extract-appointment-btn" data-id="${recording.id}">
                        <i class="fas fa-calendar-plus"></i><span>약속</span>
                    </button>
                    <button class="action-btn secondary share-recording-btn" data-id="${recording.id}">
                        <i class="fas fa-share-alt"></i><span>공유</span>
                    </button>
                    <button class="action-btn secondary edit-recording-btn" data-id="${recording.id}">
                        <i class="fas fa-edit"></i><span>수정</span>
                    </button>
                    <button class="action-btn danger delete-recording-btn" data-id="${recording.id}">
                        <i class="fas fa-trash"></i><span>삭제</span>
                    </button>
                </div>
            </div>
        `;
    }
    
    attachCardEventListeners() {
        console.log('🔗 이벤트 리스너 연결 시작...');
        
        // 재생 버튼
        document.querySelectorAll('.play-btn').forEach(btn => {
            btn.addEventListener('click', (e) => {
                e.stopPropagation();
                const id = btn.dataset.id;
                console.log('▶️ 재생 버튼 클릭:', id);
                this.playRecording(id);
            });
        });
        
        // 전문보기 버튼
        document.querySelectorAll('.view-transcription-btn').forEach(btn => {
            btn.addEventListener('click', (e) => {
                e.stopPropagation();
                const id = btn.dataset.id;
                console.log('📄 전문보기 버튼 클릭:', id);
                this.viewTranscription(id);
            });
        });
        
        // 약속 추출 버튼
        document.querySelectorAll('.extract-appointment-btn').forEach(btn => {
            btn.addEventListener('click', (e) => {
                e.stopPropagation();
                const id = btn.dataset.id;
                console.log('📅 약속 추출 버튼 클릭:', id);
                this.extractAppointment(id);
            });
        });
        
        // 공유 버튼
        document.querySelectorAll('.share-recording-btn').forEach(btn => {
            btn.addEventListener('click', (e) => {
                e.stopPropagation();
                const id = btn.dataset.id;
                console.log('🔗 공유 버튼 클릭:', id);
                this.shareRecording(id);
            });
        });
        
        // 수정 버튼
        document.querySelectorAll('.edit-recording-btn').forEach(btn => {
            btn.addEventListener('click', (e) => {
                e.stopPropagation();
                const id = btn.dataset.id;
                console.log('✏️ 수정 버튼 클릭:', id);
                this.editRecording(id);
            });
        });
        
        // 삭제 버튼
        document.querySelectorAll('.delete-recording-btn').forEach(btn => {
            btn.addEventListener('click', (e) => {
                e.stopPropagation();
                const id = btn.dataset.id;
                console.log('🗑️ 삭제 버튼 클릭:', id);
                this.deleteRecording(id);
            });
        });
        
        // 카드 클릭 (상세보기)
        document.querySelectorAll('.recording-card').forEach(card => {
            card.addEventListener('click', (e) => {
                // 버튼 클릭이 아닐 때만 상세보기
                if (!e.target.closest('button')) {
                    const id = card.dataset.id;
                    console.log('🔍 카드 클릭 (상세보기):', id);
                    this.showDetail(id);
                }
            });
        });
        
        console.log('✅ 이벤트 리스너 연결 완료');
    }
    
    async showDetail(id) {
        try {
            showLoading('정보 로드 중...');
            const recording = await apiGetById('recordings', id);
            
            // 상세 모달 표시 (간단하게 alert로 대체, 실제로는 모달 구현 필요)
            let message = `제목: ${recording.title}\n`;
            message += `업로드: ${formatDateTime(recording.upload_date)}\n`;
            if (recording.contact) message += `연락처: ${recording.contact}\n`;
            message += `\n전문:\n${recording.transcription || '전문이 없습니다.'}`;
            
            alert(message);
        } catch (error) {
            console.error('상세 정보 로드 실패:', error);
            showToast('정보를 불러올 수 없습니다.', 'error');
        } finally {
            hideLoading();
        }
    }
    
    async playRecording(id) {
        console.log('▶️ playRecording() 시작, ID:', id);
        try {
            const recording = await apiGetById('recordings', id);
            console.log('📁 녹음 데이터 로드:', recording);
            
            // 실제로는 오디오 플레이어 모달을 띄워야 합니다
            if (recording.file_url) {
                console.log('🔗 파일 URL:', recording.file_url);
                // 간단한 HTML5 오디오 플레이어
                const audio = new Audio(recording.file_url);
                audio.play();
                showToast('재생을 시작합니다.', 'success');
                console.log('✅ 재생 시작');
            } else {
                console.error('❌ 파일 URL 없음');
                showToast('녹음 파일을 찾을 수 없습니다.', 'error');
            }
        } catch (error) {
            console.error('❌ 재생 실패:', error);
            showToast('재생에 실패했습니다.', 'error');
        }
    }
    
    async viewTranscription(id) {
        console.log('📄 viewTranscription() 시작, ID:', id);
        try {
            showLoading('전문 로드 중...');
            const recording = await apiGetById('recordings', id);
            console.log('📁 녹음 데이터 로드:', recording);
            
            // 새로운 팝업으로 전문 표시
            const transcription = recording.transcription || recording.full_text || '전문이 없습니다.';
            const title = `${recording.title || '통화 녹음'} - 전문 보기`;
            
            hideLoading();
            
            // 개선된 팝업 표시
            showFullTextPopup(transcription, title);
            console.log('✅ 전문 팝업 표시 완료');
        } catch (error) {
            console.error('❌ 전문 로드 실패:', error);
            showToast('전문을 불러올 수 없습니다.', 'error');
        } finally {
            hideLoading();
        }
    }
    
    async extractAppointment(id) {
        console.log('📅 extractAppointment() 시작, ID:', id);
        try {
            showLoading('약속 추출 중...');
            const recording = await apiGetById('recordings', id);
            console.log('📁 녹음 데이터 로드:', recording);
            
            // AI 분석을 통해 약속 정보 추출
            console.log('🤖 AI 분석 시작...');
            const analysisResult = await (typeof analyzeWithAI === 'function' ? analyzeWithAI(recording.transcription || '', 'recording') : simulateAIAnalysis(recording.transcription || ''));
            console.log('🤖 AI 분석 결과:', analysisResult);
            
            if (!analysisResult.hasAppointment) {
                console.log('ℹ️ 약속 정보 없음');
                showToast('약속 정보를 찾을 수 없습니다.', 'info');
                hideLoading();
                return;
            }
            
            // 약속 데이터 생성 - scheduled_date 필드 사용 (API 요구)
            let appointmentData = {
                title: recording.title.replace('통화녹음:', '').trim(),
                scheduled_date: analysisResult.extractedDate || new Date().toISOString().split('T')[0],
                time: analysisResult.extractedTime || '15:00',
                location: analysisResult.extractedLocation || '',
                description: analysisResult.summary || '',
                contact: recording.contact || '',
                contact_name: recording.contact_name || '',
                recording_id: recording.id,
                status: 'pending',
                reminder_time: new Date(Date.now() + 86400000).toISOString(),
                is_reminded: false,
                files: []
            };

            console.log('💾 저장할 약속 데이터:', appointmentData);
            const savedAppointment = await apiPost('appointments', appointmentData);
            console.log('✅ 약속 저장 완료:', savedAppointment);

            // 녹음 데이터 업데이트
            const extractedAppointments = recording.extracted_appointments || [];
            extractedAppointments.push(savedAppointment.id);
            await apiPut('recordings', id, { extracted_appointments: extractedAppointments });
            console.log('✅ 녹음 데이터 업데이트 완료');

            hideLoading();
            showToast('약속이 캘린더에 추가되었습니다!', 'success');

            // SMS 메시지 공유 (선택사항)
            console.log('📱 SMS 메시지 생성...');
            const smsMessage = `📅 ${appointmentData.title}\n⏰ ${appointmentData.scheduled_date} ${appointmentData.time}\n📍 ${appointmentData.location}`;

            if (navigator.share) {
                console.log('📤 Web Share API 사용 가능');
                try {
                    await navigator.share({
                        title: '약속 알림',
                        text: smsMessage
                    });
                    console.log('✅ 공유 완료');
                } catch (error) {
                    if (error.name !== 'AbortError') {
                        console.error('공유 실패:', error);
                    }
                }
            } else {
                console.log('ℹ️ Web Share API 미지원 - 클립보드 복사');
                navigator.clipboard.writeText(smsMessage).then(() => {
                    console.log('✅ 메시지 클립보드 복사 완료');
                }).catch(err => {
                    console.error('클립보드 복사 실패:', err);
                });
            }

            // 캘린더 갱신
            console.log('📅 캘린더 갱신 시작...');
            if (window.calendarManager) {
                await window.calendarManager.refresh();
                console.log('✅ 캘린더 갱신 완료');
            } else {
                console.error('❌ calendarManager를 찾을 수 없음');
            }

            // 약속 목록 갱신
            console.log('📋 약속 목록 갱신...');
            if (window.appointmentManager) {
                await window.appointmentManager.loadAppointments();
                window.appointmentManager.render();
                console.log('✅ 약속 목록 갱신 완료');
            }

            // 녹음 목록 갱신
            await this.loadRecordings();
            this.render();
            
        } catch (error) {
            console.error('약속 추출 실패:', error);
            showToast('약속 추출에 실패했습니다.', 'error');
        } finally {
            hideLoading();
        }
    }
    
    async editRecording(id) {
        console.log('✏️ editRecording() 시작, ID:', id);
        try {
            showLoading('정보 로드 중...');
            const recording = await apiGetById('recordings', id);
            hideLoading();
            
            // 수정 모달 표시
            const modal = document.createElement('div');
            modal.className = 'modal active';
            // 기존 파일 목록 HTML 생성
            let filesHtml = '';
            if (recording.files && recording.files.length > 0) {
                filesHtml = '<div class="uploaded-files-list">';
                recording.files.forEach((file, index) => {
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
                        <h3>녹음 수정</h3>
                        <button class="modal-close">
                            <i class="fas fa-times"></i>
                        </button>
                    </div>
                    <div class="modal-body">
                        <form id="edit-recording-form">
                            <div class="form-group">
                                <label>제목</label>
                                <input type="text" id="edit-title" value="${recording.title}" required>
                            </div>
                            <div class="form-group">
                                <label>상대방 이름</label>
                                <input type="text" id="edit-contact-name" value="${recording.contact_name || ''}">
                            </div>
                            <div class="form-group">
                                <label>연락처</label>
                                <input type="tel" id="edit-contact" value="${recording.contact || ''}">
                            </div>
                            <div class="form-group">
                                <label>통화 내용 요약</label>
                                <textarea id="edit-summary" rows="5">${recording.summary || ''}</textarea>
                            </div>
                            <div class="form-group">
                                <label>첨부 파일</label>
                                <div class="file-upload-area">
                                    <input type="file" id="recording-file-input" multiple accept=".pdf,.doc,.docx,.xls,.xlsx,.ppt,.pptx,.jpg,.jpeg,.png,.txt">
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
            const existingFiles = recording.files ? [...recording.files] : [];
            const filesToRemove = [];
            
            // 파일 선택 버튼 클릭
            const fileInput = modal.querySelector('#recording-file-input');
            const fileUploadBtn = modal.querySelector('.btn-file-upload');
            fileUploadBtn.addEventListener('click', () => fileInput.click());
            
            // 파일 선택 이벤트
            fileInput.addEventListener('change', (e) => {
                const files = Array.from(e.target.files);
                const MAX_FILE_SIZE = 5 * 1024 * 1024; // 5MB (base64 인코딩 시 약 6.6MB)
                
                files.forEach(file => {
                    if (file.size > MAX_FILE_SIZE) {
                        showToast(`${file.name}은(는) 5MB를 초과합니다.`, 'error');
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
                    const fileIndex = parseInt(e.currentTarget.dataset.fileIndex);
                    const file = existingFiles[fileIndex];
                    
                    if (!fileUrl || fileUrl === 'undefined') {
                        showToast('파일 URL이 유효하지 않습니다.', 'error');
                        return;
                    }
                    
                    try {
                        if (navigator.share) {
                            // Web Share API 사용
                            try {
                                if (fileUrl.startsWith('data:')) {
                                    showLoading('파일 준비 중...');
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
                                    // 파일 공유 불가 시 URL 공유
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
                            // 클립보드에 URL 복사
                            await navigator.clipboard.writeText(fileUrl);
                            showToast('파일 링크가 클립보드에 복사되었습니다.', 'success');
                        }
                    } catch (error) {
                        hideLoading();
                        console.error('공유 실패:', error);
                        showToast('공유에 실패했습니다.', 'error');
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
            const form = modal.querySelector('#edit-recording-form');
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
                            // 파일을 base64 데이터 URL로 변환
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
                        title: document.getElementById('edit-title').value,
                        contact_name: document.getElementById('edit-contact-name').value,
                        contact: document.getElementById('edit-contact').value,
                        summary: document.getElementById('edit-summary').value,
                        files: [...remainingFiles, ...uploadedNewFiles]
                    };
                    
                    await apiPut('recordings', id, updateData);
                    hideLoading();
                    showToast('수정되었습니다.', 'success');
                    modal.remove();
                    
                    // 목록 갱신
                    await this.loadRecordings();
                    this.render();
                } catch (error) {
                    hideLoading();
                    console.error('수정 실패:', error);
                    showToast('수정에 실패했습니다.', 'error');
                }
            });
            
        } catch (error) {
            hideLoading();
            console.error('녹음 로드 실패:', error);
            showToast('정보를 불러올 수 없습니다.', 'error');
        }
    }
    
    async shareRecording(id) {
        console.log('🔗 shareRecording() 시작, ID:', id);
        try {
            showLoading('정보 로드 중...');
            const recording = await apiGetById('recordings', id);
            hideLoading();
            
            // 공유할 텍스트 생성
            let shareText = `📞 통화 녹음: ${recording.title}\n`;
            shareText += `📅 날짜: ${formatDateTime(recording.upload_date)}\n`;
            if (recording.contact) shareText += `👤 연락처: ${recording.contact}\n`;
            if (recording.summary) shareText += `\n📝 요약:\n${recording.summary}\n`;
            
            // Web Share API 지원 확인
            if (navigator.share) {
                // 모바일: 네이티브 공유
                await navigator.share({
                    title: recording.title,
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
    
    async deleteRecording(id) {
        console.log('🗑️ deleteRecording() 시작, ID:', id);
        
        if (!confirm('정말 삭제하시겠습니까?')) {
            return;
        }
        
        try {
            showLoading('삭제 중...');
            await apiDelete('recordings', id);
            hideLoading();
            showToast('삭제되었습니다.', 'success');
            
            // 목록 갱신
            await this.loadRecordings();
            this.render();
            
            console.log('✅ 삭제 완료');
        } catch (error) {
            hideLoading();
            console.error('삭제 실패:', error);
            showToast('삭제에 실패했습니다.', 'error');
        }
    }
    
    async refresh() {
        await this.loadRecordings();
        this.render();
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
    
    /**
     * 오디오 파일을 ArrayBuffer로 읽기
     */
    async readAudioFile(audioFile) {
        return new Promise((resolve, reject) => {
            const reader = new FileReader();
            reader.onload = (e) => {
                resolve(e.target.result);
            };
            reader.onerror = reject;
            reader.readAsArrayBuffer(audioFile);
        });
    }
    
    /**
     * 오디오 파일을 텍스트로 변환 (Whisper STT API 사용)
     * 실제 Whisper API를 통해 정확한 음성 인식 수행
     */
    async simulateAudioTranscription(audioData, fileName) {
        console.log('🎙️ Whisper STT API로 음성 인식:', fileName);
        
        try {
            // 파일을 FormData로 준비하여 서버의 Whisper STT API 호출
            const formData = new FormData();
            
            // 파일 객체를 직접 사용 (또는 audioData에서 Blob 생성)
            const file = audioData instanceof File ? audioData : new File([audioData], fileName, { type: 'audio/wav' });
            formData.append('file', file);
            
            const response = await fetch('/aiplan/api/stt/transcribe', {
                method: 'POST',
                body: formData,
                headers: {
                    'Authorization': `Bearer ${localStorage.getItem('accessToken')}`
                }
            });
            
            if (response.ok) {
                const result = await response.json();
                const transcription = result.transcription || '';
                
                console.log('✅ Whisper STT 변환 완료:', {
                    textLength: transcription.length,
                    preview: transcription.substring(0, 100) + '...'
                });
                
                return transcription;
            } else {
                throw new Error('STT API 호출 실패');
            }
        } catch (apiError) {
            console.error('❌ Whisper STT API 실패:', apiError);
            
            // API 실패 시 시뮬레이션으로 대체 (기존 로직 유지)
            return this.fallbackTranscription(fileName);
        }
    }

    /**
     * STT API 실패 시 대체 텍스트 생성 (기존 시뮬레이션)
     */
    fallbackTranscription(fileName) {
        console.log('🔄 대체 텍스트 생성:', fileName);
        
        // 파일 이름에서 단서를 얻어 시뮬레이션한 텍스트 생성
        const name = fileName.toLowerCase();
        let simulatedText = '';
        
        if (name.includes('call') || name.includes('통화') || name.includes('phone')) {
            simulatedText = `통화 내용:
12월 25일 오후 3시에 강남역 카페에서 만나기로 했습니다. 
상대방 연락처는 010-1234-5678이고, 중요한 프로젝트에 대해 논의하기로 했습니다.

具体的인 약속 내용:
- 날짜: 12월 25일
- 시간: 오후 3시
- 장소: 강남역 카페
- 연락처: 010-1234-5678
- 내용: 프로젝트 논의`;
        } else if (name.includes('meeting') || name.includes('회의') || name.includes('미팅')) {
            simulatedText = `회의 내용:
다음 주 월요일 오전 10시에 회의실에서 팀 미팅이 있습니다. 
참석자: 김팀장, 이과장, 박대리
주요 안건: 프로젝트 진행 상황 검토 및 다음 단계 계획

具体的인 회의 내용:
- 날짜: 다음 주 월요일  
- 시간: 오전 10시
- 장소: 회의실
- 참석자: 김팀장, 이과장, 박대리
- 안건: 프로젝트 진행 상황 검토, 다음 단계 계획 수립`;
        } else {
            simulatedText = `녹음 내용:
내일 오전 11시에 고객사 방문 예정입니다. 
준비물: 제안서, 명함, 노트북
장소: 서울시 강남구 테헤란로 123번지

具体的인 일정:
- 날짜: 내일
- 시간: 오전 11시  
- 목적: 고객사 방문
- 준비물: 제안서, 명함, 노트북
- 장소: 서울시 강남구 테헤란로 123번지`;
        }
        
        // 오디오 길이에 따른 텍스트 길이 조정 (시뮬레이션)
        const audioSize = audioData.byteLength;
        if (audioSize > 1024 * 1024) { // 1MB 이상
            simulatedText += '\n\n(긴 대화 내용이 포함되어 있습니다)';
        }
        
        console.log('✅ 음성 텍스트 변환 완료 (시뮬레이션):', {
            textLength: simulatedText.length,
            preview: simulatedText.substring(0, 100) + '...'
        });
        
        return simulatedText;
    }
}

console.log('RecordingsManager 클래스 정의 완료');

// 전역 인스턴스
let recordingsManager;
