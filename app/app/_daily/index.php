<?php include_once('_common.php'); 
if(!$member[mb_id]) goto_url('/bbs/login.php');
if($member[mb_level]==10) goto_url('/Admin/');

$page_title='회원정보';
include_once('../_header_no.html');
?>

<?php

$m_time = date("YmdH");
if($m_time >= '2023070911' && $m_time < '2023070922')  alert('7월 9일 오전 11시 정각부터 오후 10시 정각까지 시스템 고도화 작업으로 회원 로그인을 차단중입니다.', './_notice.html');	

?>
<?php if (!defined("_INDEX_")) {  /*인덱스에서 사용하지 않음*/ ?>

<?php }  /*인덱스에서 사용하지 않음*/ ?>
 <?php

	$too_date = date("Y-m-d", time());
	
	$SRD=sql_fetch("select * from dm_daily where mb_id='$member[mb_id]' and cs_date = '$too_date' and cs_ok = 'ok' ");
	if($SRD[mb_id]) alert('already done!'); 
	
	$TOD=sql_fetch("select * from dm_daily where mb_id='$member[mb_id]' and cs_date = '$too_date' and cs_ok = '' ");
	
	if($TOD[cs_daily] && $TOD[cs_ok]=='') { 

		$mb_id=$member[mb_id];
		
		$too_date = date("Y-m-d", time());
		$TOD=sql_fetch("select * from dm_daily where mb_id='$member[mb_id]' and cs_date = '$too_date' ");
				
		$cs_cash_in = $TOD[cs_daily] * 0.8;
		$cs_shop_in = $TOD[cs_daily] * 0.2;
		$cs_asset_out = $TOD[cs_daily];
		
		//회원등록
		$cs_datetime = date("Y-m-d H:i:s", time());
		
		$key="cs_datetime,       mb_id,     cs_cash_in  ";
		$value="'$cs_datetime', '$mb_id', '$cs_cash_in'  ";
		$query1="insert into dm_cash_in ($key) values ($value)";
		$result=sql_query($query1,false);
		if(!$result){
			//alert($LANB[ADM_MSG03], $g4[pathm]); //올바른 방법으로
		} 
		
		
		
		$key="cs_datetime,       mb_id,    cs_shop_in,    cs_mb_no,    cs_balance,    bmb_id ";
		$value="'$cs_datetime', '$mb_id', '$cs_shop_in', '$cs_mb_no', '$cs_balance', '$bmb_id' ";
		$query1="insert into dm_shop_in ($key) values ($value)";
		$result=sql_query($query1,false);
		if(!$result){
			//alert($LANB[ADM_MSG03], $g4[pathm]); //올바른 방법으로
		} 
		
		$key="cs_datetime,       mb_id,     cs_asset_out,    cs_mb_no,    cs_balance,    bmb_id ";
		$value="'$cs_datetime', '$mb_id', '$cs_asset_out',        '$cs_mb_no', '$cs_balance', '$bmb_id' ";
		$query1="insert into dm_asset_out ($key) values ($value)";
		$result=sql_query($query1,false);
		if(!$result){
			//alert($LANB[ADM_MSG03], $g4[pathm]); //올바른 방법으로
		}
		
		/*
		if($cs_cash_in > 0) { // 캐시인 추천인 10% 업	
						
			$sql1 = sql_query("select mb_id, mb_mysum from g5_member where mb_id = '$member[mb_chu]' "); //limit $from_record, $rows
			for ($i=0; $datam=sql_fetch_array($sql1); $i++) { 
				
				$credit_chu = $cs_cash_in * 0.1;
				if($datam[mb_mysum] > 0) {
				
					// 캐시인 80
					$key="cs_datetime,       mb_id,            cs_credit_in,    bmb_id,   cs_balance,      cs_od_no ";
					$value="'$cs_datetime',  '$datam[mb_id]', '$credit_chu',  '$mb_id',  '$cs_cash_in',  '$datan[od_no]' ";
					$query1="insert into dm_cash_in_c10 ($key) values ($value)";
					$result=sql_query($query1,false);
				
				}

			}	
		}
		*/
		
		
		
		/*
		
		// 20단계 롤업
		// Reinvest 재투자 발생시 롤업(리더쉽 ~ 20대) 및 매칭(5%~20%)
		if($TOD[cs_daily] > 0) {
			
			$st_daten=$cs_datetime;
			$cash_3x_basic = $TOD[cs_daily]*0.8;			
			
			// Reinvest 재투자 발생시 롤업(리더쉽 : 추천라인 1대 ~ 20대) 및 매칭(5%~20%)					
			//////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////롤업 매칭 시작  
			
			//추천인 추적(레벨+추천인수) 조건에 따른 반복문 루틴 설정
			// 1. 추천업라인 20단계 투어 					
			// 				(1) 레벨, 추천인수 가져오기 
			//				(2) 조건에 따라 리더쉽보너스(롤업) 지급		
			
			// $cash_3x_basic 배정원금 발생
			$MBC=sql_fetch("select mb_id, mb_chu from g5_member where mb_id = '$TOD[mb_id]'");
			$chu_up_id = $MBC[mb_chu];

			$k=1;
			$chu_step =1;
			do {

				$CHUP=sql_fetch("select mb_id, mb_chu, mb_glevel, mb_chu_num from g5_member where mb_id = '$chu_up_id'");
				
				// (1) 레벨, 추천인수 가져오기 
				$Chu_lvl = floor($CHUP[mb_glevel]);
				$Chu_num = $CHUP[mb_chu_num];
				
				
				// 2.5% : 1~4레벨 & 8레벨  // 3% : 5, 6, 7레벨   // 2% : 9레벨
				if($chu_step ==1) {
					
					if(($Chu_lvl ==1 && $Chu_num >=1) || ($Chu_lvl ==2 && $Chu_num >=1) || ($Chu_lvl ==3  && $Chu_num >=1) || ($Chu_lvl ==4  && $Chu_num >=1) || ($Chu_lvl ==8  && $Chu_num >=1)) { $rm_rate = 0.025; } else 
					if(($Chu_lvl ==5 && $Chu_num >=1) || ($Chu_lvl ==6 && $Chu_num >=1) || ($Chu_lvl ==7  && $Chu_num >=1))  { $rm_rate = 0.03;  } else 							
					if($Chu_lvl ==9 && $Chu_num >=1) { $rm_rate = 0.02;  }
					
				} else if($chu_step == 2) {
					
					if(($Chu_lvl ==2 && $Chu_num >=1) || ($Chu_lvl ==3  && $Chu_num >=1) || ($Chu_lvl ==4  && $Chu_num >=1) || ($Chu_lvl ==8  && $Chu_num >=1)) { $rm_rate = 0.025; } else 
					if(($Chu_lvl ==5 && $Chu_num >=1) || ($Chu_lvl ==6 && $Chu_num >=1) || ($Chu_lvl ==7  && $Chu_num >=1))  { $rm_rate = 0.03;  } else 							
					if($Chu_lvl ==9 && $Chu_num >=1) { $rm_rate = 0.02;  }	
					
				} else if($chu_step == 3) {
					
					if(($Chu_lvl ==3  && $Chu_num >=2) || ($Chu_lvl ==4  && $Chu_num >=2) || ($Chu_lvl ==8  && $Chu_num >=1)) { $rm_rate = 0.025; } else 
					if(($Chu_lvl ==5 && $Chu_num >=2) || ($Chu_lvl ==6 && $Chu_num >=2) || ($Chu_lvl ==7  && $Chu_num >=1))  { $rm_rate = 0.03;  } else 							
					if($Chu_lvl ==9 && $Chu_num >=2) { $rm_rate = 0.02;  }	
					
				} else if($chu_step == 4) {
					
					if(($Chu_lvl ==4  && $Chu_num >=2) || ($Chu_lvl ==6 && $Chu_num >=3) || ($Chu_lvl ==7  && $Chu_num >=2)) { $rm_rate = 0.025; } else //ok
					if($Chu_lvl ==5 && $Chu_num >=2)  { $rm_rate = 0.03;  } else
					if($Chu_lvl ==8 && $Chu_num >=2)  { $rm_rate = 0.02;  } else 	
					if($Chu_lvl ==9 && $Chu_num >=2)  { $rm_rate = 0.015;  }	
					
				} else if($chu_step == 5) {
					
					if(($Chu_lvl ==4  && $Chu_num >=3) || ($Chu_lvl ==6 && $Chu_num >=3) || ($Chu_lvl ==7  && $Chu_num >=2)) { $rm_rate = 0.025; } else //ok
					if($Chu_lvl ==5 && $Chu_num >=3)  { $rm_rate = 0.03;  } else
					if($Chu_lvl ==8 && $Chu_num >=2)  { $rm_rate = 0.02;  } else 	
					if($Chu_lvl ==9 && $Chu_num >=3)  { $rm_rate = 0.015;  }
				
				} else if($chu_step == 6) {
					
					if(($Chu_lvl ==6 && $Chu_num >=3) || ($Chu_lvl ==7  && $Chu_num >=2)) { $rm_rate = 0.025; } else //ok
					if($Chu_lvl ==8 && $Chu_num >=2)  { $rm_rate = 0.02;  } else 	
					if($Chu_lvl ==9 && $Chu_num >=3)  { $rm_rate = 0.015;  }
				
				} else if($chu_step == 7) {	
				
					if(($Chu_lvl ==6 && $Chu_num >=4) || ($Chu_lvl ==7  && $Chu_num >=3)) { $rm_rate = 0.02; } else //ok
					if($Chu_lvl ==8 && $Chu_num >=3)  { $rm_rate = 0.01;  } else 	
					if($Chu_lvl ==9 && $Chu_num >=4)  { $rm_rate = 0.01;  }
				
				} else if($chu_step == 8) {
					
					if(($Chu_lvl ==6 && $Chu_num >=4) || ($Chu_lvl ==7  && $Chu_num >=3)) { $rm_rate = 0.02; } else //ok
					if($Chu_lvl ==8 && $Chu_num >=3)  { $rm_rate = 0.01; } else 	
					if($Chu_lvl ==9 && $Chu_num >=4)  { $rm_rate = 0.01; }
					
				} else if($chu_step == 9) {
					
					
					if(($Chu_lvl ==6 && $Chu_num >=5) || ($Chu_lvl ==7  && $Chu_num >=3)) { $rm_rate = 0.02; } else //ok
					if($Chu_lvl ==8 && $Chu_num >=4)  { $rm_rate = 0.01; } else 	
					if($Chu_lvl ==9 && $Chu_num >=5)  { $rm_rate = 0.01; }
					
				} else if($chu_step == 10) {
					
					if($Chu_lvl ==6 && $Chu_num >=5)  { $rm_rate = 0.02; } else //ok
					if($Chu_lvl ==7 && $Chu_num >=4)  { $rm_rate = 0.01; } else 
					if($Chu_lvl ==8 && $Chu_num >=4)  { $rm_rate = 0.005; } else 	
					if($Chu_lvl ==9 && $Chu_num >=5)  { $rm_rate = 0.01; }
				
				} else if($chu_step == 11) {
					
					if($Chu_lvl ==7 && $Chu_num >=4)  { $rm_rate = 0.01; } else 
					if($Chu_lvl ==8 && $Chu_num >=5)  { $rm_rate = 0.005; } else 	
					if($Chu_lvl ==9 && $Chu_num >=6)  { $rm_rate = 0.01; }
				
				
				} else if($chu_step == 12) {	
				
					if($Chu_lvl ==7 && $Chu_num >=4)  { $rm_rate = 0.01; } else 
					if($Chu_lvl ==8 && $Chu_num >=5)  { $rm_rate = 0.005; } else 	
					if($Chu_lvl ==9 && $Chu_num >=6)  { $rm_rate = 0.01; }
				
				} else if($chu_step == 13) {
					
					if($Chu_lvl ==7 && $Chu_num >=5)  { $rm_rate = 0.005; } else 
					if($Chu_lvl ==8 && $Chu_num >=6)  { $rm_rate = 0.005; } else 	
					if($Chu_lvl ==9 && $Chu_num >=7)  { $rm_rate = 0.01; }
					
				} else if($chu_step == 14) {
					
					if($Chu_lvl ==7 && $Chu_num >=5)  { $rm_rate = 0.005; } else 
					if($Chu_lvl ==8 && $Chu_num >=6)  { $rm_rate = 0.005; } else 	
					if($Chu_lvl ==9 && $Chu_num >=7)  { $rm_rate = 0.01; }
					
				} else if($chu_step == 15) {
					
					if($Chu_lvl ==7 && $Chu_num >=5)  { $rm_rate = 0.005; } else 
					if($Chu_lvl ==8 && $Chu_num >=7)  { $rm_rate = 0.005; } else 	
					if($Chu_lvl ==9 && $Chu_num >=8)  { $rm_rate = 0.01; }
				
				} else if($chu_step == 16) {
					
					if($Chu_lvl ==8 && $Chu_num >=7)  { $rm_rate = 0.005; } else 	
					if($Chu_lvl ==9 && $Chu_num >=8)  { $rm_rate = 0.005; }
				
				} else if($chu_step == 17) {

					if($Chu_lvl ==8 && $Chu_num >=8)  { $rm_rate = 0.005; } else 	
					if($Chu_lvl ==9 && $Chu_num >=9)  { $rm_rate = 0.005; }
				
				} else if($chu_step == 18) {
					
					if($Chu_lvl ==8 && $Chu_num >=8)  { $rm_rate = 0.005; } else 	
					if($Chu_lvl ==9 && $Chu_num >=9)  { $rm_rate = 0.005; }
					
				} else if($chu_step == 19) {
					
					if($Chu_lvl ==9 && $Chu_num >=10)  { $rm_rate = 0.005; }
					
				} else if($chu_step == 20) {	

					if($Chu_lvl ==9 && $Chu_num >=10)  { $rm_rate = 0.005; }
					
				}

				// 재투자재원(	$cash_3x_basic )을 $rm_rate 적용요율로 리더쉽보너스 원금 계산
				if($rm_rate > 0) {
					$rollup_basic_80 = $cash_3x_basic*$rm_rate*0.8;
					$rollup_basic_20 = $cash_3x_basic*$rm_rate*0.2;

					//// 리더쉽보너스 배정
					if($chu_up_id && $rollup_basic_80 > 0  && $chu_step <= 20){							
						
						//리더쉽보너스 메타캐시 80
						$key="cs_datetime,            mb_id,   cs_cash_in,         cs_mb_no,     cs_balance,        bmb_id,     cs_od_no,    cs_memo ";
						$value="'$st_daten',    '$chu_up_id', '$rollup_basic_80',  '$cs_mb_no',  '$day_hap_cred', '$member[mb_id]', '$chu_step', '' ";
						$query1="insert into am_cash_in_cb ($key) values ($value)";
						$result=sql_query($query1,false);
						
						//리더쉽보너스 쇼핑캐시 20
						$key="cs_datetime,      mb_id,          cs_shop_in,      cs_mb_no,    cs_balance,          bmb_id,     cs_od_no,      cs_memo ";
						$value="'$st_daten',    '$chu_up_id', '$rollup_basic_20',  '$cs_mb_no',  '$day_hap_cred', '$member[mb_id]', '$chu_step',  '' ";
						$query1="insert into am_shop_in_cb ($key) values ($value)";
						$result=sql_query($query1,false);

					////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
					
					// 추천매칭 = 리더쉽 80%캐시의 레벨별 배당율
					// 추천인 찾기
					$CHUM=sql_fetch("select mb_id, mb_chu, mb_glevel from g5_member where mb_id = '$chu_up_id' ");
					$chum_id = $CHUM[mb_chu];
					// 레벨별 배당
					$mb_glvl = floor($CHUM[mb_glevel]);
					
					if($mb_glvl == 1) 									{ $lv_rate=0.05; } else 
					if($mb_glvl == 2 || $mb_glvl == 3) 					{ $lv_rate=0.1; } else 
					if($mb_glvl == 4 || $mb_glvl == 5 || $mb_glvl == 6) { $lv_rate=0.15; } else 
					if($mb_glvl == 7 || $mb_glvl == 8 || $mb_glvl == 9) { $lv_rate=0.2; }  
					
					$chum_cash80 = $rollup_basic_80 * $lv_rate * 0.8;
					$chum_shop20 = $rollup_basic_80 * $lv_rate * 0.2;
					
					if($chum_id) { 
						// 추천매칭 캐시 80
						$key="cs_datetime,       mb_id,      cs_cash_in,     cs_mb_no,     cs_balance,         bmb_id,           cs_od_no,  cs_memo ";
						$value="'$st_daten',    '$chum_id', '$chum_cash80',  '$cs_mb_no',  '$rollup_basic_80', '$chu_up_id', '$chu_step', '' ";
						$query1="insert into am_cash_in_cm ($key) values ($value)";
						$result=sql_query($query1,false);
					
						// 추천매칭 쇼핑 20
						$key="cs_datetime,       mb_id,     cs_shop_in,      cs_mb_no,     cs_balance,         bmb_id,           cs_od_no,   cs_memo ";
						$value="'$st_daten',    '$chum_id', '$chum_shop20',  '$cs_mb_no',  '$rollup_basic_80', '$chu_up_id', '$chu_step',  '' ";
						$query1="insert into am_shop_in_cm ($key) values ($value)";
						$result=sql_query($query1,false);
					}	
					
					////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
					
					}
				}						
				
				$k++;
				//추천 단계		
				$chu_step++;
				//$lv_cnt--;
				$chu_up_id = $CHUP[mb_chu];
			
			} while($chu_step < 21);
			
			
			
			//////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////롤업 매칭 종료  
		}
		
		*/
			
		
		$sql = " update dm_daily
			set 
				cs_ok = 'ok',
				cs_ok_datetime = '$cs_datetime'			

			where cs_no = '$TOD[cs_no]' ";
		sql_query($sql);

			
		
		alert('Processed successfully!'); // 회원등록 실패

	}
	
	alert('Something is wrong!', 'index_m.html'); // 회원등록 실패
?> 

