 <?php
	$ulink="/flb/";
	$plink="flb";
	$title="SPDAO B";	
	
	$bns1 = 'aspdao_sudang_m1';
	$bns2 = 'aspdao_sudang_m2';
	$bns3 = 'aspdao_sudang_m30';
	$bns4 = 'aspdao_sudang_m40';
	
	$members = = 'aspdao_member';
	$orders = = 'aspdao_order';
	
	$mine1 = sql_fetch("select SUM(sd_kum) as sm from $bns1 where mb_id = '$member[mb_id]' ");
	$mine2 = sql_fetch("select SUM(sd_kum) as sm from $bns2 where mb_id = '$member[mb_id]' ");
	$mine3 = sql_fetch("select SUM(sd_kum) as sm from $bns3 where mb_id = '$member[mb_id]' ");
	$mine4 = sql_fetch("select SUM(sd_kum) as sm from $bns4 where mb_id = '$member[mb_id]' ");
	
	$min_hap = $mine1[sm] + $mine2[sm] + $mine3[sm] + $mine4[sm];
	
	$bns_title1 = '데일리';
	$bns_title2 = '추천';
	$bns_title3 = '후원';
	$bns_title4 = '매칭';

	if($member[mb_id] == '292333') $member[mb_id] = '315069';
 ?>
 
 