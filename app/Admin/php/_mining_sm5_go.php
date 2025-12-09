 <?
 include_once('./_common.php');
 if ($is_admin != 'super')
    alert('최고관리자만 접근 가능합니다.');
// ($member[mb_level] != 8)
//  alert('센터관리자가 아닙니다.');

////////////////////////////////////
////////////////////////////////////	aleonet 데일리 
////////////////////////////////////
	
	//동일한 날짜 중복 삭제
	$sql = " delete from aleonet_mine_5s where sd_datetime = '$too_date'";              
	sql_query($sql);	
	
	$sudang1_sum=0;
	//채굴 시작일 <= 오늘 && 채굴 종료일 >= 오늘 :: 오늘에 해당하는 채굴오더를 부르기
	$sql = sql_query("select * from aleonet_mine_4s where  sd_datetime = '$too_date' "); // 
	$cnt=0;
	for ($i=0; $data=sql_fetch_array($sql); $i++) {

		$sd_code = 'm5';
		$alb_chu_rate = 0.1;
		
		// 추천인 찾기
		$mb = sql_fetch("select * from aleonet_member where mb_id = '$data[mb_id]' ");
		
		// 오더별 채굴 배정값
		$today_mine_rate = $data[sd_kum]*$alb_chu_rate;
		
		if ($today_mine_rate>0) {

			
			$key="sd_datetime,   mb_id,    		 mb_memo,     bmb_id,         sd_paid_sum,      		sd_kum,          sd_code,       sd_memo1,     		 sd_memo2,     		  sd_memo3, 		  	   sd_tag,         sd_pay_date 	";
			$value="'$too_date', '$mb[mb_chu]', '$mb_memo',  '$data[mb_id]', '$data[sd_paid_sum]', 	'$today_mine_rate', '$sd_code',    '$data[mb_lesums]',  '$data[mb_risums]',  '$data[mb_spn_points]',  '$data[od_no]',  '$pay_date' 	";
			$query="insert into aleonet_mine_5s ($key) values ($value)";
			$result=sql_query($query,false);			

			if(!$result){
				alert($LANB[ADM_MSG03], $g4[pathm]); //올바른 방법으로
			}
	
			$cnt++;
			$k = $cnt;
		}
		
	}  // for 종료

		if($k == 0) { alert('이미 배정하였습니다.'); } else { alert($k.'개 데일리 수당과 추천수당을 배당하였습니다.'); }
		
		// include_once('./_mining_m2_go.php');
		
		//"); //opener.parent.location.reload();//window.close();
		//goto_url('_900_sudang.php');
		
		