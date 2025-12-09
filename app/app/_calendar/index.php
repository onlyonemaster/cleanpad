<?php include_once('_common.php'); 
if(!$member[mb_id]) goto_url('/bbs/login.php');
if($member[mb_level]==10) goto_url('/Admin/');

$page_title='출석체크';
include_once('../_header_app_new.html');
//include('/bbs/board.php?bo_table=calendar');
?>
   <div id="appCapsule">
		<div class="section mt-2 text-center">
            <h4><?=$page_title?></h1>
           <!-- <h4>Create an account</h4>-->
        </div>
		
		<!--<div class="section mt-0 mb-0">
		<div class="section-title"></div>
			
				<?php 
					$Dly = sql_fetch("select * from app_bns_1 where  left(sd_datetime,10) = '$today_date' and mb_id = '$member[mb_id]' "); 
				?>	
				<?php if ($Dly[mb_id]) { ?>	
						<div class="alert alert-imaged alert-primary alert-dismissible fade show mb-1" role="alert">
							<div class="icon-wrap">
								<ion-icon name="checkbox-outline"></ion-icon>
							</div>
							<div>							
								<strong>출석체크</strong> 완료&nbsp<strong></strong>
							</div>                       
						</div>
				<?php } else { ?>
					<?php  $w = date("w");
						if($w==1 || $w==2 || $w==3 || $w==4 || $w==5) { ?>
						<a href='/_admin/php/_daily_timup_gon.php?mb_id=<?=$member[mb_id]?>&today_date=<?=$today_date?>'>
							<div class="alert alert-imaged alert-primary alert-dismissible fade show mb-1" role="alert">
								<div class="icon-wrap">
									<ion-icon name="checkbox-outline"></ion-icon>
								</div>
								<div>							
									<strong>출석체크</strong><strong></strong>
								</div>                       
							</div>
						</a>
					<?php } ?>
				<?php } ?>		
			</div>-->

		<div class="section mt-0 p-1">
            <div class="section-title"></div>
			 
					<div class="card text-white bg- ">
						
							<div class="tab-pane fade show active" id="waiting" role="tabpanel">
								<div class="row">
									<!-- ------------------------------------------------------------------------------------------------------------------------------- -->
									<iframe id="embeded-content" name=frm_lvtest src="/bbs/board.php?bo_table=calendar"  width='100%' height='520' scrolling='no' frameborder="0"></iframe>
									<!-- ------------------------------------------------------------------------------------------------------------------------------- -->
								</div>
							</div>
						</div>
					</div>
				</div>
			</div>
		</div>	

               
<?php include_once('../_footer_app_new.html'); ?>

<!--begin::Menu- ->
		<iframe id="embeded-content" name=frm_lvtest src="/bbs/board.php?bo_table=calendar"  width='100%' height='610' scrolling='no' frameborder="0"></iframe>
		
		<script type="text/javascript">
		function resize_frame(id) {
			var frm = document.getElementById("embeded-content");
			function resize() {
				frm.style.height = "auto";	// set default height for Opera
				contentHeight = frm.contentWindow.document.documentElement.scrollHeight;
				frm.style.height = contentHeight + 23 "px";	// 23px for IE7
			}
			if (frm.addEventListener) {
				frm.addEventListener('load', resize, false);
			} else {
				frm.attachEvent('onload', resize);
			}
		}
		resize_frame('embeded-content');
		</script>
		 <!-- * App Capsule -->  