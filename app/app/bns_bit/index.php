<?php include_once('_common.php'); 
 include_once('./_db_info.php');
 $page_title='보너스 내역';
 include_once('../_header_no.html');
?>

    <!-- App Capsule -->
    <div id="appCapsule">
		
		
		<div class="section mt-2 text-center">
            <h1>보너스 합계</h1>
        </div>
		
		<?php include_once('../_bns_head.php'); ?>
		
		<div class="listview-title mt-0"></div>
        <ul class="listview image-listview inset">
            <li>
                <div class="item">
                    <div class="icon-box bg-primary">
                        <ion-icon name="wallet-outline"></ion-icon>
                    </div>
                    <div class="in">
                        <div><font size=3><?=$bns_title1?> 보너스 </font></div>
                        <span class="text-muted"><font size=3><?=number_format($bns10[sm])?> 원</font></span>
                    </div>
                </div>
            </li>

        </ul>
		
		<div class="listview-title mt-0"></div>
        <ul class="listview image-listview inset">
            <li>
                <div class="item">
                    <div class="icon-box bg-primary">
                        <ion-icon name="wallet-outline"></ion-icon>
                    </div>
                    <div class="in">
                        <div><font size=3><?=$bns_title2?> 보너스 </font></div>
                        <span class="text-muted"><font size=3><?=number_format($bns20[sm])?> 원</font></span>
                    </div>
                </div>
            </li>
            
        </ul>
		
		<!--<div class="listview-title mt-0"></div>
        <ul class="listview image-listview inset">
            <li>
                <div class="item">
                    <div class="icon-box bg-primary">
                        <ion-icon name="wallet-outline"></ion-icon>
                    </div>
                    <div class="in">
                        <div><font size=3><?=$bns_title3?> 보너스 </font></div>
                        <span class="text-muted"><font size=3><?=number_format($bns30[sm])?> 원</font></span>
                    </div>
                </div>
            </li>
        </ul>
		
		<div class="listview-title mt-0"></div>
        <ul class="listview image-listview inset">
            <li>
                <div class="item">
                    <div class="icon-box bg-primary">
                        <ion-icon name="wallet-outline"></ion-icon>
                    </div>
                    <div class="in">
                        <div><font size=3><?=$bns_title4?> 보너스 </font></div>
                        <span class="text-muted"><font size=3><?=number_format($bns40[sm])?> 원</font></span>
                    </div>
                </div>
            </li>
            
        </ul>-->
		
		
		
	</div>	


    </div>
    <!-- * App Capsule -->





<?php include_once('../_footer_no.html'); ?>