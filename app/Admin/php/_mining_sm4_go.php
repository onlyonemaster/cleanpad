 <?
 include_once('./_common.php');
 if ($is_admin != 'super')
    alert('최고관리자만 접근 가능합니다.');
// ($member[mb_level] != 8)
//  alert('센터관리자가 아닙니다.');

////////////////////////////////////
////////////////////////////////////	aleonet 후원점수 실시간계 
////////////////////////////////////

	//초기화
	$sql = sql_query("select mb_id from aleonet_member ");
	for ($i=0; $data=sql_fetch_array($sql); $i++) {
		
		$sqls = "update aleonet_member
			set 
				mb_mysums = 0,
				mb_lesums = 0,
				mb_risums = 0
			where mb_id = '$data[mb_id]' ";              
		sql_query($sqls);			 
	}	
	
	///////////////
	//mb_mysum1y 계산
	$sqlss = sql_query("select * from aleonet_member order by mb_depth desc");
	for ($iii=0; $datans=sql_fetch_array($sqlss); $iii++) {
			
		//본인 매출
		$my_sumy = sql_fetch("select sum(od_pack) as cn_sum from aleonet_order where mb_id = '$datans[mb_id]' and od_ok = 'ok' and  (od_stdate <= '$too_date' and od_endate >= '$too_date') ");  
		
		//코인합계 업데이트
		if($datans[mb_id]){
			$sqlsn = "update aleonet_member
				set 
					mb_mysums = '$my_sumy[cn_sum]'
				where mb_id = '$datans[mb_id]' ";              
			sql_query($sqlsn);			 
		}
	}

	//산하 좌우
	$sql = sql_query("select * from aleonet_member order by mb_depth desc"); //mb_id,  in_chu1, in_daily  'cyc00700'
	for ($i=0; $data=sql_fetch_array($sql); $i++) {
			
		$LeLg = sql_fetch("select mb_id, mb_mysums, mb_lesums,   mb_risums from aleonet_member where mb_tree = '$data[mb_id]' and mb_tree_check = 1 ");
		$RiLg = sql_fetch("select mb_id, mb_mysums, mb_lesums,   mb_risums  from aleonet_member where mb_tree = '$data[mb_id]' and mb_tree_check = 2 ");
			
		//좌우 산하합계 업데이트
			//$coin_sum = sql_fetch("select sum(od_pack) as cn_sum from aj_order where mb_id = '$data[mb_id]' ");
			
			if($data[mb_id]) {
				$left_sum = $LeLg[mb_mysums] + $LeLg[mb_lesums] + $LeLg[mb_risums];
				$right_sum = $RiLg[mb_mysums] + $RiLg[mb_lesums] + $RiLg[mb_risums];
				
			} else {
				$left_sum = 0;
				$right_sum = 0;
			}
			
			$min_spn = min($left_sum, $right_sum);
			$tot_spn_point = $tot_spn_point + $min_spn;
			
			$date = date("Ymd");
			$sqls = " update aleonet_member
				set 
					mb_lesums 	 = '$left_sum',
					mb_risums 	 = '$right_sum',
					mb_spn_points = '$min_spn'
				where mb_id = '$data[mb_id]' ";
			sql_query($sqls);
		
			
		
	}
	
			
	
	//alert($tot_spn_point.'포인트를 배당하였습니다.');
	
	// 오늘 pps 당 채굴값
	$today_pps = sql_fetch("select mn_per_pps from aleonet_mining where mn_date = '$too_date' "); 
	
	//오늘 pps 합계
	$today_pps_amount = sql_fetch("select sum(od_pack) as sm from aleonet_order where od_ok = 'ok' and  (od_stdate <= '$too_date' and od_endate >= '$too_date') "); 
	
	// 오늘 데일리 합        +  오늘 추천수당 합     +  오늘 추천매칭 합
	$today_hap_m1 = sql_fetch("select sum(sd_kum) as sm from aleonet_mine_1s where sd_datetime = '$too_date' "); 
	$today_hap_m2 = sql_fetch("select sum(sd_kum) as sm from aleonet_mine_2s where sd_datetime = '$too_date' "); 
	$today_hap_m3 = sql_fetch("select sum(sd_kum) as sm from aleonet_mine_3s where sd_datetime = '$too_date' "); 
	
	// 오늘 후원 총 재원   = (오늘 채굴값               * 오늘 채굴 참여량     ) - (오늘 데일리 합        +  오늘 추천수당 합     +  오늘 추천매칭 합    );	
	$today_who_amount = ($today_pps[mn_per_pps] * $today_pps_amount[sm]) - ($today_hap_m1[sm] + $today_hap_m2[sm] + $today_hap_m3[sm]);
		
	// 오늘 후원 N값
	$today_who_N_val = ($today_who_amount/11*10) / $tot_spn_point;
	
	/////alert(' 1 - '.$tot_spn_point.' 2 - '.$today_pps[mn_per_pps].' 3 - '.$today_hap_m1[sm].' 4 - '.$today_hap_m2[sm].' 5 - '.$today_hap_m3[sm].' 6 - '.$today_who_N_val.' 7 - '.$tot_spn_point.' 8 - '.$today_who_amount );
		
		//alert($tot_spn_point.'포인트를 배당하였습니다.');
	
////////////////////////////////////
////////////////////////////////////	aleonet 후원수당 본계산 
////////////////////////////////////	
	
	//전체 for
	
	//동일한 날짜 중복 삭제
	$sql = " delete from aleonet_mine_4s where sd_datetime = '$too_date'";              
	sql_query($sql);

	// 후원점수 실시간 계산	
	
	$sudang1_sum=0;
	//후원점수 득점자 명단 호출
	$sql = sql_query("select * from aleonet_member where  mb_spn_points > 0 "); // 
	$cnt=0;
	for ($i=0; $data=sql_fetch_array($sql); $i++) {

		$sd_code = 'm4'; // 후원수당
		
		
		
		// 오늘 후원 배정값  = 오늘 후원 N값       * 후원 포인트
		$today_mine_rate = $today_who_N_val * $data[mb_spn_points];
	
		
		if ($today_mine_rate>0) {

			$key="sd_datetime,   mb_id,    		 mb_memo,     	bmb_id,         sd_paid_sum,      		sd_kum,              sd_code,       sd_memo1,     		sd_memo2,     		 sd_memo3, 		  	   sd_tag,         sd_pay_date 	";
			$value="'$too_date', '$data[mb_id]', '$mb[mb_chu]', '$data[mb_id]', '$data[sd_paid_sum]', 	'$today_mine_rate', '$sd_code',    '$data[mb_lesums]',  '$data[mb_risums]',  '$data[mb_spn_points]',  '$data[od_no]',  '$pay_date' 	";
			$query="insert into aleonet_mine_4s ($key) values ($value)";
			$result=sql_query($query,false);			

			if(!$result){
				alert($LANB[ADM_MSG03], $g4[pathm]); //올바른 방법으로
			}
	
			$cnt++;
			$k = $cnt;
		}
		
	}  // for 종료

		if($k == 0) { alert('1 이미 배정하였습니다.'); } else { alert($k.'개 1 데일리 수당과 추천수당을 배당하였습니다.'); }
		
		// include_once('./_mining_m2_go.php');
		
		//"); //opener.parent.location.reload();//window.close();
		//goto_url('_900_sudang.php');
		
		