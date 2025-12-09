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
	
	//*///
	
	//*
	//mb_mysumy 계산
	$sqlss = sql_query("select * from g5_member ");
	for ($iii=0; $datans=sql_fetch_array($sqlss); $iii++) {
			
		//본인 매출
		$my_sum = sql_fetch("select sum(od_won) as sm from ai_order where mb_id = '$datans[mb_id]' and  od_ok = 'ok' "); //and od_ok = 'ok' 
		$my_leg = sql_fetch("select sum(od_won) as sm from ai_order where mb_id = '$datans[mb_id]' and  od_ok = 'ok' "); //and od_ok = 'ok' 
		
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
		
		/* binary
		//본인 하위 좌측레그 메출
		$Chu_L=sql_fetch("select mb_mysum, mb_lesum, mb_risum from g5_member where mb_tree = '$data[mb_id]' and mb_tree_check = 1 ");
		$Lg_hap = $Chu_L[mb_mysum] + $Chu_L[mb_lesum] + $Chu_L[mb_risum];
		
		//본인 하위 좌측레그 메출
		$Chu_R=sql_fetch("select mb_mysum, mb_lesum, mb_risum from g5_member where mb_tree = '$data[mb_id]' and mb_tree_check = 2 ");
		$Rg_hap = $Chu_R[mb_mysum] + $Chu_R[mb_lesum] + $Chu_R[mb_risum];
		
		//좌우레그 합계
		$ToT_hap=$Lg_hap+$Rg_hap; 
		
		//좌우 산하합계 업데이트
		$date = date("Ymd");
		$sqls = " update g5_member
			set 
				mb_lesum = '$Lg_hap',
				mb_risum = '$Rg_hap',
				mb_legsum = '$ToT_hap'
			where mb_id = '$data[mb_id]' ";
		sql_query($sqls);
		*/
		
		//본인 매출
		$my_sum = sql_fetch("select sum(mb_mysum) as msum, sum(mb_legsum) as lsum from g5_member where mb_chu = '$data[mb_id]' "); //and od_ok = 'ok' 
		$leg_sum = $my_sum[msum] + $my_sum[lsum];
		
		//좌우 산하합계 업데이트
		$date = date("Ymd");
		$sqls = " update g5_member
			set 
				mb_legsum = '$leg_sum'
			where mb_id = '$data[mb_id]' ";
		sql_query($sqls);
		
	} //전체 for
	
	
		
	/*
	//mb_mysumy 계산
	$sqlss = sql_query("select * from g5_member where mb_level = 2");
	for ($iii=0; $datans=sql_fetch_array($sqlss); $iii++) {
			
		//본인 매출
		$my_sumy = sql_fetch("select sum(od_pack) as cn_sum from at_order where mb_id = '$datans[mb_id]'"); //and od_ok = 'ok' 
		
		//코인합계 업데이트
		if($datans[mb_id]){
			$sqlsn = "update g5_member
				set 
					mb_mysumy = '$my_sumy[cn_sum]'
					
				where mb_id = '$datans[mb_id]' ";              
			sql_query($sqlsn);			 
		}

	}
	
	//*/
	
	
	/*
	//mb_chu1_sumy 계산
	$sqlssm = sql_query("select * from g5_member where mb_level = 2");
	for ($iiii=0; $datanss=sql_fetch_array($sqlssm); $iiii++) {
			
		//mb_chu1_sumy
		$chu1_sumy = sql_fetch("select sum(mb_mysumy) as cnn_sum from g5_member where mb_chu = '$datanss[mb_id]'"); //and od_ok = 'ok' //
		
		//코인합계 업데이트
		if($datanss[mb_id]){
			$sqlsnm = "update g5_member
				set 
					mb_chu1_sumy = '$chu1_sumy[cnn_sum]'
					
				where mb_id = '$datanss[mb_id]' ";              
			sql_query($sqlsnm);			 
		}

	}
	
	//*/
	
	/*
	
	//초기화
	$sqlsss = sql_query("select * from g5_member where mb_level = 2");
	for ($ii=0; $datan=sql_fetch_array($sqlsss); $ii++) {
			
		//코인합계 업데이트
		if($datan[mb_id]){
			$sqlsm = "update g5_member
				set 
					mb_lesumy = 0,
					mb_risumy = 0,
					mb_legsumy = 0
				where mb_id = '$datan[mb_id]' ";              
			sql_query($sqlsm);			 
		}

	}
	
	
	
	$sql = sql_query("select * from g5_member where mb_level = 2 order by mb_depth desc, mb_tree_check desc"); //mb_id,  in_chu1, in_daily  'cyc00700'
	for ($i=0; $data=sql_fetch_array($sql); $i++) {
			
		$LeLg = sql_fetch("select mb_id, mb_mysumy, mb_lesumy, mb_risumy from g5_member where mb_tree = '$data[mb_id]' and mb_tree_check = 1 ");
		$RiLg = sql_fetch("select mb_id, mb_mysumy, mb_lesumy, mb_risumy from g5_member where mb_tree = '$data[mb_id]' and mb_tree_check = 2 ");
			
		//좌우 산하합계 업데이트
			$coin_sum = sql_fetch("select sum(od_pack) as cn_sum from at_order where mb_id = '$data[mb_id]' ");
			$left_sum = $LeLg[mb_mysumy] + $LeLg[mb_lesumy] + $LeLg[mb_risumy];
			$right_sum = $RiLg[mb_mysumy] + $RiLg[mb_lesumy] + $RiLg[mb_risumy];
			
			$date = date("Ymd");
			$sqls = " update g5_member
				set 
					mb_mysumy = '$coin_sum[cn_sum]',
					mb_lesumy = '$left_sum',
					mb_risumy = '$right_sum'
				where mb_id = '$data[mb_id]' ";
			sql_query($sqls);
		
		
	} //전체 for
	
	*/
	
	

	
	alert('매출 업데이트를 완료했습니다!');
		
		/*////////////////////////////////////////////////////////////////
			echo(" 
				<script>
					alert('CronTab 01 : 매출정보 무결성 검사 완료');
					opener.parent.location.reload();
					window.close();
				</script>
			");
