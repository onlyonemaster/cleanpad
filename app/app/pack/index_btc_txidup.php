<?
include_once ('./_common.php');
if($od_no) {

		$sql = " update aleo_order_btc 
			set 
				od_txid	= '$od_txid'

			where od_no = '$od_no' ";
		sql_query($sql);

	alert('TXID 캡쳐이미지를 업로드 하세요.', 'index_btc.php');

} else { alert('업로드 권한이 없는 아이디입니다.'); }
?>