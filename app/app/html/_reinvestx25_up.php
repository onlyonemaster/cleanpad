<?php
include_once('./_common.php');
if(!$member[mb_id]) goto_url('../bbs/login.php');

	$CAINa  = sql_fetch("select SUM(cs_cash_in) as dd from dmc_cashop_in    where mb_id = '$mb_id' ");
	$CAINba = sql_fetch("select SUM(cs_cash_in) as dd from dmc_cashop_in_cb where mb_id = '$mb_id' ");
	$CAOTa  = sql_fetch("select SUM(cs_cash_out) as dd from dmc_cash_out    where mb_id = '$mb_id' ");
	$MY_CASHa = $CAINa[dd] + $CAINba[dd] - $CAOTa[dd];
	
	
	if($line1 > $MY_CASHa && $line1 < 50 ) alert('Number exceeded!'); //숫자가 초과되었습니다.
	$rem_val = $line1 % 50; //나머지
	if($rem_val>0) alert('50단위 숫자로 입력하세요!'); //숫자가 초과되었습니다.
	
	$cs_asset_in = $line1 * 2.5;
	
	$bc_asset_in = $line1;
	
	//회원등록
	$cs_datetime = date("Y-m-d H:i:s", time());
	
	if($line1 <= $MY_CASHa && $line1 >= 50 ) { 
		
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
		
		alert('Processed successfully!', '/app/'); 
	} else {	
	


	/////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////	

	alert('금액을 확인하세요.'); 
	
	}