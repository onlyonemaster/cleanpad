<?php include_once('./_common.php'); 

if(!$member[mb_id]) goto_url('/bbs/login.php');	

$page_title='전체메뉴';
include_once('../_header_no_adm.html');

$too_date = date("Y-m-d", time()); 
$tks = sql_fetch("select SUM(sd_kum) as sm from ai_token_m1 where sd_date = '$too_date' ");
?>

    <!-- App Capsule -->
    <div id="appCapsule">

		<?php 
			if($member[mb_autochul]=='1') { 
				$mb_autochul='checked';  
			} else {
				$mb_autochul='';
			}
		
		?>
		
		<div class="listview-title mt-1"></div>
        <ul class="listview image-listview inset mb-2">
            <?php if($tks[sm]<=0) { ?>
				<li>
					 <a href="/app/adm/edt_daily.php" class="item">
						<div class="icon-box bg-danger">
							<ion-icon name="settings-outline"></ion-icon>
						</div>
						<div class="in">
						   EDT 데일리를 배정하세요!
						</div>
					</a>
				</li>
			<?php } else { ?>
				<li>
					 <a href="#" class="item">
						<div class="icon-box bg-secondary">
							<ion-icon name="settings-outline"></ion-icon>
						</div>
						<div class="in">
						   EDT 배정 완료 : <font color=red><?=number_format($tks[sm],4)?></font>
						</div>
					</a>
				</li>
			<?php } ?>
		</ul>	
			
		<div class="listview-title mt-1">Admin</div>
        <ul class="listview image-listview inset mb-2">	
			<li>
                 <a href="/app/adm/adm01.php" class="item">
                    <div class="icon-box bg-primary">
                        <ion-icon name="settings-outline"></ion-icon>
                    </div>
                    <div class="in">
                       구매관리
                    </div>
                </a>
            </li>
			<li>
                <a href="/app/adm/adm02.php" class="item">
                    <div class="icon-box bg-primary">
                        <ion-icon name="settings-outline"></ion-icon>
                    </div>
                    <div class="in">
                       출금신청
                    </div>
                </a>
            </li>
			<li>
                <a href="/app/adm/adm03.php" class="item">
                    <div class="icon-box bg-primary">
                        <ion-icon name="settings-outline"></ion-icon>
                    </div>
                    <div class="in">
                       EDT출금신청
                    </div>
                </a>
            </li>
		</ul>
		
		<div class="listview-title mt-1"></div>
        <ul class="listview image-listview inset mb-2">
            <li>
                 <a href="/app/adm/adm_mb_info.php" class="item">
                    <div class="icon-box bg-primary">
                        <ion-icon name="settings-outline"></ion-icon>
                    </div>
                    <div class="in">
                       회원관리
                    </div>
                </a>
            </li>
			<li>
                <a href="/app/center/" class="item">
                    <div class="icon-box bg-primary">
                        <ion-icon name="settings-outline"></ion-icon>
                    </div>
                    <div class="in">
                       센터관리
                    </div>
                </a>
            </li>
			<li>
                <a href="/app/adm/adm_info.php" class="item">
                    <div class="icon-box bg-primary">
                        <ion-icon name="settings-outline"></ion-icon>
                    </div>
                    <div class="in">
                       시스템설정
                    </div>
                </a>
            </li>
		</ul>

        <div class="listview-title mt-1"></div>
        <ul class="listview image-listview inset mb-2">
            <li>
                 <a href="/app/chart/index_adm.php" class="item">
                    <div class="icon-box bg-primary">
                        <ion-icon name="settings-outline"></ion-icon>
                    </div>
                    <div class="in">
                       조직도
                    </div>
                </a>
            </li>
			<li>
                <a href="/app/_notice/index_adm.php" class="item">
                    <div class="icon-box bg-primary">
                        <ion-icon name="settings-outline"></ion-icon>
                    </div>
                    <div class="in">
                       공지사항
                    </div>
                </a>
            </li>
			
		</ul>
		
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
			<li>
                <a href="/bbs/logout.php" class="item" onclick="return confirm('로그아웃 할까요?');">
                    <div class="icon-box bg-primary">
                        <ion-icon name="log-out-outline"></ion-icon>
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