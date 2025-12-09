<?php 
include_once("./_common.php"); 
include_once(G5_LIB_PATH.'/PHPExcel.php');

//if (!$is_admin =="super")
 // alert_close("최고 관리자 영역 입니다.");

function column_char($i) { return chr( 65 + $i ); }

$headers = array('번호', 'wt_datetime', 	'이름',  '아이디', '신청금액', '수수료(5%)', '실제금액', '입금액(90%)', 'SP금액(10%)', '은행', '계좌번호', '예금주'   );
$widths  = array(8, 	 25, 	        12, 	20,      20,     20,      20,          20,      20,          20,           20,    20      );
$header_bgcolor = '#FFABCDEF';
$last_char = column_char(count($headers) - 1);

$td_datetime = date("Y-m-d", time());
//$sql    = "select * from aj_order where od_ok = 'ok'  and od_date >= '$st_date1' and od_date <= '$st_date7'  order by od_date  ";
	
	if ($mb_id) {
		$sql = "
			(SELECT wt_datetime, mb_id, wt_kum, wt_susu,  wt_sil_kum,  wt_ipkum,  sp_kum,  wt_bank,  wt_bank_no,  wt_bank_ju  from app_withdraw where mb_id = '$mb_id' ) 
			";
	} else {
		$sql = "
			(SELECT wt_datetime, mb_id, wt_kum, wt_susu,  wt_sil_kum,  wt_ipkum,  sp_kum,  wt_bank,  wt_bank_no,  wt_bank_ju  from app_withdraw ) 
			";
	}
		
		
		
		
		/* 		UNION ALL 
		(SELECT sd_datetime, mb_id, sd_kum, sd_code, sd_pay_date from aj_sudang6 where  sd_pay_date = '$sd_pay_date') 
		UNION ALL 
		(SELECT sd_datetime, mb_id, sd_kum, sd_code, sd_pay_date from aj_sudang7 where  sd_pay_date = '$sd_pay_date') */
	
$result = sql_query($sql);
for($i=1; $row=sql_fetch_array($result); $i++) {

   $mb = sql_fetch("select  mb_id, mb_name from g5_member WHERE mb_id = '$row[mb_id]' "); 
   //if ($row['mb_sex'] =="M") { $mb_sex ="남자"; } else if ($row['mb_sex'] =="F"){ $mb_sex ="여자"; } 

    $rows[] = 
	 array(
	   $i,
	   $row[wt_datetime],
	   $mb[mb_name],
	   $row[wt_bank_ju],               
	   $row[mb_id],
	   $row[wt_kum],
	   $row[wt_susu],
	   $row[wt_sil_kum],
	   $row[wt_ipkum],
	   $row[sp_kum],
	   $row[wt_bank],
	   $row[wt_bank_no]
	 );
}

$data = array_merge(array($headers), $rows);

$excel = new PHPExcel();
$excel->setActiveSheetIndex(0)->getStyle( "A1:${last_char}1" )->getFill()->setFillType(PHPExcel_Style_Fill::FILL_SOLID)->getStartColor()->setARGB($header_bgcolor);
$excel->setActiveSheetIndex(0)->getStyle( "A:$last_char" )->getAlignment()->setVertical(PHPExcel_Style_Alignment::VERTICAL_CENTER)->setWrapText(true);
foreach($widths as $i => $w) $excel->setActiveSheetIndex(0)->getColumnDimension( column_char($i) )->setWidth($w);
$excel->getActiveSheet()->fromArray($data,NULL,'A1');

header("Content-Type: application/octet-stream");
header("Content-Disposition: attachment; filename=\"Widthdraw-".$td_datetime.".xls\"");
header("Cache-Control: max-age=0");

$writer = PHPExcel_IOFactory::createWriter($excel, 'Excel5');
$writer->save('php://output');
?>