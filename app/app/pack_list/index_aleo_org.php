<?php include_once('_common.php'); 
  include_once('./_db_info.php');
  
  $page_title='ALEO 마이닝 패키지';
  include_once('../_header_no.html');

if($_POST[mode]=="input"){ 
	
	//include_once ('./_balance_mb.php'); 

	$nowDate = date("Y-m-d H:i:s",time());
	/*
	if($od_pack==1) { $od_won =  1600000; $od_usd = 1100; $od_pro = 0; $od_year = 3; } else 
	if($od_pack==2) { $od_won =  3200000; $od_usd = 2200; $od_pro = 0; $od_year = 3; } else
	if($od_pack==3) { $od_won =  4800000; $od_usd = 3300; $od_pro = 0; $od_year = 3; } else
	if($od_pack==4) { $od_won =  640000; 	$od_usd = 4400; $od_pro = 0; $od_year = 3; } else
	if($od_pack==5) { $od_won =  8000000; $od_usd = 5500; $od_pro = 0; $od_year = 3; } else
	if($od_pack==8) { $od_won =  12800000; $od_usd = 8800; $od_pro = 0; $od_year = 3; } else
	if($od_pack==10) { $od_won = 16000000; $od_usd = 11000; $od_pro = 0; $od_year = 3; } else
	if($od_pack==16) { $od_won = 25600000; $od_usd = 17600; $od_pro = 0; $od_year = 3; } else
	if($od_pack==32) { $od_won = 51200000; $od_usd = 35200; $od_pro = 0; $od_year = 3; } else
	{ $od_won =  0; $od_usd = 0; $od_pro = 0; $od_year = 0; }
	*/
	
	//if($My_bal < $od_coin) alert('NFT 구매비용에서 ('.number_format($new_bal,2).' mJSC)가 부족합니다.');
	
	if($mb_id){

		$key="mb_id,       od_datetime,    od_pack,   od_usd,      od_type,     od_won,     od_pro,    od_pay,   od_year ";
		$value="'$mb_id', '$nowDate',     '$od_pack', '$od_usd',   'ALEO',  '$od_won',  '$od_pro', '$od_pay', '$od_year' ";
		$query="insert into aleo_order ($key) values ($value)";
		$result=sql_query($query,false);
	
	/// SMS 보내기 시작
		$mb=sql_fetch("select mb_id, mb_name from g5_member where mb_id='$mb_id' ");
		$mb_name = $mb[mb_name];
		
		//alert($LANB[menb05]); //패키지 구매신청을 완료했습니다.
		function cafe24_send_msg($rnum, $send_num, $send_msg){
		$imsi = explode('-',$rnum);
	 
		$sms_url        = "http://sslsms.cafe24.com/sms_sender.php";
		$sms['user_id'] = base64_encode("gongbu101");
		$sms['secure']  = base64_encode("0eecd3cc0a5fe668fe43b10048d71835") ;
		$sms['msg']     = base64_encode(stripslashes($send_msg));
	 
		$sms['rphone']  = base64_encode($send_num);
		$sms['sphone1'] = base64_encode($imsi[0]);
		$sms['sphone2'] = base64_encode($imsi[1]);
		$sms['sphone3'] = base64_encode($imsi[2]);
	 
		$sms['mode']    = base64_encode("1");
	 
		$sms['smsType'] = base64_encode('S');
	 
		$host_info = explode("/", $sms_url);
		$host = $host_info[2];
		$path = $host_info[3]."/".$host_info[4];
	 
		srand((double)microtime()*1000000);
		$boundary = "---------------------".substr(md5(rand(0,32000)),0,10);
	 
		$header  = "POST /".$path ." HTTP/1.0\r\n";
		$header .= "Host: ".$host."\r\n";
		$header .= "Content-type: multipart/form-data, boundary=".$boundary."\r\n";
	 
		foreach($sms AS $index => $value){
			$data .="--$boundary\r\n";
			$data .= "Content-Disposition: form-data; name=\"".$index."\"\r\n";
			$data .= "\r\n".$value."\r\n";
			$data .="--$boundary\r\n";
		}
		$header .= "Content-length: " . strlen($data) . "\r\n\r\n";
	 
		$fp = fsockopen($host, 80);
	 
		if ($fp) { 
			fputs($fp, $header.$data);
			$rsp = '';
			while(!feof($fp)) { 
				$rsp .= fgets($fp,8192); 
			}
			fclose($fp);
			$msg    = explode("\r\n\r\n",trim($rsp));
			$rMsg   = explode(",", $msg[1]);
			$Result = $rMsg[0]; //발송결과
			$Count  = $rMsg[1]; //잔여건수
		}
	 
		return $Result;
	}
	
	$resultsms1 = cafe24_send_msg('010-3793-9157', '010-2180-3580', 'Aleo Uni - 매출알림 : 아이디 '.$mb_id.', '.$mb_name.', '.$od_title);
	$resultsms1 = cafe24_send_msg('010-3793-9157', '010-2270-9157', 'Aleo Uni - 매출알림 : 아이디 '.$mb_id.', '.$mb_name.', '.$od_title);	
	$resultsms1 = cafe24_send_msg('010-3793-9157', '010-5266-3580', 'Aleo Uni - 매출알림 : 아이디 '.$mb_id.', '.$mb_name.', '.$od_title);	
	//$resultsms1 = cafe24_send_msg('010-3793-9157', '010-8005-5181', '파일코인 클럽 - 매출등록 알림 : 아이디 '.$mb_id.', '.$mb_name.', '.$od_title);	
		
	}
	
	alert('구매신청을 완료하였습니다.');

} else {

?>

<!-- body -->
	 <div id="appCapsule">
		<div class="section mt-2 text-center">
            <h1><?=$page_title?></h1>
           <!-- <h4>Create an account</h4>-->
        </div>
		
		<?php
			$ODM=sql_fetch("select * from aleo_order where mb_id = '$member[mb_id]' and od_ok = '' ");
			if($ODM[mb_id]) {
		?>
		
		
		
		<div class="section mt-2 mb-2">
            <div class="section-title">ALEO 미승인 내역</div>
            <div class="card">

                <div class="table-responsive">
                    <table class="table bg-primary">
                        <thead>
                            <tr>
                                <th scope="col" class="text-center">신청일자</th>
								<th scope="col" class="text-center">금액</th>
                                <th scope="col" class="text-center"></th>
								<th scope="col" class="text-center">비고</th>
                            </tr>
                        </thead>
                        <tbody>
						<?php	
							$sql = sql_query("select * from aleo_order where mb_id = '$member[mb_id]' and od_ok = '' order by od_datetime desc");	
							for ($i=0; $datan=sql_fetch_array($sql); $i++) { 

						?>
			
								<tr class="fw-semibold fs-6 text-gray-500 text-center">
									<th scope="row"><?=substr($datan[od_datetime],0,10)?></td>															
									<td class="text-right"><!--$<?=number_format($datan[od_usd])?><br>--><?=number_format($datan[od_won])?></td>
									<td>
										<!--<?=number_format($datan[od_],2)?>-->
										<?php if($datan[od_pic1]) { ?><a href='/alu/pack/uploads/<?=$datan[od_pic1]?>' target='_blank'> <img src='/alu/pack/uploads/<?=$datan[od_pic1]?>' width=30 height=25></a><? } ?>
									</td>
									<td class="text-center">
									<?php if($datan[od_ok]=='ok') { ?> <?=$datan[od_ok]?> <?php } else { ?>
										  <a href="./_order_delete.php?od_no=<?=$datan[od_no]?>" class="btn btn- btn-default " onclick="return confirm('구매정보를 삭제할까요?');">
											 <font color=white>삭제</font>
										</a>
									<?php } ?>	
									</td>
								</tr>
							<?  } ?>													
							</tbody>
                        </tbody>
                    </table>
                </div>

            </div>
        </div>
		
		<div height=10px>&nbsp; </div>
					<?php if(!$data[od_pic1]) { ?>
					<!--begin::Card-->
					<div class="card rounded-3 w-md-550px">
						<!--begin::Card body-->
						<div class="card-body p-10 p-lg-20">
							<!--begin::Form-->
							<h2 class="card-title">캡쳐이미지1 업로드</h2>
						
						
							<iframe id="embeded-content" name=frm_lvtest src="./join_pic22.php?id=<?=$id?>&mid=<?=$mid?>&od_type=<?=$od_type?>&uid=<?=$uid?>"  width="100%" scrolling="no" frameborder="0"></iframe>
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
							
							<!--end::Form-->
						</div>
						<!--end::Card body-->
					</div>
					<!--end::Card-->
					
				</div>
				<!--end::Body-->
				
				<?php } ?>
		
		<?php } else { ?>
		
		<div class="section mt-2">
            <div class="section-title"></div>
			
			<!--<div class="row"><br>
                <div class="col">
					<a href='./index_aleo.php'>
						<button type="button" class="btn btn-primary btn-lg me-1 mb-1  btn-block">
							<ion-icon name="logo-tableau"></ion-icon>
							ALEO 채굴
						</button>
					</a>
                </div>
                <div class="col">
					<a href='./index_bit.php'>
						<button type="button" class="btn btn-secondary btn-lg me-1 mb-1  btn-block">
							<ion-icon name="logo-bitcoin"></ion-icon>
							BIT 채굴
						</button>
					</a>
                </div>
            </div>-->
			
			 <div class="section-title"></div>
			 <div class="row">
                <div class="col">
					<div class="card text-white bg-success mb-2">
						 <li class="splide__slide">
						 <form name=mailinglist method=post action='#' >
								<input type=hidden name=mode value=input>
									<input type=hidden name=mb_id value="<?php echo $member[mb_id] ?>">
							<div class="bill-box">
								
									<h2>Aleo 채굴패키지</h4>
									
									<div class="mb-1"><br>
										<img src="./aleo.png" alt="image" class="imaged w-50">
									</div>

									<!--<div class="form-group boxed">
                            <div class="input-wrapper">
										<span class="input-group-text">-</span>
									<select class="form-select custom-select" id="select4b" required name="od_pack" >
										<option>선택하세요</option>
											
											<option value="1"    	<? if ($od[od_pack]== '1')    	echo 'selected'; ?>> 1 ps 	1,300 USDT	 </option>                           
											<option value="2"    	<? if ($od[od_pack]== '2')    	echo 'selected'; ?>> 2 ps 	2,600 USDT	 </option>
											<option value="3"    	<? if ($od[od_pack]== '3')    	echo 'selected'; ?>> 3 ps	3,900  USDT	 </option>
											<option value="4"    	<? if ($od[od_pack]== '4')    	echo 'selected'; ?>> 4 ps 	5,200  USDT	 </option>
											<option value="5"    	<? if ($od[od_pack]== '5')    	echo 'selected'; ?>> 5 ps 	6,500  USDT	 </option>
											<option value="6"    	<? if ($od[od_pack]== '6')    	echo 'selected'; ?>> 6 ps 	7,800  USDT	 </option>
											<option value="7"    	<? if ($od[od_pack]== '7')    	echo 'selected'; ?>> 7 ps 	9,100  USDT	 </option>
											<option value="8"   	<? if ($od[od_pack]== '8')      echo 'selected'; ?>> 8 ps 	10,400  USDT	 </option>
											<option value="9"    	<? if ($od[od_pack]== '9')    	echo 'selected'; ?>> 9 ps 	11,700  USDT	 </option>
											<option value="10"   	<? if ($od[od_pack]== '10')    	echo 'selected'; ?>>10 ps 	13,000  USDT	 </option>
											<option value="11"   	<? if ($od[od_pack]== '11')    	echo 'selected'; ?>>11 ps 	14,300  USDT	 </option>
											<option value="12"   	<? if ($od[od_pack]== '12')    	echo 'selected'; ?>>12 ps 	15,600  USDT	 </option>
											<option value="13"   	<? if ($od[od_pack]== '13')    	echo 'selected'; ?>>13 ps 	16,900  USDT	 </option>
											<option value="14"   	<? if ($od[od_pack]== '14')    	echo 'selected'; ?>>14 ps 	18,200  USDT	 </option>
											<option value="15"   	<? if ($od[od_pack]== '15')    	echo 'selected'; ?>>15 ps 	19,500  USDT	 </option>
											<option value="16"   	<? if ($od[od_pack]== '16')   	echo 'selected'; ?>>16 ps 	20,800  USDT	 </option>
											<option value="17"   	<? if ($od[od_pack]== '17')    	echo 'selected'; ?>>17 ps 	22,100  USDT	 </option>
											<option value="18"   	<? if ($od[od_pack]== '18')    	echo 'selected'; ?>>18 ps 	23,400  USDT	 </option>
											<option value="19"   	<? if ($od[od_pack]== '19')    	echo 'selected'; ?>>19 ps 	24,700  USDT	 </option>
											<option value="20"   	<? if ($od[od_pack]== '20')    	echo 'selected'; ?>>20 ps 	26,000  USDT	 </option>
											<option value="25"   	<? if ($od[od_pack]== '25')    	echo 'selected'; ?>>25 ps	32,500  USDT	 </option>
											<option value="30"   	<? if ($od[od_pack]== '30')    	echo 'selected'; ?>>30 ps	39,000  USDT	 </option>
											<option value="35"   	<? if ($od[od_pack]== '35')    	echo 'selected'; ?>>35 ps	45,500  USDT	 </option>
											<option value="40"   	<? if ($od[od_pack]== '40')    	echo 'selected'; ?>>40 ps	52,000  USDT	 </option>
											<option value="45"   	<? if ($od[od_pack]== '45')    	echo 'selected'; ?>>45 ps	58,500  USDT	 </option>
											<option value="50"   	<? if ($od[od_pack]== '50')    	echo 'selected'; ?>>50 ps	65,000  USDT	 </option>
										</select>
										
									</div>
									</div>-->	
									
								<div class="form-group boxed">
									<div class="input-wrapper">
										<label class="label" for="select4b"></label>
										<select class="form-control custom-select" id="select4b" required name="od_pack">
											<option>Aleo 패키지 선택</option>
													
													<option value="1"    	<? if ($od[od_pack]== '1')    	echo 'selected'; ?>> 1 ps &nbsp;&nbsp;&nbsp; 1,650,000 원(VAT포함)	 </option>                           
													<option value="2"    	<? if ($od[od_pack]== '2')    	echo 'selected'; ?>> 2 ps &nbsp;&nbsp;&nbsp;	3,300,000 원(VAT포함)	 </option>
													<option value="3"    	<? if ($od[od_pack]== '3')    	echo 'selected'; ?>> 3 ps &nbsp;&nbsp;&nbsp;	4,950,000 원(VAT포함)	 </option>
													<option value="4"    	<? if ($od[od_pack]== '4')    	echo 'selected'; ?>> 4 ps &nbsp;&nbsp;&nbsp; 	6,600,000  원(VAT포함)	 </option>
													<option value="5"    	<? if ($od[od_pack]== '5')    	echo 'selected'; ?>> 5 ps &nbsp;&nbsp;&nbsp; 	8,250,000  원(VAT포함)	 </option>
													<option value="6"    	<? if ($od[od_pack]== '6')    	echo 'selected'; ?>> 6 ps &nbsp;&nbsp;&nbsp; 	9,900,000  원(VAT포함)	 </option>
													<option value="7"    	<? if ($od[od_pack]== '7')    	echo 'selected'; ?>> 7 ps &nbsp;&nbsp;&nbsp; 	11,550,000  원(VAT포함)	 </option>
													<option value="8"   	<? if ($od[od_pack]== '8')      echo 'selected'; ?>> 8 ps &nbsp;&nbsp;&nbsp; 	13,200,000  원(VAT포함)	 </option>
													<option value="9"    	<? if ($od[od_pack]== '9')    	echo 'selected'; ?>> 9 ps &nbsp;&nbsp;&nbsp; 	14,850,000  원(VAT포함)	 </option>
													
													<option value="10"   	<? if ($od[od_pack]== '10')    	echo 'selected'; ?>>10 ps &nbsp;&nbsp;&nbsp; 	16,500,000  원(VAT포함)	 </option>
													<option value="11"   	<? if ($od[od_pack]== '11')    	echo 'selected'; ?>>11 ps &nbsp;&nbsp;&nbsp; 	18,150,000  원(VAT포함)	 </option>
													<option value="12"   	<? if ($od[od_pack]== '12')    	echo 'selected'; ?>>12 ps &nbsp;&nbsp;&nbsp; 	19,800,000  원(VAT포함)	 </option>
													<option value="13"   	<? if ($od[od_pack]== '13')    	echo 'selected'; ?>>13 ps &nbsp;&nbsp;&nbsp; 	21,450,000  원(VAT포함)	 </option>
													<option value="14"   	<? if ($od[od_pack]== '14')    	echo 'selected'; ?>>14 ps &nbsp;&nbsp;&nbsp; 	23,100,000  원(VAT포함)	 </option>
													<option value="15"   	<? if ($od[od_pack]== '15')    	echo 'selected'; ?>>15 ps &nbsp;&nbsp;&nbsp; 	24,750,000  원(VAT포함)	 </option>
													<option value="16"   	<? if ($od[od_pack]== '16')   	echo 'selected'; ?>>16 ps &nbsp;&nbsp;&nbsp; 	26,400,000  원(VAT포함)	 </option>
													<option value="17"   	<? if ($od[od_pack]== '17')    	echo 'selected'; ?>>17 ps &nbsp;&nbsp;&nbsp; 	28,050,000  원(VAT포함)	 </option>
													<option value="18"   	<? if ($od[od_pack]== '18')    	echo 'selected'; ?>>18 ps &nbsp;&nbsp;&nbsp; 	29,700,000  원(VAT포함)	 </option>
													<option value="19"   	<? if ($od[od_pack]== '19')    	echo 'selected'; ?>>19 ps &nbsp;&nbsp;&nbsp; 	31,350,000  원(VAT포함)	 </option>
													
													<option value="20"   	<? if ($od[od_pack]== '20')    	echo 'selected'; ?>>20 ps &nbsp;&nbsp;&nbsp; 	33,000,000  원(VAT포함)	 </option>													
													<option value="21"   	<? if ($od[od_pack]== '21')    	echo 'selected'; ?>>21 ps &nbsp;&nbsp;&nbsp; 	34,650,000  원(VAT포함)	 </option>
													<option value="22"   	<? if ($od[od_pack]== '22')    	echo 'selected'; ?>>22 ps &nbsp;&nbsp;&nbsp; 	36,300,000  원(VAT포함)	 </option>
													<option value="23"   	<? if ($od[od_pack]== '23')    	echo 'selected'; ?>>23 ps &nbsp;&nbsp;&nbsp; 	37,950,000  원(VAT포함)	 </option>
													<option value="24"   	<? if ($od[od_pack]== '24')    	echo 'selected'; ?>>24 ps &nbsp;&nbsp;&nbsp; 	39,600,000  원(VAT포함)	 </option>
													<option value="25"   	<? if ($od[od_pack]== '25')    	echo 'selected'; ?>>25 ps &nbsp;&nbsp;&nbsp; 	41,250,000  원(VAT포함)	 </option>
													<option value="26"   	<? if ($od[od_pack]== '26')    	echo 'selected'; ?>>26 ps &nbsp;&nbsp;&nbsp; 	42,900,000  원(VAT포함)	 </option>
													<option value="27"   	<? if ($od[od_pack]== '27')    	echo 'selected'; ?>>27 ps &nbsp;&nbsp;&nbsp; 	44,550,000  원(VAT포함)	 </option>
													<option value="28"   	<? if ($od[od_pack]== '28')    	echo 'selected'; ?>>28 ps &nbsp;&nbsp;&nbsp; 	46,200,000  원(VAT포함)	 </option>
													<option value="29"   	<? if ($od[od_pack]== '29')    	echo 'selected'; ?>>29 ps &nbsp;&nbsp;&nbsp; 	47,850,000  원(VAT포함)	 </option>
													
													<option value="30"   	<? if ($od[od_pack]== '30')    	echo 'selected'; ?>>30 ps &nbsp;&nbsp;&nbsp;	49,500,000  원(VAT포함)	 </option>
													<option value="31"   	<? if ($od[od_pack]== '31')    	echo 'selected'; ?>>31 ps &nbsp;&nbsp;&nbsp; 	51,150,000  원(VAT포함)	 </option>
													<option value="32"   	<? if ($od[od_pack]== '32')    	echo 'selected'; ?>>32 ps &nbsp;&nbsp;&nbsp; 	52,800,000  원(VAT포함)	 </option>
													<option value="33"   	<? if ($od[od_pack]== '33')    	echo 'selected'; ?>>33 ps &nbsp;&nbsp;&nbsp; 	54,450,000  원(VAT포함)	 </option>
													<option value="34"   	<? if ($od[od_pack]== '34')    	echo 'selected'; ?>>34 ps &nbsp;&nbsp;&nbsp; 	56,100,000  원(VAT포함)	 </option>
													<option value="35"   	<? if ($od[od_pack]== '35')    	echo 'selected'; ?>>35 ps &nbsp;&nbsp;&nbsp; 	57,750,000  원(VAT포함)	 </option>
													<option value="36"   	<? if ($od[od_pack]== '36')    	echo 'selected'; ?>>36 ps &nbsp;&nbsp;&nbsp; 	59,400,000  원(VAT포함)	 </option>
													<option value="37"   	<? if ($od[od_pack]== '37')    	echo 'selected'; ?>>37 ps &nbsp;&nbsp;&nbsp; 	61,050,000  원(VAT포함)	 </option>
													<option value="38"   	<? if ($od[od_pack]== '38')    	echo 'selected'; ?>>38 ps &nbsp;&nbsp;&nbsp; 	62,700,000  원(VAT포함)	 </option>
													<option value="39"   	<? if ($od[od_pack]== '39')    	echo 'selected'; ?>>39 ps &nbsp;&nbsp;&nbsp; 	64,350,000  원(VAT포함)	 </option>

													<option value="40"   	<? if ($od[od_pack]== '40')    	echo 'selected'; ?>>40 ps &nbsp;&nbsp;&nbsp;	66,000,000  원(VAT포함)	 </option>
													<option value="41"   	<? if ($od[od_pack]== '41')    	echo 'selected'; ?>>41 ps &nbsp;&nbsp;&nbsp; 	67,650,000  원(VAT포함)	 </option>
													<option value="42"   	<? if ($od[od_pack]== '42')    	echo 'selected'; ?>>42 ps &nbsp;&nbsp;&nbsp; 	69,300,000  원(VAT포함)	 </option>
													<option value="43"   	<? if ($od[od_pack]== '43')    	echo 'selected'; ?>>43 ps &nbsp;&nbsp;&nbsp; 	70,950,000  원(VAT포함)	 </option>
													<option value="44"   	<? if ($od[od_pack]== '44')    	echo 'selected'; ?>>44 ps &nbsp;&nbsp;&nbsp; 	72,600,000  원(VAT포함)	 </option>
													<option value="45"   	<? if ($od[od_pack]== '45')    	echo 'selected'; ?>>45 ps &nbsp;&nbsp;&nbsp; 	74,250,000  원(VAT포함)	 </option>
													<option value="46"   	<? if ($od[od_pack]== '46')    	echo 'selected'; ?>>46 ps &nbsp;&nbsp;&nbsp; 	75,900,000  원(VAT포함)	 </option>
													<option value="47"   	<? if ($od[od_pack]== '47')    	echo 'selected'; ?>>47 ps &nbsp;&nbsp;&nbsp; 	77,550,000  원(VAT포함)	 </option>
													<option value="48"   	<? if ($od[od_pack]== '48')    	echo 'selected'; ?>>48 ps &nbsp;&nbsp;&nbsp; 	79,200,000  원(VAT포함)	 </option>
													<option value="49"   	<? if ($od[od_pack]== '49')    	echo 'selected'; ?>>49 ps &nbsp;&nbsp;&nbsp; 	80,850,000  원(VAT포함)	 </option>

													<option value="50"   	<? if ($od[od_pack]== '50')    	echo 'selected'; ?>>50 ps &nbsp;&nbsp;&nbsp;	82,500,000  원(VAT포함)	 </option>
										</select>
									</div>
								</div>
								
								<!--<div class="price"><br>$ <?=number_format($lv01[lv_usd])?></div>-->
								<br><br>
								
								<div class="form-group  transparent">
									<button type="submit" class="btn btn-primary btn-block btn-lg">Aleo 채굴 신청하기</button>
								</div>
							</div>
							
							
						</li>
						</form>
					</div>
				</div>                
            </div>
			
			<!--
			<div class="row">
                <div class="col">
					<div class="card text-white bg-success mb-2">
						 <li class="splide__slide">
							<div class="bill-box">
								<div class="chip chip-media">
									<i class="chip-icon bg-primary">
										<?=number_format($lv01[lv_code])?>
									</i>
									<span class="chip-label"><?=$lv04[lv_name]?></span>
								</div>

								<br><br>
								<div class="price"><font size=3> 컨텐츠 &nbsp;:&nbsp; <?=number_format($lv01[lv_pum])?> 카피</font></div>
								<div class="price"><font size=3>  데일리 &nbsp;:&nbsp; <?=number_format($lv01[lv_daily],2)?> 개</font></div>
								<div class="price"><font size=3>  합계 &nbsp;:&nbsp; <?=number_format($lv01[lv_total])?> 개</font></div>
								
								<div class="price"><font size=3><?=number_format($lv01[lv_won])?>원</font></div>
								<a href="./action/?lv_code=<?=number_format($lv01[lv_code])?>" class="btn btn-primary btn-block btn-">BUY NOW</a>
							</div>
						</li>
					</div>
				</div>                
            </div>
			
			 <div class="row">
                <div class="col">
					<div class="card text-white bg-success mb-2">
						 <li class="splide__slide">
							<div class="bill-box">
								<div class="chip chip-media">
									<i class="chip-icon bg-success">
										<?=number_format($lv02[lv_code])?>
									</i>
									<span class="chip-label"><?=$lv04[lv_name]?></span>
								</div>

								<br><br>
								<div class="price"><font size=3> 컨텐츠 &nbsp;:&nbsp; <?=number_format($lv02[lv_pum])?> 카피</font></div>
								<div class="price"><font size=3>  데일리 &nbsp;:&nbsp; <?=number_format($lv02[lv_daily],2)?> 개</font></div>
								<div class="price"><font size=3>  합계 &nbsp;:&nbsp; <?=number_format($lv02[lv_total])?> 개</font></div>							
								
								<div class="price"><font size=3><?=number_format($lv02[lv_won])?>원</font></div>
								<a href="./action/?lv_code=<?=number_format($lv02[lv_code])?>" class="btn btn-success btn-block btn-">BUY NOW</a>
							</div>
						</li>
					</div>
				</div>
				
				
            </div>
			
			 <div class="row">
                <div class="col">
					<div class="card text-white bg-warning mb-2">
						 <li class="splide__slide">
							<div class="bill-box">
								<div class="chip chip-media">
									<i class="chip-icon bg-warning">
										<?=number_format($lv03[lv_code])?>
									</i>
									<span class="chip-label"><?=$lv03[lv_name]?></span>
								</div>

								<br><br>
								<div class="price"><font size=3> 컨텐츠 &nbsp;:&nbsp; <?=number_format($lv03[lv_pum])?> 카피</font></div>
								<div class="price"><font size=3>  데일리 &nbsp;:&nbsp; <?=number_format($lv03[lv_daily],2)?> 개</font></div>
								<div class="price"><font size=3>  합계 &nbsp;:&nbsp; <?=number_format($lv03[lv_total])?> 개</font></div>
								
								<div class="price"><font size=3><?=number_format($lv03[lv_won])?>원</font></div>
								<a href="./action/?lv_code=<?=number_format($lv03[lv_code])?>" class="btn btn-warning btn-block btn-">BUY NOW</a>
							</div>
						</li>
					</div>
				</div>
                
            </div>
			
			 <div class="row">
                <div class="col">
					<div class="card text-white bg-danger mb-2">
						 <li class="splide__slide">
							<div class="bill-box">
								<div class="chip chip-media">
									<i class="chip-icon bg-danger">
										<?=number_format($lv04[lv_code])?>
									</i>
									<span class="chip-label"><?=$lv04[lv_name]?></span>
								</div>

								<br><br>
								<div class="price"><font size=3> 컨텐츠 &nbsp;:&nbsp; <?=number_format($lv04[lv_pum])?> 카피</font></div>
								<div class="price"><font size=3>  데일리 &nbsp;:&nbsp; <?=number_format($lv04[lv_daily],2)?> 개</font></div>
								<div class="price"><font size=3>  합계 &nbsp;:&nbsp; <?=number_format($lv04[lv_total])?> 개</font></div>
								
								<div class="price"><font size=3><?=number_format($lv04[lv_won])?>원</font></div>
								<a href="./action/?lv_code=<?=number_format($lv04[lv_code])?>" class="btn btn-warning btn-block btn-">BUY NOW</a>
							</div>
						</li>
					</div>
				</div>
            </div>
			
			
			 <div class="row">
                <div class="col">
					<div class="card text-white bg-danger mb-2">
						 <li class="splide__slide">
							<div class="bill-box">
								<div class="chip chip-media">
									<i class="chip-icon bg-danger">
										<?=number_format($lv05[lv_code])?>
									</i>
									<span class="chip-label"><?=$lv05[lv_name]?></span>
								</div>

								<br><br>
								<div class="price"><font size=3> 컨텐츠 &nbsp;:&nbsp; <?=number_format($lv05[lv_pum])?> 카피</font></div>
								<div class="price"><font size=3>  데일리 &nbsp;:&nbsp; <?=number_format($lv05[lv_daily],2)?> 개</font></div>
								<div class="price"><font size=3>  합계 &nbsp;:&nbsp; <?=number_format($lv05[lv_total])?> 개</font></div>
								
								<div class="price"><font size=3><?=number_format($lv05[lv_won])?>원</font></div>
								<a href="./action/?lv_code=<?=number_format($lv05[lv_code])?>" class="btn btn-danger btn-block btn-">BUY NOW</a>
							</div>
						</li>
					</div>
				</div>
            </div>
			
			
			
			<div class="row">
                <div class="col">
					<div class="card text-white bg-success mb-2">
						 <li class="splide__slide">
							<div class="bill-box">
								<div class="chip chip-media">
									<i class="chip-icon bg-success">
										<?=number_format($lv11[lv_code])?>
									</i>
									<span class="chip-label"><?=$lv11[lv_name]?></span>
								</div>

								<br><br>
								<div class="price"><font size=3> 컨텐츠 &nbsp;:&nbsp; <?=number_format($lv11[lv_pum])?> 카피</font></div>
								<div class="price"><font size=3>  데일리 &nbsp;:&nbsp; <?=number_format($lv11[lv_daily],2)?> 개</font></div>
								<div class="price"><font size=3>  합계 &nbsp;:&nbsp; <?=number_format($lv11[lv_total])?> 개</font></div>
								
								<div class="price"><font size=3><?=number_format($lv11[lv_won])?>원</font></div>
								<a href="./action/?lv_code=<?=number_format($lv11[lv_code])?>" class="btn btn-success btn-block btn-">BUY NOW</a>
							</div>
						</li>
					</div>
				</div>
            </div>
			
			<div class="row">
                <div class="col">
					<div class="card text-white bg-info mb-2">
						 <li class="splide__slide">
							<div class="bill-box">
								<div class="chip chip-media">
									<i class="chip-icon bg-info">
										<?=number_format($lv12[lv_code])?>
									</i>
									<span class="chip-label"><?=$lv12[lv_name]?></span>
								</div>

								<br><br>
								<div class="price"><font size=3> 컨텐츠 &nbsp;:&nbsp; <?=number_format($lv12[lv_pum])?> 카피</font></div>
								<div class="price"><font size=3>  데일리 &nbsp;:&nbsp; <?=number_format($lv12[lv_daily],2)?> 개</font></div>
								<div class="price"><font size=3>  합계 &nbsp;:&nbsp; <?=number_format($lv12[lv_total])?> 개</font></div>
								
								<div class="price"><font size=3><?=number_format($lv12[lv_won])?>원</font></div>
								<a href="./action/?lv_code=<?=number_format($lv12[lv_code])?>" class="btn btn-info btn-block btn-">BUY NOW</a>
							</div>
						</li>
					</div>
				</div>
            </div>-->
			
			 <!--<div class="row">
				
                <div class="col">
					<div class="card text-white bg-success mb-2">
						 <li class="splide__slide">
							<div class="bill-box">
								<div class="chip chip-media">
									<i class="chip-icon bg-primary">
										<!--<?=number_format($lv07[lv_code])?>- ->
									</i>
									<span class="chip-label">Star</span>
								</div>
								
								<div class="price"><br>패키지 추가구매</div><br><br>
								<div class="price"><font size=3>추가구매</font></div>
								<a href="./action/?lv_code=0" class="btn btn-primary btn-block btn-">BUY NOW</a>
							</div>
						</li>
					</div>
				</div>
                
            </div>-->
			
			<!-- <div class="row">
                <div class="col">
					<div class="card text-white bg-success mb-2">
						 <li class="splide__slide">
							<div class="bill-box">
								<div class="chip chip-media">
									<i class="chip-icon bg-primary">
										9
									</i>
									<span class="chip-label">Level 9</span>
								</div>
								
								<div class="price"><br>$ 100</div>
								<p><font size=4>130,000원</font></p>
								<a href="#" class="btn btn-primary btn-block btn-sm">BUY NOW</a>
							</div>
						</li>
					</div>
				</div>
                <div class="col">
					<div class="card text-white bg-success mb-2">
						 <li class="splide__slide">
							<div class="bill-box">
								<div class="chip chip-media">
									<i class="chip-icon bg-primary">
										10
									</i>
									<span class="chip-label">Level</span>
								</div>
								
								<div class="price"><br>$ 100</div>
								<p><font size=4>130,000원</font></p>
								<a href="#" class="btn btn-primary btn-block btn-sm">BUY NOW</a>
							</div>
						</li>
					</div>
				</div>
            </div>-->
			
			
			
        </div>
               
                
               
<?php 	
		}
		} 
		include_once('../_footer_app.html'); ?>