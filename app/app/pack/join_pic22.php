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
<script>
function copyToClipboard() {
  const str = document.getElementById('item-to-copy').innerText
  const el = document.createElement('textarea')
  el.value = str
  el.setAttribute('readonly', '')
  el.style.position = 'absolute'
  el.style.left = '-9999px'
  document.body.appendChild(el)
  el.select()
  document.execCommand('copy')
  document.body.removeChild(el)
  alert(`FIL 파일코인 지갑주소 복사완료 : ${str}`)
}

</script>
<?php if($member[mb_level]>10) { ?>



<?php } else { ?>

<h3 align=center> BITCOIN 패키지 구매</h3>
<table width=100%>

		
		<?php $mcd = $member[mb_id]."pic1_"; ?>
		<tr>
			<td align=center>
			<form enctype='multipart/form-data' action='./join_pic22_upload.php?mcd=<?=$mcd?>' method='post'>
				
				<!--<input type="text" name="picup_id" value="" id="reg_mb_id" class="frm_input half_input" maxlength="255" placeholder="<?php echo $LANB["menu48"] //업로드 대상 UID를 입력하세요 ?>">-->
				<p align=center>
				<!--<?php if($member[mb_pic1]) { ?><img src='/uploads/<?=$member[mb_pic1]?>' width=25 height=25><? } ?>-->
				
				<input type='file' name='myfile' style="width:150px; height:35px;">
				<br>
				
				<input type="text" name="picup_id" value="<?=$member[mb_id]?>" style="width:100px; height:30px;" required placeholder="TokenCan <?php echo $LANB["menu62"] //아이디 ?>"> 
				<button class="btn_submit half_-input" type="submit" style="width:50px; height:30px;" >				
				확인
			</button>
				
			<!--<img src='/uploads/<?=$member[mb_pic1]?>' width=25 height=25>-->
			</p>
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
<?php } ?>
<?php
//include G5_BBS_PATH.'/newwin.inc.php'; // 팝업레이어
include_once('./tail.sub.php');