<?php
include_once('./_common.php');
if(!$lang) $lang='ko_KR';
//include_once('/lang/'.$lang.'.php');
if(!$member[mb_id]) goto_url('../bbs/login.php');	
include('./_balance_mb.php');

//$m_time = date("YmdH");
//if($m_time >= '2023070911' && $m_time < '2023070922')  alert('7월 9일 오전 11시 정각부터 오후 10시 정각까지 시스템 고도화 작업으로 회원 로그인을 차단중입니다.', './_notice.html');	

?>
<?php if (!defined("_INDEX_")) { ?>

<?php }  /*인덱스에서 사용하지 않음*/ ?>

<?php

if($_POST[mode]=="input"){		//회원가입	시작
		
		$mb_id=$member[mb_id];
		
		if($line1 > $MY_CASH && $line1 < 50 ) alert('Number exceeded!'); //숫자가 초과되었습니다.
		$rem_val = $line1 % 50; //나머지
		if($rem_val>0) alert('50단위 숫자로 입력하세요!'); //숫자가 초과되었습니다.
		
		$cs_asset_in = $line1 * 2.5;
		
		$bc_asset_in = $line1;
		
		//회원등록
		$cs_datetime = date("Y-m-d H:i:s", time());
		
		if($line1 <= $MY_CASH && $line1 >= 50 ) { 
			
			$key="cs_datetime,       mb_id,    cs_cash_out,    cs_mb_no,    cs_balance,    cs_memo ";
			$value="'$cs_datetime', '$mb_id', '$line1',        '$cs_mb_no', '$cs_balance',  '2.5x' ";
			$query1="insert into dmc_cash_out ($key) values ($value)";
			$result=sql_query($query1,false);
			if($result){ //성공시 
				
				$key="cs_datetime,       mb_id,    cs_asset_in,    cs_mb_no,    cs_balance,    cs_memo ";
				$value="'$cs_datetime', '$mb_id', '$cs_asset_in', '$cs_mb_no', '$cs_balance', '2.5x' ";
				$query1="insert into dm_asset_in ($key) values ($value)";
				$result=sql_query($query1,false);
				if($result){ // 성공시
					
				}
			} 
			
			
			
			//}

			//////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
			
			//* 추천따라 1G 15G
			
			//{
			$st_daten = $cs_datetime;
			// $cash_3x_basic 배정원금 발생
			
			// 회원 호출
			$MBC=sql_fetch("select mb_id, mb_chu from g5_member where mb_id = '$mb_id'");
			//$chu_up_id = $MBC[mb_chu];
			$chu_up_id = $mb_id;
			
			// 레벨 계산
			// $My_Level
			
			// 추천인 계산
			//$My_chu_num

			$k=1;
			$chu_step =1;
			do {

				$CHUP=sql_fetch("select mb_id, mb_chu from g5_member where mb_id = '$chu_up_id'");
				
				$chu_up_id = $CHUP[mb_chu];
				
				/*// (1) 레벨, 추천인수 가져오기 
				$Chu_lvl = floor($CHUP[mb_glevel]);
				$Chu_num = $CHUP[mb_chu_num];
				$Chu_sum = $CHUP[mb_mysum];
				*/
				
				
				
				$CRINm = sql_fetch("select SUM(cs_asset_in) as dd from dm_asset_in where mb_id = '$chu_up_id' ");
				$CRINCm = sql_fetch("select SUM(cs_asset_in) as dd from dm_asset_in_c10 where mb_id = '$chu_up_id' ");
				$CROTm = sql_fetch("select SUM(cs_asset_out) as dd from dm_asset_out where mb_id = '$chu_up_id' ");
				$MY_ASST = $CRINm[dd] + $CRINCm[dd] - $CROTm[dd];
				
				if($MY_ASST >= 3900 && $MY_ASST 	< 9900)  	{ $My_Level = 1; $Chul_pnt = 650;  $Chul_kum = 70000;  } else
				if($MY_ASST >= 9900 && $MY_ASST 	< 19900) 	{ $My_Level = 2; $Chul_pnt = 650;  $Chul_kum = 70000;  } else
				if($MY_ASST >= 19900 && $MY_ASST 	< 50000) 	{ $My_Level = 3; $Chul_pnt = 650;  $Chul_kum = 70000;  } else
				
				if($MY_ASST >= 50000 && $MY_ASST 	< 100000) 	{ $My_Level = 4; $Chul_pnt = 650;  $Chul_kum = 70000;  } else
				if($MY_ASST >= 100000 && $MY_ASST 	< 200000) 	{ $My_Level = 5; $Chul_pnt = 650;  $Chul_kum = 70000;  } else
				
				if($MY_ASST >= 200000 && $MY_ASST 	< 440000) 	{ $My_Level = 6; $Chul_pnt = 650;  $Chul_kum = 70000;  } else
				if($MY_ASST >= 440000 && $MY_ASST 	< 880000) 	{ $My_Level = 7; $Chul_pnt = 650;  $Chul_kum = 70000;  } else
				if($MY_ASST >= 880000 && $MY_ASST 	< 2640000) 	{ $My_Level = 8; $Chul_pnt = 650;  $Chul_kum = 70000;  } else
				if($MY_ASST >= 2640000  ) 					    { $My_Level = 9; $Chul_pnt = 650;  $Chul_kum = 70000;  } else
																{ $My_Level = 0; $weeky = 0; }
				
				/*
				// 레벨 계산
				if($MY_ASSTm >= 3800 && $MY_ASSTm 	< 11800)  		{ $My_Level = 1; $g01_rate = 0.03; $g15_rate = 0.01; $Chul_pnt = 650;  $Chul_kum = 70000;  } else
				if($MY_ASSTm >= 11800 && $MY_ASSTm 	< 34000) 		{ $My_Level = 2; $g01_rate = 0.03; $g15_rate = 0.01; $Chul_pnt = 650;  $Chul_kum = 70000;  } else
				if($MY_ASSTm >= 34000 && $MY_ASSTm 	< 106000) 		{ $My_Level = 3; $g01_rate = 0.03; $g15_rate = 0.01; $Chul_pnt = 650;  $Chul_kum = 70000;  } else
				
				if($MY_ASSTm >= 106000 && $MY_ASSTm 	< 280000) 	{ $My_Level = 4; $g01_rate = 0.04; $g15_rate = 0.015; $Chul_pnt = 650;  $Chul_kum = 70000;  } else
				if($MY_ASSTm >= 280000 && $MY_ASSTm 	< 640000) 	{ $My_Level = 5; $g01_rate = 0.04; $g15_rate = 0.015; $Chul_pnt = 650;  $Chul_kum = 70000;  } else
				
				if($MY_ASSTm >= 640000 && $MY_ASSTm 	< 1300000) 	{ $My_Level = 6; $g01_rate = 0.05; $g15_rate = 0.02; $Chul_pnt = 650;  $Chul_kum = 70000;  } else
				if($MY_ASSTm >= 1300000 && $MY_ASSTm 	< 2600000) 	{ $My_Level = 7; $g01_rate = 0.05; $g15_rate = 0.02; $Chul_pnt = 650;  $Chul_kum = 70000;  } else
				if($MY_ASSTm >= 2600000  ) 	                    	{ $My_Level = 8; $g01_rate = 0.05; $g15_rate = 0.02; $Chul_pnt = 650;  $Chul_kum = 70000;  } else
				{ $My_Levelm = 0; $weeky = 0; } */
				
				
				$CHU_CNT = sql_fetch("select count(mb_id) as cnt from g5_member where mb_chu = '$chu_up_id' ");
				$My_chu_num=$CHU_CNT[cnt];
				
							
				
				// 회원 호출
				$MBOD=sql_fetch("select sum(od_usd) as dd from dm_order where mb_id = '$chu_up_id' and od_ok = 'ok' ");
				if($MBOD[dd] >= 200) {
				
									
					// 1G 조건 				
					if(($chu_step == 1) && $My_chu_num >= 1) { //직추단계
						
						if($My_Level == 1 || $My_Level == 2) { $rm_rate = 0.02; } else						
						if($My_Level == 3 || $My_Level == 4) { $rm_rate = 0.025;  } else
  						if($My_Level >= 5 && $My_Level <= 8) { $rm_rate = 0.035;  } else
						if($My_Level == 9)     				 { $rm_rate = 0.03; }
						
					} else if(($chu_step >= 2 && $chu_step <= 3) && $My_chu_num >= 2) {   //2추천 2~3
						
						if($My_Level == 1 || $My_Level == 2) { $rm_rate = 0.015; } else						
						if($My_Level == 3 || $My_Level == 4) { $rm_rate = 0.02;  } else
  						if($My_Level >= 5 && $My_Level <= 8) { $rm_rate = 0.03;  } else
						if($My_Level == 9)     				 { $rm_rate = 0.025; }
												
					} else if(($chu_step >= 4 && $chu_step <= 5) && $My_chu_num >= 3) { // 3명 추천a 4~5 추천b 4~5
											
						if($My_Level == 1 || $My_Level == 2) { $rm_rate = 0.015; } else						
						if($My_Level == 3 || $My_Level == 4) { $rm_rate = 0.02;  } else
  						if($My_Level >= 5 && $My_Level <= 8) { $rm_rate = 0.03;  } else
						if($My_Level == 9)     				 { $rm_rate = 0.025; }
					
					} else if(($chu_step >= 6 && $chu_step <= 7) && $My_chu_num >= 3) { // 3명 추천a 4~5 추천b 6~7
					
						
						if($My_Level == 1 || $My_Level == 2) { $rm_rate = 0.012; } else						
						if($My_Level == 3 || $My_Level == 4) { $rm_rate = 0.015;  } else
  						if($My_Level >= 5 && $My_Level <= 8) { $rm_rate = 0.02;  } else
						if($My_Level == 9)     				 { $rm_rate = 0.01; }
					
					} else if(($chu_step >= 8 && $chu_step <= 10) && $My_chu_num >= 4) { // 4명 추천 8~10
					
						if($My_Level == 1 || $My_Level == 2) { $rm_rate = 0.012; } else						
						if($My_Level == 3 || $My_Level == 4) { $rm_rate = 0.015;  } else
  						if($My_Level >= 5 && $My_Level <= 8) { $rm_rate = 0.02;  } else
						if($My_Level == 9)     				 { $rm_rate = 0.01; }
					
					} else if(($chu_step >= 11 && $chu_step <= 15) && $My_chu_num >= 5) { // 5명 추천 11~15 
					
						
						if($My_Level == 1 || $My_Level == 2) { $rm_rate = 0.007; } else						
						if($My_Level == 3 || $My_Level == 4) { $rm_rate = 0.009;  } else
  						if($My_Level >= 5 && $My_Level <= 8) { $rm_rate = 0.01;  } else
						if($My_Level == 9)     				 { $rm_rate = 0.005; }
											
					} 
				
				} else {
					$rm_rate = 0;
				}
				/*else if($chu_up_id == 'daeho1' || $chu_up_id == 'daeho2'  || $chu_up_id == 'daeho3'  || $chu_up_id == 'daeho4' )  {
					$rm_rate = 0.03;
				} */
				/*
				if($chu_up_id == 'daeho4' || $chu_up_id == 'daeho3' || $chu_up_id == 'daeho2' || $chu_up_id == 'daeho1') { 
					$My_chu_num = 5; $My_Level = 9; $rm_rate = 0.01; 
					if ($chu_step == 1) { $rm_rate = 0.03; } else
					if ($chu_step >= 2 && $chu_step <=5)  { $rm_rate = 0.025; } else
					if ($chu_step >= 6 && $chu_step <=10) { $rm_rate = 0.01; } else
					if ($chu_step >= 11 && $chu_step <=15) { $rm_rate = 0.005; } 
				} 
				
				if($chu_up_id == 'cyc00700') { 
					$My_chu_num = 5;
					if ($chu_step == 1) 					{ $rm_rate = 0.035; } else
					if ($chu_step >= 2 && $chu_step <= 5)  	{ $rm_rate = 0.03;  } else
					if ($chu_step >= 6 && $chu_step <= 10) 	{ $rm_rate = 0.02;  } else
					if ($chu_step >= 11 && $chu_step <= 15) { $rm_rate = 0.01;  }
				}
				*/
				//$rm_rate=0.5;
				//$bc_asset_in=0;
				// 재투자재원(	$cash_3x_basic )을 $rm_rate 적용요율로 리더쉽보너스 원금 계산
				//$rm_rate = 0.015;
				if($chu_up_id ) {
					$rollup_b80 = $line1*$rm_rate*0.8;
					$rollup_b20 = $line1*$rm_rate*0.2;
					$rollup_100 = $rollup_b80 + $rollup_b20;
					//// 리더쉽보너스 배정
					//if($chu_up_id && $rollup_b80 > 0  && $chu_step <= 15 ) {							
						
						//리더쉽보너스 메타캐시 80
						/*
						$key="cs_datetime,       mb_id,        cs_cash_in,     cs_shop_in,      cs_mb_no,     cs_balance,      bmb_id,     cs_od_no,    cs_memo ";
						$value="'$cs_datetime',  '$chu_up_id', '$rollup_b80',  '$rollup_b20',  '$cs_mb_no',  '$day_hap_cred', '$mb_id', '$chu_step', '2x' ";
						$query1="insert into dmc_cashop_in_cb ($key) values ($value)";
						$result=sql_query($query1,false); */
						
						$key="cs_datetime,       mb_id,       cs_cash_in,	   cs_shop_in,	  cs_daily_in,	bmb_id,	   cs_balance,	cs_rate,	cs_memo,  cs_od_no,    cs_mb_no  ";
						$value="'$cs_datetime', '$chu_up_id', '$rollup_b80',  '$rollup_b20',  '$rollup_100',     '$mb_id',  '$My_Level', '$rm_rate', 'rup',    '$chu_step', '$My_chu_num'  "; 
						$query1="insert into dmc_cashop_in_cb ($key) values ($value)";
						$result=sql_query($query1,false);
						if(!$result){
							//alert($LANB[ADM_MSG03], $g4[pathm]); //올바른 방법으로
						} 
						
						/*
						//리더쉽보너스 쇼핑캐시 20
						$key="cs_datetime,      mb_id,          cs_shop_in,      cs_mb_no,    cs_balance,          bmb_id,     cs_od_no,      cs_memo ";
						$value="'$st_daten',    '$chu_up_id', '$rollup_basic_20',  '$cs_mb_no',  '$day_hap_cred', '$mb_id', '$chu_step',  '' ";
						$query1="insert into dm_shop_in_cb ($key) values ($value)";
						$result=sql_query($query1,false);

						////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
						
						/*
						// 추천매칭 = 리더쉽 80%캐시의 레벨별 배당율
						// 추천인 찾기
						$CHUM=sql_fetch("select mb_id, mb_mysum, mb_glevel from g5_member where mb_id = '$CHUP[mb_chu]' ");						
						$chum_id = $CHUM[mb_id];
						$chum_sum = $CHUM[mb_mysum];
						
						// 레벨별 배당
						$mb_glvl = floor($CHUM[mb_glevel]);
						
						if($mb_glvl == 1) 									{ $lv_rate=0.05; } else 
						if($mb_glvl == 2 || $mb_glvl == 3) 					{ $lv_rate=0.1; } else 
						if($mb_glvl == 4 || $mb_glvl == 5 || $mb_glvl == 6) { $lv_rate=0.15; } else 
						if($mb_glvl == 7 || $mb_glvl == 8 || $mb_glvl == 9) { $lv_rate=0.2; }  
						
						$chum_cash80 = $rollup_basic_80 * $lv_rate * 0.8;
						$chum_shop20 = $rollup_basic_80 * $lv_rate * 0.2;
						
						if($chum_id && $chum_sum > 0) { 
							// 추천매칭 캐시 80
							$key="cs_datetime,       mb_id,      cs_cash_in,     cs_mb_no,     cs_balance,         bmb_id,       cs_od_no,  cs_memo ";
							$value="'$st_daten',    '$chum_id', '$chum_cash80',  '$cs_mb_no',  '$rollup_basic_80', '$chu_up_id', '$chu_step', '' ";
							$query1="insert into dm_cash_in_cm ($key) values ($value)";
							$result=sql_query($query1,false);
						
							// 추천매칭 쇼핑 20
							$key="cs_datetime,       mb_id,     cs_shop_in,      cs_mb_no,     cs_balance,         bmb_id,         cs_od_no,   cs_memo ";
							$value="'$st_daten',    '$chum_id', '$chum_shop20',  '$cs_mb_no',  '$rollup_basic_80', '$chu_up_id', '$chu_step',  '' ";
							$query1="insert into dm_shop_in_cm ($key) values ($value)";
							$result=sql_query($query1,false);
						}	*/
					
						////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
					
					//}
				}						
				
				$k++;
				//추천 단계		
				$chu_step++;
				//$lv_cnt--;
				$My_Level=0;
				//$chu_step=0;
				$My_chu_num=0;
				if($chu_up_id=='cyc00700') $chu_step=100;
			
			} while($chu_step < 16);
			
			//*/
		}	
		


		/////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////	
			
		
		alert('Processed successfully!', '/app/'); // 회원등록 실패

} else {
	
?> 

<?php 
	$page_title = '2배 Up 전환하기';
	include('_header_no.html'); 
	//include('_header_body_no2.html'); 
?>
	<!--begin::Content wrapper-->
	<div class="d-flex flex-column flex-column-fluid">
	<!--begin::Toolbar-->
					
		<script src="https://code.jquery.com/jquery-3.4.1.min.js"
        integrity="sha256-CSXorXvZcTkaix6Yvo6HppcZGetbYMGWSFlBw8HfCJo="
        crossorigin="anonymous"></script>
						<!--begin::Content wrapper-->
						<div class="d-flex flex-column flex-column-fluid">
							<!--begin::Toolbar-->
							<div id="kt_app_toolbar" class="app-toolbar py-3 py-lg-6">
								<!--begin::Toolbar container-->
								<div id="kt_app_toolbar_container" class="app-container container-fluid d-flex flex-stack">
									<!--begin::Page title-->
									<div class="page-title d-flex flex-column justify-content-center flex-wrap me-3">
										<!--begin::Title-->
										<h1 class="page-heading d-flex text-dark fw-bold fs-3 flex-column justify-content-center my-0"><?php echo $page_title;?></h1>
										<!--end::Title-->
										
									</div>
									<!--end::Page title-->
									<!--begin::Actions-->
									<div class="d-flex align-items-center gap-2 gap-lg-3">
										<!--begin::Secondary button- ->
										<a href="#" class="btn btn-sm fw-bold bg-body btn-color-gray-700 btn-active-color-primary" data-bs-toggle="modal" data-bs-target="#kt_modal_create_app">Rollover</a>
										<!--end::Secondary button-->
										<!--begin::Primary button- ->
										<a href="#" class="btn btn-sm fw-bold btn-primary" data-bs-toggle="modal" data-bs-target="#kt_modal_new_target">Add Target</a>
										<!--end::Primary button-->
									</div>
									<!--end::Actions-->
								</div>
								<!--end::Toolbar container-->
							</div>
							<!--end::Toolbar-->
							
							<!--begin::Toolbar-->
							<div id="kt_app_toolbar" class="app-toolbar py-3 py-lg-6">
								<!--begin::Toolbar container-->
								<div id="kt_app_toolbar_container" class="app-container container-fluid d-flex flex-stack">
									
									
								</div>
								<!--end::Toolbar container-->
							</div>
							<!--end::Toolbar-->
							
							<!--begin::Content-->
							<div id="kt_app_content" class="app-content flex-column-fluid">
								<!--begin::Content container-->
								<div id="kt_app_content_container" class="app-container container-fluid">
									<!--begin::Row
									<div class="row g-5 g-xl-10 mb-1 mb-xl-10">-->
									<?php 
										$CAIN = sql_fetch("select SUM(cs_cash_in) as dd from dmc_cashop_in where mb_id = '$member[mb_id]'  ");
										$CAINcb = sql_fetch("select SUM(cs_cash_in) as dd from dmc_cashop_in_cb where mb_id = '$member[mb_id]' ");
										$CAOT = sql_fetch("select SUM(cs_cash_out) as dd from dmc_cash_out where mb_id = '$member[mb_id]' ");
										$MY_CASH = $CAIN[dd] + $CAINcb[dd] - $CAOT[dd];
										
										$MY_CASHs=$MY_CASH - floor($MY_CASH);								
										$MY_CASHn=$MY_CASHs*100;
										
										$AB_mycachs = $MY_CASH % 50; //나머지
										$AB_mycach = $MY_CASH - $AB_mycachs;
									?>
									<form name=mailinglist method=post action='#' >
											<input type="hidden" name="mode" value="input">
										<table align=center>
											<tr>
												<tr>
													<td colspan=4><br /> <br /> <br /> <br />
													<p  align=center><b> DW 50 Cash 이상 자산전환이 가능합니다. </b></a>
													<br />  <br /> 
													
													</td>
													
												</tr>
												
												<td align=center colspan=4>
													DW Cash &nbsp;&nbsp;&nbsp;
													<font size=7 color=#6236ff><?=number_format(floor($MY_CASH))?></font><font size=5>.<?=number_format(floor($MY_CASHn))?></font> 
												</td>
												
											</tr>
											<!--<tr>
												<td colspan=4>&nbsp; </td>
												
											</tr>-->

											
											<tr>
												<td colspan=4>
													<div class="form-group boxed">
														<div class="input-wrapper">
															<input type="text" name="line1" readonly value="0" class="line form-control" id="text4b" value="<?=$line1?>"  max=<?=$MY_CASH?>>
															<i class="clear-input">
																<ion-icon name="close-circle"></ion-icon>
															</i>
														</div>
													</div>
												</td>	
												<!--<input type="number" name="line1"  value="0" class="line form-control form-control- form-control-solid" style="font-size:18px;" value="<?=$line1?>" max=<?=$MY_CASH?>>
												 type="text" max="5" -->
											</tr>
											
											<tr>
												<td>&nbsp; </td>
												
											</tr>
											
											<tr>
												 <td><button id="btn_add" a href="#add_one" class="btn btn-lg btn-outline btn-outline-dashed btn-outline-primary  btn-active-light-primary">50</button></td>
												 <td><button id="btn_add2" a href="#add_one" class="btn btn-lg btn-outline btn-outline-dashed btn-outline-primary  btn-active-light-info">100</button></td>
												 <td><button id="btn_add3" a href="#add_one" class="btn btn-lg btn-outline btn-outline-dashed btn-outline-primary  btn-active-light-success">500</button></td>
												 <td><button id="btn_add4" a href="#add_one" class="btn btn-lg btn-outline btn-outline-dashed btn-outline-primary  btn-active-light-danger">1000</button></td>
											</tr>
											<tr>
												<td>&nbsp; </td>
												
											</tr>
											
											<tr>
												<td colspan=4>
												 
												<div class="d-grid mb-10">
													<button type="submit" class="btn btn-danger btn-lg btn-block">2.5배 UP 전환하기</button>
												
													<!--<button type="submit" id="kt_sign_up_submit" class="btn btn-lg btn-primary">
														begin::Indicator label- ->
														<span class="indicator-label">Submit</span>
														<!--end::Indicator label-->
														<!--begin::Indicator progress- ->
														<span class="indicator-progress">Please wait...
														<span class="spinner-border spinner-border-sm align-middle ms-2"></span></span>
														<!--end::Indicator progress
													</button>-->
												</div>
												<!--end::Submit button-->
											</form>	
	
										</div>
										<!--end::Col--></td>
												
											</tr>
										 </table>

										<!--<button id="btn_add5" a href="#add_one">5000</button>--><br>
										

										<script>
										$('#btn_add').click(function(evt) {
											$('.line').each(function(idx, ele) {
												$(ele).val(parseInt($(ele).val())+50);
											});
											evt.preventDefault();
										});
										$('#btn_add2').click(function(evt) {
											$('.line').each(function(idx, ele) {
												$(ele).val(parseInt($(ele).val())+100);
											});
											evt.preventDefault();
										});
										$('#btn_add3').click(function(evt) {
											$('.line').each(function(idx, ele) {
												$(ele).val(parseInt($(ele).val())+500);
											});
											evt.preventDefault();
										});
										$('#btn_add4').click(function(evt) {
											$('.line').each(function(idx, ele) {
												$(ele).val(parseInt($(ele).val())+1000);
											});
											evt.preventDefault();
										});
										$('#btn_add5').click(function(evt) {
											$('.line').each(function(idx, ele) {
												$(ele).val(parseInt($(ele).val())+5000);
											});
											evt.preventDefault();
										});
										</script>
																				

										
										
						
						
									</div>
									<!--end::Row-->

								</div>
								<!--end::Content container-->
							</div>
							
							
							
							
						</div>
						<!--end::Content wrapper-->
										</div>
										<!--end::Content-->
									</div>
									<!--end::Basic info-->
									
									
														
													
												
												<!--end::Body-->
											</div>
											<!--end::LIst widget 26-->
										</div>
										<!--end::Col-->
									</div>
									<!--end::Row-->

								</div>
								<!--end::Content container-->
							</div>
							<!--end::Content-->
						</div>
						<!--end::Content wrapper-->
						
						<!--end::Input group=--><!--begin::Submit button-->
																		
<?php 
	}
	include('_footer_no.html'); 
?>
								