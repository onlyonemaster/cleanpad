<?php
// ===========================
// 한글 UTF-8 인코딩 설정
// ===========================
header('Content-Type: application/json; charset=utf-8');
error_reporting(E_ALL);
ini_set('display_errors', 0);

// CORS 설정 (필요한 경우)
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST');
header('Access-Control-Allow-Headers: Content-Type');

// ===========================
// 데이터베이스 연결 설정
// ===========================
$db_host = 'localhost';
$db_user = 'root';
$db_password = 'onlyOpen12dbdb';
$db_name = 'padpad_shop';

try {
    $conn = new mysqli($db_host, $db_user, $db_password, $db_name);

    if ($conn->connect_error) {
        throw new Exception('DB 연결 실패: ' . $conn->connect_error);
    }

    // UTF-8 설정
    $conn->set_charset("utf8mb4");

} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
    exit;
}

// ===========================
// 요청 메서드 확인
// ===========================
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode([
        'success' => false,
        'message' => '잘못된 요청 메서드입니다.'
    ]);
    exit;
}

// ===========================
// POST 데이터 수신
// ===========================
$input = json_decode(file_get_contents('php://input'), true);

if (!$input) {
    $input = $_POST;
}

// ===========================
// 데이터 검증 및 정제
// ===========================
function sanitize($data) {
    return htmlspecialchars(trim($data), ENT_QUOTES, 'UTF-8');
}

$orderer_name = sanitize($input['name'] ?? '');
$orderer_phone = sanitize($input['phone'] ?? '');
$orderer_email = sanitize($input['email'] ?? '');
$recipient_name = sanitize($input['recipientName'] ?? '');
$recipient_phone = sanitize($input['recipientPhone'] ?? '');
$postcode = sanitize($input['postcode'] ?? '');
$address = sanitize($input['address'] ?? '');
$address_detail = sanitize($input['addressDetail'] ?? '');
$delivery_request = sanitize($input['deliveryMessage'] ?? '');
$product_name = sanitize($input['productName'] ?? '쌩얼 올인원 클렌징 드라이 패드');
$quantity = intval($input['quantity'] ?? 1);
$unit_price = intval($input['unitPrice'] ?? 0);
$total_price = intval($input['totalPrice'] ?? 0);
$payment_method = sanitize($input['paymentMethod'] ?? 'transfer');

// ===========================
// 필수 항목 검증
// ===========================
$errors = [];

if (empty($orderer_name)) $errors[] = '주문자명을 입력해주세요.';
if (empty($orderer_phone)) $errors[] = '휴대폰 번호를 입력해주세요.';
if (empty($orderer_email)) $errors[] = '이메일을 입력해주세요.';
if (empty($recipient_name)) $errors[] = '수령인명을 입력해주세요.';
if (empty($recipient_phone)) $errors[] = '수령인 연락처를 입력해주세요.';
if (empty($postcode)) $errors[] = '우편번호를 입력해주세요.';
if (empty($address)) $errors[] = '주소를 입력해주세요.';
if (empty($address_detail)) $errors[] = '상세주소를 입력해주세요.';
if ($quantity < 1) $errors[] = '수량은 1 이상이어야 합니다.';
if ($total_price < 1) $errors[] = '가격이 올바르지 않습니다.';

if (!empty($errors)) {
    echo json_encode([
        'success' => false,
        'message' => '입력 오류',
        'errors' => $errors
    ]);
    exit;
}

// ===========================
// 데이터베이스에 주문 저장
// ===========================
$query = "INSERT INTO orders (
    orderer_name, orderer_phone, orderer_email,
    recipient_name, recipient_phone, postcode, address, address_detail, delivery_request,
    product_name, quantity, unit_price, total_price,
    payment_method, payment_status, shipping_status
) VALUES (
    ?, ?, ?,
    ?, ?, ?, ?, ?, ?,
    ?, ?, ?, ?,
    ?, 'pending', 'preparing'
)";

$stmt = $conn->prepare($query);

if (!$stmt) {
    echo json_encode([
        'success' => false,
        'message' => '쿼리 준비 실패: ' . $conn->error
    ]);
    exit;
}

$stmt->bind_param(
    'ssssssssssiiis',
    $orderer_name, $orderer_phone, $orderer_email,
    $recipient_name, $recipient_phone, $postcode, $address, $address_detail, $delivery_request,
    $product_name, $quantity, $unit_price, $total_price, $payment_method
);

if ($stmt->execute()) {
    $order_id = $conn->insert_id;

    // ===========================
    // 간단한 이메일 발송 (텍스트)
    // ===========================
    $to = $orderer_email;
    $subject = '[쌩얼패드] 주문 확인 - 주문번호: #' . $order_id;

    $message = "안녕하세요 {$orderer_name}님!\n\n";
    $message .= "주문하신 상품이 정상 접수되었습니다.\n\n";
    $message .= "=== 주문 정보 ===\n";
    $message .= "주문번호: #{$order_id}\n";
    $message .= "상품: {$product_name}\n";
    $message .= "수량: {$quantity}개\n";
    $message .= "총액: " . number_format($total_price) . "원\n\n";
    $message .= "=== 배송지 ===\n";
    $message .= "수령인: {$recipient_name}\n";
    $message .= "주소: {$postcode} {$address} {$address_detail}\n\n";
    $message .= "=== 결제 정보 ===\n";
    $message .= "결제방법: " . ($payment_method === 'transfer' ? '무통장입금' : $payment_method) . "\n\n";

    if ($payment_method === 'transfer') {
        $message .= "⚠️ 무통장입금 안내\n";
        $message .= "은행명: SC제일은행\n";
        $message .= "계좌번호: 354-20-403026\n";
        $message .= "예금주: (주)온리원셀링\n";
        $message .= "3일 이내에 입금해주세요.\n\n";
    }

    $message .= "문의사항이 있으시면 02-500-8088로 연락주세요.\n";
    $message .= "감사합니다!\n\n";
    $message .= "쌩얼패드 쇼핑몰";

    // 헤더 설정
    $headers = "From: noreply@localhost\r\n";
    $headers .= "Reply-To: help@powerfulx.com\r\n";
    $headers .= "Content-Type: text/plain; charset=UTF-8\r\n";
    $headers .= "X-Mailer: PHP/" . phpversion() . "\r\n";

    // 이메일 발송 시도
    $email_sent = @mail($to, $subject, $message, $headers);

    echo json_encode([
        'success' => true,
        'message' => '주문이 저장되었습니다.',
        'order_id' => $order_id,
        'order_data' => [
            'orderer_name' => $orderer_name,
            'total_price' => $total_price,
            'quantity' => $quantity
        ],
        'email_sent' => $email_sent ? true : false
    ]);
} else {
    echo json_encode([
        'success' => false,
        'message' => '주문 저장 실패: ' . $stmt->error
    ]);
}

$stmt->close();
$conn->close();
?>
