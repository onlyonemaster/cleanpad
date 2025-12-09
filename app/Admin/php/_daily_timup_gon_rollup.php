 <?
 include_once('./_common.php');
 if(!$member[mb_id]) goto_url('../../bbs/login.php'); 
	
	$now_date = date("Y-m-d", time());
	$yoil = date('w', strtotime($now_date));
	
	if($yoil == 6 || $yoil == 0) alert('롤업은 월요일부터 금요일 까지 입니다.');
	
	//월요일인 경우는 지난주 금요일 (3일전) 추천수당을 지급
	if ($yoil == 1) { 
		$yes_date = date('Y-m-d H:i:s',strtotime($now_date."-3 day"));
	} else {
		$yes_date = date('Y-m-d', $_SERVER['REQUEST_TIME']-86400);
	}
	
	$CHK=sql_fetch("select count(mb_id) as cnt from app_bns_2 where sd_datetime = '$now_date' ");
	if ($CHK[cnt]>0) alert('이미 배정하였습니다.'); 

		//채굴 시작일 <= 오늘 && 채굴 종료일 >= 오늘 :: 오늘에 해당하는 채굴오더를 부르기
		$sql = sql_query("select * from app_bns_1 where sd_datetime = '$yes_date' "); // 유효한 배정 오더를 추출  and od_ipkum = 2 and (od_ipkum != 3 or od_ipkum != 4)
		
		// 출석체크 리스트 불ㄹ오기
		
		for ($i=0; $data=sql_fetch_array($sql); $i++) {
		
			$bns=  sql_fetch("select * from app_order where od_no = '$data[od_no]' and od_magam = 1 and (od_ipkum = 1 or  od_ipkum = 2 or od_ipkum = '') ");
			if ($bns[od_no]) {
			
				////////////////////////////////////////////////////////////////////////////////////////////////////////////////////// 팀업 보너스 실행
			
				// 추천수당 읽어오기
				//동일한 날짜 중복 삭제
				$sd_dly=$data[sd_kum];
				
				//$now_date = '2024-12-29';				
				//$CHUA=sql_fetch("select * from app_bns_1 where sd_kum > 0 ");	

					
					// app_order 아이디
					$CHUA=sql_fetch("select mb_chu from g5_member where mb_id = '$data[mb_id]' ");

					//tp 추천레그 리더쉽 보너스 배정
					$chu_up_id = $CHUA[mb_chu];
					$chu_step=1;

					$k=1;
					$chu_step = 1;
					do {

							$CHUP=sql_fetch("select * from g5_member where mb_id = '$chu_up_id'");
							$chup_sum = sql_fetch("select sum(od_pv) as sm from app_order where mb_id = '$chu_up_id' and od_magam = 1 and (od_ipkum = 1 or  od_ipkum = 2 or od_ipkum = '') ");
							
							if (!$CHUP[mb_chk1] && !$CHUP[mb_chk2] && !$CHUP[mb_chk4] && $chup_sum[sm]>=1000000) 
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
					
			
			
			}	// for 종료
		}

			//if(!$Sds[mb_id]) { alert('3.주문내역을 확인하세요.'); } 
		
		alert('롤업을 배정하였습니다. '.$now_datetime); 
			
	
		