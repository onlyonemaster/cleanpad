<?php
/**
 * AST 투자컨설팅 - 공지사항 관리
 */
require_once dirname(__DIR__) . '/config/config.php';

// 관리자 권한 체크
requireAdmin();

$user = getCurrentUser();
$pdo = getDB();

// 페이지네이션
$page = isset($_GET['page']) ? max(1, intval($_GET['page'])) : 1;
$perPage = 10;
$offset = ($page - 1) * $perPage;

// 전체 공지사항 개수
$totalStmt = $pdo->query("SELECT COUNT(*) FROM notices");
$totalNotices = $totalStmt->fetchColumn();
$totalPages = ceil($totalNotices / $perPage);

// 공지사항 목록 조회
$stmt = $pdo->prepare("
    SELECT
        n.*,
        m.name as author_name
    FROM notices n
    INNER JOIN members m ON n.author_id = m.member_id
    ORDER BY n.is_important DESC, n.created_at DESC
    LIMIT ? OFFSET ?
");
$stmt->execute([$perPage, $offset]);
$notices = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="ko">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>공지사항 관리 - <?php echo SITE_NAME; ?></title>
    <link rel="stylesheet" href="<?php echo CSS_URL; ?>/admin.css">
    <style>
        .notices-container {
            padding: 20px;
            max-width: 1200px;
            margin: 0 auto;
        }

        .page-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 30px;
            flex-wrap: wrap;
            gap: 15px;
        }

        .page-title {
            font-size: 28px;
            font-weight: bold;
            color: #333;
        }

        .btn {
            padding: 12px 24px;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            font-size: 15px;
            font-weight: 600;
            transition: all 0.3s;
            text-decoration: none;
            display: inline-block;
        }

        .btn-primary {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
        }

        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(102, 126, 234, 0.4);
        }

        .btn-edit {
            background: #4caf50;
            color: white;
            padding: 8px 16px;
            font-size: 14px;
        }

        .btn-delete {
            background: #f44336;
            color: white;
            padding: 8px 16px;
            font-size: 14px;
        }

        .notices-table {
            background: white;
            border-radius: 12px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.1);
            overflow: hidden;
        }

        table {
            width: 100%;
            border-collapse: collapse;
        }

        thead {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
        }

        th {
            padding: 16px;
            text-align: left;
            font-weight: 600;
        }

        td {
            padding: 16px;
            border-bottom: 1px solid #e0e0e0;
        }

        tr:last-child td {
            border-bottom: none;
        }

        tbody tr:hover {
            background: #f5f5f5;
        }

        .notice-title {
            font-weight: 600;
            color: #333;
            cursor: pointer;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .notice-title:hover {
            color: #667eea;
        }

        .badge-important {
            background: #ff5252;
            color: white;
            padding: 4px 8px;
            border-radius: 4px;
            font-size: 12px;
            font-weight: 600;
        }

        .notice-meta {
            color: #666;
            font-size: 14px;
        }

        .action-buttons {
            display: flex;
            gap: 8px;
        }

        .pagination {
            display: flex;
            justify-content: center;
            align-items: center;
            gap: 8px;
            margin-top: 30px;
        }

        .page-btn {
            padding: 8px 16px;
            border: 1px solid #ddd;
            background: white;
            border-radius: 6px;
            cursor: pointer;
            transition: all 0.3s;
        }

        .page-btn:hover {
            background: #f5f5f5;
        }

        .page-btn.active {
            background: #667eea;
            color: white;
            border-color: #667eea;
        }

        .empty-state {
            text-align: center;
            padding: 60px 20px;
            color: #999;
        }

        .empty-state svg {
            width: 80px;
            height: 80px;
            margin-bottom: 20px;
            opacity: 0.3;
        }

        /* 모달 스타일 */
        .modal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0,0,0,0.7);
            z-index: 10000;
            align-items: center;
            justify-content: center;
        }

        .modal.active {
            display: flex;
        }

        .modal-content {
            background: white;
            padding: 30px;
            border-radius: 12px;
            max-width: 600px;
            width: 90%;
            max-height: 90vh;
            overflow-y: auto;
            box-shadow: 0 10px 40px rgba(0,0,0,0.3);
        }

        .modal-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
        }

        .modal-title {
            font-size: 24px;
            font-weight: bold;
            color: #333;
        }

        .close-btn {
            font-size: 28px;
            color: #999;
            cursor: pointer;
            background: none;
            border: none;
            padding: 0;
            width: 30px;
            height: 30px;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .close-btn:hover {
            color: #333;
        }

        .form-group {
            margin-bottom: 20px;
        }

        .form-label {
            display: block;
            margin-bottom: 8px;
            font-weight: 600;
            color: #333;
        }

        .form-input,
        .form-textarea {
            width: 100%;
            padding: 12px;
            border: 2px solid #e0e0e0;
            border-radius: 8px;
            font-size: 15px;
            box-sizing: border-box;
        }

        .form-textarea {
            min-height: 200px;
            resize: vertical;
            font-family: inherit;
        }

        .form-input:focus,
        .form-textarea:focus {
            outline: none;
            border-color: #667eea;
        }

        .form-checkbox {
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .form-checkbox input {
            width: 20px;
            height: 20px;
            cursor: pointer;
        }

        @media (max-width: 768px) {
            .notices-container {
                padding: 15px;
            }

            .page-title {
                font-size: 22px;
            }

            .notices-table {
                overflow-x: auto;
            }

            table {
                min-width: 600px;
            }

            th, td {
                padding: 12px 8px;
                font-size: 14px;
            }
        }
    </style>
</head>
<body>
    <div class="notices-container">
        <div class="page-header">
            <h1 class="page-title">📢 공지사항 관리</h1>
            <div style="display: flex; gap: 10px;">
                <a href="index.php" class="btn" style="background: #9e9e9e; color: white;">← 대시보드</a>
                <button class="btn btn-primary" onclick="openNoticeModal()">+ 새 공지사항</button>
            </div>
        </div>

        <div class="notices-table">
            <?php if (empty($notices)): ?>
                <div class="empty-state">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 13V6a2 2 0 00-2-2H6a2 2 0 00-2 2v7m16 0v5a2 2 0 01-2 2H6a2 2 0 01-2-2v-5m16 0h-2.586a1 1 0 00-.707.293l-2.414 2.414a1 1 0 01-.707.293h-3.172a1 1 0 01-.707-.293l-2.414-2.414A1 1 0 006.586 13H4" />
                    </svg>
                    <p>등록된 공지사항이 없습니다.</p>
                </div>
            <?php else: ?>
                <table>
                    <thead>
                        <tr>
                            <th style="width: 60%;">제목</th>
                            <th style="width: 15%;">작성자</th>
                            <th style="width: 15%;">작성일</th>
                            <th style="width: 10%;">관리</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($notices as $notice): ?>
                            <tr>
                                <td>
                                    <div class="notice-title" onclick="viewNotice(<?php echo $notice['notice_id']; ?>)">
                                        <?php if ($notice['is_important']): ?>
                                            <span class="badge-important">중요</span>
                                        <?php endif; ?>
                                        <?php echo htmlspecialchars($notice['title']); ?>
                                    </div>
                                </td>
                                <td class="notice-meta"><?php echo htmlspecialchars($notice['author_name']); ?></td>
                                <td class="notice-meta"><?php echo date('Y-m-d', strtotime($notice['created_at'])); ?></td>
                                <td>
                                    <div class="action-buttons">
                                        <button class="btn btn-edit" onclick="editNotice(<?php echo $notice['notice_id']; ?>)">수정</button>
                                        <button class="btn btn-delete" onclick="deleteNotice(<?php echo $notice['notice_id']; ?>)">삭제</button>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>

                <?php if ($totalPages > 1): ?>
                    <div class="pagination">
                        <?php if ($page > 1): ?>
                            <a href="?page=<?php echo $page - 1; ?>" class="page-btn">이전</a>
                        <?php endif; ?>

                        <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                            <a href="?page=<?php echo $i; ?>" class="page-btn <?php echo $i === $page ? 'active' : ''; ?>">
                                <?php echo $i; ?>
                            </a>
                        <?php endfor; ?>

                        <?php if ($page < $totalPages): ?>
                            <a href="?page=<?php echo $page + 1; ?>" class="page-btn">다음</a>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>
            <?php endif; ?>
        </div>
    </div>

    <!-- 공지사항 작성/수정 모달 -->
    <div id="noticeModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h2 class="modal-title" id="modalTitle">새 공지사항</h2>
                <button class="close-btn" onclick="closeNoticeModal()">&times;</button>
            </div>
            <form id="noticeForm">
                <input type="hidden" id="noticeId" name="notice_id">

                <div class="form-group">
                    <label class="form-label">제목</label>
                    <input type="text" id="noticeTitle" name="title" class="form-input" required>
                </div>

                <div class="form-group">
                    <label class="form-label">내용</label>
                    <textarea id="noticeContent" name="content" class="form-textarea" required></textarea>
                </div>

                <div class="form-group">
                    <label class="form-checkbox">
                        <input type="checkbox" id="noticeImportant" name="is_important" value="1">
                        <span>중요 공지사항으로 표시</span>
                    </label>
                </div>

                <div style="display: flex; gap: 10px; justify-content: flex-end;">
                    <button type="button" class="btn" style="background: #9e9e9e; color: white;" onclick="closeNoticeModal()">취소</button>
                    <button type="submit" class="btn btn-primary">저장</button>
                </div>
            </form>
        </div>
    </div>

    <!-- 공지사항 보기 모달 -->
    <div id="viewModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h2 class="modal-title" id="viewTitle"></h2>
                <button class="close-btn" onclick="closeViewModal()">&times;</button>
            </div>
            <div id="viewContent" style="line-height: 1.8; color: #333; white-space: pre-wrap;"></div>
            <div id="viewMeta" style="margin-top: 20px; padding-top: 20px; border-top: 1px solid #e0e0e0; color: #666; font-size: 14px;"></div>
            <div style="margin-top: 20px; text-align: right;">
                <button class="btn" style="background: #9e9e9e; color: white;" onclick="closeViewModal()">닫기</button>
            </div>
        </div>
    </div>

    <script>
        // 새 공지사항 모달 열기
        function openNoticeModal() {
            document.getElementById('modalTitle').textContent = '새 공지사항';
            document.getElementById('noticeForm').reset();
            document.getElementById('noticeId').value = '';
            document.getElementById('noticeModal').classList.add('active');
        }

        // 공지사항 모달 닫기
        function closeNoticeModal() {
            document.getElementById('noticeModal').classList.remove('active');
        }

        // 공지사항 보기 모달 닫기
        function closeViewModal() {
            document.getElementById('viewModal').classList.remove('active');
        }

        // 공지사항 보기
        function viewNotice(noticeId) {
            fetch('notice_api.php?action=view&id=' + noticeId)
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        const notice = data.notice;
                        document.getElementById('viewTitle').textContent = notice.title;
                        document.getElementById('viewContent').textContent = notice.content;
                        document.getElementById('viewMeta').innerHTML = `
                            작성자: ${notice.author_name} |
                            작성일: ${notice.created_at} |
                            조회수: ${notice.view_count}
                        `;
                        document.getElementById('viewModal').classList.add('active');
                    } else {
                        alert(data.error || '공지사항을 불러올 수 없습니다.');
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    alert('서버 오류가 발생했습니다.');
                });
        }

        // 공지사항 수정
        function editNotice(noticeId) {
            fetch('notice_api.php?action=get&id=' + noticeId)
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        const notice = data.notice;
                        document.getElementById('modalTitle').textContent = '공지사항 수정';
                        document.getElementById('noticeId').value = notice.notice_id;
                        document.getElementById('noticeTitle').value = notice.title;
                        document.getElementById('noticeContent').value = notice.content;
                        document.getElementById('noticeImportant').checked = notice.is_important == 1;
                        document.getElementById('noticeModal').classList.add('active');
                    } else {
                        alert(data.error || '공지사항을 불러올 수 없습니다.');
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    alert('서버 오류가 발생했습니다.');
                });
        }

        // 공지사항 삭제
        function deleteNotice(noticeId) {
            if (!confirm('정말 이 공지사항을 삭제하시겠습니까?')) {
                return;
            }

            fetch('notice_api.php', {
                method: 'POST',
                headers: {'Content-Type': 'application/json'},
                credentials: 'same-origin',
                body: JSON.stringify({
                    action: 'delete',
                    notice_id: noticeId
                })
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    alert('공지사항이 삭제되었습니다.');
                    location.reload();
                } else {
                    alert(data.error || '삭제에 실패했습니다.');
                }
            })
            .catch(error => {
                console.error('Error:', error);
                alert('서버 오류가 발생했습니다.');
            });
        }

        // 공지사항 저장 (생성/수정)
        document.getElementById('noticeForm').addEventListener('submit', function(e) {
            e.preventDefault();

            const noticeId = document.getElementById('noticeId').value;
            const formData = {
                action: noticeId ? 'update' : 'create',
                notice_id: noticeId,
                title: document.getElementById('noticeTitle').value,
                content: document.getElementById('noticeContent').value,
                is_important: document.getElementById('noticeImportant').checked ? 1 : 0
            };

            fetch('notice_api.php', {
                method: 'POST',
                headers: {'Content-Type': 'application/json'},
                credentials: 'same-origin',
                body: JSON.stringify(formData)
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    alert(noticeId ? '공지사항이 수정되었습니다.' : '공지사항이 등록되었습니다.');
                    location.reload();
                } else {
                    alert(data.error || '저장에 실패했습니다.');
                }
            })
            .catch(error => {
                console.error('Error:', error);
                alert('서버 오류가 발생했습니다.');
            });
        });

        // 모달 외부 클릭 시 닫기
        document.getElementById('noticeModal').addEventListener('click', function(e) {
            if (e.target === this) {
                closeNoticeModal();
            }
        });

        document.getElementById('viewModal').addEventListener('click', function(e) {
            if (e.target === this) {
                closeViewModal();
            }
        });
    </script>
</body>
</html>
