<?
include_once('./_common.php');
//include_once('./_head.sub.php');
define("__INDEX",TRUE);
if ($is_admin != 'super')
    alert('최고관리자만 접근 가능합니다.');
	
	
	
	//추천 초기화
	//$sql = " delete from at_sudang22 ";              
	//sql_query($sql);
	
	if($od_no && $mb_id) {
			
		$data=sql_fetch("select * from at_order where od_no = '$od_no'");
		$mbm=sql_fetch("select * from g5_member where mb_id = '$mb_id'");
		$tp_chu = $mbm[tp_chu]; //직추천

		$od_pack = $data[od_pack];
		
		if($od_pack >= 100   && $od_pack < 500)  {  $od_rate =0.06; } else 
		if($od_pack >= 500   && $od_pack < 1000)  { $od_rate =  0.08;  } else 
		if($od_pack >= 1000  && $od_pack < 2500)  { $od_rate =  0.08; } else 
		if($od_pack >= 2500  && $od_pack < 5000)  { $od_rate =  0.10;  } else 
		if($od_pack >= 5000  && $od_pack < 10000) { $od_rate =  0.10; } else 
		if($od_pack >= 10000 && $od_pack < 15000) { $od_rate =  0.11; } else 
		if($od_pack >= 15000 && $od_pack < 30000) { $od_rate =  0.11; } else 
		if($od_pack >= 30000 && $od_pack < 50000) { $od_rate =  0.12; } else 
		if($od_pack >= 50000) 								{ $od_rate =   0.12; }
		
		$od_daily = ($od_pack * $od_rate) / 365;
				
		//시작일 
		$od_date = date("Y-m-d", time());
		
		//365일 후 날짜 구하기
		$timestamp = strtotime("+365 days");
		$od_endate = date("Y-m-d", $timestamp);
		
		$od_date = substr($data[od_datetime],0,10);
		
		$sqlsss = " update at_order
			set 
				od_ok = 'ok',
				od_rate = '$od_rate',
				od_daily = '$od_daily',
				od_date = '$od_date',				
				od_stdate = '$od_date',
				od_endate = '$od_endate'	

			where od_no = '$od_no' ";
		sql_query($sqlsss);
	
		//// 회원 TP 매출 합산
		$mb_od = sql_fetch("select sum(od_pack) as sum_pack from at_order where mb_id = '$mbm[mb_id]' and od_ok = 'ok' ");
		$my_tpsum = $mb_od[sum_pack];
		
		//$tp_mysum=0;
		$tp_mysum=$my_odsum+$od_pack;
		$date = date("Ymd");
		if($tp_mysum>0) { 
			$sqlss = " update g5_member
				set 
					tp_mysum = '$my_tpsum'

				where mb_id = '$mbm[mb_id]' ";
			sql_query($sqlss);
		}
		
		
		//// 추천인 추천수당 지급 (추천인의 몸값에 따라서)
		$mbm_od = sql_fetch("select sum(od_pack) as sum_packm from at_order where mb_id = '$tp_chu'");
		$chu_tpsum = $mbm_od[sum_packm];
		
		//추천인의 몸값에 따른 추천수당요율 $chu_rate
		if($chu_tpsum >= 100   && $chu_tpsum < 500)  {  $chu_rate = 0.04; } else 
		if($chu_tpsum >= 500   && $chu_tpsum < 1000)  { $chu_rate = 0.06;  } else 
		if($chu_tpsum >= 1000  && $chu_tpsum < 2500)  { $chu_rate = 0.06; } else 
		if($chu_tpsum >= 2500  && $chu_tpsum < 5000)  { $chu_rate = 0.07;  } else 
		if($chu_tpsum >= 5000  && $chu_tpsum < 10000) { $chu_rate = 0.07; } else 
		if($chu_tpsum >= 10000 && $chu_tpsum < 15000) { $chu_rate = 0.08; } else 
		if($chu_tpsum >= 15000 && $chu_tpsum < 30000) { $chu_rate = 0.08; } else 
		if($chu_tpsum >= 30000 && $chu_tpsum < 50000) { $chu_rate = 0.10; } else 
		if($chu_tpsum >= 50000) { $chu_rate = 0.10; }
		
		//추천수당 계산
		$sd_kum = $od_pack * $chu_rate;
		
		////추천수당 배정 at_sudang2
		if($tp_chu){
	
			$key="sd_datetime,            mb_id,      mb_memo,    bmb_id,         sd_kum,    sd_paid_sum,         sd_code,     sd_memo,	  sd_tag,         sd_pay_date";
			$value="'$data[od_datetime]', '$tp_chu', '$mb_memo', '$data[mb_id]', '$sd_kum', '$data[in_incoins]', 'Recommend', '$od_pack', '$data[od_no]', '$pay_date' ";
			$query1="insert into at_sudang2 ($key) values ($value)";
			$result=sql_query($query1,false);
			if(!$result){
				//alert($LANB[ADM_MSG03], $g4[pathm]); //올바른 방법으로
			} 
		}		
		
/*		
		////리더쉽 보너스(본인의 추천인수 vs 참여 패키지에 따라 다름 : at_rematch 테이블 활용)

		//tp 추천레그 리더쉽 보너스 배정
		$chu_up_id = $mbm[tp_chu];
		$lv_cnt = $mbm[tp_depth] + 1;
		$chu_step=1;
		do {
							
			$CHUP=sql_fetch("select mb_id, mb_name, mb_datetime, tp_chu, tp_legsum, tp_mysum, tp_lesum, tp_risum, mb_tree_check from g5_member where mb_id = '$chu_up_id'");

			// 매출회원으로 부터 현재 추천인의 단계 (조건1 : 1~15단계)	$chu_step		
			// $chu_step
			
			// 추천인 $CHUP[mb_id] 의 추천인 수 (조건2 : 1~15명)
			$chu_num = sql_fetch("select count(mb_id) as cnt_chu from g5_member where tp_chu = '$CHUP[mb_id]' and tp_mysum > 0 ");
			// $chu_num[cnt_chu]
			
			// 추천인 $CHUP[mb_id] 의 패키지 합 (조건3 100 ~ 50000 U)
			$chu_sum = sql_fetch("select sum(od_pack) as sum_pack from at_order where mb_id = '$CHUP[mb_id]' and od_ok = 'ok' ");
			// $chu_sum[sum_pack]
			
			// 리더쉽 조건 테이블 읽어오기 ///////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
			$chu_pack=sql_fetch("select *  from at_chupack where cp_step = '$chu_step' and cp_chu = '$chu_num[cnt_chu]'  and cp_pack = '$chu_sum[sum_pack]'  ");
			
			// 리더쉽 보너스 계산 = 추천보너스(sd_kum2 * 본인 리더쉽보너스 요율)
			$sd_kum3 = $sd_kum2 * $chu_pack[cp_rate];
			
			//// 리더쉽 보너스 배정 at_sudang3
			if($CHUP[mb_id]){
		
				$key="sd_datetime,            mb_id,                mb_memo,    bmb_id,          sd_kum,    sd_paid_sum,         sd_code,     sd_memo,	  sd_tag,         sd_pay_date";
				$value="'$data[od_datetime]', '$CHUP[mb_id]', '$chu_step', '$data[mb_id]', '$sd_kum3', '$chu_pack[cp_rate]', 'Recommend', '$od_pack', '$data[od_no]', '$pay_date' ";
				$query1="insert into at_sudang3 ($key) values ($value)";
				$result=sql_query($query1,false);
				if(!$result){
					//alert($LANB[ADM_MSG03], $g4[pathm]); //올바른 방법으로
				} 
			}	
			
			
		//추천 단계		
		$chu_step++;
		$lv_cnt--;
		$chu_up_id = $CHUP[tp_chu];
			
		// 최상위 추천 (Root)이면 종료하기
		if($chu_up_id == '304478') $lv_cnt	= 0;
		
		} while($lv_cnt > 0);
		
		// TP 트리업데이트
//		include('./_tp_)order_up_calc.php');
*/					
	}

	alert('승인을 완료했습니다.');
			
?>