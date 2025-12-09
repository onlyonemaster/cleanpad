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
	$sql = " delete from aleonet_mine_1s where sd_datetime = '$too_date'";              
	sql_query($sql);	
	
	$sudang1_sum=0;
	//채굴 시작일 <= 오늘 && 채굴 종료일 >= 오늘 :: 오늘에 해당하는 채굴오더를 부르기 
	$sql = sql_query("select * from aleonet_order where od_ok = 'ok' and od_stdate <= '$too_date' and od_endate >= '$too_date' "); // 
	
	$cnt=0;
	for ($i=0; $data=sql_fetch_array($sql); $i++) {

		$sd_code = 'm1';
		//당일 채굴데이터 불러오기
		$Min = sql_fetch("select * from aleonet_mining where mn_date = '$too_date' ");	
		
		//오늘 현재기준 누적 PPS 수량 구하개
		$to_pps = sql_fetch("select sum(od_pack) as sm from aleonet_order where mb_id = '$data[mb_id]' and  od_ok = 'ok' and od_stdate <= '$too_date' and od_endate >= '$too_date' "); // and  od_endate <= '$too_date'
		$today_pps = $to_pps[sm];
		
		// 40 42 45 50 55 퍼센트 구분
		
		if ($today_pps >=  1 &&  $today_pps <=  2) { $pps_rate = 0.40; } else
		if ($today_pps >=  3 &&  $today_pps <=  5) { $pps_rate = 0.42; } else
		if ($today_pps >=  6 &&  $today_pps <=  9) { $pps_rate = 0.45; } else
		if ($today_pps >= 10 &&  $today_pps <= 19) { $pps_rate = 0.50; } else
		if ($today_pps >= 20)                      { $pps_rate = 0.55; } else { $pps_rate = 0; }
				
		
		// 오더별 채굴 배정값
		$today_mine_rate = $Min[mn_per_pps] * $pps_rate * $data[od_pack];
		//$today_mine_rate = 99;
		
		if ($pps_rate>0) {

			
			$key="sd_datetime,   mb_id,    		 mb_memo,     bmb_id,        sd_paid_sum,      sd_kum,            sd_code,      sd_memo,		  sd_tag,          sd_pay_date 	";
			$value="'$too_date', '$data[mb_id]', '$mb_memo', '$chu[mb_id]', '$data[od_pack]', '$today_mine_rate', '$sd_code',    '$sd_memo',    '$data[od_no]',  '$pay_date' 	";
			$query="insert into aleonet_mine_1s ($key) values ($value)";
			$result=sql_query($query,false);			

			if(!$result){
				alert($LANB[ADM_MSG03], $g4[pathm]); //올바른 방법으로
			}
			
	
			$cnt++;
			$k = $cnt;
		}
		
	}  // for 종료

		if($k == 0) { alert($k.' 배정 건수가 없습니다.'); } else { alert($k.'개 데일리 수당과 추천수당을 배당하였습니다. me '); }
		
		// include_once('./_mining_m2_go.php');
		
		//"); //opener.parent.location.reload();//window.close();
		//goto_url('_900_sudang.php');
		
		