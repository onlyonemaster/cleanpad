<?php
include_once('./_common.php');
if(!$member[mb_id]) goto_url('../../bbs/login.php');
if($member[mb_level] < 10) alert(' 창을 닫습니다.');

	// 오더 수정
	$sql = sql_query("select * from aleonet_member order by mb_depth ");
	
	$cnt = 0;
	for ($i=0; $data=sql_fetch_array($sql); $i++) {
	
		//직추천인 아이디
		//$CHUA=sql_fetch("select * from aleonet_member where mb_id = '$data[mb_id]' ");
		
		//tp 추천레그 리더쉽 보너스 배정
		$chu_up_id = $data[mb_tree];
			
		$chu_step =2;
		do {

				$CHUP=sql_fetch("select * from aleonet_member where mb_id = '$chu_up_id' ");
								
							//추천 단계		

				//$chu_step = $chu_step - 1; }		
				$chu_up_id = $CHUP[mb_tree];
					
				// 최상위 추천 (Root)이면 종료하기
				if($chu_up_id == '304478') {
					
					$sqlss = " update aleonet_member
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

alert('뎁스를 수정하였습니다. 창을 닫습니다.');
