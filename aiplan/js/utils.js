// ========================================
// 유틸리티 함수 모음
// ========================================

// ========================================
// 유틸리티 함수 모음
// ========================================

/**
 * 전체 텍스트를 예쁜 팝업으로 표시 (개선판)
 * @param {string} text - 표시할 텍스트 (전문)
 * @param {string} title - 팝업 제목
 * @param {object} options - 추가 옵션 (연락처, 날짜 등)
 */
function showFullTextPopup(text, title = '전체 텍스트', options = {}) {
    // 한국어 텍스트 개선 처리
    let processedText = text;
    
    // 텍스트가 비어있거나 없는 경우
    if (!processedText || processedText.trim() === '') {
        processedText = '내용이 없습니다.';
    }
    
    // 한국어 텍스트 정리
    processedText = processedText
        .replace(/\n\s*\n/g, '\n\n')  # 이중 줄바꿈 정리
        .replace(/([.!?])\s*/g, '$1\n')  # 문장 부호 뒤에 줄바꿈 추가
        .replace(/\s*([,])\s*/g, '$1 ')  # 쉼표 주변 공백 정리
        .trim();
    
    // 팝업 컨테이너 생성
    const popup = document.createElement('div');
    popup.id = 'fullTextPopup';
    popup.className = 'full-text-popup';
    popup.style.cssText = `
        position: fixed;
        top: 0;
        left: 0;
        width: 100%;
        height: 100%;
        background: rgba(0,0,0,0.85);
        backdrop-filter: blur(8px);
        display: flex;
        justify-content: center;
        align-items: center;
        z-index: 10000;
        font-family: 'Noto Sans KR', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, 'Helvetica Neue', Arial, sans-serif;
        animation: fadeIn 0.3s ease-out;
    `;

    // 팝업 내용
    popup.innerHTML = `
        <div style="
            background: linear-gradient(135deg, #ffffff 0%, #f8f9fa 100%);
            border-radius: 16px;
            padding: 0;
            width: 90%;
            max-width: 800px;
            height: 85vh;
            max-height: 700px;
            overflow: hidden;
            box-shadow: 0 25px 80px rgba(0,0,0,0.3);
            border: 1px solid rgba(255,255,255,0.2);
            display: flex;
            flex-direction: column;
            animation: slideUp 0.3s ease-out;
        ">
            <!-- 헤더 -->
            <div style="
                background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
                color: white;
                padding: 24px 30px;
                border-radius: 16px 16px 0 0;
                position: relative;
                flex-shrink: 0;
            ">
                <div style="
                    display: flex;
                    justify-content: space-between;
                    align-items: center;
                ">
                    <h2 style="
                        margin: 0;
                        font-size: 24px;
                        font-weight: 600;
                        letter-spacing: -0.5px;
                    ">${title}</h2>
                    <div style="display: flex; gap: 12px; align-items: center;">
                        <!-- 검색 -->
                        <div style="position: relative;">
                            <input type="text" id="popupSearchInput" placeholder="텍스트 검색..." style="
                                background: rgba(255,255,255,0.2);
                                border: 1px solid rgba(255,255,255,0.3);
                                color: white;
                                padding: 8px 12px 8px 35px;
                                border-radius: 20px;
                                font-size: 13px;
                                width: 150px;
                                transition: all 0.3s ease;
                                backdrop-filter: blur(10px);
                            " onmouseover="this.style.backgroundColor='rgba(255,255,255,0.3)'" 
                            onmouseout="this.style.backgroundColor='rgba(255,255,255,0.2)'"
                            onfocus="this.style.width='200px'; this.style.backgroundColor='rgba(255,255,255,0.3)'"
                            onblur="this.style.width='150px'; this.style.backgroundColor='rgba(255,255,255,0.2)'">
                            <i class="fas fa-search" style="
                                position: absolute;
                                left: 12px;
                                top: 50%;
                                transform: translateY(-50%);
                                color: rgba(255,255,255,0.8);
                                font-size: 12px;
                            "></i>
                        </div>
                        <!-- 닫기 버튼 -->
                        <button onclick="this.closest('#fullTextPopup').remove()" style="
                            background: rgba(255,255,255,0.15);
                            border: 1px solid rgba(255,255,255,0.2);
                            color: white;
                            font-size: 20px;
                            cursor: pointer;
                            width: 36px;
                            height: 36px;
                            display: flex;
                            align-items: center;
                            justify-content: center;
                            border-radius: 50%;
                            transition: all 0.3s ease;
                            backdrop-filter: blur(10px);
                        " onmouseover="this.style.backgroundColor='rgba(255,255,255,0.25)'" onmouseout="this.style.backgroundColor='rgba(255,255,255,0.15)'">×</button>
                    </div>
                </div>
                <!-- 텍스트 정보 -->
                <div style="
                    margin-top: 12px;
                    font-size: 13px;
                    opacity: 0.9;
                    display: flex;
                    gap: 20px;
                    align-items: center;
                ">
                    <span><i class="fas fa-file-text"></i> ${text.length.toLocaleString()}자</span>
                    <span><i class="fas fa-clock"></i> ${new Date().toLocaleString('ko-KR')}</span>
                </div>
            </div>
            
            <!-- 본문 -->
            <div style="
                flex: 1;
                overflow-y: auto;
                padding: 30px;
                background: white;
            ">
                <div id="popupTextContent" style="
                    white-space: pre-wrap;
                    word-break: break-word;
                    line-height: 1.8;
                    color: #2c3e50;
                    font-size: 15px;
                    font-family: 'Noto Sans KR', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
                ">${text}</div>
                <div id="noSearchResults" style="
                    display: none;
                    text-align: center;
                    color: #6c757d;
                    font-style: italic;
                    margin-top: 50px;
                ">검색 결과가 없습니다.</div>
            </div>
            
            <!-- 하단 버튼 -->
            <div style="
                padding: 20px 30px;
                background: #f8f9fa;
                border-top: 1px solid #e9ecef;
                border-radius: 0 0 16px 16px;
                display: flex;
                justify-content: space-between;
                align-items: center;
                flex-shrink: 0;
            ">
                <div style="display: flex; gap: 10px;">
                    <!-- 확대/축소 -->
                    <button onclick="adjustFontSize(-1)" style="
                        background: white;
                        border: 1px solid #dee2e6;
                        color: #6c757d;
                        padding: 8px 12px;
                        border-radius: 6px;
                        cursor: pointer;
                        font-size: 14px;
                        transition: all 0.2s ease;
                    " onmouseover="this.style.backgroundColor='#e9ecef'" onmouseout="this.style.backgroundColor='white'">
                        <i class="fas fa-search-minus"></i>
                    </button>
                    <button onclick="adjustFontSize(1)" style="
                        background: white;
                        border: 1px solid #dee2e6;
                        color: #6c757d;
                        padding: 8px 12px;
                        border-radius: 6px;
                        cursor: pointer;
                        font-size: 14px;
                        transition: all 0.2s ease;
                    " onmouseover="this.style.backgroundColor='#e9ecef'" onmouseout="this.style.backgroundColor='white'">
                        <i class="fas fa-search-plus"></i>
                    </button>
                    <button onclick="resetFontSize()" style="
                        background: white;
                        border: 1px solid #dee2e6;
                        color: #6c757d;
                        padding: 8px 12px;
                        border-radius: 6px;
                        cursor: pointer;
                        font-size: 14px;
                        transition: all 0.2s ease;
                    " onmouseover="this.style.backgroundColor='#e9ecef'" onmouseout="this.style.backgroundColor='white'">
                        <i class="fas fa-undo"></i>
                    </button>
                </div>
                <div style="display: flex; gap: 12px;">
                    <button onclick="downloadText('${title.replace(/'/g, "\\'")}')" style="
                        background: linear-gradient(135deg, #28a745, #20c997);
                        color: white;
                        border: none;
                        padding: 10px 20px;
                        border-radius: 8px;
                        cursor: pointer;
                        font-size: 14px;
                        font-weight: 500;
                        transition: all 0.3s ease;
                        box-shadow: 0 2px 8px rgba(40, 167, 69, 0.3);
                    " onmouseover="this.style.transform='translateY(-1px)'; this.style.boxShadow='0 4px 12px rgba(40, 167, 69, 0.4)'" onmouseout="this.style.transform='translateY(0)'; this.style.boxShadow='0 2px 8px rgba(40, 167, 69, 0.3)'">
                        <i class="fas fa-download"></i> 다운로드
                    </button>
                    <button onclick="copyToClipboard('${text.replace(/'/g, "\\'").replace(/\n/g, '\\n')}')" style="
                        background: linear-gradient(135deg, #007bff, #6610f2);
                        color: white;
                        border: none;
                        padding: 10px 20px;
                        border-radius: 8px;
                        cursor: pointer;
                        font-size: 14px;
                        font-weight: 500;
                        transition: all 0.3s ease;
                        box-shadow: 0 2px 8px rgba(0, 123, 255, 0.3);
                    " onmouseover="this.style.transform='translateY(-1px)'; this.style.boxShadow='0 4px 12px rgba(0, 123, 255, 0.4)'" onmouseout="this.style.transform='translateY(0)'; this.style.boxShadow='0 2px 8px rgba(0, 123, 255, 0.3)'">
                        <i class="fas fa-copy"></i> 복사
                    </button>
                    <button onclick="this.closest('#fullTextPopup').remove()" style="
                        background: linear-gradient(135deg, #6c757d, #495057);
                        color: white;
                        border: none;
                        padding: 10px 20px;
                        border-radius: 8px;
                        cursor: pointer;
                        font-size: 14px;
                        font-weight: 500;
                        transition: all 0.3s ease;
                        box-shadow: 0 2px 8px rgba(108, 117, 125, 0.3);
                    " onmouseover="this.style.transform='translateY(-1px)'; this.style.boxShadow='0 4px 12px rgba(108, 117, 125, 0.4)'" onmouseout="this.style.transform='translateY(0)'; this.style.boxShadow='0 2px 8px rgba(108, 117, 125, 0.3)'">
                        <i class="fas fa-times"></i> 닫기
                    </button>
                </div>
            </div>
        </div>
    `;

    // 팝업을 body에 추가
    document.body.appendChild(popup);

    // CSS 애니메이션 추가
    if (!document.getElementById('popupAnimations')) {
        const style = document.createElement('style');
        style.id = 'popupAnimations';
        style.textContent = `
            @keyframes fadeIn {
                from { opacity: 0; }
                to { opacity: 1; }
            }
            @keyframes slideUp {
                from { 
                    opacity: 0;
                    transform: translateY(30px) scale(0.95);
                }
                to { 
                    opacity: 1;
                    transform: translateY(0) scale(1);
                }
            }
            .full-text-popup {
                animation: fadeIn 0.3s ease-out;
            }
            .highlight {
                background-color: #fff3cd !important;
                border-radius: 3px;
                padding: 1px 2px;
                transition: background-color 0.3s ease;
            }
            .current-highlight {
                background-color: #ffc107 !important;
                font-weight: bold;
            }
        `;
        document.head.appendChild(style);
    }

    // 검색 기능 구현
    let currentFontSize = 15;
    let currentHighlightIndex = -1;
    let highlights = [];

    const searchInput = document.getElementById('popupSearchInput');
    const textContent = document.getElementById('popupTextContent');
    const noResults = document.getElementById('noSearchResults');

    searchInput.addEventListener('input', (e) => {
        const searchTerm = e.target.value.toLowerCase();
        
        // 이전 하이라이트 제거
        highlights.forEach(h => h.classList.remove('highlight', 'current-highlight'));
        highlights = [];
        currentHighlightIndex = -1;

        if (searchTerm) {
            const regex = new RegExp(`(${searchTerm.replace(/[.*+?^${}()|[\]\\]/g, '\\$&')})`, 'gi');
            let match;
            let text = textContent.textContent;
            let newText = text;
            let hasMatches = false;

            // 검색어 하이라이트
            newText = text.replace(regex, '<span class="highlight">$1</span>');
            
            if (newText !== text) {
                textContent.innerHTML = newText;
                highlights = Array.from(textContent.querySelectorAll('.highlight'));
                hasMatches = true;
            }

            if (hasMatches && highlights.length > 0) {
                currentHighlightIndex = 0;
                highlights[0].classList.add('current-highlight');
                highlights[0].scrollIntoView({ behavior: 'smooth', block: 'center' });
                noResults.style.display = 'none';
            } else {
                noResults.style.display = 'block';
                textContent.textContent = text;
            }
        } else {
            noResults.style.display = 'none';
            textContent.textContent = textContent.textContent;
        }
    });

    // Enter 키로 다음 검색 결과로 이동
    searchInput.addEventListener('keydown', (e) => {
        if (e.key === 'Enter' && highlights.length > 0) {
            e.preventDefault();
            currentHighlightIndex = (currentHighlightIndex + 1) % highlights.length;
            highlights.forEach((h, i) => {
                h.classList.toggle('current-highlight', i === currentHighlightIndex);
            });
            highlights[currentHighlightIndex].scrollIntoView({ behavior: 'smooth', block: 'center' });
        }
    });

    // 폰트 크기 조절
    window.adjustFontSize = (delta) => {
        currentFontSize = Math.max(10, Math.min(24, currentFontSize + delta));
        textContent.style.fontSize = currentFontSize + 'px';
    };

    window.resetFontSize = () => {
        currentFontSize = 15;
        textContent.style.fontSize = currentFontSize + 'px';
    };

    // 클립보드 복사
    window.copyToClipboard = (text) => {
        navigator.clipboard.writeText(text).then(() => {
            showToast('텍스트가 클립보드에 복사되었습니다!', 'success');
        }).catch(() => {
            showToast('복사에 실패했습니다.', 'error');
        });
    };

    // 텍스트 다운로드
    window.downloadText = (title) => {
        const blob = new Blob([text], { type: 'text/plain;charset=utf-8' });
        const url = URL.createObjectURL(blob);
        const a = document.createElement('a');
        a.href = url;
        a.download = `${title.replace(/[<>:'"/|?*]/g, '_')}_${new Date().toISOString().split('T')[0]}.txt`;
        document.body.appendChild(a);
        a.click();
        document.body.removeChild(a);
        URL.revokeObjectURL(url);
        showToast('파일이 다운로드되었습니다.', 'success');
    };

    // ESC 키로 닫기
    const closeOnEscape = (e) => {
        if (e.key === 'Escape') {
            popup.remove();
            document.removeEventListener('keydown', closeOnEscape);
        }
    };
    document.addEventListener('keydown', closeOnEscape);

    // 배경 클릭으로 닫기
    popup.addEventListener('click', (e) => {
        if (e.target === popup) {
            popup.remove();
        }
    });

    // 자동 포커스
    setTimeout(() => searchInput.focus(), 100);
}

// 프로덕션 모드 설정 (콘솔 로그 비활성화)
const PRODUCTION_MODE = false; // 일단 false로 복구

if (PRODUCTION_MODE) {
    // 콘솔 로그 비활성화
    const noop = function() {};
    console.log = noop;
    console.warn = noop;
    // console.error는 유지 (중요한 에러는 계속 표시)
}

// 모바일 상태 표시
let appStep = 0;
let appStartTime = Date.now();

function updateMobileStatus(message, step) {
    try {
        const status = document.getElementById('mobile-status');
        const statusText = document.getElementById('mobile-status-text');
        const statusStep = document.getElementById('status-step');
        const statusTime = document.getElementById('status-time');
        
        if (statusText) {
            statusText.textContent = message;
        }
        
        if (statusStep && step) {
            appStep = step;
            statusStep.textContent = `단계: ${step}/10`;
        }
        
        if (statusTime) {
            const elapsed = Math.round((Date.now() - appStartTime) / 1000);
            statusTime.textContent = `${elapsed}초`;
        }
        
        // 완료 시 3초 후 자동 숨김
        if (step === 10) {
            setTimeout(() => {
                if (status) status.style.display = 'none';
            }, 3000);
        }
    } catch (e) {
        // 에러 무시
    }
}

// 모바일 디버그 로그 (화면에 표시)
function mobileLog(message, type = 'info') {
    try {
        const debug = document.getElementById('mobile-debug');
        const content = document.getElementById('debug-content');
        
        if (!debug || !content) return;
        
        const time = new Date().toLocaleTimeString();
        const color = type === 'error' ? '#ff4444' : type === 'warn' ? '#ffaa00' : '#00ff00';
        
        content.innerHTML += `<div style="color: ${color}; margin-bottom: 3px;">[${time}] ${message}</div>`;
        content.scrollTop = content.scrollHeight;
    } catch (e) {
        // 에러 무시
    }
    
    console.log(`[MOBILE] ${message}`);
}

// API 베이스 URL (Mock API 서버 사용)
const API_BASE = window.location.protocol + '//' + window.location.host + '/aiplan/api';

// 날짜 포맷팅
function formatDate(date) {
    if (!date) return '';
    const d = new Date(date);
    const year = d.getFullYear();
    const month = String(d.getMonth() + 1).padStart(2, '0');
    const day = String(d.getDate()).padStart(2, '0');
    return `${year}-${month}-${day}`;
}

// 시간 포맷팅
function formatTime(date) {
    if (!date) return '';
    const d = new Date(date);
    const hours = String(d.getHours()).padStart(2, '0');
    const minutes = String(d.getMinutes()).padStart(2, '0');
    return `${hours}:${minutes}`;
}

// 날짜+시간 포맷팅
function formatDateTime(date) {
    if (!date) return '';
    return `${formatDate(date)} ${formatTime(date)}`;
}

// 한국어 날짜 포맷팅
function formatDateKorean(date) {
    if (!date) return '';
    const d = new Date(date);
    const year = d.getFullYear();
    const month = d.getMonth() + 1;
    const day = d.getDate();
    const weekdays = ['일', '월', '화', '수', '목', '금', '토'];
    const weekday = weekdays[d.getDay()];
    return `${year}년 ${month}월 ${day}일 (${weekday})`;
}

// 상대 시간 표시 (예: "3분 전", "2시간 전")
function formatRelativeTime(date) {
    if (!date) return '';
    const now = new Date();
    const diff = now - new Date(date);
    const seconds = Math.floor(diff / 1000);
    const minutes = Math.floor(seconds / 60);
    const hours = Math.floor(minutes / 60);
    const days = Math.floor(hours / 24);
    
    if (seconds < 60) return '방금 전';
    if (minutes < 60) return `${minutes}분 전`;
    if (hours < 24) return `${hours}시간 전`;
    if (days < 7) return `${days}일 전`;
    return formatDate(date);
}

// 로딩 표시
function showLoading(message = '처리 중...') {
    const overlay = document.getElementById('loading-overlay');
    if (overlay) {
        const text = overlay.querySelector('p');
        if (text) text.textContent = message;
        overlay.classList.remove('hidden');
    }
}

function hideLoading() {
    const overlay = document.getElementById('loading-overlay');
    if (overlay) {
        overlay.classList.add('hidden');
    }
}

// 토스트 메시지 표시
function showToast(message, type = 'info') {
    // 간단한 토스트 알림
    const toast = document.createElement('div');
    toast.className = `toast toast-${type}`;
    toast.textContent = message;
    toast.style.cssText = `
        position: fixed;
        top: 80px;
        left: 50%;
        transform: translateX(-50%);
        background-color: ${type === 'error' ? '#EF4444' : type === 'success' ? '#10B981' : '#4F46E5'};
        color: white;
        padding: 1rem 1.5rem;
        border-radius: 8px;
        box-shadow: 0 10px 15px -3px rgba(0, 0, 0, 0.1);
        z-index: 3000;
        animation: slideDown 0.3s ease-out;
    `;
    document.body.appendChild(toast);
    
    setTimeout(() => {
        toast.style.animation = 'fadeOut 0.3s ease-out';
        setTimeout(() => toast.remove(), 300);
    }, 3000);
}

// UUID 생성
function generateUUID() {
    return 'xxxxxxxx-xxxx-4xxx-yxxx-xxxxxxxxxxxx'.replace(/[xy]/g, function(c) {
        const r = Math.random() * 16 | 0;
        const v = c === 'x' ? r : (r & 0x3 | 0x8);
        return v.toString(16);
    });
}

// 파일 크기 포맷팅
function formatFileSize(bytes) {
    if (bytes === 0) return '0 Bytes';
    const k = 1024;
    const sizes = ['Bytes', 'KB', 'MB', 'GB'];
    const i = Math.floor(Math.log(bytes) / Math.log(k));
    return Math.round(bytes / Math.pow(k, i) * 100) / 100 + ' ' + sizes[i];
}

// 파일 확장자 가져오기
function getFileExtension(filename) {
    return filename.slice((filename.lastIndexOf(".") - 1 >>> 0) + 2);
}

// 파일 아이콘 가져오기
function getFileIcon(filename) {
    const ext = getFileExtension(filename).toLowerCase();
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
        'mp3': 'fa-file-audio',
        'wav': 'fa-file-audio',
        'm4a': 'fa-file-audio',
        'mp4': 'fa-file-video',
        'avi': 'fa-file-video',
        'mov': 'fa-file-video'
    };
    return iconMap[ext] || 'fa-file';
}

// 테이블 이름 매핑 (프론트엔드 → 백엔드)
const tableMapping = {
    'appointments': 'schedules',
    'schedules': 'schedules',
    'recordings': 'recordings',
    'meetings': 'meetings',
    'memos': 'memos',
    'notifications': 'notifications'  // 구현되지 않은 경우 대비
};

// 테이블 이름을 API 엔드포인트로 변환
function mapTableName(table) {
    return tableMapping[table] || table;
}

// 인증 헤더 가져오기
function getAuthHeaders() {
    const token = localStorage.getItem('accessToken');
    const headers = {
        'Content-Type': 'application/json'
    };
    if (token) {
        headers['Authorization'] = `Bearer ${token}`;
    }
    return headers;
}

// API 호출 함수들
async function apiGet(table, params = {}) {
    try {
        const mappedTable = mapTableName(table);
        const queryString = new URLSearchParams(params).toString();
        const url = `${API_BASE}/${mappedTable}${queryString ? '?' + queryString : ''}`;
        console.log(`🌐 API GET 요청: ${table} → ${mappedTable}`, url);

        const response = await fetch(url, {
            headers: getAuthHeaders()
        });

        if (!response.ok) {
            console.warn(`❌ API GET 실패: ${response.status}`);
            if (response.status === 401) {
                console.warn('인증 토큰이 만료되었습니다. 다시 로그인하세요.');
            }
            // 실패 시 빈 데이터 반환 (앱이 계속 작동하도록)
            return { data: [], total: 0 };
        }

        const data = await response.json();
        console.log('✅ API GET 성공:', table, '개수:', data.data?.length || 0);
        return data;
    } catch (error) {
        console.error('❌ API GET 에러:', error);
        // 에러 시 빈 데이터 반환
        return { data: [], total: 0 };
    }
}

async function apiGetById(table, id) {
    try {
        const mappedTable = mapTableName(table);
        console.log(`🌐 [API] GET ${table}/${id} → ${mappedTable}/${id}`);
        const response = await fetch(`${API_BASE}/${mappedTable}/${id}`, {
            headers: getAuthHeaders()
        });

        if (!response.ok) {
            const errorText = await response.text();
            console.error(`❌ [API] GET BY ID 실패: ${response.status}`, errorText);
            throw new Error(`데이터를 찾을 수 없습니다 (${response.status})`);
        }

        const data = await response.json();
        console.log(`✅ [API] GET BY ID 성공:`, data);
        return data;
    } catch (error) {
        console.error('❌ [API] GET BY ID 에러:', error);
        throw error;
    }
}

async function apiPost(table, data) {
    try {
        const mappedTable = mapTableName(table);
        console.log(`🌐 API POST 요청: ${table} → ${mappedTable}`);
        const response = await fetch(`${API_BASE}/${mappedTable}`, {
            method: 'POST',
            headers: getAuthHeaders(),
            body: JSON.stringify(data)
        });

        if (!response.ok) {
            const errorText = await response.text();
            console.warn(`❌ API POST 실패: ${response.status}`, errorText);
            return null;
        }

        const result = await response.json();
        console.log('✅ API POST 성공:', result);
        return result;
    } catch (error) {
        console.error('❌ API POST 에러:', error);
        return null;
    }
}

async function apiPut(table, id, data) {
    try {
        const mappedTable = mapTableName(table);
        console.log(`🌐 API PUT 요청: ${table}/${id} → ${mappedTable}/${id}`);
        const response = await fetch(`${API_BASE}/${mappedTable}/${id}`, {
            method: 'PUT',
            headers: getAuthHeaders(),
            body: JSON.stringify(data)
        });

        if (!response.ok) {
            const errorText = await response.text();
            console.error('❌ API PUT 실패:', response.status, errorText);
            throw new Error('API 요청 실패');
        }

        const result = await response.json();
        console.log('✅ API PUT 성공:', result);
        return result;
    } catch (error) {
        console.error('❌ API PUT 에러:', error);
        throw error;
    }
}

async function apiPatch(table, id, data) {
    try {
        const mappedTable = mapTableName(table);
        console.log(`🌐 API PATCH 요청: ${table}/${id} → ${mappedTable}/${id}`);
        const response = await fetch(`${API_BASE}/${mappedTable}/${id}`, {
            method: 'PATCH',
            headers: getAuthHeaders(),
            body: JSON.stringify(data)
        });

        if (!response.ok) {
            const errorText = await response.text();
            console.error('❌ API PATCH 실패:', response.status, errorText);
            throw new Error('API 요청 실패');
        }

        const result = await response.json();
        console.log('✅ API PATCH 성공:', result);
        return result;
    } catch (error) {
        console.error('❌ API PATCH 에러:', error);
        throw error;
    }
}

async function apiDelete(table, id) {
    try {
        const mappedTable = mapTableName(table);
        console.log(`🌐 API DELETE 요청: ${table}/${id} → ${mappedTable}/${id}`);
        const response = await fetch(`${API_BASE}/${mappedTable}/${id}`, {
            method: 'DELETE',
            headers: getAuthHeaders()
        });

        if (!response.ok) {
            const errorText = await response.text();
            console.error('❌ API DELETE 실패:', response.status, errorText);
            throw new Error('API 요청 실패');
        }

        console.log('✅ API DELETE 성공');
        return true;
    } catch (error) {
        console.error('❌ API DELETE 에러:', error);
        throw error;
    }
}

// LocalStorage 관리
const Storage = {
    set(key, value) {
        localStorage.setItem(key, JSON.stringify(value));
    },
    get(key) {
        const value = localStorage.getItem(key);
        return value ? JSON.parse(value) : null;
    },
    remove(key) {
        localStorage.removeItem(key);
    },
    clear() {
        localStorage.clear();
    }
};

// 더미 AI 분석 함수 (실제로는 서버에서 처리해야 함)
function simulateAIAnalysis(text) {
    console.log('🤖 AI 분석 시작, 텍스트 길이:', text.length);
    console.log('📝 분석할 텍스트:', text.substring(0, 200));
    
    return new Promise((resolve) => {
        setTimeout(() => {
            // 간단한 키워드 추출
            const summary = text.substring(0, 100) + '...';
            
            // 날짜 패턴 검색 (예: "12월 25일", "내일", "다음주" 등)
            const datePatterns = [
                /(\d{1,2})\uc6d4\s*(\d{1,2})\uc77c/,
                /\ub0b4\uc77c/,
                /\ubaa8\ub808/,
                /\ub2e4\uc74c\s*\uc8fc/,
                /(\d{1,2})\uc2dc/
            ];
            
            let hasAppointment = false;
            let extractedDate = null;
            let extractedTime = '15:00'; // 기본값
            let matchedPattern = null;
            
            for (let pattern of datePatterns) {
                const match = text.match(pattern);
                if (match) {
                    hasAppointment = true;
                    matchedPattern = match[0];
                    console.log('✅ 날짜 패턴 발견:', matchedPattern);
                    
                    // 날짜 추출 로직
                    if (match[0].includes('월')) {
                        const monthMatch = text.match(/(\d{1,2})\uc6d4/);
                        const dayMatch = text.match(/(\d{1,2})\uc77c/);
                        if (monthMatch && dayMatch) {
                            const month = parseInt(monthMatch[1]);
                            const day = parseInt(dayMatch[1]);
                            const year = new Date().getFullYear();
                            extractedDate = new Date(year, month - 1, day);
                            console.log('📅 추출된 날짜:', extractedDate);
                        }
                    } else if (match[0].includes('내일')) {
                        extractedDate = new Date(Date.now() + 86400000);
                    } else if (match[0].includes('모레')) {
                        extractedDate = new Date(Date.now() + 172800000);
                    } else if (match[0].includes('다음주')) {
                        extractedDate = new Date(Date.now() + 604800000);
                    }
                    
                    break;
                }
            }
            
            // 시간 추출 (예: "오후 3시", "15시", "3시 30분")
            const timePatterns = [
                /(\uc624\uc804|\uc624\ud6c4)\s*(\d{1,2})\s*\uc2dc(?:\s*(\d{1,2})\s*\ubd84)?/,
                /(\d{1,2})\s*:\s*(\d{2})/,
                /(\d{1,2})\s*\uc2dc(?:\s*(\d{1,2})\s*\ubd84)?/
            ];
            
            for (let pattern of timePatterns) {
                const timeMatch = text.match(pattern);
                if (timeMatch) {
                    console.log('⏰ 시간 패턴 발견:', timeMatch[0]);
                    
                    if (timeMatch[0].includes('오전') || timeMatch[0].includes('오후')) {
                        // 오전/오후 형식
                        const isPM = timeMatch[1] === '오후';
                        let hour = parseInt(timeMatch[2]);
                        const minute = timeMatch[3] ? parseInt(timeMatch[3]) : 0;
                        
                        if (isPM && hour < 12) hour += 12;
                        if (!isPM && hour === 12) hour = 0;
                        
                        extractedTime = `${String(hour).padStart(2, '0')}:${String(minute).padStart(2, '0')}`;
                    } else if (timeMatch[0].includes(':')) {
                        // HH:MM 형식
                        const hour = parseInt(timeMatch[1]);
                        const minute = parseInt(timeMatch[2]);
                        extractedTime = `${String(hour).padStart(2, '0')}:${String(minute).padStart(2, '0')}`;
                    } else {
                        // N시 M분 형식
                        const hour = parseInt(timeMatch[1]);
                        const minute = timeMatch[2] ? parseInt(timeMatch[2]) : 0;
                        extractedTime = `${String(hour).padStart(2, '0')}:${String(minute).padStart(2, '0')}`;
                    }
                    
                    console.log('⏰ 추출된 시간:', extractedTime);
                    break;
                }
            }
            
            // 장소 키워드 검색
            const locationKeywords = ['역', '카페', '식당', '사무실', '회의실', '에서'];
            const hasLocation = locationKeywords.some(keyword => text.includes(keyword));
            let extractedLocation = null;
            
            if (hasLocation) {
                // 장소 추출 시도
                for (let keyword of locationKeywords) {
                    const index = text.indexOf(keyword);
                    if (index !== -1) {
                        // 키워드 전 5글자부터 키워드까지 추출
                        const start = Math.max(0, index - 10);
                        const end = index + keyword.length + 5;
                        const context = text.substring(start, end);
                        const locationMatch = context.match(/([\uc0c1-\ud7a3\w]+[\uc5ed\uce74\ud398\uc2dd\ub2f9\uc0ac\ubb34\uc2e4\ud68c\uc758\uc2e4])/g);
                        if (locationMatch) {
                            extractedLocation = locationMatch[0];
                            console.log('📍 추출된 장소:', extractedLocation);
                            break;
                        }
                    }
                }
                if (!extractedLocation) {
                    extractedLocation = '추출된 장소';
                }
            }
            
            console.log('🔍 AI 분석 결과:', {
                hasAppointment,
                hasLocation,
                matchedPattern,
                extractedDate,
                extractedTime,
                extractedLocation
            });
            
            resolve({
                summary,
                hasAppointment,
                hasLocation,
                extractedDate: extractedDate || (hasAppointment ? new Date(Date.now() + 86400000) : null),
                extractedTime: extractedTime,
                extractedLocation: extractedLocation
            });
        }, 2000); // 2초 시뮬레이션
    });
}

// 음성을 텍스트로 변환 (Web Speech API 사용)
function startSpeechRecognition(onResult, onEnd) {
    if (!('webkitSpeechRecognition' in window) && !('SpeechRecognition' in window)) {
        showToast('음성 인식이 지원되지 않는 브라우저입니다.', 'error');
        return null;
    }
    
    const SpeechRecognition = window.SpeechRecognition || window.webkitSpeechRecognition;
    const recognition = new SpeechRecognition();
    
    recognition.lang = 'ko-KR';
    recognition.continuous = true;
    recognition.interimResults = true;
    
    recognition.onresult = (event) => {
        let transcript = '';
        for (let i = event.resultIndex; i < event.results.length; i++) {
            transcript += event.results[i][0].transcript;
        }
        if (onResult) onResult(transcript);
    };
    
    recognition.onend = () => {
        if (onEnd) onEnd();
    };
    
    recognition.onerror = (event) => {
        console.error('음성 인식 오류:', event.error);
        showToast('음성 인식 중 오류가 발생했습니다.', 'error');
    };
    
    recognition.start();
    return recognition;
}

// 알림 권한 요청
async function requestNotificationPermission() {
    if (!('Notification' in window)) {
        showToast('알림이 지원되지 않는 브라우저입니다.', 'error');
        return false;
    }
    
    if (Notification.permission === 'granted') {
        return true;
    }
    
    if (Notification.permission !== 'denied') {
        const permission = await Notification.requestPermission();
        return permission === 'granted';
    }
    
    return false;
}

// 알림 표시
function showNotification(title, options = {}) {
    if (Notification.permission === 'granted') {
        const notification = new Notification(title, {
            icon: 'icon-192.png',
            badge: 'icon-72.png',
            ...options
        });
        
        notification.onclick = () => {
            window.focus();
            notification.close();
        };
        
        return notification;
    }
}

// 디바운스 함수
function debounce(func, wait) {
    let timeout;
    return function executedFunction(...args) {
        const later = () => {
            clearTimeout(timeout);
            func(...args);
        };
        clearTimeout(timeout);
        timeout = setTimeout(later, wait);
    };
}

// 스로틀 함수
function throttle(func, limit) {
    let inThrottle;
    return function(...args) {
        if (!inThrottle) {
            func.apply(this, args);
            inThrottle = true;
            setTimeout(() => inThrottle = false, limit);
        }
    };
}

// ========================================
// AI 통합 함수들
// ========================================

/**
 * 녹음 또는 텍스트를 AI로 요약하고 약속 정보 추출
 * @param {string} text - 분석할 텍스트 (녹음 요약)
 * @param {string} type - 분석 타입: 'recording' 또는 'meeting'
 * @returns {Promise<Object>} 분석 결과 {summary, extractedData}
 */
async function analyzeWithAI(text, type = 'recording') {
    try {
        console.log(`🤖 AI 분석 시작 (${type}):`, text.substring(0, 50) + '...');

        // apiClient를 사용한 실제 API 호출
        if (typeof apiClient !== 'undefined') {
            try {
                // 실제 AI API 호출
                const summaryResult = await apiClient.summarizeText(text);
                console.log('✅ AI 요약 완료:', summaryResult);

                // 약속/일정 정보 추출
                const extractResult = await apiClient.extractPromises(text);
                console.log('✅ 약속 정보 추출 완료:', extractResult);

                // 결과가 null이면 로컬 분석으로 fallback
                if (!summaryResult || !extractResult) {
                    throw new Error('API 결과가 null입니다.');
                }

                // null 체크 및 안전한 속성 접근
                const summary = summaryResult && summaryResult.summary ? summaryResult.summary : text.substring(0, 200);
                const extractedData = extractResult && extractResult.basic_extraction ? extractResult.basic_extraction : (extractResult || {});
                const aiExtracted = extractResult && extractResult.ai_extraction ? extractResult.ai_extraction : (extractResult || {});

                return {
                    summary: summary,
                    extractedData: extractedData,
                    aiExtracted: aiExtracted
                };
            } catch (apiError) {
                console.warn('⚠️ API 호출 실패, 로컬 분석으로 fallback:', apiError);
                // API 호출 실패 시 로컬 분석 사용
                return await simulateAIAnalysisAsync(text);
            }
        } else {
            // apiClient가 없으면 로컬 분석 사용
            console.warn('⚠️ apiClient 미로드, 로컬 분석 사용');
            return await simulateAIAnalysisAsync(text);
        }

    } catch (error) {
        console.error('❌ AI 분석 실패:', error);
        // 최종 fallback
        return {
            summary: text.substring(0, 300),
            extractedData: {
                hasAppointment: false,
                extractedDate: null,
                extractedTime: null,
                extractedLocation: null
            },
            aiExtracted: {}
        };
    }
}

/**
 * 비동기 로컬 AI 분석 시뮬레이션
 * @param {string} text - 분석할 텍스트
 * @returns {Promise<Object>} 분석 결과
 */
async function simulateAIAnalysisAsync(text) {
    console.log('🔄 로컬 AI 분석 시뮬레이션 시작...');
    
    // 한국어 날짜/시간 파싱 개선
    const result = {
        summary: text.substring(0, 300) + (text.length > 300 ? '...' : ''),
        extractedData: {
            hasAppointment: false,
            extractedDate: null,
            extractedTime: null,
            extractedLocation: null
        },
        aiExtracted: {}
    };
    
    // 날짜 추출 개선
    const today = new Date();
    let targetDate = null;
    let extractedTime = null;
    let location = null;
    
    // "내일" 처리
    if (text.includes('내일')) {
        const tomorrow = new Date(today);
        tomorrow.setDate(tomorrow.getDate() + 1);
        targetDate = tomorrow.toISOString().split('T')[0];
        result.extractedData.hasAppointment = true;
    }
    
    // "모레" 처리
    if (text.includes('모레')) {
        const dayAfterTomorrow = new Date(today);
        dayAfterTomorrow.setDate(dayAfterTomorrow.getDate() + 2);
        targetDate = dayAfterTomorrow.toISOString().split('T')[0];
        result.extractedData.hasAppointment = true;
    }
    
    // 시간 추출
    const timePatterns = [
        /(\d{1,2})시\s*(\d{0,2})분?/,
        /오후\s*(\d{1,2})시/,
        /오전\s*(\d{1,2})시/,
        /(\d{1,2})시\s*반?/
    ];
    
    for (const pattern of timePatterns) {
        const match = text.match(pattern);
        if (match) {
            const hour = parseInt(match[1]);
            const minute = match[2] ? parseInt(match[2]) : 0;
            extractedTime = `${hour.toString().padStart(2, '0')}:${minute.toString().padStart(2, '0')}`;
            break;
        }
    }
    
    // 장소 추출
    const locationKeywords = ['회의실', '카페', '강남', '명동', '신촌', '회사', '집', '학교', '병원'];
    for (const loc of locationKeywords) {
        if (text.includes(loc)) {
            location = loc;
            break;
        }
    }
    
    // 결과 설정
    if (targetDate || extractedTime || location) {
        result.extractedData.hasAppointment = true;
        result.extractedData.extractedDate = targetDate;
        result.extractedData.extractedTime = extractedTime || '15:00';
        result.extractedData.extractedLocation = location || '미정';
        
        // 요약문 개선
        const dateStr = targetDate ? new Date(targetDate).toLocaleDateString('ko-KR') : '날짜 미정';
        const timeStr = extractedTime || '시간 미정';
        const locStr = location || '장소 미정';
        
        result.summary = `통화 내용 요약: ${dateStr} ${timeStr}에 ${locStr}에서 약속이 있습니다. ${text.substring(0, 100)}${text.length > 100 ? '...' : ''}`;
    }
    
    console.log('✅ 로컬 AI 분석 완료:', result);
    return result;
}

/**
 * 녹음을 AI로 분석하고 자동 일정 생성
 * @param {Object} recording - 녹음 객체
 * @returns {Promise<Object>} 생성된 일정
 */
async function autoCreateScheduleFromRecording(recording) {
    try {
        console.log('📅 녹음으로부터 자동 일정 생성 시작...');
        console.log('📋 녹음 정보:', {
            id: recording.id,
            contact: recording.contact,
            contactName: recording.contact_name,
            hasTranscription: !!recording.transcription,
            hasSummary: !!recording.summary
        });

        const text = recording.transcription || recording.summary || '';
        if (!text) {
            console.warn('⚠️ 분석할 텍스트 없음');
            return null;
        }

        console.log('📝 분석할 텍스트:', text);

        // AI 분석
        const analysis = await analyzeWithAI(text, 'recording');
        console.log('🔍 AI 분석 결과:', JSON.stringify(analysis, null, 2));

        // 약속 정보가 없으면 종료
        const hasAppointment = analysis.extractedData?.hasAppointment || 
                           analysis.aiExtracted?.hasAppointment || 
                           analysis.aiExtracted?.appointments?.length > 0;

        if (!hasAppointment) {
            console.log('ℹ️ 약속 정보 미포함');
            return null;
        }

        // 추출된 약속 데이터로 일정 생성
        const appointments = analysis.aiExtracted?.appointments || 
                          (analysis.extractedData ? [analysis.extractedData] : []);

        if (appointments.length === 0) {
            // fallback: extractedData에서 직접 생성
            appointments.push({
                title: '통화 약속',
                date: analysis.extractedData.extractedDate,
                time: analysis.extractedData.extractedTime || '14:00',
                location: analysis.extractedData.extractedLocation || ''
            });
        }

        const schedules = [];
        for (const appt of appointments) {
            const schedule = {
                title: appt.title || recording.contact || '통화 약속',
                description: `녹음: ${recording.contact || '통화'}\n\n${analysis.summary || text}`,
                scheduled_date: appt.date || analysis.extractedData.extractedDate || new Date().toISOString().split('T')[0],
                scheduled_time: appt.time || analysis.extractedData.extractedTime || '14:00',
                location: appt.location || analysis.extractedData.extractedLocation || '',
                type: 'appointment',
                recording_id: recording.id
            };

            console.log('📋 생성할 일정:', schedule);
            
            // API로 일정 생성
            const created = await apiPost('schedules', schedule);
            if (created) {
                console.log('✅ 일정 생성:', created);
                schedules.push(created);
            }
        }

        return schedules.length > 0 ? (schedules.length === 1 ? schedules[0] : schedules) : null;

    } catch (error) {
        console.error('❌ 자동 일정 생성 실패:', error);
        return null;
    }
}

/**
 * 문자 발송 템플릿 생성
 * @param {Object} schedule - 일정 객체
 * @param {string} summary - 요약 텍스트
 * @returns {string} 문자 템플릿
 */
function generateSMSTemplate(schedule, summary) {
    const date = schedule.scheduled_date ? new Date(schedule.scheduled_date).toLocaleDateString('ko-KR') : '';
    const time = schedule.scheduled_time || '';
    const location = schedule.location || '';

    let sms = `안녕하세요. 방금 통화드린 내용 정리해서 보내드립니다😊\n\n`;
    sms += `📌 약속: ${schedule.title || '미정'}\n`;

    if (date && time) {
        sms += `📅 ${date} ${time}\n`;
    }

    if (location) {
        sms += `📍 장소: ${location}\n`;
    }

    if (summary) {
        sms += `\n✨ 요약:\n${summary.substring(0, 200)}${summary.length > 200 ? '...' : ''}\n`;
    }

    sms += `\n필요한 내용 있으시면 언제든지 연락 주세요!`;

    return sms;
}

/**
 * SMS 발송 (시뮬레이션 또는 실제 서비스 연동)
 * @param {string} phoneNumber - 전화번호
 * @param {string} message - 메시지 본문
 * @returns {Promise<boolean>}
 */
async function sendSMS(phoneNumber, message) {
    try {
        console.log('📱 SMS 발송 중...', {
            phone: phoneNumber.substring(0, 8) + '****',
            length: message.length
        });

        // TODO: 실제 SMS 서비스 API 연동 (카카오톡, 네이버 클라우드 등)
        // 지금은 시뮬레이션
        await new Promise(r => setTimeout(r, 1000));

        console.log('✅ SMS 발송 성공');
        showToast('문자가 발송되었습니다.', 'success');
        return true;

    } catch (error) {
        console.error('❌ SMS 발송 실패:', error);
        showToast('문자 발송에 실패했습니다.', 'error');
        return false;
    }
}

// 모바일 로그 함수 (디버깅용)
function mobileLog(message, type = 'info') {
    if (window.isMobile || /Android|webOS|iPhone|iPad|iPod|BlackBerry|IEMobile|Opera Mini/i.test(navigator.userAgent)) {
        console.log(`[MOBILE] ${type.toUpperCase()}:`, message);
    } else {
        console.log(`[DESKTOP] ${type.toUpperCase()}:`, message);
    }
}

// 전역 모바일 로그 함수 등록
window.mobileLog = mobileLog;

console.log('✅ AI 통합 함수 로드 완료');
