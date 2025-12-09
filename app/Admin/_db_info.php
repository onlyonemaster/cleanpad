 <?php	
	/*
	if(!$member[mb_id]) goto_url('/bbs/login.php');
	//if($member[mb_id] == '292333') $member[mb_id] = '325516';
	
	if($member[mb_level]==10 ) {
		if($srch_id) {
			$member[mb_id] = $srch_id;
		} else {
			goto_url ('/Admin');
		}	
	}
	 // onclick="return confirm('로그아웃 할까요?');"
	 // onclick="return alert('로그아웃 할까요?');" 
	// < input type="hidden" name="mb_id" value="<?=$member[mb_id]? >" >
	//  <?=$app_link?>  */
	
	$mtitle="Admin";
	$ulink="_admin";
	$img_ulink="_admin/uploads";
	$tree_info="tree_alb.php?search_id=top";
	
	$_Member     = 'g5_member';
	$_Order      = 'app_order';
	$MINING     = 'app_mining';
	$MINING_SUM = 'app_mining_sum';
	
	// 보너스
	$app_bns_1 = 'app_bns_1';
	$app_bns_2 = 'app_bns_2';
	
	
	// 
	$TODAY_PPS	=	0;
	$TODAY_ORS	=	0;
	$TODAY_SUM	=	0;
	
	
	

	
	/*
	//장비 보너스
	$device1 = 'aleo_sudang_d1_400';
	$device2 = 'aleo_sudang_d2_400';
	$device3 = 'aleo_sudang_d3_400';
	$device4 = 'aleo_sudang_d4_400';
	
	//$ORDERs_bit = 'aleo_bit_order';
	
	/*
	$today_date = date("Y-m-d", time()); 	
	
	
	$ulink="/alu/";	
	$plink="alu";
	
		
	$members = 'aleo_member';
	$ORDERs = 'aleo_order';
	$ORDERs_bit = 'aleo_bit_order';
	
	//장비 보너스
	$bns1 = 'aleo_sudang_d1_400';
	$bns2 = 'aleo_sudang_d2_400';
	$bns3 = 'aleo_sudang_d3_400';
	$bns4 = 'aleo_sudang_d4_400';

	$bns10 = sql_fetch("select SUM(rem_sd_kum) as sm from $bns1 where mb_id = '$member[mb_id]' ");
	$bns20 = sql_fetch("select SUM(rem_sd_kum) as sm from $bns2 where mb_id = '$member[mb_id]' ");
	$bns30 = sql_fetch("select SUM(rem_sd_kum) as sm from $bns3 where mb_id = '$member[mb_id]' ");
	$bns40 = sql_fetch("select SUM(rem_sd_kum) as sm from $bns4 where mb_id = '$member[mb_id]' ");	
	$bns_hap = $bns10[sm] + $bns20[sm] + $bns30[sm] + $bns40[sm];
	
	//마이닝 보너스
	$mine1 = 'aleo_sudang_m1';
	$mine2 = 'aleo_sudang_m2';
	$mine3 = 'aleo_sudang_m3';
	$mine4 = 'aleo_sudang_m4';

	$mine10 = sql_fetch("select SUM(sd_kum) as sm from $mine1 where mb_id = '$member[mb_id]' ");
	$mine20 = sql_fetch("select SUM(sd_kum) as sm from $mine2 where mb_id = '$member[mb_id]' ");
	$mine30 = sql_fetch("select SUM(sd_kum) as sm from $mine3 where mb_id = '$member[mb_id]' ");
	$mine40 = sql_fetch("select SUM(sd_kum) as sm from $mine4 where mb_id = '$member[mb_id]' ");	
	$min_hap = $mine10[sm] + $mine20[sm] + $mine30[sm] + $mine40[sm];
	
	$bns_title1 = '추천';
	$bns_title2 = '매칭';
	
	$mine_title1 = '데일리';
	$mine_title2 = '추천';
	$mine_title3 = '매칭';
	
	$bnsb_title1 = '추천';
	$bnsb_title2 = '매칭';
	
	$mineb_title1 = '데일리';
	$mineb_title2 = '추천';
	$mineb_title3 = '매칭';

	$ODP=sql_fetch("select sum(od_pack) as sm from $ORDERs where mb_id = '$member[mb_id]' and od_ok = 'ok' ");
	
	$chu_num = sql_fetch("select count(mb_id)  as sm from $members where mb_chu = '$member[mb_id]' ");
	$chu_sum = sql_fetch("select sum(mb_mysum) as sm from $members where mb_chu = '$member[mb_id]' ");
	$mb = sql_fetch("select * from $members where mb_id = '$member[mb_id]' ");
	
	$mab = sql_fetch("select * from app_member where mb_id = '$member[mb_id]' ");
	$mau = sql_fetch("select * from aleo_member    where mb_id = '$member[mb_id]' ");
	$msb = sql_fetch("select * from aspdao_member  where mb_id = '$member[mb_id]' ");
	$msu = sql_fetch("select * from aleosp_member  where mb_id = '$member[mb_id]' ");
	$ms5 = sql_fetch("select * from aspd50_member  where mb_id = '$member[mb_id]' ");
	
	//$ztp = sql_fetch("select * from g4_mb_zettapool  where mb_id = '$member[mb_id]' ");
	
	if($mab[mb_id]) $ab=1;
	if($mau[mb_id]) $au=1;
	if($msb[mb_id]) $sb=1;
	if($msu[mb_id]) $su=1;
	if($ms5[mb_id]) $s5=1;
	//if($ztp[mb_id]) $zp=1;
	
	$mbsite = $ab+$au+$sb+$su+$s5;
?>
	
	
	

 