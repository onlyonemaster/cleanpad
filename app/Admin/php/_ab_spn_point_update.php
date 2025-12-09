<?
include_once('./_common.php');
//include_once('./_head.sub.php');
//define("__INDEX",TRUE);
//if (!$member[mb_level] == 10)
//   alert('최고관리자만 접근 가능합니다.');

	//*
	//초기화
	$sql = sql_query("select mb_id from aleonet_member ");
	for ($i=0; $data=sql_fetch_array($sql); $i++) {
		
		$sqls = "update aleonet_member
			set 
				mb_mysum = 0,
				mb_lesum = 0,
				mb_risum = 0
			where mb_id = '$data[mb_id]' ";              
		sql_query($sqls);			 
	}	
	
	///////////////
	//mb_mysum1y 계산
	$sqlss = sql_query("select * from aleonet_member order by mb_depth desc");
	for ($iii=0; $datans=sql_fetch_array($sqlss); $iii++) {
			
		//본인 매출
		$my_sumy = sql_fetch("select sum(od_pack) as cn_sum from aleonet_order where mb_id = '$datans[mb_id]' "); //and od_ok = 'ok'  // 현재 날짜 기준으로 체크 and od_date <= '$too_date'  and  ((od_ok = 'ok' and od_group = '') or od_group = 'AGA') 
		
		//코인합계 업데이트
		if($datans[mb_id]){
			$sqlsn = "update aleonet_member
				set 
					mb_mysum = '$my_sumy[cn_sum]'
				where mb_id = '$datans[mb_id]' ";              
			sql_query($sqlsn);			 
		}
	}

	//산하 좌우
	$sql = sql_query("select * from aleonet_member order by mb_depth desc"); //mb_id,  in_chu1, in_daily  'cyc00700'
	for ($i=0; $data=sql_fetch_array($sql); $i++) {
			
		$LeLg = sql_fetch("select mb_id, mb_mysum, mb_lesum,   mb_risum from aleonet_member where mb_tree = '$data[mb_id]' and mb_tree_check = 1 ");
		$RiLg = sql_fetch("select mb_id, mb_mysum, mb_lesum,   mb_risum  from aleonet_member where mb_tree = '$data[mb_id]' and mb_tree_check = 2 ");
			
		//좌우 산하합계 업데이트
			//$coin_sum = sql_fetch("select sum(od_pack) as cn_sum from aj_order where mb_id = '$data[mb_id]' ");
			
			if($data[mb_id]) {
				$left_sum = $LeLg[mb_mysum] + $LeLg[mb_lesum] + $LeLg[mb_risum];
				$right_sum = $RiLg[mb_mysum] + $RiLg[mb_lesum] + $RiLg[mb_risum];
				
			} else {
				$left_sum = 0;
				$right_sum = 0;
			}
			
			$min_spn = min($left_sum, $right_sum);

			$date = date("Ymd");
			$sqls = " update aleonet_member
				set 
					mb_lesum 	 = '$left_sum',
					mb_risum 	 = '$right_sum',
					mb_spn_point = '$min_spn'
				where mb_id = '$data[mb_id]' ";
			sql_query($sqls);
		
		
	}
	
	//전체 for
	
	//include_once('./_sudang_1_update_1.php');  // 좌우1
	
	//include_once('./_sudang_1_update_2.php');  // 좌우2
	
	//include_once('./_sudang_1_update_500.php');  // 500
	// include_once('./_sudang_1_update_ini.php');    // 직급 초기화
	
	
	//alert('직급수당 업데이트 완료');
	
	alert('Aleo Ba 매출승인 후 업데이트를 완료했습니다!');
		
		
		/*////////////////////////////////////////////////////////////////
			echo(" 
				<script>
					alert('CronTab 01 : 매출정보 무결성 검사 완료');
					opener.parent.location.reload();
					window.close();
				</script>
			");
