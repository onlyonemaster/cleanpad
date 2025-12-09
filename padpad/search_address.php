<?php
header('Content-Type: application/json; charset=utf-8');

// 검색어 받기
$query = isset($_GET['q']) ? trim($_GET['q']) : '';

if (empty($query) || strlen($query) < 2) {
    echo json_encode(['results' => []]);
    exit;
}

// 확장된 로컬 데이터베이스 - 전국 주요 주소
$addressDatabase = [
    // 서울
    ['postcode' => '03131', 'address' => '서울특별시 종로구 종로 1', 'road' => '도로명주소'],
    ['postcode' => '04566', 'address' => '서울특별시 중구 명동 2-4', 'road' => '도로명주소'],
    ['postcode' => '06234', 'address' => '서울특별시 강남구 논현로115길 13', 'road' => '도로명주소'],
    ['postcode' => '06243', 'address' => '서울특별시 강남구 신사동 520-5', 'road' => '지번주소'],
    ['postcode' => '03924', 'address' => '서울특별시 마포구 월드컵북로2길 14', 'road' => '도로명주소'],
    ['postcode' => '04524', 'address' => '서울특별시 중구 서소문로 107', 'road' => '도로명주소'],
    ['postcode' => '05308', 'address' => '서울특별시 강남구 테헤란로 123', 'road' => '도로명주소'],
    ['postcode' => '03737', 'address' => '서울특별시 서대문구 신촌로 65', 'road' => '도로명주소'],
    ['postcode' => '07235', 'address' => '서울특별시 강서구 마곡중앙로 60', 'road' => '도로명주소'],
    ['postcode' => '01811', 'address' => '서울특별시 노원구 상계로 1', 'road' => '도로명주소'],

    // 부산
    ['postcode' => '48058', 'address' => '부산광역시 해운대구 센텀중앙로 97', 'road' => '도로명주소'],
    ['postcode' => '47611', 'address' => '부산광역시 부산진구 중앙대로 688', 'road' => '도로명주소'],
    ['postcode' => '48267', 'address' => '부산광역시 해운대구 우동 1491', 'road' => '지번주소'],
    ['postcode' => '51628', 'address' => '부산광역시 동구 중앙대로 205', 'road' => '도로명주소'],
    ['postcode' => '46545', 'address' => '부산광역시 남구 수영로 312', 'road' => '도로명주소'],

    // 대구
    ['postcode' => '35205', 'address' => '대구광역시 수성구 중앙대로 215', 'road' => '도로명주소'],
    ['postcode' => '41943', 'address' => '대구광역시 중구 달구벌대로 130', 'road' => '도로명주소'],
    ['postcode' => '42546', 'address' => '대구광역시 동구 동대구로 465', 'road' => '도로명주소'],
    ['postcode' => '41939', 'address' => '대구광역시 중구 국채보상로 50', 'road' => '도로명주소'],

    // 광주
    ['postcode' => '61946', 'address' => '광주광역시 동구 충장로 33', 'road' => '도로명주소'],
    ['postcode' => '62050', 'address' => '광주광역시 광산구 상무민주로 1', 'road' => '도로명주소'],
    ['postcode' => '61234', 'address' => '광주광역시 서구 내방로 111', 'road' => '도로명주소'],

    // 대전
    ['postcode' => '35015', 'address' => '대전광역시 서구 한밭대로 1274', 'road' => '도로명주소'],
    ['postcode' => '35201', 'address' => '대전광역시 중구 중앙로 88', 'road' => '도로명주소'],
    ['postcode' => '34131', 'address' => '대전광역시 유성구 유성대로 1100', 'road' => '도로명주소'],

    // 인천
    ['postcode' => '47530', 'address' => '인천광역시 남동구 구읍로 90', 'road' => '도로명주소'],
    ['postcode' => '40200', 'address' => '인천광역시 연수구 숙지로 29', 'road' => '도로명주소'],
    ['postcode' => '21963', 'address' => '인천광역시 미추홀구 매소홀로 63', 'road' => '도로명주소'],

    // 경기
    ['postcode' => '13494', 'address' => '경기도 성남시 분당구 대왕판교로 644', 'road' => '도로명주소'],
    ['postcode' => '14577', 'address' => '경기도 군포시 수도권대로 489', 'road' => '도로명주소'],
    ['postcode' => '12207', 'address' => '경기도 하남시 미사강변로 200', 'road' => '도로명주소'],
    ['postcode' => '16358', 'address' => '경기도 수원시 팔달구 팔달로 1', 'road' => '도로명주소'],
    ['postcode' => '18119', 'address' => '경기도 이천시 중앙로 240', 'road' => '도로명주소'],
    ['postcode' => '16806', 'address' => '경기도 용인시 기흥구 신100로 1', 'road' => '도로명주소'],
    ['postcode' => '10298', 'address' => '경기도 고양시 일산서구 대산로 470', 'road' => '도로명주소'],

    // 강원
    ['postcode' => '24051', 'address' => '강원도 춘천시 중앙로 1', 'road' => '도로명주소'],
    ['postcode' => '25550', 'address' => '강원도 강릉시 금강로 45', 'road' => '도로명주소'],

    // 충북
    ['postcode' => '28518', 'address' => '충청북도 청주시 상당구 사직대로 100', 'road' => '도로명주소'],
    ['postcode' => '27659', 'address' => '충청북도 제천시 한수로 100', 'road' => '도로명주소'],

    // 충남
    ['postcode' => '32207', 'address' => '충청남도 천안시 동남구 만남로 100', 'road' => '도로명주소'],
    ['postcode' => '30119', 'address' => '충청남도 공주시 중앙로 1', 'road' => '도로명주소'],

    // 전북
    ['postcode' => '54916', 'address' => '전라북도 전주시 완산구 전주객사 3길 22', 'road' => '도로명주소'],
    ['postcode' => '56134', 'address' => '전라북도 익산시 중앙로 1', 'road' => '도로명주소'],

    // 전남
    ['postcode' => '58329', 'address' => '전라남도 목포시 목포로 1', 'road' => '도로명주소'],
    ['postcode' => '59047', 'address' => '전라남도 순천시 중앙로 1', 'road' => '도로명주소'],

    // 경북
    ['postcode' => '37242', 'address' => '경상북도 경주시 황성로 385', 'road' => '도로명주소'],
    ['postcode' => '36063', 'address' => '경상북도 포항시 남구 중앙로 1', 'road' => '도로명주소'],

    // 경남
    ['postcode' => '51000', 'address' => '경상남도 창원시 성산구 중앙대로 300', 'road' => '도로명주소'],
    ['postcode' => '52402', 'address' => '경상남도 진주시 칠암로 1', 'road' => '도로명주소'],

    // 제주
    ['postcode' => '63309', 'address' => '제주특별자치도 제주시 도남로 34', 'road' => '도로명주소'],
    ['postcode' => '63127', 'address' => '제주특별자치도 서귀포시 중앙로 30', 'road' => '도로명주소'],
];

// 검색 수행
$results = [];

// 정확한 매칭
foreach ($addressDatabase as $item) {
    if (stripos($item['address'], $query) !== false) {
        $results[] = $item;
    }
}

// 부분 매칭 (단어별)
if (empty($results)) {
    $words = explode(' ', $query);
    foreach ($addressDatabase as $item) {
        foreach ($words as $word) {
            if (!empty($word) && strlen($word) > 0 && stripos($item['address'], $word) !== false) {
                if (!in_array($item, $results)) {
                    $results[] = $item;
                }
                break;
            }
        }
    }
}

// 상위 10개만 반환
echo json_encode(['results' => array_slice($results, 0, 10)]);
?>
