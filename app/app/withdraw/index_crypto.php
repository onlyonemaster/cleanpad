<?php include_once('_common.php'); 
if(!$member[mb_id]) goto_url('/bbs/login.php');
if($member[mb_level]==10) goto_url('/Admin/');

if($_POST[mode]=="input"){		//회원가입	시작
	
		$too_datetime = date("Y-m-d H:i:s", time());
		
		//if($member[mb_id]<>'nary30') {
			
			//$yoil = date('w', strtotime($too_datetime));
			//if($yoil <> 5) alert('출금신청 신청일시는 매주 금요일입니다. ');

			//if($cs_chul_cash > $MY_CASH) alert('출금신청캐시가 부족합니다.');
		//}
		
		//if($od_type == "USDT") { $od_usd = $od_pack * 366; $od_won = ''; } else { $od_won = $od_pack * 440000; $od_usd = ''; }
		//if($od_type == "USDT") { $od_usd = $od_pack * 366; $od_won = ''; } else { $od_won = $od_pack * 440000; $od_usd = ''; $od_type = "WON"; }
		
		//회원등록
		$mb_datetime = date("Y-m-d H:i:s", time());

	
	if($mb_id){		
		$key="mb_id,       cs_datetime,     cs_chul_cash,    cs_chul_fee,    cs_chul_sum";
		$value="'$mb_id', '$too_datetime',  '$cs_chul_cash', '$cs_chul_fee', '$cs_chul_sum'";
		$query="insert into dm_withdraw ($key) values ($value)";
		$result=sql_query($query,false);
	
		$key="cs_datetime,        mb_id,       cs_cash_out,        cs_balance,     cs_memo ";
		$value="'$too_datetime',  '$mb_id',   '$cs_chul_cash',      '$MY_CASH',  	'withd' ";
		$query1="insert into dmc_cash_out ($key) values ($value)";
		$result=sql_query($query1,false);
	}

	
	alert('출금신청이 완료되었습니다!'); // 회원등록 실패

} else {
?>
	<script>
	//페이지 로드될때 새로고침
	$(document).on("pageload",function(){
	  window.location.reload(true);
	});
	</script>
<?php 

$page_title='출금신청';
include_once('../_header_no.html');

?>

<?php include_once('../_balance_mb.php'); ?>
	<!-- App Capsule -->
    <div id="appCapsule">

		 <div class="section mb-3 p-1">

			<div class="section mt-2 text-center">
            <h1>Withdraw</h1>
           <!-- <h4>Create an account</h4>-->
        </div>

				<div class="section mb-5 p-2">
            <form name=mailinglist method=post action='#' >
				<input type="hidden" name="mode" value="input">
				<input type="hidden" name="agree" value="1">
				<input type="hidden" name="agree2" value="1">
                <div class="card">
                    <div class="card-body">
                        <div class="form-group boxed">
                            <div class="input-wrapper">
                                <label class="label" for="email1">USDT My Balance</label>
                                <input type="number" class="form-control" name="mb_chu" id="email1"  value='<?=$mb_chu?>' placeholder="0.00">
                                <i class="clear-input">
                                    <ion-icon name="close-circle"></ion-icon>
                                </i>
                            </div>
                        </div>
						
						
						
						<div class="form-group boxed">
                            <div class="input-wrapper"><br>
                                <label class="label" for="mb_name">Receiver USDT(TRC20) Wallet</label>
                                <input type="text" class="form-control" name="mb_wallet_usdt" id="mb_wallet_usdt" autocomplete="off"
                                    placeholder="USDT(TRC20) Wallet">
                                <i class="clear-input">
                                    <ion-icon name="close-circle"></ion-icon>
                                </i>
                            </div>
                        </div>
						
						<div class="form-group boxed">
                            <div class="input-wrapper"><br>
                                <label class="label" for="mb_name">Amount</label>
                                <input type="number" class="form-control" name="mb_wallet_edt" id="mb_wallet_edt" autocomplete="off"
                                    placeholder="0.00">
                                <i class="clear-input">
                                    <ion-icon name="close-circle"></ion-icon>
                                </i>
                            </div>
                        </div>
						
						
						<!-- <div class="form-group boxed">
                            <div class="input-wrapper">
								<label class="label" for="mb_name">국적</label>
                               <select name="mb_nation"  data-control="select"  class="form-control custom-select">
									<option value="">국적 선택</option>
									<option value="SouthKorea" 		<? if ($od_type== 'SouthKorea') 	echo 'selected'; ?>>한국</option>
									<option value="USA" 			<? if ($od_type== 'USA') 			echo 'selected'; ?>>USA</option>
									<option value="Philippines" 	<? if ($od_type== 'Philippines') 	echo 'selected'; ?>>Philippines</option>
									<option value="Canada" 			<? if ($od_type== 'Canada') 		echo 'selected'; ?>>Canada</option>
									<option value="China" 			<? if ($od_type== 'China') 			echo 'selected'; ?>>China</option>
									<option value="Japan" 			<? if ($od_type== 'Japan') 			echo 'selected'; ?>>Japan</option>
									<option value="Indonesia" 		<? if ($od_type== 'Indonesia') 		echo 'selected'; ?>>Indonesia</option>
									<option value="Vietnam" 		<? if ($od_type== 'Vietnam') 		echo 'selected'; ?>>Vietnam</option>
									<option value="Malaysia" 		<? if ($od_type== 'Malaysia') 		echo 'selected'; ?>>Malaysia</option>
								</select>
                            </div>
                        </div>

                        <div class="custom-control custom-checkbox ">
                            <div class="form-check"><br>
                                <input type="checkbox" class="form-check-input" id="customCheckb1">
                                <label class="form-check-label" for="customCheckb1">
                                    <a href="/app/_role1/" data-bs-toggle="modal" data-bs-target="#termsModal">회원가입 약관</a> 동의합니다.
                                    
                                </label>
                            </div>
                        </div>-->

                    </div>
                </div>
				
				

				<div style="height:20px;">&nbsp;</div>
				<!--<p>&nbsp;</p>-->
                <div class=" transparent">
                    <button type="submit" class="btn btn-primary btn-block btn-lg">Withdraw Now</button>
                </div>

            </form>
        </div>
				
				<div class="listview-title mt-0"></div>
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
				
				
		
		 <form name=mailinglist method=post action='#' >
			<input type="hidden" name="mode" value="input">
			<input type="hidden" name="mb_id" value="<?=$member[mb_id]?>">
			<input type="hidden" name="cs_level" value="<?=$My_Level?>">
			<input type="hidden" name="cs_level_bal" value="<?=$MY_ASST?>">
			
			<input type="hidden" name="cs_cash_bal" value="<?=$MY_CASH?>">
			<input type="hidden" name="cs_chul_cash" value="<?=$Chul_pnt?>">
			<input type="hidden" name="cs_chul_fee" value="<?=$cashs_fee?>">
			<input type="hidden" name="cs_chul_sum" value="<?=$total_cash?>"> 
			
			 <div class="section mb-1 p-2">	
				<div style="height:10px;">&nbsp;</div>
				<!--<p>&nbsp;</p>
				<div class=" transparent">
					<button type="submit" class="btn btn-primary btn-block btn-lg" onclick="return confirm('출금신청 요일 또는 출금 캐시포인트를 확인하세요!');">출금신청</button>
				</div>-->
			</div>
		</form>
    </div>
    <!-- * App Capsule -->
          
               
<?php 
	}
	include_once('../_footer_no.html'); 
?>