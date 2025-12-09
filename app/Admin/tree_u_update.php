<?
include_once('./_common.php');
define("__INDEX",TRUE);
if ($member[mb_level] < 7)
    alert('최고관리자만 접근 가능합니다.');
	
	// 오더 수정
	$sql = sql_query("select * from g5_member order by mb_depth ");
	
	$cnt = 0;
	for ($i=0; $data=sql_fetch_array($sql); $i++) {
	
		//직추천인 아이디
		//$CHUA=sql_fetch("select * from aleonet_member where mb_id = '$data[mb_id]' ");
		
		//tp 추천레그 리더쉽 보너스 배정
		$chu_up_id = $data[mb_chu];
			
		$chu_step =2;
		do {

				$CHUP=sql_fetch("select * from g5_member where mb_id = '$chu_up_id' ");
								
							//추천 단계		

				//$chu_step = $chu_step - 1; }		
				$chu_up_id = $CHUP[mb_chu];
					
				// 최상위 추천 (Root)이면 종료하기
				if($chu_up_id == 'appid') {
					
					$sqlss = " update g5_member
						set 
							mb_depth = '$chu_step'

						where mb_id = '$data[mb_id]' ";
					sql_query($sqlss);
					
					$chu_step	= 150;
				}
					$chu_step++;
					//$lv_cnt--;
					
		} while($chu_step < 150);

	} 
	
	//초기화 
	$sqlsss = sql_query("select * from g5_member ");
	for ($ii=0; $datan=sql_fetch_array($sqlsss); $ii++) {
			
		//코인합계 업데이트
		if($datan[mb_id]){
			$sqlsm = "update g5_member
				set 
					mb_myrate = 0,
					mb_mysum = 0,
					mb_legsum = 0
				where mb_id = '$datan[mb_id]' ";              
			sql_query($sqlsm);			 
		}
	}

	//mb_mysumy 계산
	$sqlss = sql_query("select * from g5_member ");
	for ($iii=0; $datans=sql_fetch_array($sqlss); $iii++) {
			
		//본인 매출
		$my_sum = sql_fetch("select sum(od_pv) as sm from app_order where mb_id = '$datans[mb_id]' and  od_magam = '1' "); //and od_magam = 'ok' 
		$my_leg = sql_fetch("select sum(od_pv) as sm from app_order where mb_id = '$datans[mb_id]' and  od_magam = '1' "); //and od_magam = 'ok' 
		
		$datan = sql_fetch("select SUM(od_pv) as sm from app_order where mb_id = '$datans[mb_id]' and od_magam = '1' and od_ok = '' ");	
							
		$p_tot1 = sql_fetch("select SUM(sd_kum) as sm from app_bns_1 where mb_id = '$datans[mb_id]' ");
		
		$p_tot0 = sql_fetch("select SUM(sd_kum) as sm from app_bns_0 where mb_id = '$datans[mb_id]' ");
		$p_tot2 = sql_fetch("select SUM(sd_kum) as sm from app_bns_2 where mb_id = '$datans[mb_id]' ");
		$p_tot3 = sql_fetch("select SUM(sd_kum) as sm from app_bns_3 where mb_id = '$datans[mb_id]' ");	
		
		if (($p_tot0[sm] + $p_tot1[sm] + $p_tot2[sm] + $p_tot3[sm]) > 0 && $datan[sm] > 0 ) {	$mb_myrate = ($p_tot0[sm] + $p_tot1[sm] + $p_tot2[sm] + $p_tot3[sm]) / $datan[sm] * 100;  } else { $mb_myrate =0; } 

		//코인합계 업데이트
		if($datans[mb_id]){
			$sqlsn = "update g5_member
				set 
					mb_myrate = '$mb_myrate',
					mb_mysum = '$my_sum[sm]',
					mb_legsum = '$my_leg[sm]'
				where mb_id = '$datans[mb_id]' ";              
			sql_query($sqlsn);			 
		}

	}
	
	//*/
	
	//전체 매출자료 순서대로 불러오기
	$sql = sql_query("select * from g5_member  order by mb_depth desc "); 
	for ($i=0; $data=sql_fetch_array($sql); $i++) {		
		
		//본인 매출
		$my_sum = sql_fetch("select sum(mb_mysum) as msum, sum(mb_legsum) as lsum from g5_member where mb_chu = '$data[mb_id]' "); //and od_magam = 'ok' 
		$leg_sum = $my_sum[msum] + $my_sum[lsum];
		
		//좌우 산하합계 업데이트
		$sqls = " update g5_member
			set 
				mb_legsum = '$leg_sum'
			where mb_id = '$data[mb_id]' ";
		sql_query($sqls);
		
	} //전체 for
	
	
	// chusum 매출자료 순서대로 불러오기
	$sql = sql_query("select * from g5_member  order by mb_depth desc "); 
	for ($i=0; $datac=sql_fetch_array($sql); $i++) {		
		
		//추천1대 매출
		$my_sumc = sql_fetch("select sum(mb_mysum) as msumc from g5_member where mb_chu = '$datac[mb_id]' "); //and od_magam = 'ok' 
				

		$sqls = " update g5_member
			set 
				mb_chusum = '$my_sumc[msumc]'
			where mb_id = '$datac[mb_id]' ";
		sql_query($sqls);
		
	} //전체 for
	
	//전체 매출자료 순서대로 불러오기
	$sql = sql_query("select * from app_order  "); 
	for ($i=0; $datad=sql_fetch_array($sql); $i++) {		
		
		//본인 매출
		$mb=sql_fetch("select * from g5_member where mb_id = '$datad[mb_id]' ");
		
		//좌우 산하합계 업데이트
		if(!$datad[mb_center]) {
			$sqls = " update app_order
				set 
					mb_center = '$mb[mb_center]'
				where mb_id = '$datad[mb_id]' ";
			sql_query($sqls);
		}
	} //전체 for
	

	alert('매출 업데이트를 완료했습니다!');
	
