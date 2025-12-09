<?php
//include_once('./_common.php');
	$too_date = date("Y-m-d", time());
	
	$USD = sql_fetch("select SUM(od_usd) as dd from dm_order where mb_id = '$mb_chu' and od_ok = 'ok' ");	
	
	$ASST_IN = sql_fetch("select SUM(cs_asset_in) as dd from dm_asset_in where mb_id = '$mb_chu' ");
	$ASST_OT = sql_fetch("select SUM(cs_asset_out) as dd from dm_asset_out where mb_id = '$mb_chu' ");
	
	$MBC_ASST = $ASST_IN[dd] - $ASST_OT[dd];	
	
	// 레벨 계산
	if($MBC_ASST >= 3900 && $MBC_ASST 	< 9900)  	{ $chu_Lv = 1; $Chul_pnt = 650;  $Chul_kum = 70000;  } else 
	if($MBC_ASST >= 9900 && $MBC_ASST 	< 19900) 	{ $chu_Lv = 2; $Chul_pnt = 650;  $Chul_kum = 70000;  } else
	if($MBC_ASST >= 19900 && $MBC_ASST 	< 50000) 	{ $chu_Lv = 3; $Chul_pnt = 650;  $Chul_kum = 70000;  } else
	
	if($MBC_ASST >= 50000 && $MBC_ASST 	< 100000) 	{ $chu_Lv = 4; $Chul_pnt = 650;  $Chul_kum = 70000;  } else
	if($MBC_ASST >= 100000 && $MBC_ASST 	< 200000) 	{ $chu_Lv = 5; $Chul_pnt = 650;  $Chul_kum = 70000;  } else
	
	if($MBC_ASST >= 200000 && $MBC_ASST 	< 440000) 	{ $chu_Lv = 6; $Chul_pnt = 650;  $Chul_kum = 70000;  } else
	if($MBC_ASST >= 440000 && $MBC_ASST 	< 880000) 	{ $chu_Lv = 7; $Chul_pnt = 650;  $Chul_kum = 70000;  } else
	if($MBC_ASST >= 880000 && $MBC_ASST 	< 2640000) 	{ $chu_Lv = 8; $Chul_pnt = 650;  $Chul_kum = 70000;  } else
	if($MBC_ASST >= 2640000  ) 					    { $chu_Lv = 9; $Chul_pnt = 650;  $Chul_kum = 70000;  } else { $chu_Lv = 0; $weeky = 0; }
		
?>