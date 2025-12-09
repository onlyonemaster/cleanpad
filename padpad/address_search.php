<?php
// ===========================
// 우정사업본부 API 통합 주소 검색
// ===========================
header('Content-Type: application/json; charset=utf-8');
error_reporting(E_ALL);
ini_set('display_errors', 0);

header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST');
header('Access-Control-Allow-Headers: Content-Type');

// ===========================
// 데이터베이스 연결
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
    $conn->set_charset("utf8mb4");
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage(),
        'results' => []
    ]);
    exit;
}

// ===========================
// 검색어 수신
// ===========================
$search_query = $_GET['q'] ?? $_POST['q'] ?? '';
$search_query = trim($search_query);

if (empty($search_query)) {
    echo json_encode([
        'success' => false,
        'message' => '검색어를 입력해주세요.',
        'results' => []
    ]);
    exit;
}

// ===========================
// 1단계: 로컬 데이터베이스 검색 (빠름, 안정성)
// ===========================
$local_results = array();

try {
    $search_term = $conn->real_escape_string($search_query);

    $query = "SELECT postcode, address FROM address_db
              WHERE MATCH(address) AGAINST('{$search_term}' IN BOOLEAN MODE)
              LIMIT 10";

    $result = $conn->query($query);

    if ($result) {
        while ($row = $result->fetch_assoc()) {
            $local_results[] = array(
                'source' => 'local',
                'postcode' => $row['postcode'],
                'address' => $row['address'],
                'type' => 'local'
            );
        }
    }
} catch (Exception $e) {
    // 로컬 검색 실패 시 계속 진행
}

// ===========================
// 2단계: 우정사업본부 API 연동
// ===========================
$api_results = array();

function queryPostalAPI($search_word) {
    $api_key = "859374d42f2d42cb12a13b6632a0adf6c89d2a7ac0923e3936de02c48f262566";

    // 우정사업본부 공식 API 엔드포인트
    $endpoints = array(
        'https://www.juso.go.kr/addrapi/addrBasedSimpleAPI',  // 행정안전부
        'https://api.postapiservice.com/postapi/RetrieveAddrBasic',  // 우정사업본부
        'https://postapi.kostat.go.kr/openapi/RetrieveAddrBasic',  // 통계청
    );

    foreach ($endpoints as $url) {
        $data = array(
            'confmKey' => $api_key,
            'returnType' => 'json',
            'countPerPage' => '5',
            'srchwrd' => $search_word,
            'startPage' => '1'
        );

        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($data));
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_TIMEOUT, 5);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
        curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 3);

        $response = curl_exec($ch);
        $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($http_code == 200 && $response) {
            $decoded = json_decode($response, true);

            // 행정안전부 API 응답 처리
            if (isset($decoded['results']) && is_array($decoded['results']) && count($decoded['results']) > 0) {
                $results = array();
                foreach ($decoded['results'] as $item) {
                    $results[] = array(
                        'zipcode' => $item['zipcode'] ?? '',
                        'address' => $item['address'] ?? '',
                        'roadAddress' => $item['roadAddress'] ?? '',
                        'buildingName' => $item['buildingName'] ?? ''
                    );
                }
                return $results;
            }

            // 우정사업본부 API 응답 처리
            if (isset($decoded['results']) && is_array($decoded['results']) && count($decoded['results']) > 0) {
                return $decoded['results'];
            }
        }
    }

    return array();
}

try {
    $api_results_raw = queryPostalAPI($search_query);

    if (is_array($api_results_raw) && count($api_results_raw) > 0) {
        foreach ($api_results_raw as $item) {
            $api_results[] = array(
                'source' => 'postal_api',
                'postcode' => $item['zipcode'] ?? $item['postcode'] ?? '',
                'address' => $item['address'] ?? '',
                'type' => 'api'
            );
        }
    }
} catch (Exception $e) {
    // API 호출 실패 시 계속 진행 (로컬 결과만 사용)
}

// ===========================
// 3단계: 결과 병합 및 반환
// ===========================
$all_results = array_merge($local_results, $api_results);

// 중복 제거 (주소 기준)
$unique_results = array();
$seen = array();

foreach ($all_results as $result) {
    $key = $result['address'];
    if (!isset($seen[$key])) {
        $seen[$key] = true;
        $unique_results[] = $result;
    }
}

// 결과 반환
if (count($unique_results) > 0) {
    echo json_encode([
        'success' => true,
        'message' => '검색 완료',
        'count' => count($unique_results),
        'results' => array_slice($unique_results, 0, 10),
        'sources' => array(
            'local' => count(array_filter($local_results, function($r) { return $r['source'] === 'local'; })),
            'api' => count(array_filter($api_results, function($r) { return $r['source'] === 'postal_api'; }))
        )
    ], JSON_UNESCAPED_UNICODE);
} else {
    echo json_encode([
        'success' => false,
        'message' => '검색 결과가 없습니다.',
        'results' => [],
        'sources' => array('local' => 0, 'api' => 0)
    ], JSON_UNESCAPED_UNICODE);
}

$conn->close();
?>
