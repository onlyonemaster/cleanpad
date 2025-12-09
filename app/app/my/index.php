<?php include_once('./_common.php'); 
/*
if(!$member[mb_id]) goto_url('/bbs/login.php');
	if($member[mb_level]==10 ) {
		if($srch_id) {
			$member[mb_id] = $srch_id;
		} else {
			$goto_url ('/Admin');
		}	
	}
	*/

$page_title='전체메뉴';
include_once('../_header_no.html');
?>

    <!-- App Capsule -->
    <div id="appCapsule">

        <div class="listview-title"></div>
        <ul class="listview image-listview inset mb-2">
            <li>
                <div class="item">
                    <div class="icon-box bg-primary">
                        <ion-icon name="moon-outline"></ion-icon>
                    </div>
                    <div class="in">
                        <div>Dark Mode</div>
                        <div class="form-check form-switch  ms-2">
                            <input class="form-check-input dark-mode-switch" type="checkbox" id="darkmodeSwitch">
                            <label class="form-check-label" for="darkmodeSwitch"></label>
                        </div>
                    </div>
                </div>
            </li>			
        </ul>
		
		<div class="listview-title mt-2">회원</div>
        <ul class="listview image-listview inset">
            <li>
                <div class="item">
                    <div class="icon-box bg-primary">
                        <ion-icon name="wallet-outline" role="img" class="md hydrated" aria-label="wallet outline"></ion-icon>
                    </div>
                    <div class="in">
                        <div>HGR 레벨</div>
                        <span class="badge badge-primary">2</span>
                    </div>
                </div>
            </li>
			<li>
                <div class="item">
                    <div class="icon-box bg-primary">
                        <ion-icon name="wallet-outline" role="img" class="md hydrated" aria-label="wallet outline"></ion-icon>
                    </div>
                    <div class="in">
                        <div>직추천인</div>
                        <span class="text-muted"><?=number_format($ddd)?></span>
                    </div>
                </div>
            </li>
			<li>
                <div class="item">
                    <div class="icon-box bg-primary">
                        <ion-icon name="wallet-outline" role="img" class="md hydrated" aria-label="wallet outline"></ion-icon>
                    </div>
                    <div class="in">
                        <div>팀현황</div>
                        <span class="text-muted"><?=number_format($ddd)?></span>
                    </div>
                </div>
            </li>
			<li>
                <div class="item">
                    <div class="icon-box bg-primary">
                        <ion-icon name="wallet-outline" role="img" class="md hydrated" aria-label="wallet outline"></ion-icon>
                    </div>
                    <div class="in">
                        <div>직급</div>
                        <span class="text-muted"><?=number_format($ddd)?></span>
                    </div>
                </div>
            </li>
        </ul>
		
		<div class="listview-title mt-2">컨텐츠</div>
        <ul class="listview image-listview inset">
            <li>
                <div class="item">
                    <div class="icon-box bg-primary">
                        <ion-icon name="wallet-outline" role="img" class="md hydrated" aria-label="wallet outline"></ion-icon>
                    </div>
                    <div class="in">
                        <div>컨텐츠 지급내역</div>
                        <span class="badge badge-primary">2</span>
                    </div>
                </div>
            </li>
			<li>
                <div class="item">
                    <div class="icon-box bg-primary">
                        <ion-icon name="wallet-outline" role="img" class="md hydrated" aria-label="wallet outline"></ion-icon>
                    </div>
                    <div class="in">
                        <div>구매내역</div>
                        <span class="text-muted"><?=number_format($ddd)?></span>
                    </div>
                </div>
            </li>
			<li>
                <div class="item">
                    <div class="icon-box bg-primary">
                        <ion-icon name="wallet-outline" role="img" class="md hydrated" aria-label="wallet outline"></ion-icon>
                    </div>
                    <div class="in">
                        <div>수익합계</div>
                        <span class="text-muted"><?=number_format($ddd)?></span>
                    </div>
                </div>
            </li>
            <li>
                <div class="item">
                    <div class="icon-box bg-primary">
                        <ion-icon name="wallet-outline" role="img" class="md hydrated" aria-label="card outline"></ion-icon>
                    </div>
                    <div class="in">
                        <div>EDT 합계</div>
                        <span class="text-muted"><?=number_format($ddd)?></span>
                    </div>
                </div>
            </li>
            
        </ul>
		
		<div class="listview-title mt-2">출금내역</div>
        <ul class="listview image-listview inset">
			<li>
                <div class="item">
                    <div class="icon-box bg-primary">
                        <ion-icon name="wallet-outline" role="img" class="md hydrated" aria-label="wallet outline"></ion-icon>
                    </div>
                    <div class="in">
                        <div>현금출금 합계</div>
                        <span class="text-muted"><?=number_format($ddd)?></span>
                    </div>
                </div>
            </li>
            <li>
                <div class="item">
                    <div class="icon-box bg-primary">
                        <ion-icon name="wallet-outline" role="img" class="md hydrated" aria-label="card outline"></ion-icon>
                    </div>
                    <div class="in">
                        <div>EDT출금 합계</div>
                        <span class="text-muted"><?=number_format($ddd)?></span>
                    </div>
                </div>
            </li>
            
        </ul>
		
		
		 <!-- * App Capsule -->
		<div class="listview-title">로그아웃</div>
        <ul class="listview image-listview inset mb-2">
			<li>
                <a href="/bbs/logout.php" class="item" onclick="return confirm('로그아웃 할까요?');">
                    <div class="icon-box bg-primary">
                        <ion-icon name="cube-outline"></ion-icon>
                    </div>
                    <div class="in">
                       로그아웃
                    </div>
                </a>
            </li>
        </ul>
		
		
		
		
		

    </div>
    <!-- * App Capsule -->





<?php include_once('../_footer_app.html'); ?>