<?
include_once "_common.php";
include_once(G5_PATH.'/head.sub.php');
include_once '../lang/'.$lang.'.php'; 
?>

<meta http-equiv="content-type" content="text/html; charset=utf-8">
<script>
 nLeft = (screen.availWidth - nWidth)/2;
 nTop = (screen.availHeight - nHeight)/2;
window.top.moveTo(nLeft,nTop);
window.top.resizeTo(480,450);
window.toolbar = no;
</script>
<!--ID 체크 페이지 idcheck.php-->
<?
//include("./dbcon.php");
$mb_id=$_GET[mb_id];
$chu=sql_fetch("select * from g5_member where mb_id='$mb_id'");
//if(!$chu[mb_id]) alert('후원아이디를 바르게 입력하세요!'); //아이디 중복오류입니다.
// Alert 출력후 바로 창 닫음
if (!$chu['mb_id']) {
   alert_close("아이디를 바르게 입력하세요!");
   exit;
} 

//$TCL=sql_fetch("select * from aleonet_member where mb_tree='$whoid' and mb_tree_check = 1 ");
//$TCR=sql_fetch("select * from aleonet_member where mb_tree='$whoid' and mb_tree_check = 2 ");
//if(!$TCL[mb_id]) { $tagleft ='<font color=blue>좌측 레그 : 지정 가능</font>'; } else { $tagleft ='<font color=red>좌측 레그 : 지정 불가</font>'; }
//if(!$TCR[mb_id]) { $tagright ='<font color=blue>우측 레그 : 지정 가능</font>'; } else { $tagright ='<font color=red>우측 레그 : 지정 불가</font>'; }

//if(!$TCL[mb_id] || !$TCR[mb_id]) { $tag ='<font color=blue>후원레그 지정이 가능합니다.<br>레그가 자동으로 지정됩니다.</font>'; } else { $tag ='<font color=red>후원레그 지정이 불가능합니다.<br>다른 후원아이디를 선택하세요!</font>'; }
?>

<p align="center">&nbsp;<p><br /><br />
<h2 align="center"><?//=$config['cf_title']?><?//=$whoid?></h2>
<p align="center">&nbsp;<p>
<?if($cnt[mb_id]){?>
<p align="center"><b><font size=4><?=$whoid?></b><br /><br /> <font size=3>중복된 아이디 입니다. 다른 아이디를 입력하세요! <br /><p>
</p>
<p align="center">&nbsp;<p>
<form>
	<p align="center">
<!--<input type=text style="width:200px; height:40px;" name="whoid">-->
<!--<input type=button style="width:100px; height:40px;" value="중복확인" onClick="chkId();"><!--중복확인-->
<a href="#" onClick="window.close();">
	<button type="button" style="width:100px; height:40px;" value="">닫기</button><!--[닫기]--></a>
<p>
</form><br />
<?}else{?>
<p align="center"><b><font size=3> </b><font size=3><?=$taxg?><br /><p><br />
<p align="center"><b><font size=3>  </b><font size=3><?=$tagleft?><br />
<p align="center"><b><font size=3>  </b><font size=3><?=$tagright?><br />
<p align="center"><b><font size=4><?=$whoid?></b><br /><br /> <font size=3> 아이디가 확인되었습니다! <br /><p><br /><br />
</p>
	<p align="center">&nbsp;<p>
<p align="center"><a href="#" onClick="useID('<?=$mb_chu?>');">
	 <!--<button type="button" style="width:100px; height:40px;" value="">확인</button><!--[ 확인 ]--></a>&nbsp;
	<a href="/Admin/index_menu_25p_4.html?mb_id=<?=$mb_id?>" target='_parent' onClick="window.close();">
	<button type="button" style="width:100px; height:40px;" value="">확인</button><!--[닫기]--></a>
</p>

<input type="text" id="cInput"> <input type="button" value="<?=$mb_chu?>" onclick="setParentText()">
    <br><br>
    <input type="button" value="창닫기" onclick="window.close()">
    
    <script>
        function setParentText(){
        	opener.document.getElementById("pInput").value = document.getElementById("cInput").value
        }
    </script>
<?}?>