<?php
include_once('./_common.php');
include_once('./lang/ko_KR.php');
//if(!$member[mb_id]) alert($LANB[F8_001], '/bbs/login.php?url='.$_SERVER['REQUEST_URI']);
if($member[mb_id] && !$mid) $mid = $member[mb_id];

//if(!$mid)  alert('추천인 아이디가 없습니다.', '/bbs/login.php?url='.$_SERVER['REQUEST_URI']);
//페이지 제목 지정
if(!$lang) $lang = 'ko_KR';
setcookie("lang", $lang, time() + 3600, "/");
include_once "./lang/".$lang.".php";

$g5['title'] = "회원가입";

$subLeftMenu ="false"; //서브페이지 좌측메뉴가 없을때의 화면 예제입니다. theme.config.php 파일에서 전체 적용을 설정해 주세요.

/* 페이지설정 코드 입력! */
//include_once('./head.sub.php');
include_once('../../_header_no2.html'); 
//440,000 / 1200 = 366.67
$usdt_price = 366.67;
?>

<?php if($member[mb_level]>10) { ?>

<?php } else { ?>

<?php
	$date = date("Ymd");
	//if($member[mb_7] == $date && $member[mb_8]) {
?>


<table width=100%>

		<?php if (!$member[mb_8]) { ?>	
		<?php $mcd = $member[mb_id]."pic1_"; ?>
		<tr>
			<td align=center>
			<form enctype='multipart/form-data' action='./join_pic11_upload.php?mcd=<?=$mcd?>' method='post'>
				<input type=hidden name=lv value='<?=$lv?>'>
				<div class="custom-file-upload" id="fileUpload1">
                            <input type="file" id="fileuploadInput" name='myfile'  accept=".png, .jpg, .jpeg">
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
				
				<input type="hidden" name="picup_id" value="<?=$member[mb_id]?>" > 
				<button class="btn btn-sm fw-bold btn-primary" type="submit" style="width:250px; height:40px;" >캡쳐이미지를 업로드 하세요!</button>
			
			<!--<img src='/images/<?=$member[mb_pic1]?>' width=25 height=25>-->
			</font><!--</p>-->
			</form>
			</td>
		</tr>
		<?php } else {  ?>
			<p align='center'><img src='/app/pack/action/images/<?=$member[mb_8]?>' width=300></p>
		<?php } ?>		
		<!--<tr>
			<td align=left>
				<button class="btn_cancel full_input" onclick="copyToClipboard()"  style="font-size:15px; font-weight: bold;"><?php echo $LANB["menu50"] //>FIL 지갑주소 (복사) ?></button>
				<p id="item-to-copy"><?php echo $config['cf_7'] ?></p><br>
			</td>
		</tr>-->
	</table>
	
	
<?php } ?>
<?php
//include G5_BBS_PATH.'/newwin.inc.php'; // 팝업레이어
include_once('./tail.sub.php'); ?>
<?php include_once('../../_footer_no.html'); ?>