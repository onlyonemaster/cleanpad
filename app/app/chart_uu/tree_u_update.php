<?
include_once('./_common.php');
define("__INDEX",TRUE);
if ($member[mb_level] < 7)
    alert('최고관리자만 접근 가능합니다.');

	//초기화 
	$sqlsss = sql_query("select * from g5_member ");
	for ($ii=0; $datan=sql_fetch_array($sqlsss); $ii++) {
			
		//코인합계 업데이트
		if($datan[mb_id]){
			$sqlsm = "update g5_member
				set 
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
		$my_sum = sql_fetch("select sum(od_usd) as sm from app_order where mb_id = '$datans[mb_id]' and  od_ok = 'ok' "); //and od_ok = 'ok' 
		$my_leg = sql_fetch("select sum(od_usd) as sm from app_order where mb_id = '$datans[mb_id]' and  od_ok = 'ok' "); //and od_ok = 'ok' 
		
		//코인합계 업데이트
		if($datans[mb_id]){
			$sqlsn = "update g5_member
				set 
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
		$my_sum = sql_fetch("select sum(mb_mysum) as msum, sum(mb_legsum) as lsum from g5_member where mb_chu = '$data[mb_id]' "); //and od_ok = 'ok' 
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
		$my_sumc = sql_fetch("select sum(mb_mysum) as msumc from g5_member where mb_chu = '$datac[mb_id]' "); //and od_ok = 'ok' 
				

		$sqls = " update g5_member
			set 
				mb_chusum = '$my_sumc[msumc]'
			where mb_id = '$datac[mb_id]' ";
		sql_query($sqls);
		
	} //전체 for
	

	//alert('매출 업데이트를 완료했습니다!');
	
