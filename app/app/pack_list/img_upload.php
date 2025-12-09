<?php include_once('_common.php'); 
if(!$member[mb_id]) goto_url('/bbs/login.php');
if($member[mb_level]==10) goto_url('/Admin/');

$page_title='IMAGE UPLOAD';
if($page_title=='') $page_title='페이지 제목';
include_once('../_header_no.html'); 
$now_datetime = date("Y-m-d H:i:s", time());
$now_date = date("Y-m-d", time());  

if($_POST[mode]=="input"){

	$mbp=sql_fetch("select mb_8 from g5_member where mb_id = '$member[mb_id]' ");
	if($mbp[mb_8]=='') alert('입금확인용 캡쳐이미지를 업로드하세요!');
	
		
	$ordno=sql_fetch("select * from ai_order where mb_id = '$mb_id' and od_ok = '' ");
	if($ordno[mb_id]) alert('이미 승인 대기중인 패키지가 있습니다!');	
	
	//회원등록
		$now_datetime = date("Y-m-d H:i:s", time()); 
		
		if($od_usd==0) { 
			$od_usd=$my_usd;
			$od_won=$my_usd*1300;
			$od_point=$od_usd*10;
		} else {
			$od_point=$od_usd*10;
		}
		
		$ordcnt=sql_fetch("select count(mb_id) as cnt from ai_order where mb_id='$mb_id' and od_ok = 'ok' ");
		if(!$ordcnt[cnt] && $od_usd<100) alert('첫 임의 매출은 $200 이상을 해야 합니다!');

		if($mb_id){

			$key="mb_id,       od_datetime,      od_pack,     od_usd,     od_won,   od_pic1  ";
			$value="'$mb_id', '$now_datetime',  '$od_pack', '$od_usd', '$od_won',   '$mbp[mb_8]' ";
			$query="insert into ai_order ($key) values ($value)";
			$result=sql_query($query,false);
			
			//if(!$mb_id) $mb_id=$member[mb_id];
			$key="log_datetime,       mb_id,      log_id,           log_table,     log_memo,                    log_ip ";
			$value="'$now_datetime',  '$mb_id',  '$member[mb_id]',  'g5_member',   '$_SERVER[REQUEST_URI]',  '$_SERVER[REMOTE_ADDR]' ";
			$query1="insert into  ai_logon ($key) values ($value)";
			$result=sql_query($query1,false);
			
			$sql = " update g5_member 
			set 
				mb_7 	= '',
				mb_8	= ''				

			where mb_id = '$member[mb_id]' ";
			sql_query($sql);
		}
		
		alert('구매신청이 완료되었습니다.','../index.php');


} else {	

	//if(!$lv_code) $lv_code=3;
	$lv=sql_fetch("select * from ai_level where lv_code='$lv_code' ");
?>

<!-- body -->
	 <div id="appCapsule">
		<div class="section mt-2">			 
			 <div class="row">
                <div class="col">
					<div class="card text-white bg-success mb-2">
						 <li class="splide__slide">
							<div class="bill-box">
							
								
									
								
									<!--<p align=left><font size=4> &nbsp;&nbsp;&nbsp; 캡쳐이미지 업로드</font></p>-->
														
							<iframe id="embeded-content" name=frm_lvtest src="./img_upload_pic.php?od_no=<?=$od_no?>"  width="100%" scrolling="no" frameborder="0"></iframe>							 
							
							
							<script type="text/javascript">
							function resize_frame(id) {
								var frm = document.getElementById("embeded-content");
								function resize() {
									frm.style.height = "auto";	// set default height for Opera
									contentHeight = frm.contentWindow.document.documentElement.scrollHeight;
									frm.style.height = contentHeight + 23 + "px";	// 23px for IE7
								}
								if (frm.addEventListener) {
									frm.addEventListener('load', resize, false);
								} else {
									frm.attachEvent('onload', resize);
								}
							}
							resize_frame('embeded-content');
							</script>
								
							
							</div>
						</li>
						
							
						
					</div>
					<?php
						$odpic=sql_fetch("select * from aleo_order_btc where od_no = '$od_no' ");
					?>
					<div >
						<p align=center><img src='./uploads_btc/<?=$odpic[od_pic1]?>?>' alt='TXID 캡쳐이미지를  업로드 하세요' width='200px'><br></p>
					</div>
				</div>                
            </div>
			
			
			
			
			
			
			
	
			
        </div>
               
<?php } ?>
<?php include_once('../_footer_no.html'); ?>