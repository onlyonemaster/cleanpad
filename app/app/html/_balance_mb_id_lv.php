<?php
//include_once('./_common.php');
	$too_date = date("Y-m-d", time());
	
	$USD = sql_fetch("select SUM(od_usd) as dd from dm_order where mb_id = '$mb_id' and od_ok = 'ok' ");	
	
	$ASST_IN = sql_fetch("select SUM(cs_asset_in) as dd from dm_asset_in where mb_id = '$mb_id' ");
	$ASST_OT = sql_fetch("select SUM(cs_asset_out) as dd from dm_asset_out where mb_id = '$mb_id' ");
	
	$MB_ASST = $ASST_IN[dd] - $ASST_OT[dd];	
	
	// 레벨 계산
	if($MB_ASST >= 3900 && $MB_ASST 	< 9900)  	{ $MB_Level = 1; $Chul_pnt = 650;  $Chul_kum = 70000;  } else 
	if($MB_ASST >= 9900 && $MB_ASST 	< 19900) 	{ $MB_Level = 2; $Chul_pnt = 650;  $Chul_kum = 70000;  } else
	if($MB_ASST >= 19900 && $MB_ASST 	< 50000) 	{ $MB_Level = 3; $Chul_pnt = 650;  $Chul_kum = 70000;  } else
	
	if($MB_ASST >= 50000 && $MB_ASST 	< 100000) 	{ $MB_Level = 4; $Chul_pnt = 650;  $Chul_kum = 70000;  } else
	if($MB_ASST >= 100000 && $MB_ASST 	< 200000) 	{ $MB_Level = 5; $Chul_pnt = 650;  $Chul_kum = 70000;  } else
	
	if($MB_ASST >= 200000 && $MB_ASST 	< 440000) 	{ $MB_Level = 6; $Chul_pnt = 650;  $Chul_kum = 70000;  } else
	if($MB_ASST >= 440000 && $MB_ASST 	< 880000) 	{ $MB_Level = 7; $Chul_pnt = 650;  $Chul_kum = 70000;  } else
	if($MB_ASST >= 880000 && $MB_ASST 	< 2640000) 	{ $MB_Level = 8; $Chul_pnt = 650;  $Chul_kum = 70000;  } else
	if($MB_ASST >= 2640000  ) 					    { $MB_Level = 9; $Chul_pnt = 650;  $Chul_kum = 70000;  } else { $My_Level = 0; $weeky = 0; }
		
?>