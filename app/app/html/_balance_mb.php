<?php
//include_once('./_common.php');
	$too_date = date("Y-m-d", time());
	
	$USD = sql_fetch("select SUM(od_usd) as dd from dm_order where mb_id = '$member[mb_id]' and od_ok = 'ok' ");
	
	$JKchu = sql_fetch("select SUM(cs_sd_chu_in) as dd from dm_sd_chu where mb_id = '$member[mb_id]'  ");
	$CTchu = sql_fetch("select SUM(cs_sd_chu_in) as dd from dm_sd_chu where mb_id = '$member[mb_id]' and (cs_memo = 'ct' or cs_memo = 'ctchu') ");
	
	$CAIN = sql_fetch("select   SUM(cs_cash_in) as dd from dmc_cashop_in where mb_id = '$member[mb_id]'  ");
	$CAINcb = sql_fetch("select SUM(cs_cash_in) as dd from dmc_cashop_in_cb where mb_id = '$member[mb_id]' ");
	$CAOT = sql_fetch("select   SUM(cs_cash_out) as dd from dmc_cash_out where mb_id = '$member[mb_id]' ");
	
	$CRIN = sql_fetch("select SUM(cs_asset_in) as dd from dm_asset_in where mb_id = '$member[mb_id]' ");
	$CRINC = sql_fetch("select SUM(cs_asset_in) as dd from dm_asset_in_c10 where mb_id = '$member[mb_id]' ");
	$CROT = sql_fetch("select SUM(cs_asset_out) as dd from dm_asset_out where mb_id = '$member[mb_id]' ");
	
	$SPIN = sql_fetch("select SUM(cs_shop_in) as dd from dmc_cashop_in where mb_id = '$member[mb_id]' ");
	$SPINcb = sql_fetch("select SUM(cs_shop_in) as dd from dmc_cashop_in_cb where mb_id = '$member[mb_id]' ");
	$SPINcm = sql_fetch("select SUM(cs_shop_in) as dd from dmc_cashop_in_cm where mb_id = '$member[mb_id]' ");
	$SPOT = sql_fetch("select SUM(cs_shop_out) as dd from dmc_shop_out where mb_id = '$member[mb_id]' ");
	
	$WDRW = sql_fetch("select SUM(ch_chul_usd) as dd from dm_withdraw where mb_id = '$member[mb_id]' and od_ok = 'ok' ");
	
	$MY_USD =  $USD[dd];
	$MY_CASH = $CAIN[dd] + $CAINcb[dd] - $CAOT[dd];
	$MY_CASHn = $CAIN[dd] + $CAINcb[dd] - $CAOT[dd];
	
	$MY_CASH1 = floor($MY_CASH*10);
	$MY_CASH2 = $MY_CASH1 % 10;
	
	//$MY_CASH = floor($MY_CASH);
	
	$MY_ASST_in = $CRIN[dd] + $CRINC[dd];
	$MY_ASST_out = $CROT[dd];
	$MY_ASST = $CRIN[dd] + $CRINC[dd] - $CROT[dd];
	
	$MY_SHOP = $SPIN[dd] + $SPINcb[dd] + $SPINcm[dd] - $SPOT[dd];
	$MY_NVST = $IVIN[dd] - $IVOT[dd];
	
	$MY_ASST1 = floor($MY_ASST*10);
	$MY_ASST2 = $MY_CASH1 % 10;
	
	$SPNTIN = sql_fetch("select SUM(cs_shop_pnt_in) as dd from dm_shop_pnt_in where mb_id = '$member[mb_id]' ");
	$SPNTOT = sql_fetch("select SUM(cs_shop_pnt_out) as dd from dm_shop_pnt_out where mb_id = '$member[mb_id]' ");

	$MY_SHOP_PNT = $SPNTIN[dd] - $SPNTOT[dd];
	
	$MY_SHOP_PNT_krw = $MY_SHOP_PNT * 100;
	$MY_CRDT_krw = $MY_CRDT * 130;
	
	// 레벨 계산
	if($MY_ASST >= 4900 && $MY_ASST 	< 12400)  	{ $My_Level = 1; $Chul_pnt = 550;   $Chul_kum = 60000;  } else 
	if($MY_ASST >= 12400 && $MY_ASST 	< 24900) 	{ $My_Level = 2; $Chul_pnt = 550;   $Chul_kum = 60000;  } else
	if($MY_ASST >= 24900 && $MY_ASST 	< 62500) 	{ $My_Level = 3; $Chul_pnt = 1100;  $Chul_kum = 120000;  } else
	
	if($MY_ASST >= 62500 && $MY_ASST 	< 125000) 	{ $My_Level = 4; $Chul_pnt = 1840;  $Chul_kum = 200000;  } else
	if($MY_ASST >= 125000 && $MY_ASST 	< 250000) 	{ $My_Level = 5; $Chul_pnt = 2760;  $Chul_kum = 300000;  } else
	
	if($MY_ASST >= 250000 && $MY_ASST 	< 550000) 	{ $My_Level = 6; $Chul_pnt = 3960;  $Chul_kum = 430000;  } else
	if($MY_ASST >= 550000 && $MY_ASST 	< 1100000) 	{ $My_Level = 7; $Chul_pnt = 7840;  $Chul_kum = 850000;  } else
	if($MY_ASST >= 1100000 && $MY_ASST 	< 3300000) 	{ $My_Level = 8; $Chul_pnt = 15690;  $Chul_kum = 1700000;  } else
	if($MY_ASST >= 3300000  ) 					    { $My_Level = 9; $Chul_pnt = 32300;  $Chul_kum = 3500000;  } else
	{ $My_Level = 0; $weeky = 0; }
	
	$MLV = sql_fetch("select * from dm_level where lv_code = '$My_Level' ");
	
	//$CHU_CNT = sql_fetch("select count(mb_id) as cnt from g5_member where mb_chu = '$member[mb_id]' ");
	//$My_chu_num=$CHU_CNT[cnt];
	
	// 매출 추천인 카운터
	$sql = sql_query("select mb_id from g5_member where mb_chu = '$member[mb_id]' ");
	
	$chu_cnt = 0;
	for ($i=0; $datan=sql_fetch_array($sql); $i++) {
		$chu_USD = sql_fetch("select SUM(od_usd) as dd from dm_order where mb_id = '$datan[mb_id]' and od_ok = 'ok' ");
		
		if($chu_USD[dd]>0) $chu_cnt = $chu_cnt + 1;								
	}
	$My_chu_num = $chu_cnt;							
?>