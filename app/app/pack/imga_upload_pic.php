<?php
include_once('./_common.php');

/* 페이지설정 코드 입력! */
//include_once('./head.sub.php');
include_once('../_header_nono.html'); 

?>

<?php if($member[mb_level]>10) { ?>

<?php } else { ?>

<?php
	$date = date("Ymd");
	//if($member[mb_7] == $date && $member[mb_8]) {
	$pic_num=1;	
?>
<body style="background-color:white;">
<!-- App Capsule -->
    
	
<table width=100%>

		<?php //$pic_num = 1; ?>
		<tr>
			<td align=center>
			<form enctype='multipart/form-data' action='./imga_upload_pic_up.php' method='post'>
				<input type="hidden" name="picup_id" value="<?=$member[mb_id]?>" >
				<input type="hidden" name="od_no" value='<?=$od_no?>'>
				<div class="custom-file-upload" id="fileUpload1">
                            <input type="file" id="fileuploadInput" name='myfile'  accept=".png">
                            <label for="fileuploadInput">
                                <span>
                                    <strong>
                                        <ion-icon name="arrow-up-circle-outline"></ion-icon>
                                        <i>Upload a Photo</i>
                                    </strong>
                                </span>
                            </label>
                        </div>
				
				<!--<input type='file' name='myfile' style="width:150px; height:35px;">https://ai1000.cafe24.com/app/pack/action/uploads/pic1_test100.png-->
				<br>
				
				 
				<button class="btn btn- fw-bold btn-primary btn-block" type="submit"  >TXID 캡쳐 이미지 업로드</button>
				
				<!--<img src='/images/<?=$member[mb_pic1]?>' width=25 height=25>-->
				<!--</p>-->
			</form>
			</td>
		</tr>

	</table>
	
	
<?php } ?>
<?php
//include G5_BBS_PATH.'/newwin.inc.php'; // 팝업레이어
include_once('./tail.sub.php'); ?>
<?php include_once('../_footer_no.html'); ?>