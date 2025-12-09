<?
include_once('./_common.php');
//include_once('./_head.sub.php');
//define("__INDEX",TRUE);
//if (!$member[mb_level] == 10)
//   alert('최고관리자만 접근 가능합니다.');

	//*
	//초기화
	$sql = sql_query("select mb_id from g5_member ");
	for ($i=0; $data=sql_fetch_array($sql); $i++) {
		
		$sqls = "update g5_member
			set 
				mb_leg_add = 0
			where mb_id = '$data[mb_id]' ";              
		sql_query($sqls);			 
	}	
	
	///////////////
	//mb_mysum1y 계산
	$sqlss = sql_query("select * from g5_member ");
	for ($iii=0; $datans=sql_fetch_array($sqlss); $iii++) {
			
		//본인 매출
		$chu_num = sql_fetch("select count(mb_id) as cnt from g5_member where mb_chu = '$datans[mb_id]' "); 
		
		//코인합계 업데이트
		if($datans[mb_id]){
			$sqlsn = "update g5_member
				set 
					mb_leg_add = '$chu_num[cnt]'
				where mb_id = '$datans[mb_id]' ";              
			sql_query($sqlsn);			 
		}
	}

	
	
	alert('추천인 수를 업데이트했습니다!');
		
		
		/*////////////////////////////////////////////////////////////////
			echo(" 
				<script>
					alert('CronTab 01 : 매출정보 무결성 검사 완료');
					opener.parent.location.reload();
					window.close();
				</script>
			");
