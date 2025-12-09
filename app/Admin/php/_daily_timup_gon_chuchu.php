 <?
 include_once('./_common.php');
 if(!$member[mb_id]) goto_url('../../bbs/login.php'); 
	
	$now_date = date("Y-m-d", time());
	$yoil = date('w', strtotime($now_date));
	
	if($yoil == 6 || $yoil == 0) alert('추천수당 출금 신청은 월요일부터 금요일 까지 입니다.');
	
	//월요일인 경우는 지난주 금요일 (3일전) 추천수당을 지급
	if ($yoil == 1) { 
		$yes_date = date('Y-m-d H:i:s',strtotime($now_date."-3 day"));
	} else {
		$yes_date = date('Y-m-d', $_SERVER['REQUEST_TIME']-86400);
	}
		
	
	$CHK=sql_fetch("select count(mb_id) as cnt from app_bns_3 where sd_datetime = '$now_date' ");
	if ($CHK[cnt]>0) alert('이미 배정하였습니다.'); 

		//채굴 시작일 <= 오늘 && 채굴 종료일 >= 오늘 :: 오늘에 해당하는 채굴오더를 부르기
		$sql = sql_query("select * from app_order where left(od_datetime,10) = '$yes_date' and od_magam = 1 and (od_ipkum = 1 or  od_ipkum = 2 or od_ipkum = '') "); // 유효한 배정 오더를 추출  and od_ipkum = 2 and (od_ipkum != 3 or od_ipkum != 4)
		
		for ($i=0; $data=sql_fetch_array($sql); $i++) {
		
			$mbc=sql_fetch("select mb_chu, mb_depth, mb_center from g5_member where mb_id='$data[mb_id]' ");
		
			// 추천수당 = 데일리2% * $step_rate
			$sd_kum2 = ($data[od_pv] * 0.1); 		
			
			//// 추천 보너스 배정 at_sudang3
			if($mbc[mb_chu]){

				if($sd_kum2 > 0) {
				
					//$tmrr_date = strtotime($od_datetime.'+1 days'); // 내일
					//$tmrr_date = date('Y-m-d', $tmrr_date);
					
					$key="sd_datetime,     mb_id,     		sd_kum,	      bmb_id,         sd_code,    	sd_step,   	 	sd_pack,   	     	od_no 			";
					$value="'$now_date', '$mbc[mb_chu]',   '$sd_kum2',  '$data[mb_id]',   'refferal',	'$chu_step',	'$data[od_pack]',  	'$data[od_no]'	 ";
					$query1="insert into app_bns_3 ($key) values ($value)";
					$result=sql_query($query1,false);
					if($result){
						//
					}
						
				}				
			
			} 
				
			
			
		}

			//if(!$Sds[mb_id]) { alert('3.주문내역을 확인하세요.'); } 
		
		alert('추천수당을 배정하였습니다. '.$now_datetime); 
			
	
		