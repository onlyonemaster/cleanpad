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
include_once('_header_no.html'); 
//440,000 / 1200 = 366.67
$usdt_price = 366.67;
?>

<?php// if($member[mb_level]>10) { ?>



<?php //} else { ?>

<?php
	$date = date("Ymd");
	//if($member[mb_7] == $date && $member[mb_8]) {
?>
	<!--begin::Submit button- ->
	<div class="d-grid mb-10">
		<p align=center>
			<img src="./images/<?=$member[mb_8]?>" width="300">
		</p>
	</div>
	<!--end::Submit button- ->
<?php //} else { ?>
-->

<table width=100%>

		<?php $mcd = $member[mb_id]."pic1_"; ?>
		<tr>
			<td align=center>
			<form enctype='multipart/form-data' action='./pic_img_up.php?mcd=<?=$mcd?>' method='post'>
				<input type=hidden name=lv value='<?=$lv?>'>
				<!--<input type="text" name="picup_id" value="" id="reg_mb_id" class="frm_input half_input" maxlength="255" placeholder="<?php echo $LANB["menu48"] //업로드 대상 UID를 입력하세요 ?>">-->
				<p align=center><font color="white">
				<!--<?php if($member[mb_pic1]) { ?><img src='/uploads/<?=$member[mb_pic1]?>' width=25 height=25><? } ?>-->
				
				<div class="image-upload">
					<label for="file-input">
						<img src="./upload_pic.png" width="110">

					<input id="file-input" type="file" name='myfile' style="display: none;"/>
				</div>
				
				<!--<input type='file' name='myfile' style="width:150px; height:35px;">-->
				<br>
				
				<input type="hidden" name="picup_id" value="<?=$member[mb_id]?>" required placeholder=" <?php echo $LANB["menu62"] //아이디 ?>"> 
				<button class="btn btn-sm fw-bold btn-primary" type="submit" style="width:120px; height:40px;" >File Upload</button>
				
			<!--<img src='/uploads/<?=$member[mb_pic1]?>' width=25 height=25>-->
			</font></p>
			</form>
			</td>
		</tr>
		<!--<tr>
			<td align=left>
				<button class="btn_cancel full_input" onclick="copyToClipboard()"  style="font-size:15px; font-weight: bold;"><?php echo $LANB["menu50"] //>FIL 지갑주소 (복사) ?></button>
				<p id="item-to-copy"><?php echo $config['cf_7'] ?></p><br>
			</td>
		</tr>-->
	</table>
	
<?php// } ?>
	
<?php// } ?>
<?php
//include G5_BBS_PATH.'/newwin.inc.php'; // 팝업레이어
include_once('./tail.sub.php');