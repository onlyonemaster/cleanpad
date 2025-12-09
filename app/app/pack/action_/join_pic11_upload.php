<?
include_once ('./_common.php');
?>
<?php
// 설정
$cnt=sql_fetch("select * from g5_member where mb_id='$picup_id'");
//$ord=sql_fetch("select * from ai_order where mb_id='$picup_id' and od_pic1 = '' ");
if(!$cnt[mb_id]) alert('업로드 파일 UID는 등록아이디가 아닙니다.');
if($cnt[mb_chu] == $member[mb_id] || $cnt[mb_id] == $member[mb_id]) {

$uploads_dir = './images';
$allowed_ext = array('jpg','jpeg','png','gif','JPG','PNG','GIF');
 
// 변수 정리
$error = $_FILES['myfile']['error'];
$name = $_FILES['myfile']['name'];
$ext = array_pop(explode('.', $name));
 
// 오류 확인
if( $error != UPLOAD_ERR_OK ) {
	switch( $error ) {
		case UPLOAD_ERR_INI_SIZE:
		case UPLOAD_ERR_FORM_SIZE:
			echo "<br><br><br><br><font color=red>파일이 너무 큽니다. ($error)</font><br><br><br>";
			break;
		case UPLOAD_ERR_NO_FILE:
			echo "<br><br><br><br><font color=red>파일이 첨부되지 않았습니다. ($error)</font><br><br><br>";
			break;
		default:
			echo "<br><br><br><br><font color=red>파일이 제대로 업로드되지 않았습니다. ($error)</font><br><br><br>";
	}
	exit;
}
 
// 확장자 확인
if( !in_array($ext, $allowed_ext) ) {
	echo "허용되지 않는 확장자입니다.";
	exit;
}
 
// 파일 이동
$ctn=sql_fetch("select count(mb_id) as ct from aleo_order where mb_id='$member[mb_id]' ");
$od_num=$ctn[ct]+1;

if(!$member[mb_9]) $member[mb_9]=0;
$name = 'pic1_'.$picup_id.$od_num.'.'.$ext;
move_uploaded_file( $_FILES['myfile']['tmp_name'], "$uploads_dir/$name");

// 파일 정보 출력
echo "<h2>파일 정보</h2>
<ul>
	<li>파일명: $name</li>
	<li>확장자: $ext</li>
	<li>파일형식: {$_FILES['myfile']['type']}</li>
	<li>파일크기: {$_FILES['myfile']['size']} 바이트</li>
</ul>";

		$date = date("Ymd");
			
		$sql = " update aleo_order 
			set 
				od_pic1 	= '$name'

			where mb_id = '$picup_id' and od_pic1 = '' ";
		sql_query($sql);
		
		$mb_9cnt=$member[mb_9]+1;
		$sql = " update g5_member 
			set 
				mb_8	= '$name'

			where mb_id = '$member[mb_id]' ";
		sql_query($sql);
		
		echo(" 
				<script>
					window.parent.location.reload(); // 부모창 새로고침
					window.parent.location.href = url; //url 입력

				</script>
			");

alert('File upload complete!');



} else { alert('You do not have permission to upload.'); }
?>