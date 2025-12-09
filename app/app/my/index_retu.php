<?php include_once('_common.php'); 
if(!$member[mb_id]) goto_url('/bbs/login.php');
if($member[mb_level]==10) goto_url('/Admin/');

$page_title='출금 재테크';
include_once('../_header_no.html');

?>
<?php include_once('../_balance_mb.php'); ?>
	<!-- App Capsule -->
    <div id="appCapsule">

		 <div class="section mb-3 p-1">

				<div class="listview-title mt-1">출금 재테크</div>

				<ul class="listview image-listview text inset">
					<li>
						<div class="item">
							<div class="in">
								<div>
									DW 레벨
									<div class="text-muted">
										<!-- Send notification when new payment received -->
									</div>
								</div>
								<div class="form-check form-switch  ms-1">
									<span class="text-muted"><button type="button" class="btn btn-sm btn-primary rounded shadowed me-1 mb-1">&nbsp;<?=$My_Level?> 레벨&nbsp;</button></span>
								</div>
							</div>
						</div>
					</li>
					<li>
						<div class="item">
							<div class="in">
								<div>
									출금 필요 포인트
								</div>
								<div class="form-check form-switch ms-2">
								   <?=number_format($Chul_pnt,2)?> &nbsp;&nbsp;
								</div>
							</div>
						</div>
					</li>
					<li>
						<div class="item">
							<div class="in">
								<div>
									현재 포인트
								</div>
								<div class="form-check form-switch ms-2">
								<?php if($MY_CASH >= $Chul_pnt) { ?>
									<font color=blue><?=number_format($MY_CASH,2)?> &nbsp;&nbsp;</font>
								<?php } else { ?>	
									<font color=red><?=number_format($MY_CASH,2)?> &nbsp;&nbsp;</font>
								<?php } ?>
								 
								</div>
							</div>
						</div>
					</li>
					<li>
						<div class="item">
							<div class="in">
								<div>
									출금 충족여부
								</div>
							   <div class="form-check form-switch  ms-1">
									<?php if ($MY_CASH >= $Chul_pnt && $MY_CASH > $Chul_pnt) { ?>
										<span class="text-muted"><button type="button" class="btn btn-sm btn-primary  shadowed me-1 mb-1">&nbsp;출금재테크 가능&nbsp;</button></span>
									<?php } else { ?>
										<span class="text-muted"><button type="button" class="btn btn-sm btn-danger  shadowed me-1 mb-1">&nbsp;출금재테크 불가&nbsp;</button></span>
									<?php } ?>							
								</div>
							</div>
						</div>
					</li>
					
				</ul>
				
				<div class="listview-title mt-0"></div>
				
				<ul class="listview image-listview text inset">
					<li>
						<div class="item">
							<div class="in">
								<div>
									출금포인트를 재테크 하세요!
									<div class="text-muted">
										<!-- Send notification when new payment received -->
									</div>
								</div>
								<div class="form-check form-switch  ms-1">
									<span class="text-muted"></span>
								</div>
							</div>
						</div>
					</li>
					
					
				</ul>
				
				<!--<div class="listview-title mt-1">출금월렛 Wallet</div>

				<ul class="listview image-listview text inset">
					 <li>
						<div class="item">
							<div class="in">
								<div>
									Wallet
								</div>
								<div class="form-check form-switch ms-2">
								   <?=$member[mb_wallet_usd]?> &nbsp;&nbsp;
								</div>
							</div>
						</div>
					</li>
					
				</ul>
				
				<div class="listview-title mt-1"></div>- ->
				<div class="listview-title mt-1">계좌/월렛 정보</div>

				<ul class="listview image-listview text inset">
					 <li>
						<div class="item">
							<div class="in">
								<div>
									USDT(TRC20) 
								</div>
								<div class="form-check form-switch ms-2">
								   <?=$member[mb_wallet_usd]?> &nbsp;&nbsp;
								</div>
							</div>
						</div>
					</li>
					
					<li>
						<div class="item">
							<div class="in">
								<div>
									은행명
								</div>
								<div class="form-check form-switch ms-2">
								   <?=$member[mb_1]?> &nbsp;&nbsp;
								</div>
							</div>
						</div>
					</li>
					 <li>
						<div class="item">
							<div class="in">
								<div>
									계좌번호
								</div>
								<div class="form-check form-switch ms-2">
								   <?=$member[mb_2]?> &nbsp;&nbsp;
								</div>
							</div>
						</div>
					</li>
					 <li>
						<div class="item">
							<div class="in">
								<div>
									예금주
								</div>
								<div class="form-check form-switch ms-2">
								   <?=$member[mb_3]?> &nbsp;&nbsp;
								</div>
							</div>
						</div>
					</li>
				</ul>-->
		
		 <form name=mailinglist method=post action='#' >
				<input type="hidden" name="mode" value="input">
				<input type="hidden" name="agree" value="1">
				<input type="hidden" name="agree2" value="1">

			 <div class="section mb-1 p-2">	
				<div style="height:10px;">&nbsp;</div>
				<!--<p>&nbsp;</p>-->
				<div class=" transparent">
					<button type="submit" class="btn btn-primary btn-block btn-lg" onclick="return confirm('출금신청 요일 또는 출금 캐시포인트를 확인하세요!');">출금 재테크</button>
				</div>
			</div>
		</form>
    </div>
    <!-- * App Capsule -->
          
               
<?php include_once('../_footer_no.html'); ?>