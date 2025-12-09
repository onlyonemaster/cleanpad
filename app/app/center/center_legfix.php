<?php 
 include_once('./_common.php');
	
	$sql = sql_query("select * from g5_member  ");
	
	$cnt = 0;
	for ($i=0; $data=sql_fetch_array($sql); $i++) {
	
	//직추천인 아이디
	$CHUA=sql_fetch("select * from g5_member where mb_id = '$data[mb_id]' ");
	
	//tp 추천레그 리더쉽 보너스 배정
	$chu_up_id = $CHUA[mb_chu];
		
	$k=1;
	$chu_step =1;
	do {

			$CHUP=sql_fetch("select * from g5_member where mb_id = '$chu_up_id' ");
			$CTN=sql_fetch("select * from ai_center where mb_id = '$chu_up_id' ");
			// 마이닝(1%) 대한 1대 30% 2대 15% 3대 5% 4-20대 1%
				
			//if(!$CTN[mb_id]) {	
			//// 리더쉽 보너스 배정 at_sudang3
			if($chu_up_id ==$mb_center){
								
				if($CTN[mb_id]) {
					$sqls = "update g5_member
						set 
							mb_center = '$CTN[cnt_id]'
						where mb_id = '$data[mb_id]' ";              
					sql_query($sqls);				
					$k++;
			
				} else {
					$sqls = "update g5_member
					set 
						mb_center = '$mb_center'
					where mb_id = '$data[mb_id]' ";              
					sql_query($sqls);				
					$k++;
				}
			}	
			
				
				//추천 단계		
				$chu_step++;
				//$lv_cnt--;
			
			
				
				//$chu_step = $chu_step - 1; }		
				$chu_up_id = $CHUP[mb_chu];
					
				// 최상위 추천 (Root)이면 종료하기
				if($chu_up_id == 'top') $chu_step	= 51;
		
		} while($chu_step < 50);

	
} 
	
	//
	$sql = sql_query("select * from dm_center ");
				
		for ($ii=0; $datan=sql_fetch_array($sql); $ii++) { 
			
			$sqls = "update g5_member
				set 
					cnt_id = '$datan[cnt_id]'
				where mb_id = '$datan[mb_id]' ";              
			sql_query($sqls);				
		}
	
		alert("센터장 산하레그를 수정하였습니다."); //추가구매를 완료했습니다.
		
		
	/*
	
	//$mb=sql_fetch("select * from g5_member where mb_id = '$mb_id' ");
	
	$sql = sql_query("select * from g5_member  ");
	
	$cnt = 0;
	for ($i=0; $data=sql_fetch_array($sql); $i++) {
	
	//직추천인 아이디
	$CHUA=sql_fetch("select * from g5_member where mb_id = '$data[mb_id]' ");
	
	//tp 추천레그 리더쉽 보너스 배정
	$chu_up_id = $CHUA[mb_id];
		
	$k=0;
	$chu_step =1;
	do {

		
		if($chu_up_id== '$mb_id') {   // 센터 아이디 등록
			
			$sqls = "update g5_member
				set 
					cnt_id = '$cnt_id'
				where mb_id = '$data[mb_id]' ";              
			sql_query($sqls);		
		
			$k++;
			$chu_step	= 101;
		}
			
					
			//추천 단계		
			$chu_step++;
			//$lv_cnt--;
		
			$CHUP=sql_fetch("select * from g5_member where mb_id = '$chu_up_id' ");			
			$chu_up_id = $CHUP[mb_chu];

		// 최상위 추천 (Root)이면 종료하기
		if($chu_up_id == 'top') $chu_step	= 101;
		
	
	} while($chu_step < 100);

	
} 
	
	alert($k. " 건의 산하레그를 변경했습니다."); //추가구매를 완료했습니다.
	
	*/
