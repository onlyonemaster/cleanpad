
 <?php
			//추천 초기화
			$sqls = " delete from bns_list where mb_id = '$member[mb_id]' ";              
			sql_query($sqls);
			
			
			/////////////////
			$bns_id=$member[mb_id];
			$top_id='ath7';
			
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

					if($chu_up_id ==$bns_id){
						$unt=sql_fetch("select count(od_pack) as cnt from aleo_order where mb_id = '$data[mb_id]' and od_ok = 'ok' ");
						$key="     mb_id,     			bns_id,          	bns_step,		bns_units    ";
						$value="  '$member[mb_id]',  	'$data[mb_id]',  	'$chu_step',	'$unt[cnt]'  ";
						$query="insert into bns_list ($key) values ($value)";
						$result=sql_query($query,false);				
						$k++;
					}	

						//추천 단계		
						$chu_step++;

						//$chu_step = $chu_step - 1; }		
						$chu_up_id = $CHUP[mb_chu];
							
						// 최상위 추천 (Root)이면 종료하기
						if($chu_up_id == $top_id) $chu_step	= 101;
				
				} while($chu_step < 100);

				
			} 
			
			//////////////
			
			
		?>