 <?php	
	//if(!$member[mb_id]) goto_url('/bbs/login.php');
	$app_link="/app/"; 
	$title_sign='*';
	// include_once($app_link.'_db_info.php'); 
	
	// onclick="return confirm('로그아웃 할까요?');"
	// onclick="return alert('로그아웃 할까요?');" 
	// < input type="hidden" name="mb_id" value="<?=$member[mb_id]? >" >
	// 
	/*  <?=$app_link?>  */
	
	if($member[mb_level]==10 ) {
		if($srch_id) {
			$member[mb_id] = $srch_id;
		} else {
			goto_url ('/Admin');
		}	
	}
	
	$today_date = date("Y-m-d", time()); 	
	
	$app_link="/app/"; 
	$ulink="/app/"; 
	$plink="app";
	$title="ASSET+";
	$title_sub="ASSET+";
	$title_sub2="Asset+";
	
	$price_01=1000000; //1백만	
	
	$pack_01_img_title = "Asset 01";
	$pack_03_img_title = "Asset 03";
	$pack_05_img_title = "Asset 05";
	$pack_10_img_title = "Asset 10";
	
	$pack_01_img = "/app/assets/img/pack_01_img.png"; 	// <?=$pack_img
	$pack_03_img = "/app/assets/img/pack_03_img.png"; 	// <?=$pack_img
	$pack_05_img = "/app/assets/img/pack_05_img.png"; 	// <?=$pack_img
	$pack_10_img = "/app/assets/img/pack_10_img.png"; 	// <?=$pack_img
	
	$od_plan1=100;
	$od_plan2=500;
	$od_plan3=1000;
		
	$_Member = 'g5_member';
	$_Order  = 'app_order';
	
	//$Dly_chks = sql_fetch("select mb_id from app_bns_1 where sd_datetime = '$today_date' and sd_mark_time = '' ");	
	//if(!$Dly_chks[mb_id]) { $Dly_chk='ok'; } else { $Dly_chk=''; }
	
	$Chu_no = sql_fetch("select count(mb_id) as sm from $_Member where mb_chu = '$member[mb_id]' and mb_mysum > 1000000");	
	$_Chu_num = $Chu_no[sm];
	
	
	
	if($_Chu_num==1)  { $_Team_up = 1; } else 
	if($_Chu_num==2)  { $_Team_up = 3; } 
	if($_Chu_num==3)  { $_Team_up = 5; } 
	if($_Chu_num==4)  { $_Team_up = 10; } 
	if($_Chu_num>=5)  { $_Team_up = 15; } 
	
	
	
	// 보너스
	
	$bns_title1 = '데일리';
	$bns_title2 = '매칭';
	$bns_title3 = '추천';
	$bns_title4 = '구매';
	$bns_title5 = '출금';
	
	$bns1 = 'app_bns1';
	$bns2 = 'app_bns2';
	$bns3 = 'app_bns3';
	$bns4 = 'app_bns4';

	$bns10 = sql_fetch("select SUM(sd_kum) as sm from $bns1 where mb_id = '$member[mb_id]' ");
	$bns20 = sql_fetch("select SUM(sd_kum) as sm from $bns2 where mb_id = '$member[mb_id]' ");
	$bns30 = sql_fetch("select SUM(sd_kum) as sm from $bns3 where mb_id = '$member[mb_id]' ");
	$bns40 = sql_fetch("select SUM(sd_kum) as sm from $bns4 where mb_id = '$member[mb_id]' ");	
	$bns_hap = $bns10[sm] + $bns20[sm] + $bns30[sm] + $bns40[sm];
	
	//
	$p_tot = sql_fetch("select SUM(sd_kum) as sm from app_bns_0 where mb_id = '$member[mb_id]' and sd_code = 'total' ");
	$p_dly = sql_fetch("select SUM(sd_kum) as sm from app_bns_0 where mb_id = '$member[mb_id]' and sd_code = 'daily' ");
	$p_rup = sql_fetch("select SUM(sd_kum) as sm from app_bns_0 where mb_id = '$member[mb_id]' and sd_code = 'rollup' ");
	$p_ref = sql_fetch("select SUM(sd_kum) as sm from app_bns_0 where mb_id = '$member[mb_id]' and sd_code = 'referral' ");
	
	//마이닝 보너스
	$mine0 = 'app_bns_0';
	$mine1 = 'app_bns_1';
	$mine2 = 'app_bns_2';
	$mine3 = 'app_bns_3';
	$mine4 = 'app_order';
	$mine5 = 'app_withdraw';
	$mine6 = 'app_withdraw_chu';

	$mine10 = sql_fetch("select SUM(sd_kum) as sm from $mine1 where mb_id = '$member[mb_id]' ");
	$mine20 = sql_fetch("select SUM(sd_kum) as sm from app_bns_2 where mb_id = '$member[mb_id]' ");
	$mine30 = sql_fetch("select SUM(sd_kum) as sm from $mine3 where mb_id = '$member[mb_id]' ");
	$mine40 = sql_fetch("select SUM(sd_kum) as sm from $mine4 where mb_id = '$member[mb_id]' ");
	$mine50 = sql_fetch("select SUM(sd_kum) as sm from $mine5 where mb_id = '$member[mb_id]' ");	
	$min_hap = $mine10[sm] + $mine20[sm] + $mine30[sm] + $mine40[sm];
	$CHUL     = sql_fetch("select Sum(wt_kum) as sm from $mine5  where mb_id = '$member[mb_id]' and wt_gubun = ''    ");
	$CHUL_chu = sql_fetch("select Sum(wt_kum) as sm from $mine5  where mb_id = '$member[mb_id]' and wt_gubun = 'chu' ");	
	
	$dly_sum = $mine10[sm]+$p_dly[sm];
	$rup_sum = $mine20[sm]+$p_rup[sm];
	$chu_sum = $mine30[sm];
	
	$my_sum = $mine10[sm]+$mine20[sm]+$p_dly[sm]+$p_rup[sm]+$p_tot[sm]-$CHUL[sm];
	$my_sum_chu = $mine30[sm]+$p_ref[sm]-$CHUL_chu[sm];
	$leg_sum = $member[mb_mysum]+$member[mb_legsum];
	
	$bns_title1 = '추천';
	$bns_title2 = '매칭';
	
	$mine_title1 = '데일리';
	$mine_title2 = '매칭';
	$mine_title3 = '추천';
	$mine_title4 = '구매';
	$mine_title5 = '출금';
	
	$bnsb_title1 = '추천';
	$bnsb_title2 = '매칭';
	
	$mineb_title1 = '데일리';
	$mineb_title2 = '추천';
	$mineb_title3 = '매칭';
	
	

		
	$Dly    = sql_fetch("select SUM(sd_kum) as sm from $mine1 where mb_id = '$member[mb_id]'  ");
	$Tim    = sql_fetch("select SUM(sd_kum) as sm from $mine2 where mb_id = '$member[mb_id]'  ");
	//$Chu    = sql_fetch("select SUM(sd_kum) as sm from $mine3 where mb_id = '$member[mb_id]'  ");
	$PNT    = sql_fetch("select SUM(sd_kum) as sm from $mine0 where mb_id = '$member[mb_id]'  ");
	$Chu_bnc = sql_fetch("select SUM(sd_kum) as sm from $mine2 where mb_id = '$member[mb_id]' ");		
	
	$MyVal = ($Dly[sm]+$Tim[sm])+$p_dly[sm]+$p_rup[sm]+$p_tot[sm]-$CHUL[sm];	//////////////////////////////////////////
	
	$ODR = sql_fetch("select Sum(od_usd) as sm from $mine4 where mb_id = '$member[mb_id]' and od_ok = 'ok' ");
	
	$CHU = sql_fetch("select Sum(sd_kum) as sm from app_bns_3 where mb_id = '$member[mb_id]'  ");
	
	
	$MyVal_chu =  $CHU[sm]+$p_ref[sm]-$CHUL_chu[sm];
	
	//$ztp = sql_fetch("select * from g4_mb_zettapool  where mb_id = '$member[mb_id]' ");
	
	if($mab[mb_id]) $ab=1;
	if($mau[mb_id]) $au=1;
	if($msb[mb_id]) $sb=1;
	if($msu[mb_id]) $su=1;
	if($ms5[mb_id]) $s5=1;
	//if($ztp[mb_id]) $zp=1;
	
	$mbsite = $ab+$au+$sb+$su+$s5;
	
	$tmup_01 = 30;
	$tmup_02 = 20;
	$tmup_03 = 10;
	$tmup_04 = 8;
	$tmup_05 = 7;
	
	$tmup_06 = 4;
	$tmup_07 = 4;
	$tmup_08 = 4;
	$tmup_09 = 4;
	$tmup_10 = 4;
	
	$tmup_11 = 1;
	$tmup_12 = 1;
	$tmup_13 = 1;
	$tmup_14 = 1;
	$tmup_15 = 1;
	
	
?>
<!--
	<select name="mb_center" class="form-control"  style="font-size:12px;" onchange="location.href='<?=$_SERVER[PHP_SELF]?>?>&mb_center='+this.value">									
		<option value="">센터를 선택하세요.</option>																								
		<?php
			$sql = sql_query("select cnt_id, cnt_name from app_center order by cnt_name");
			for ($i=0; $data=sql_fetch_array($sql); $i++) {
		?>
			<option value="<?php echo("$data[cnt_id]");?>" <? if($row[mb_center] == $data[cnt_id]) echo "selected"; ?>><?php echo("$data[cnt_name]");?>  </option>
		<? 	}	?>
	</select>
-->
	
	
	

 