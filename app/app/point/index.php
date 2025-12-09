<?php include_once('_common.php'); 
 include_once('./_db_info.php');
 $page_title='지갑 리스트';
 include_once('../_header_app_new.html');
?>

    <!-- App Capsule -->
    <div id="appCapsule">
		
		
		<div class="section mt-2 p-1 text-center">
            <h4><?=$page_title?></h1>
        </div>
		<?php include_once('../_bns_head_mine.php'); ?>
		<div class="listview-title mt-0"></div>
        <ul class="listview image-listview inset">
            <li>
                <div class="item">
                    <div class="icon-box bg-primary">
                        <ion-icon name="wallet-outline"></ion-icon>
                    </div>
                    <div class="in">
                        <div><font size=3><?=$bns_title1?></font></div>
                        <span class="text-muted"><font size=3><?=number_format($mine10[sm])?> </font></span>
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
                        <div><font size=3><?=$bns_title2?></font></div>
                        <span class="text-muted"><font size=3><?=number_format($mine20[sm])?> </font></span>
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
                        <div><font size=3><?=$bns_title3?></font></div>
                        <span class="text-muted"><font size=3><?=number_format($mine30[sm])?> </font></span>
                    </div>
                </div>
            </li>
            
        </ul>
		
		
	</div>	


    </div>
    <!-- * App Capsule -->





<?php include_once('../_footer_app_new.html'); ?>