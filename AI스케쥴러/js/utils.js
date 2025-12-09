// ========================================
// 유틸리티 함수 모음
// ========================================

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

// API 베이스 URL (RESTful Table API 사용)
const API_BASE = 'tables';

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

// API 호출 함수들
async function apiGet(table, params = {}) {
    try {
        const queryString = new URLSearchParams(params).toString();
        const url = `${API_BASE}/${table}${queryString ? '?' + queryString : ''}`;
        console.log('API GET 요청:', url);
        
        const response = await fetch(url);
        if (!response.ok) {
            console.warn(`API GET 실패: ${response.status}`);
            // 실패 시 빈 데이터 반환 (앱이 계속 작동하도록)
            return { data: [], total: 0 };
        }
        
        const data = await response.json();
        console.log('API GET 성공:', table, '개수:', data.data?.length || 0);
        return data;
    } catch (error) {
        // console.error('API GET 에러:', error);
        // 에러 시 빈 데이터 반환
        return { data: [], total: 0 };
    }
}

async function apiGetById(table, id) {
    try {
        console.log(`🌐 [API] GET ${table}/${id}`);
        const response = await fetch(`${API_BASE}/${table}/${id}`);
        
        if (!response.ok) {
            const errorText = await response.text();
            console.error(`❌ [API] GET BY ID 실패: ${response.status}`, errorText);
            throw new Error(`데이터를 찾을 수 없습니다 (${response.status})`);
        }
        
        const data = await response.json();
        console.log(`✅ [API] GET BY ID 성공:`, data);
        return data;
    } catch (error) {
        // console.error('❌ [API] GET BY ID 에러:', error);
        throw error;
    }
}

async function apiPost(table, data) {
    try {
        const response = await fetch(`${API_BASE}/${table}`, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json'
            },
            body: JSON.stringify(data)
        });
        if (!response.ok) {
            // console.warn(`API POST 실패: ${response.status}`);
            return null;
        }
        return await response.json();
    } catch (error) {
        console.error('API POST 에러:', error);
        return null;
    }
}

async function apiPut(table, id, data) {
    try {
        const response = await fetch(`${API_BASE}/${table}/${id}`, {
            method: 'PUT',
            headers: {
                'Content-Type': 'application/json'
            },
            body: JSON.stringify(data)
        });
        if (!response.ok) throw new Error('API 요청 실패');
        return await response.json();
    } catch (error) {
        console.error('API PUT 에러:', error);
        throw error;
    }
}

async function apiPatch(table, id, data) {
    try {
        const response = await fetch(`${API_BASE}/${table}/${id}`, {
            method: 'PATCH',
            headers: {
                'Content-Type': 'application/json'
            },
            body: JSON.stringify(data)
        });
        if (!response.ok) throw new Error('API 요청 실패');
        return await response.json();
    } catch (error) {
        console.error('API PATCH 에러:', error);
        throw error;
    }
}

async function apiDelete(table, id) {
    try {
        const response = await fetch(`${API_BASE}/${table}/${id}`, {
            method: 'DELETE'
        });
        if (!response.ok) throw new Error('API 요청 실패');
        return true;
    } catch (error) {
        console.error('API DELETE 에러:', error);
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
