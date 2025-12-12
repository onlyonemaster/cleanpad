import os
import logging
import subprocess
from pathlib import Path
from fastapi import APIRouter, File, UploadFile, Depends, HTTPException, status, Header
from sqlalchemy.orm import Session
from database import get_db
from models import User as UserModel, Recording as RecordingModel
from auth_utils import decode_token
from typing import Optional
import json

router = APIRouter()
logger = logging.getLogger(__name__)

def get_current_user(authorization: Optional[str] = Header(None), db: Session = Depends(get_db)) -> UserModel:
    if not authorization:
        raise HTTPException(status_code=status.HTTP_401_UNAUTHORIZED, detail="인증 토큰이 필요합니다.")
    try:
        scheme, token = authorization.split()
        if scheme.lower() != "bearer":
            raise ValueError()
    except ValueError:
        raise HTTPException(status_code=status.HTTP_401_UNAUTHORIZED, detail="유효하지 않은 토큰 형식입니다.")
    user_id = decode_token(token)
    if not user_id:
        raise HTTPException(status_code=status.HTTP_401_UNAUTHORIZED, detail="유효하지 않은 토큰입니다.")
    user = db.query(UserModel).filter(UserModel.id == user_id).first()
    if not user:
        raise HTTPException(status_code=status.HTTP_404_NOT_FOUND, detail="사용자를 찾을 수 없습니다.")
    return user

def resolve_file_path(stored_path: str) -> str:
    """
    Resolve file path from database to actual filesystem path.
    Handles both old and new path formats.
    """
    # Get the directory of the current script
    base_dir = os.path.dirname(os.path.dirname(os.path.abspath(__file__)))
    
    # Try multiple path resolution strategies
    paths_to_try = []
    
    # Strategy 1: Direct path under FastAPI backend uploads
    paths_to_try.append(os.path.join(base_dir, stored_path.lstrip("/")))
    
    # Strategy 2: Handle /uploads/recordings/X/filename.ext format
    if "/uploads/recordings/" in stored_path:
        # Extract user_id and filename from stored path
        parts = stored_path.split("/uploads/recordings/")
        if len(parts) == 2:
            user_and_file = parts[1]
            # Path: FastAPI backend uploads directory
            paths_to_try.append(os.path.join(base_dir, "uploads", "recording", user_and_file))
    
    # Strategy 3: Try TalkNote legacy PHP backend uploads
    if stored_path:
        filename = os.path.basename(stored_path)
        legacy_uploads = "/var/www/html/TalkNote/ai_backend/uploads"
        if os.path.exists(legacy_uploads):
            # Look for any file matching the name in legacy uploads
            for root, dirs, files in os.walk(legacy_uploads):
                if filename in files:
                    paths_to_try.append(os.path.join(root, filename))
    
    # Try to find the first existing path
    for path in paths_to_try:
        if os.path.exists(path):
            logger.info(f"Resolved path: {path}")
            return path
    
    # If no path found, return the primary resolved path for error message
    logger.warning(f"File not found. Tried paths: {paths_to_try}")
    return paths_to_try[0] if paths_to_try else stored_path

@router.post("/transcribe")
async def transcribe_audio(
    file: UploadFile = File(...),
    current_user: UserModel = Depends(get_current_user),
    db: Session = Depends(get_db)
):
    """음성 파일을 텍스트로 변환 (Whisper STT)"""
    try:
        # 임시 파일 저장
        temp_dir = "/tmp/whisper_temp"
        os.makedirs(temp_dir, exist_ok=True)
        temp_file_path = os.path.join(temp_dir, file.filename)
        
        logger.info(f"음성 파일 처리 시작: {file.filename}, 사용자: {current_user.id}")
        
        # 파일 저장
        with open(temp_file_path, "wb") as f:
            content = await file.read()
            f.write(content)
        
        logger.info(f"임시 파일 저장: {temp_file_path}")
        
        # Whisper로 음성 인식 - 더 정확한 모델 사용
        logger.info(f"Whisper STT 처리 시작...")
        result = subprocess.run(
            [
                "whisper", temp_file_path, 
                "--model", "large",  # 더 정확한 모델 사용
                "--language", "ko", 
                "--output_format", "json", 
                "--output_dir", temp_dir,
                "--word_timestamps", "True",  # 단어 단위 타임스탬프
                "--condition_on_previous_text", "True",  # 문맥 유지
                "--temperature", "0.0"  # 더 정확한 텍스트 생성
            ],
            capture_output=True,
            text=True,
            timeout=300  # 5분 타임아웃
        )
        
        if result.returncode != 0:
            logger.error(f"Whisper 처리 실패: {result.stderr}")
            raise Exception(f"Whisper 처리 실패: {result.stderr}")
        
        logger.info(f"Whisper STT 처리 완료")
        
        # JSON 결과 읽기
        json_file = os.path.join(temp_dir, Path(file.filename).stem + ".json")
        if not os.path.exists(json_file):
            raise Exception("Whisper 결과 파일을 찾을 수 없습니다.")
        
        with open(json_file, "r", encoding="utf-8") as f:
            whisper_result = json.load(f)
        
        # 더 정확한 텍스트 추출 - 세그먼트 정보 활용
        transcription = ""
        if "segments" in whisper_result:
            # 세그먼트별로 텍스트를 조합하여 더 정확한 전체 텍스트 생성
            segments = whisper_result["segments"]
            for segment in segments:
                text = segment.get("text", "").strip()
                if text:
                    transcription += text + " "
            transcription = transcription.strip()
        else:
            # 세그먼트가 없으면 전체 텍스트 사용
            transcription = whisper_result.get("text", "")
        
        # 텍스트 후처리 - 문장 정리
        transcription = transcription.replace("  ", " ")  # 이중 공백 제거
        transcription = transcription.replace(" ,", ",")  # 쉼표 앞 공백 제거
        transcription = transcription.replace(" .", ".")  # 마침표 앞 공백 제거
        transcription = transcription.replace(" ?", "?")   # 물음표 앞 공백 제거
        transcription = transcription.replace(" !", "!")   # 느낌표 앞 공백 제거
        
        logger.info(f"음성 인식 완료: {len(transcription)}자")
        logger.info(f"인식된 텍스트 샘플: {transcription[:200]}...")
        
        # 임시 파일 정리
        try:
            os.remove(temp_file_path)
            os.remove(json_file)
        except:
            pass
        
        return {
            "transcription": transcription,
            "filename": file.filename,
            "language": "ko",
            "message": "음성 인식이 완료되었습니다."
        }
        
    except subprocess.TimeoutExpired:
        logger.error(f"Whisper 처리 타임아웃")
        raise HTTPException(
            status_code=status.HTTP_504_GATEWAY_TIMEOUT,
            detail="음성 처리 시간 초과 (5분)"
        )
    except Exception as e:
        logger.error(f"음성 인식 실패: {str(e)}")
        raise HTTPException(
            status_code=status.HTTP_400_BAD_REQUEST,
            detail=f"음성 인식 실패: {str(e)}"
        )

@router.post("/transcribe-recording/{recording_id}")
async def transcribe_recording(
    recording_id: int,
    current_user: UserModel = Depends(get_current_user),
    db: Session = Depends(get_db)
):
    """저장된 녹음 파일을 텍스트로 변환"""
    try:
        # 녹음 파일 조회
        recording = db.query(RecordingModel).filter(
            RecordingModel.id == recording_id,
            RecordingModel.user_id == current_user.id
        ).first()
        
        if not recording:
            raise HTTPException(
                status_code=status.HTTP_404_NOT_FOUND,
                detail="녹음을 찾을 수 없습니다."
            )
        
        # 파일 경로 해결
        file_path = resolve_file_path(recording.file_path)
        
        logger.info(f"녹음 파일 처리 시작: {file_path}, 녹음 ID: {recording_id}")
        
        if not os.path.exists(file_path):
            logger.error(f"파일을 찾을 수 없습니다: {file_path}")
            raise Exception(f"파일을 찾을 수 없습니다: {file_path}")
        
        # Whisper로 음성 인식 - 더 정확한 모델 사용
        logger.info(f"Whisper STT 처리 시작...")
        result = subprocess.run(
            [
                "whisper", file_path, 
                "--model", "large",  # 더 정확한 모델 사용
                "--language", "ko", 
                "--output_format", "json", 
                "--output_dir", temp_dir,
                "--word_timestamps", "True",  # 단어 단위 타임스탬프
                "--condition_on_previous_text", "True",  # 문맥 유지
                "--temperature", "0.0"  # 더 정확한 텍스트 생성
            ],
            capture_output=True,
            text=True,
            timeout=600  # 10분 타임아웃
        )
        
        if result.returncode != 0:
            logger.error(f"Whisper 처리 실패: {result.stderr}")
            raise Exception(f"Whisper 처리 실패: {result.stderr}")
        
        # JSON 결과 읽기
        filename = os.path.basename(file_path)
        json_file = os.path.join(temp_dir, Path(filename).stem + ".json")
        
        if not os.path.exists(json_file):
            raise Exception("Whisper 결과 파일을 찾을 수 없습니다.")
        
        with open(json_file, "r", encoding="utf-8") as f:
            whisper_result = json.load(f)
        
        # 더 정확한 텍스트 추출 - 세그먼트 정보 활용
        transcription = ""
        if "segments" in whisper_result:
            # 세그먼트별로 텍스트를 조합하여 더 정확한 전체 텍스트 생성
            segments = whisper_result["segments"]
            for segment in segments:
                text = segment.get("text", "").strip()
                if text:
                    transcription += text + " "
            transcription = transcription.strip()
        else:
            # 세그먼트가 없으면 전체 텍스트 사용
            transcription = whisper_result.get("text", "")
        
        # 텍스트 후처리 - 문장 정리 및 한국어 특화 처리
        transcription = transcription.replace("  ", " ")  # 이중 공백 제거
        transcription = transcription.replace(" ,", ",")  # 쉼표 앞 공백 제거
        transcription = transcription.replace(" .", ".")  # 마침표 앞 공백 제거
        transcription = transcription.replace(" ?", "?")   # 물음표 앞 공백 제거
        transcription = transcription.replace(" !", "!")   # 느낌표 앞 공백 제거
        
        # 한국어 특화: 띄어쓰기 개선
        transcription = transcription.replace("입니다 ", "입니다. ")  # 문장 끝 마침표 추가
        transcription = transcription.replace("합니다 ", "합니다. ")  # 문장 끝 마침표 추가
        transcription = transcription.replace("해요 ", "해요. ")  # 문장 끝 마침표 추가
        
        # 문장 부호 정리
        transcription = transcription.replace(" . ", ". ")  # 마침표 주변 공백 정리
        transcription = transcription.replace(" , ", ", ")  # 쉼표 주변 공백 정리
        
        transcription = transcription.strip()
        logger.info(f"음성 인식 완료: {len(transcription)}자")
        logger.info(f"인식된 텍스트 샘플: {transcription[:200]}...")
        
        # 녹음 요약 업데이트
        recording.summary = transcription
        db.commit()
        logger.info(f"녹음 요약 업데이트 완료: {recording_id}")
        
        # 임시 파일 정리
        try:
            os.remove(json_file)
        except:
            pass
        
        return {
            "recording_id": recording_id,
            "transcription": transcription,
            "message": "음성 인식이 완료되었습니다."
        }
        
    except subprocess.TimeoutExpired:
        logger.error(f"Whisper 처리 타임아웃")
        raise HTTPException(
            status_code=status.HTTP_504_GATEWAY_TIMEOUT,
            detail="음성 처리 시간 초과 (10분)"
        )
    except HTTPException:
        raise
    except Exception as e:
        logger.error(f"음성 인식 실패: {str(e)}")
        raise HTTPException(
            status_code=status.HTTP_400_BAD_REQUEST,
            detail=f"음성 인식 실패: {str(e)}"
        )
