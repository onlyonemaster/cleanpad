 <?
 include_once('./_common.php');
 if ($is_admin != 'super')
    alert('최고관리자만 접근 가능합니다.');
// ($member[mb_level] != 8)
//  alert('센터관리자가 아닙니다.'); 

	$today = strtotime($too_date);  //날짜
	$weekday = date('w', strtotime($too_date));  //요일

	if($weekday==0) $pay_date = ''; //일 -> 화(다음주)
	if($weekday==1) $pay_date = '';  //월 -> 화(다음 주)
	if($weekday==2) $pay_date = '';  //화 -> 화(다음 주)
	if($weekday==3) $pay_date = '';  //수 -> 화(다음 주)
	if($weekday==4) $pay_date = '';  //목 -> 화(다음 주)
	//if($weekday==5) $pay_date = date("Y-m-d",$today+(86400*4)); //금 -> 화(마감일 다음 월요일)
	if($weekday==5) $pay_date = 'deadline'; //금 -> 화(마감일 다음 월요일)	
	if($weekday==6) $pay_date = '';  //토 -> 화(다음 주)

//동일한 날짜 중복 삭제
	$sqlr = " delete from aj_mining_sum where mn_date = '$too_date'";              
	sql_query($sqlr);
	
	$sum_sd1 = sql_fetch("select sum(basic_kum) as sm_sd1 from aj_sudang1 where sd_datetime = '$too_date' " ); //and od_ok = 'ok' 
	$sum_sd2 = sql_fetch("select sum(basic_kum) as sm_sd2 from aj_sudang2 where sd_datetime = '$too_date' " ); //and od_ok = 'ok' 
	$sum_yr = sql_fetch("select sum(rem_sd_kum) as rem_yr from aj_sudang1 where sd_datetime = '$too_date'  and sd_code = 'Daily Mining1' " ); //and od_ok = 'ok' 
	
	//당일 해당 테라수 계산하기
	//$trr = sql_query("select sum(od_pack) as tot_tera from aj_order where od_ok = 'ok' and od_stdate <= '$too_date' and od_endate >= '$too_date' "); 
	$sum_tr = sql_fetch("select sum(od_pack) as sm_tr from aj_order where od_ok = 'ok' and od_stdate <= '$too_date' and od_endate >= '$too_date' "); 
	$sum_terra = $sum_tr[sm_tr];
	
	//후원포인트 가져오기
	$sum_pnt = sql_fetch("select sum(mb_spn_point) as sm_pnt from g5_member where mb_level = '2' "); 
	$who_pnt_sum = $sum_pnt[sm_pnt];
	
	$sudang1 = $sum_sd1[sm_sd1];
	$sudang2 = $sum_sd2[sm_sd2];
	$sudangyr = $sum_yr[rem_yr];
	
	//당일 채굴데이터 불러오기
	$Minn = sql_fetch("select * from aj_mining where mn_date = '$too_date' ");
	
	//1,2년 짜리 계산하기
	
	
	/*$sqln = sql_query("select * from aj_order where (od_type = 1 OR od_type = 2) AND  (od_stdate <= '$too_date' and od_endate >= '$too_date')  "); // 
	$yr12_hap=0;
	for ($j=0; $datan=sql_fetch_array($sqln); $j++) {
		$daily_od12=($Minn[mn_fil_per_tera]*0.8)*$datan[od_pack] - ($Minn[mn_fil_per_tera]*0.8)*$datan[od_pack]*($datan[od_pro]*0.01);
		$yr12_hap=$yr12_hap+$daily_od12;
	}*/
	
	/////// 계산
	$mn_data=$Minn[mn_fil_per_tera];
	$mining80=($Minn[mn_fil_per_tera]*0.8)*$sum_terra;
	
	//후원수당 재원
	$who_su = $mining80 - ($sudang1+$sudang2+$sudangyr);
	$sudang3=$who_su/11*10;
	$sudang4=$sudang3*0.1;	
	$who_value=$sudang3/$who_pnt_sum;
	
	//$timestamp = strtotime("+180 days");
	$timestamp = strtotime($too_date." +180 days");
	$od_endate = date("Y-m-d", $timestamp);
		
	//당일 채굴데이터 불러오기
	//$Dayn = sql_fetch("select * from aj_mining_sum where mn_date = '$too_date' ");	
	$wkdy = sql_fetch("select MAX(mn_weeks) as mx_wks from aj_mining_sum where wkday = 'deadline' ");	
	$mxd = sql_fetch("select * from aj_mining_sum where wkday = 'deadline' and mn_weeks = '$wkdy[mx_wks]' ");	
	$wkdy[mx_wks]=$wkdy[mx_wks]+1; 
	
	if($pay_date == 'deadline') {
		$week_terra = $sum_terra - $mxd[sum_terra];
		$who_pnt_week = $who_pnt_sum - $mxd[who_pnt_sum];
	} else {
		$week_terra = 0;
		$who_pnt_week = 0;
	}

	$key1="mn_date, 	      mn_date_180,   mn_data,     mn_weeks,        mn_mining_data,   sudang1,     sudang2,     sudang3,	  sudang4,	 sum_terra,    week_terra,    who_pnt_sum,  who_pnt_week,   who_value,     year12,        wkday,     sd_memo";
	$value1="'$too_date', '$mn_date_180', '$mn_data',  '$wkdy[mx_wks]', '$mining80',         '$sudang1',  '$sudang2',  '$sudang3', '$sudang4', '$sum_terra', '$week_terra', '$who_pnt_sum', '$who_pnt_week', '$who_value', '$sudangyr', '$pay_date', '$mining' ";
	$queryn="insert into aj_mining_sum ($key1) values ($value1)";
	$result=sql_query($queryn,false);
	
		if($k == 0) { alert('이미 배정하였습니다.'); } else { alert($k.'개 데일리 수당과 추천수당을 배당하였습니다.'); }
		
		//"); //opener.parent.location.reload();//window.close();
		//goto_url('_900_sudang.php');
		
			?>