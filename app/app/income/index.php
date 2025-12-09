<?php include_once('_common.php'); 
if(!$member[mb_id]) goto_url('/bbs/login.php');
if($member[mb_level]==10) goto_url('/Admin/');

$page_title='자산내역';
include_once('../_header_no.html');
?>
<?php include_once('../_balance_mb.php'); ?>
<!-- App Capsule -->
    <div id="appCapsule">

		<div class="listview-title mt-2">자산내역</div>
        <ul class="listview image-listview inset">
            <li>
                <div class="item">
                    <div class="icon-box bg-primary">
                        <ion-icon name="wallet-outline" role="img" class="md hydrated" aria-label="wallet outline"></ion-icon>
                    </div>
                    <div class="in">
                        <div>본인매출 (USD)</div>
                        <span class="text-muted"><font color=green size=3>$ <?=number_format($MY_USD,2)?></font></span>
                    </div>
                </div>
            </li>
		</ul>
		<div style="height:15px;">&nbsp;</div>
		<ul class="listview image-listview inset">		
				
			 <li>
                <div class="item">
                    <div class="icon-box bg-primary">
                        <ion-icon name="wallet-outline" role="img" class="md hydrated" aria-label="wallet outline"></ion-icon>
                    </div>
                    <div class="in">
                        <div>직추천 수당</div>
                        <span class="text-muted"><font color=green size=3>$ <?=number_format($JKchu[dd],2)?></font></span>
                    </div>
                </div>
            </li>
			
			<?php 
				$cntr=sql_fetch("select mb_id from dm_center where (mb_id='$member[mb_id]' or cnt_chu_id='$member[mb_id]') and cnt_ok = 'ok' ");
				if($cntr[mb_id]) {
			?>
			<li>
                <div class="item">
                    <div class="icon-box bg-primary">
                        <ion-icon name="wallet-outline" role="img" class="md hydrated" aria-label="wallet outline"></ion-icon>
                    </div>
                    <div class="in">
                        <div>센터 / 센터추천</div>
                        <span class="text-muted"><font color=green size=3>$ <?=number_format($CTchu[dd],2)?></font></span>
                    </div>
                </div>
            </li>
			<?php } ?>
		</ul>
		<div style="height:15px;">&nbsp;</div>
		<ul class="listview image-listview inset">		
			
			<li>
                <div class="item">
                    <div class="icon-box bg-primary">
                        <ion-icon name="wallet-outline" role="img" class="md hydrated" aria-label="wallet outline"></ion-icon>
                    </div>
                    <div class="in">
                        <div>출금 합계</div>
                        <span class="text-muted"><font color=green size=3>$ <?=number_format($WDRW[dd],2)?></font></span>
                    </div>
                </div>
            </li>
			
		</ul>
		<div style="height:15px;">&nbsp;</div>
		<ul class="listview image-listview inset">	
			 <li>
                <div class="item">
                    <div class="icon-box bg-primary">
                        <ion-icon name="wallet-outline" role="img" class="md hydrated" aria-label="wallet outline"></ion-icon>
                    </div>
                    <div class="in">
                        <div>캐시포인트 </div>
                        <span class="text-muted"><font color=green size=3> <?=number_format($MY_CASH,2)?></font></span>
                    </div>
                </div>
            </li>
		
			 <li>
                <div class="item">
                    <div class="icon-box bg-primary">
                        <ion-icon name="wallet-outline" role="img" class="md hydrated" aria-label="wallet outline"></ion-icon>
                    </div>
                    <div class="in">
                        <div>쇼핑포인트 </div>
                        <span class="text-muted"><font color=green size=3> <?=number_format($MY_SHOP,2)?></font></span>
                    </div>
                </div>
            </li>
		</ul>
		<div style="height:15px;">&nbsp;</div>	
		<ul class="listview image-listview inset">	
			 <li>
                <div class="item">
                    <div class="icon-box bg-primary">
                        <ion-icon name="wallet-outline" role="img" class="md hydrated" aria-label="wallet outline"></ion-icon>
                    </div>
                    <div class="in">
                        <div>자산현황 (Asset)</div>
                        <span class="text-muted"><font color=green size=3> <?=number_format($MY_ASST,2)?></font></span>
                    </div>
                </div>
            </li>

			 
	

     </div>
    <!-- * App Capsule -->            
               
<?php include_once('../_footer_no.html'); ?>