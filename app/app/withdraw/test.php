<?php include_once('_common.php'); 
if(!$member[mb_id]) goto_url('/bbs/login.php');
if($member[mb_level]==10) goto_url('/Admin/');

if($_POST[mode]=="input"){		//회원가입	시작
	
		
		//if($member[mb_id]<>'nary30') {
			
			//$yoil = date('w', strtotime($too_datetime));
			//if($yoil <> 5) alert('출금신청 신청일시는 매주 금요일입니다. ');

			//if($cs_chul_cash > $MY_CASH) alert('출금신청캐시가 부족합니다.');
		//}
		
		//if($od_type == "USDT") { $od_usd = $od_pack * 366; $od_won = ''; } else { $od_won = $od_pack * 440000; $od_usd = ''; }
		//if($od_type == "USDT") { $od_usd = $od_pack * 366; $od_won = ''; } else { $od_won = $od_pack * 440000; $od_usd = ''; $od_type = "WON"; }
		
		$too_datetime = date("Y-m-d H:i:s", time());
		
		$yoil = date('w', strtotime($too_datetime));
		if($yoil == 6 || $yoil == 0) alert('출금신청은 월요일 ~ 금요일, 오전 9시 ~ 오후 6시까지 가능합니다.');
		
		$m_time = date("H");
		if($m_time<'09' || $m_time>'18') alert('출금신청은 월요일 ~ 금요일, 오전 9시 ~ 오후 6시까지 가능합니다.');
		
		
		//회원등록
		
		if($chul_kum > $mb_bal || $chul_kum < 100000) alert('출금신청 금액을 확인하세요.');

	
	if($mb_id && $chul_kum>0){		
		$key="mb_id,       sd_datetime,      sd_kum";
		$value="'$mb_id', '$too_datetime',  '$chul_kum' ";
		$query="insert into app_withdraw ($key) values ($value)";
		$result=sql_query($query,false);
		if($result){ //성공시 
			alert('출금신청이 완료되었습니다!'); // 회원등록 실패	
		} 
			
	}

	
	alert('출금신청 금액을 확인하세요!'); // 회원등록 실패

} else {
?>
	<script>
	//페이지 로드될때 새로고침
	$(document).on("pageload",function(){
	  window.location.reload(true);
	});
	</script>
<?php 

$page_title=$config[cf_title];
include_once('../_header_no.html');

?>

<?php 
	
	$m_time = date("H");
	//include_once('../_balance_mb.php'); 
?>
	<!-- App Capsule -->
    <div id="appCapsule">

		 <div class="section mb-3 p-0">

			<div class="section mt-2 text-center">
            <h2>출금신청 <?=$m_time?></h2>
			<!-- <h4>Create an account</h4>-->
		   
			</div>
		
			<div class="section mt-1 p-1">
            <div class="section-title"></div>
            <div class="card">

                <div class="table-responsive">
                    <table class="table">
                        <tbody>
                            <tr>
                                <td scope="row">&nbsp; 수익합계</th>
                                <td class="text-end text-"><?=number_format($Dly[sm]+$Chu[sm])?></td>
                            </tr>
                            <tr>
                                <td scope="row">&nbsp; 출금합계</th>
                                <td class="text-end text-"><?=number_format($CHUL[sm])?></td>
                            </tr>
                            
							<tr>
                                <td scope="row">&nbsp; 48시간내 출금가능</th>
                                <td class="text-end text-"><?=number_format($Chu_to[sm])?></td>
                            </tr>
							<tr>
                                <td scope="row" class="text text-primary">&nbsp; 현재 잔액</th>
                                <td class="text-end text-primary"><?=number_format($MyVal)?></td>
                            </tr>
							
                        </tbody>
                    </table>
                </div>

            </div>
        </div>
		
		<div class="section mt-2 text-center">
           <div class="alert alert-outline-primary mb-1" role="alert">
				출금 신청 최저 금액은 100,000원 입니다!
			</div>
		   
		</div>
			

		<div class="section mb-0 p-1">
            <form name=mailinglist method=post action='#' >
				<input type="hidden" name="mode" value="input">
				<input type="hidden" name="mb_id" value="<?=$member[mb_id]?>">
				<!--<input type="hidden" name="mb_bal" value="<?=$MyVal?>">-->
                <div class="card">
                    <div class="card-body">
                        <!--<div class="form-group boxed">
                            <div class="input-wrapper">
                                <label class="label" for="email1">현재잔액</label>
                                <input type="number" class="form-control" readonly name="mb_bal" id="email1"  value='<?=$MyVal?>' placeholder="0">
                                <i class="clear-input">
                                    <ion-icon name="close-circle"></ion-icon>
                                </i>
                            </div>
                        </div>-->

						
						<!--<div class="form-group boxed">
                            <div class="input-wrapper">
                                <label class="label" for="mb_name">출금신청 금액 test</label>
                                <input type="text" class="form-control" id="amount11" name="chul_kum"  autocomplete="off"
                                    placeholder="0" style="text-align:right">
                                <i class="clear-input">
                                    <ion-icon name="close-circle"></ion-icon>
                                </i>
                            </div>
                        </div>-->
						
						<div class="col-sm-3 mb-1 mb-sm-0" style="text-align: left;"><b style="font-size: small;">출금 신청 <font size=1>(10만원 이상)</font></b>
							<input type="text" id="amount1" class="form-control" name="chul_kum"  style="text-align:right" value="0"   style="font-size: small;">
						</div>
						
						
						<div class="col-sm-3 mb-1 mb-sm-0" style="text-align: left;"><b style="font-size: small;">출금액 <font size=1>(3% 차감)</font></b>
							<input type="text" id="totalprice1" class="form-control" style="text-align:right" placeholder="자동 계산" disabled  style="font-size: small;">
						</div>
						
						<div class="form-group boxed">
                            <div class="input-wrapper">
                                <font size=2><p align=center>(평일) 월요일 부터 금요일까지</font><br>
								<font size=2>오전 9시부터 오후6시까지 신청</font><br>
								<font size=3>출금 수수료 <?=$config[cf_1]?>% 차감</p></font>
                                
                            </div>
                        </div>

                    </div>
                </div>

		<script>
    // 입력 값 가져오기
    var inputB1 = document.getElementById('amount1');
    var inputD1 = document.getElementById('totalprice1');

    // 값 변경 이벤트 감지
    function updateResult1() {
        var valueB1 = parseFloat(inputB1.value);

        var result1 = valueB1;
        
		if (isNaN(result1)) { // 값이 없어서 NaN값이 나올 경우

			 result1 = 0;

			} 

        inputD1.value = result1 - (result1 * 0.03);
    }

    inputB1.addEventListener('input', updateResult1);
</script>
				
				

				<div style="height:20px;">&nbsp;</div>
                <div class=" transparent">
                    <button type="submit" class="btn btn-primary btn-block btn-">출금신청하기</button>
                </div>

            </form>
        </div>
			
		<?php
			$ODM=sql_fetch("select * from $mine5 where mb_id = '$member[mb_id]' and od_ok = '' ");
			if($ODM[mb_id]) {
		?>
		
		<div class="section mt-0 mb-0">
            <div class="section-title">출금 신청 중</div>
            <div class="card">

                <div class="table-responsive">
                    <table class="table bg-secondary">
                       
                            <tr>
                                <td scope="col" class="text-center">일자</th>
								<th scope="col" class="text-center">금액</th>
                                <th scope="col" class="text-center">비고</th>
                            </tr>
                        
                        <tbody>
						<?php	
							$sql = sql_query("select * from $mine5 where mb_id = '$member[mb_id]' and od_ok = '' order by sd_datetime desc");	
							for ($i=0; $datan=sql_fetch_array($sql); $i++) { 

						?>
			
								<tr class="fw-semibold fs-6 text-gray-500 text-center">
									<td scope="row"><?=substr($datan[sd_datetime],2,8)?></td>															
									
									<td class="text-right"><?=number_format($datan[sd_kum])?></td>
									<td class="text-right"><a href='./_with_delete.php?sd_no=<?=$datan[sd_no]?>'><font color=white><ion-icon name="close-circle-outline"></ion-icon></font></a></td>
									
								</tr>
							<?  } ?>													
							</tbody>
                        </tbody>
                    </table>
                </div>

            </div>
        </div>
		<?php } ?>		
		
			
		 
				
			</div>
		
    </div>
    <!-- * App Capsule -->
          
               
<?php 
	}
	include_once('../_footer_no.html'); 
?>