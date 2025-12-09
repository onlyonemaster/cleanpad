 <?
 include_once('./_common.php');
 if ($is_admin != 'super')
    alert('최고관리자만 접근 가능합니다.');
// ($member[mb_level] != 8)
//  alert('센터관리자가 아닙니다.');

//	당일 채굴데이터 불러오기
$Mins = sql_fetch("select * from aj_mining_sum where mn_date = '$too_date' ");	
	
// 마감일 / 평일 구분
	if($Mins[wkday]=='deadline') {   //평일 처리 = 180 누적분만 계산배정

		$next_date1 = strtotime($too_date."+1 days");
		$next_180d1 =  strtotime($next_date."+180 days");
		
		$next_date = date('Y-m-d', $next_date1);
		$next_180d = date('Y-m-d', $next_180d1);

		
		//동일한 날짜 중복 삭제
		$sql = " delete from aj_sudang3 where sd_datetime = '$too_date'";              
		sql_query($sql);
		
		$sql = " delete from aj_mining_who3 where mn_date = '$next_date1'";              
		sql_query($sql);

		$sql = " delete from aj_sudang4 where sd_datetime = '$too_date'";              
		sql_query($sql);
		
		$sql = " delete from aj_mining_who4 where mn_date = '$next_date1'";              
		sql_query($sql);
		
		//후원N값 불러와 배열에 저장
		
		
		//후원포인트 리스트 불러내서 지급하기
		$sql = sql_query("select * from aj_mining_who_list "); // where spn_times = 1
		$cnt=0;
		for ($i=0; $data=sql_fetch_array($sql); $i++) {
			
			$huval = sql_fetch("select * from aj_mining_who_list_val where spn_date = '$too_date' and spn_times = '$data[spn_times]' ");
			$spoint_value = $huval[spn_point_value];
			
			/* 3회
			if($data[spn_times]==1) { 
				$spoint_value = 0.454897;
			} else if($data[spn_times]==2) { 
				$spoint_value = 0.298285;
			} else if($data[spn_times]==3) { 
				$spoint_value = 0.144434; //0.149744
			}
			//*/
			
			//후원N값 * 나의 후원포인트
			
			$my_sd3 = $data[spn_point] * $spoint_value;
			$my_sd3_25 = $my_sd3*0.25;
			$my_sd3_751 = $my_sd3*0.75/180; 
			
			$sd_kum = $my_sd3_25;
			$rem_sd_kum = $my_sd3_751*180;
			
			$sd_code='Sponsor Mining';
			//후원수당 회원별 180 배당 테이블
				$timestamp = strtotime("+180 days");
				$mn_date_180 = date("Y-m-d", $timestamp);
				
				
			
			//aj_sudang3_list 작성 //후원수당 //25% 75% / 180
			
			

				$key="sd_datetime,   mb_id,          mb_memo,          bmb_id,    sd_paid_sum,      sd_kum,   sd_code,    sd_memo,	sd_tag,     sd_pay_date, 	basic_kum,   rem_sd_kum,    d_single_sum";
				$value="'$too_date', '$data[mb_id]', '$data[spn_point]', '$bmb_id', '$data[od_pack]', '$sd_kum', '$sd_code',  '',             '$sd_tag',  '$pay_date', 	'$my_sd3',  '$rem_sd_kum', '$my_sd3_751' ";
				$query="insert into aj_sudang3 ($key) values ($value)";
				$result=sql_query($query,false);
			
				if(!$result){
					alert($LANB[ADM_MSG03], $g4[pathm]); //올바른 방법으로
				}
			
				
				
				$key="mn_date,       mn_date_180,    mb_id,          mb_memo,        bmb_id,          sd_paid_sum,       sd_kum,        sd_code,    sd_memo,	sd_tag,     sd_pay_date, 	basic_kum,  basic_25_kum, d_single_sum";
				$value="'$next_date', '$next_180d', '$data[mb_id]', '$data[spn_point]', '$bmb_id', '$data[od_pack]', '$sd_kum', '$sd_code', '',              '$sd_tag', '$pay_date', 	 '$my_sd3',  '$sd_kum',       '$my_sd3_751' ";
				$query="insert into aj_mining_who3 ($key) values ($value)";
				$result=sql_query($query,false);
			
				if(!$result){
					alert($LANB[ADM_MSG03], $g4[pathm]); //올바른 방법으로
				}
				
			
			
			//후원N값 * 나의 후원포인트
			$chu = sql_fetch("select mb_id, mb_chu from g5_member where mb_id = '$data[mb_id]' ");
			
			
			$my_sd4 = ($data[spn_point] * $spoint_value)*0.1;
			$my_sd4_25 = $my_sd4*0.25;
			$my_sd4_751 = $my_sd4*0.75/180; 
			
			$sd_kum = $my_sd4_25;
			$rem_sd_kum = $my_sd4_751*180;
			
			$sd_code='Sponsor Matching';
				
			if ($chu[mb_chu]) {

				$key="sd_datetime,   mb_id,          mb_memo,                bmb_id,          sd_paid_sum,       sd_kum,     sd_code,    sd_memo,	  sd_tag,  sd_pay_date, 	basic_kum,  rem_sd_kum,    d_single_sum";
				$value="'$too_date', '$chu[mb_chu]', '$data[spn_point]', '$data[mb_id]', '$data[od_pack]', '$sd_kum', '$sd_code',  '',              '$sd_tag', '$pay_date', 	    '$my_sd4',  '$rem_sd_kum', '$my_sd4_751' ";
				$query="insert into aj_sudang4 ($key) values ($value)";
				$result=sql_query($query,false);
			
				if(!$result){
					alert($LANB[ADM_MSG03], $g4[pathm]); //올바른 방법으로
				}
				
				//후원매칭 회원별 180 배당 테이블
				$key="mn_date,       mn_date_180,    mb_id,          mb_memo,                bmb_id,          sd_paid_sum,       sd_kum,        sd_code,    sd_memo,	sd_tag,  sd_pay_date, basic_kum,  basic_25_kum, d_single_sum";
				$value="'$next_date', '$next_180d', '$chu[mb_chu]', '$data[spn_point]', '$data[mb_id]', '$data[od_pack]', '$sd_kum', '$sd_code',     '',              '$sd_tag', '$pay_date', 	 '$my_sd4',  '$sd_kum',       '$my_sd4_751' ";
				$query="insert into aj_mining_who4 ($key) values ($value)";
				$result=sql_query($query,false);
			
				if(!$result){
					alert($LANB[ADM_MSG03], $g4[pathm]); //올바른 방법으로
				}
			}
			
				$cnt++;
				$k = $cnt;
		}
		
		alert($k.'개 후원수당/후원매칭수당을 배당하였습니다.');
		
	}
			//입력 후 처리 메시지
			//goto_url("register_mb_gr_done.php?inp_chk=$inp_chk");
			//alert("Well done!");
				
			if($k == 0) { alert('이미 배정하였습니다.'); } else { alert($k.'개 후원수당/후원매칭수당을 배당하였습니다.'); }
			
			//"); //opener.parent.location.reload();//window.close();
			//goto_url('_900_sudang.php');
			
			?>