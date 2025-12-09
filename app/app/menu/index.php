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

        <div class="listview-title">Theme</div>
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
		
		<?php 
			if($member[mb_autochul]=='1') { 
				$mb_autochul='checked';  
			} else {
				$mb_autochul='';
			}
		
		?>
		
		<div class="listview-title mt-1">수익관리</div>
        <ul class="listview image-listview inset mb-2">
            <li>
                 <a href="/appsb/refer/index_chu10man.php" class="item">
                    <div class="icon-box bg-primary">
                        <ion-icon name="cube-outline"></ion-icon>
                    </div>
                    <div class="in">
                       추천수익
                    </div>
                </a>
            </li>
			<li>
                <a href="/appsb/withdraw/?srch_id=<?=$srch_id?>" class="item">
                    <div class="icon-box bg-primary">
                        <ion-icon name="cube-outline"></ion-icon>
                    </div>
                    <div class="in">
                       출금신청
                    </div>
                </a>
            </li>
		</ul>
		
		<div class="listview-title mt-1">회원정보</div>
        <ul class="listview image-listview inset mb-2">
            <li>
                <a href="/appsb/join/?srch_id=<?=$srch_id?>" class="item">
                    <div class="icon-box bg-primary">
                        <ion-icon name="cube-outline"></ion-icon>
                    </div>
                    <div class="in">
                        회원가입
                    </div>
                </a>
            </li>
			<li>
                <a href="/appsb/join/link/" class="item">
                    <div class="icon-box bg-primary">
                        <ion-icon name="cube-outline"></ion-icon>
                    </div>
                    <div class="in">
                        추천링크
                    </div>
                </a>
            </li>
			<li>
                <a href="/appsb/pack/?srch_id=<?=$srch_id?>" class="item">
                    <div class="icon-box bg-primary">
                        <ion-icon name="cube-outline"></ion-icon>
                    </div>
                    <div class="in">
                       패키지구매
                    </div>
                </a>
            </li>
			<!--<li>
                <a href="/appsb/withdraw/?srch_id=<?=$srch_id?>" class="item">
                    <div class="icon-box bg-primary">
                        <ion-icon name="cube-outline"></ion-icon>
                    </div>
                    <div class="in">
                       출금신청
                    </div>
                </a>
            </li>-->
			<li>
                <a href="/appsb/withdraw/index_retu.php?srch_id=<?=$srch_id?>" class="item">
                    <div class="icon-box bg-primary">
                        <ion-icon name="cube-outline"></ion-icon>
                    </div>
                    <div class="in">
                       출금 재테크
                    </div>
                </a>
            </li>
			<li>
                <a href="/appsb/_daily_view.html?srch_id=<?=$member[mb_id]?>" class="item">
                    <div class="icon-box bg-primary">
                        <ion-icon name="cube-outline"></ion-icon>
                    </div>
                    <div class="in">
                       일별현황
                    </div>
                </a>
            </li>
			<!--<li>
                <a href="/appsb/withdraw/?srch_id=<?=$srch_id?>" class="item">
                    <div class="icon-box bg-primary">
                        <ion-icon name="cube-outline"></ion-icon>
                    </div>
                    <div class="in">
                       리워드 재테크
                    </div>
                </a>
            </li>-->
			
			
			<!--<li>
                <a href="/appsb/member/?srch_id=<?=$srch_id?>" class="item">
                    <div class="icon-box bg-primary">
                        <ion-icon name="cube-outline"></ion-icon>
                    </div>
                    <div class="in">
                        회원정보
                    </div>
                </a>
            </li>-->
            <li>
                <a href="/appsb/chart/?srch_id=<?=$srch_id?>" class="item">
                    <div class="icon-box bg-primary">
                        <ion-icon name="cube-outline"></ion-icon>
                    </div>
                    <div class="in">
                        조직도
                    </div>
                </a>
            </li>
            <li>
                <a href="/appsb/refer/?srch_id=<?=$srch_id?>" class="item">
                    <div class="icon-box bg-primary">
                        <ion-icon name="cube-outline"></ion-icon>
                    </div>
                    <div class="in">
                        추천 관리
                    </div>
                </a>
            </li>
			
			<?php 
				$cntr=sql_fetch("select mb_id from dm_center where (mb_id='$member[mb_id]' or cnt_chu_id='$member[mb_id]') and cnt_ok = 'ok' ");
				if($cntr[mb_id]) {
			?>
			<li>
                <a href="/appsb/refer/index_cnt1.php" class="item">
                    <div class="icon-box bg-primary">
                        <ion-icon name="cube-outline"></ion-icon>
                    </div>
                    <div class="in">
                        센터 관리
                    </div>
                </a>
            </li>
			<?php } ?>

            <li>
                <a href="/appsb/income/?srch_id=<?=$srch_id?>" class="item">
                    <div class="icon-box bg-primary">
                        <ion-icon name="cube-outline"></ion-icon>
                    </div>
                    <div class="in">
                        자산내역
                    </div>
                </a>
            </li>
           

			<li>
                <a href="/appsb/account/?srch_id=<?=$srch_id?>" class="item">
                    <div class="icon-box bg-primary">
                        <ion-icon name="cube-outline"></ion-icon>
                    </div>
                    <div class="in">
                       계정관리
                    </div>
                </a>
            </li>
			
        </ul>

        <div class="listview-title">게시판</div>
        <ul class="listview image-listview inset mb-2">
            <li>
                <a href="/appsb/_notice/" class="item">
                    <div class="icon-box bg-info">
                        <ion-icon name="cube-outline"></ion-icon>
                    </div>
                    <div class="in">
                        공지사항
                    </div>
                </a>
            </li>
            
			<!--<li>
                <a href="/appsb/_1on1/" class="item">
                    <div class="icon-box bg-info">
                        <ion-icon name="cube-outline"></ion-icon>
                    </div>
                    <div class="in">
                        일대일문의
                    </div>
                </a>
            </li>
            <li>
                <a href="/appsb/_faq/" class="item">
                    <div class="icon-box bg-info">
                        <ion-icon name="cube-outline"></ion-icon>
                    </div>
                    <div class="in">
                        자주묻는 질문
                    </div>
                </a>
            </li>
            <li>
                <a href="/appsb/_event/" class="item">
                    <div class="icon-box bg-info">
                        <ion-icon name="cube-outline"></ion-icon>
                    </div>
                    <div class="in">
                        이벤트
                    </div>
                </a>
            </li>-->
            
        </ul>

        <div class="listview-title">보안정보</div>
        <ul class="listview image-listview inset mb-2">
            <li>
                <a href="/appsb/_role1/" class="item">
                    <div class="icon-box bg-danger">
                        <ion-icon name="cube-outline"></ion-icon>
                    </div>
                    <div class="in">
                        이용약관
                    </div>
                </a>
            </li>
            <li>
                <a href="/appsb/_role2/" class="item">
                    <div class="icon-box bg-danger">
                        <ion-icon name="cube-outline"></ion-icon>
                    </div>
                    <div class="in">
                        개인정보 수집 및 이용동의
                    </div>
                </a>
            </li>
            <li>
                <a href="/appsb/_role3/" class="item">
                    <div class="icon-box bg-danger">
                        <ion-icon name="cube-outline"></ion-icon>
                    </div>
                    <div class="in">
                        개인정보처리방침
                    </div>
                </a>
            </li>
            <li>
                <a href="/appsb/_role4/" class="item">
                    <div class="icon-box bg-danger">
                        <ion-icon name="cube-outline"></ion-icon>
                    </div>
                    <div class="in">
                        제3자 개인정보 제공동의
                    </div>
                </a>
            </li>
            
        </ul>

    </div>
    <!-- * App Capsule -->





<?php include_once('../_footer_app.html'); ?>