 <?
 include_once('./_common.php');
 if(!$member[mb_id]) goto_url('../../bbs/login.php'); 
	
	$today_date = date("Y-m-d", time());
	
	//데일리가 있는 지 확인
	$Ods = sql_fetch("select mb_id from app_order where left(od_datetime,10) < '$today_date' and mb_id = '$mb_id' ");
	$Sds = sql_fetch("select mb_id from app_bns_1 where sd_datetime = '$today_date' and mb_id = '$mb_id' ");
	
	if($Sds[mb_id]) { alert('이미 처리 하였습니다.'); } 
	//if(!$Ods[mb_id]) { alert('주문완료 후 익일 0시부터 출석체크가 가능합니다.'); } 
	
	//$Od_chk = sql_fetch("select mb_id from app_order where mb_id = '$mb_id' and od_magam = 1 and od_finish = 'n' or od_ipkum = 2 or od_ipkum = 3 or od_ipkum = 4  "); //매출 : 입금확인 2, 인정매출 3, 외상매출 4 //  마감유무 1 처리 // 졸업유무 n
	//if($Od_chk[mb_id]) {  

		//채굴 시작일 <= 오늘 && 채굴 종료일 >= 오늘 :: 오늘에 해당하는 채굴오더를 부르기
		$sql = sql_query("select * from app_order where mb_id = '$mb_id' and od_magam = 1 and od_pv >= 1000000 "); // 유효한 배정 오더를 추출  and od_ipkum = 2 and (od_ipkum != 3 or od_ipkum != 4)
		for ($i=0; $data=sql_fetch_array($sql); $i++) {
		
		//$data = sql_fetch("select * from app_order where mb_id = '$mb_id' and od_magam = 1 and od_finish = 'n' or od_ipkum = 2 or od_ipkum = 3 or od_ipkum = 4  ");
		
			//if ($data[mb_id]) {			
				
				$now_datetime = date("Y-m-d H:i:s", time());
				$sd_dly= $data[od_pv]*$config[cf_sd_dly]/100; // 데일리
				$sd_code='daily';
				
				$key="sd_datetime,    	  mb_id,     sd_kum,     sd_code,    sd_pack,   	   od_no, 		   sd_memo	 ";
				$value="'$now_datetime', '$mb_id',  '$sd_dly',  '$sd_code', '$data[od_pack]', '$data[od_no]', '$sd_memo' ";
				$query="insert into app_bns_1 ($key) values ($value)";
				$result=sql_query($query,false);			
				if(!$result){
					alert($LANB[ADM_MSG03], $g4[pathm]); //올바른 방법으로
				}
				
				$today_wr = date("Ymd", time());
				
				$key="wr_datetime,    	  mb_id,     	   wr_1,        wr_2 ";
				$value="'$now_datetime', '$mb_id',  '$today_wr',  '$today_wr' ";
				$query="insert into g5_write_calendar ($key) values ($value)";
				$result=sql_query($query,false);			
				if(!$result){
					alert($LANB[ADM_MSG03], $g4[pathm]); //올바른 방법으로
				}
			  
		
			////////////////////////////////////////////////////////////////////////////////////////////////////////////////////// 팀업 보너스 실행
		
			// 추천수당 읽어오기
			//동일한 날짜 중복 삭제
			$now_date = date("Y-m-d", time());
			/*
			$w = date("w");
			
			if($w==1 || $w==2 || $w==3 || $w==4) { 		// 월,화,수,목 인 경우 다음 날 +1
				$timestamp = strtotime("+1 days");
				$now_date = date("Y-m-d", $timestamp);
			} else if($w==5) {							// 금요일인 경우 월요일 날		+3
				$timestamp = strtotime("+3 days");
				$now_date = date("Y-m-d", $timestamp);
			} else {  
				$now_date = date("Y-m-d", time());
			}
			*/
			
			//$timestamp = strtotime("+1 days");
			//echo "현재로부터 1일 뒤 : ".date("Y-m-d", $timestamp)."<br/>";
			
			//출처: https://extbrain.tistory.com/29 [확장형 뇌 저장소:티스토리]			
			
			// 금요일인 경우
			
			//$sql = "delete from app_bns_2 where sd_datetime = '$now_date' and mb_id = '$data[mb_id]' and od_no = '$data[od_no]' ";              
			//sql_query($sql);
			//$too_date = '2022-10-30';

				
			//$CHUA=sql_fetch("select * from app_bns_1 where sd_kum > 0 ");	
			if ($now_date < '2024-12-24')
			{
				
				// app_order 아이디
				$CHUA=sql_fetch("select mb_chu from g5_member where mb_id = '$data[mb_id]' ");

				//tp 추천레그 리더쉽 보너스 배정
				$chu_up_id = $CHUA[mb_chu];
				$chu_step=1;

				$k=1;
				$chu_step = 1;
				do {

						$CHUP=sql_fetch("select * from g5_member where mb_id = '$chu_up_id'");
						
						if (!$CHUP[mb_chk1] && !$CHUP[mb_chk2] && !$CHUP[mb_chk4]) 
						{	
						
							// 추천인 $CHUP[mb_id] 의 추천인 수 (조건2 : 1~5명)
							$chu_cnt = sql_fetch("select count(mb_id) as cc from g5_member where mb_chu = '$chu_up_id' and mb_mysum >= 1000000 ");
							$chu_num = $chu_cnt[cc]; // 추천인 수

							
							$step_rate = 0;
										
							// 1 단계 => 추천인 1명 $chu_num = 1   //  // $step_rate = $config[cf_up_1]; 
							if($chu_step == 1) {
												
								if($chu_num >=1) { $step_rate = $config[cf_up_1]; } else { $step_rate = 0;  }	//// step 1	추천 1명
								
							} else if($chu_step == 2) {
								
								if($chu_num >=2) { $step_rate = $config[cf_up_2]; } else { $step_rate = 0;  }	//// step 2 추천 2명
								
							} else if($chu_step == 3) {
								
								if($chu_num >=2) { $step_rate = $config[cf_up_3]; } else { $step_rate = 0;  }	//// step 3 추천 2명
								
							} else if($chu_step == 4) {
								
								if($chu_num >=3) { $step_rate = $config[cf_up_4]; } else { $step_rate = 0;  }	//// step 4 추천 3명

							} else if($chu_step == 5) {	// 5 단계
								
								if($chu_num >=3) { $step_rate = $config[cf_up_5]; } else { $step_rate = 0;  }	//// step 5 추천 3명
								
							} else if($chu_step >= 6) {	
								
								if($chu_num >=4) { $step_rate = $config[cf_up_6]; } else { $step_rate = 0;  }	//// step 6  추천 4명
							
							} else if($chu_step >= 7) {	
								
								if($chu_num >=4) { $step_rate = $config[cf_up_7]; } else { $step_rate = 0;  }	//// step 7  추천 4명
							
							} else if($chu_step >= 8) {	
								
								if($chu_num >=4) { $step_rate = $config[cf_up_8]; } else { $step_rate = 0;  }	//// step 8  추천 4명
							
							} else if($chu_step >= 9) {	
								
								if($chu_num >=4) { $step_rate = $config[cf_up_9]; } else { $step_rate = 0;  }	//// step 9  추천 4명
							
							} else if($chu_step >= 10) {	// 10 단계
								
								if($chu_num >=4) { $step_rate = $config[cf_up_10]; } else { $step_rate = 0;  }	//// step 10  추천 4명
								
							} else if($chu_step >= 11) {	
								
								if($chu_num >=5) { $step_rate = $config[cf_up_11]; } else { $step_rate = 0;  }	//// step 11  추천 5명 이상
								
							} else if($chu_step >= 12) {	
								
								if($chu_num >=5) { $step_rate = $config[cf_up_12]; } else { $step_rate = 0;  }	//// step 12  추천 5명 이상
								
							} else if($chu_step >= 13) {	
								
								if($chu_num >=5) { $step_rate = $config[cf_up_13]; } else { $step_rate = 0;  }	//// step 13  추천 5명 이상
								
							} else if($chu_step >= 14) {	
								
								if($chu_num >=5) { $step_rate = $config[cf_up_14]; } else { $step_rate = 0;  }	//// step 14  추천 5명 이상
								
							} else if($chu_step >= 15) {	// 10 단계 까지
								
								if($chu_num >=5) { $step_rate = $config[cf_up_15]; } else { $step_rate = 0;  }	//// step 15  추천 5명 이상
								
							} 
							

							// 추천수당 = 데일리2% * $step_rate
							$sd_kum2 = ($sd_dly * $step_rate); 
							
							
							//// 리더쉽 보너스 배정 at_sudang3
							if($CHUP[mb_mysum]>100000){

								if($sd_kum2 > 0) {
									
									////////////// 250% 확인 후 지급
									$datan = sql_fetch("select SUM(od_pv) as sm from app_order where mb_id = '$chu_up_id' and od_magam = '1' and od_ok = '' ");	
														
									$p_tot1 = sql_fetch("select SUM(sd_kum) as sm from app_bns_1 where mb_id = '$chu_up_id' ");						
									$p_tot0 = sql_fetch("select SUM(sd_kum) as sm from app_bns_0 where mb_id = '$chu_up_id' ");
									$p_tot2 = sql_fetch("select SUM(sd_kum) as sm from app_bns_2 where mb_id = '$chu_up_id' ");
									$p_tot3 = sql_fetch("select SUM(sd_kum) as sm from app_bns_3 where mb_id = '$chu_up_id' ");	
									$mb_myrate = ($p_tot0[sm] + $p_tot1[sm] + $p_tot2[sm] + $p_tot3[sm]) / $datan[sm] * 100; 
									
									if ($mb_myrate<250) {
										
										//if ($CHUP[mb_chk2!=1) {
									
											$key="sd_datetime,    mb_id,         sd_kum,	 bmb_id,           sd_code,    sd_step,   	 sd_pack,     od_no 			";
											$value="'$now_date', '$chu_up_id',  '$sd_kum2',  '$data[mb_id]',   'rollup',   '$chu_step',	'$chu_num',  '$data[od_no]'	 ";
											$query1="insert into app_bns_2 ($key) values ($value)";
											$result=sql_query($query1,false);
											if($result){
												//
											}
										
										//}
									}	
								
								}				
							
							}

						}	
						
						$k++;
						//추천 단계		
						$chu_step++;
						//$lv_cnt--;
						$chu_up_id = $CHUP[mb_chu];
						if($chu_up_id == 'topid') $chu_step = 999;
						//if($chu_step = 21 && $tag_end == '') $chu_up_id == '291893';
						// 최상위 추천 (Root)이면 종료하기
						//if($chu_up_id == '291893') $chu_step	= 16;
				
				} while($chu_step < 999);
				
			}	
		
		}	// for 종료

		//if(!$Sds[mb_id]) { alert('3.주문내역을 확인하세요.'); } 
		
		alert('출석체크가 처리되었습니다. '.$now_datetime); 
			
	
		