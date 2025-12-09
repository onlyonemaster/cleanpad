<?php 
  include_once('./_common.php');
  if(!$member[mb_id]) goto_url('../bbs/login.php');  
 // include_once("_db_info.php"); 
  
  $page_title="매출 등록"; 
  $chart="chart";  
  include_once("index_header.html"); 
  
  
 if($_POST[mode]=="input"){		//회원가입	시작
	
		$mb_id = strtolower($mb_id);

	
	//유니레벨 뎁스
	$mbu=sql_fetch("select mb_id, mb_depth from g5_member where mb_id='$mb_chu'");
	//유니레벨 뎁스
	$chu=sql_fetch("select mb_id from g5_member where mb_id='$mb_chu'");
	//if(!$chu[mb_id]) alert('추천인 아이디를 바르게 입력하세요.');

	//회원등록
	//$mb_depth = $mbu[mb_depth] + 1;
	//$mb_datetime = date("Y-m-d H:i:s", time());
	//$mb_chu = $member[mb_id];	
	//$mb_name='';
	$mb_id = preg_replace("/\s+/", "", $mb_id);
	$mb_id = strtolower($mb_id);
	
	//if(!$mb_id || !$mb_password || !$mb_chu || !$mb_name ) alert('필수 입력항목을 확인하세요.');
	
	$od_kum=$od_pum*1100000*$od_pack_num;
	$od_pv=$od_pum*1000000*$od_pack_num;
	if($mb_id){

		//$key="mb_id,       od_datetime,    od_pack,       od_chu,     od_usd,     od_txid,    od_memo,   od_type ";
		//$value="'$mb_id', '$nowDate',     '$od_pack',    '$od_chu', '$od_dvc',  '$od_txid', '$od_memo', '$od_type' ";
		$key="mb_id,       od_datetime,   od_pum, 	  od_pack, 	  		od_kum,     od_pv,	  od_pay,   od_ipkum  ";
		$value="'$mb_id', '$nowDate',    '$od_pum',  '$od_pack_num',  '$od_kum',  '$od_pv',	 '$od_pay', '$od_ipkum'	 ";
		$query="insert into app_order ($key) values ($value)";
		$result=sql_query($query,false);
	}
	

	
	alert('매출등록이 완료되었습니다.'); // 회원등록 실패

} else {
  
?>

	<script type="text/javascript">
		function openCheckIdid(){
		var mb_id=document.all.mb_id.value;
		if(mb_id){
		url="./_join_idcheck_reg_id.php?mb_id="+mb_id;
		window.open(url,"chkid","width=640,height=480,menubar=no,toolbar=no");
		}else{
		alert(<?php echo $LANB[pg5_014];?>"아이디를 입력하세요!");
		}
		}
		function chkForm(){
		var mb_id=document.all.mb_id.value;
		if(mb_id==0){
		alert("ID Check Duplication!");
		return false;
		}
		return true;
		}
	</script>


	<?php // include_once('index_header.html'); ?>
 	<!-- Main content -->
 	<section class="content p-1">
 		<div class="container-fluid">
 			<div class="row">
 				<div class="col-12">
 					<!-- general form elements -->
 					<div class="card card-primary">
 						<div class="card-header">
 							<h3 class="card-title">매출 등록</h3>
 						</div>
						
						<?php
							
							$mb=sql_fetch("select * from g5_member where mb_id='$mb_id'");
							
						?>


 						<form name=mailinglist method=post action='#' >
 							<input type=hidden name=mode value=input>

 							<div class="card-body">

								<table>

									<tr height=50>
										<td>상품 &nbsp;&nbsp; </td>
										<td>

											<select class="form-control custom-select" id="select4b" name="od_pum"  onchange="location.href='<?=$_SERVER[PHP_SELF]?>?mb_id=<?=$mb_id?>&od_pum='+this.value" style = "text-align:left;">
													<option value=""> 상품을 선택하세요.</option>
													<option value="1" <? if  ($od_pum=='1')  echo 'selected'; ?>>110만원</option>
													<option value="3" <? if  ($od_pum=='3')  echo 'selected'; ?>>330만원</option>
													<option value="5" <? if  ($od_pum=='5')  echo 'selected'; ?>>550만원</option>
													<option value="10" <? if  ($od_pum=='10')  echo 'selected'; ?>>1,100만원</option>
											</select>		
										</td>
									</tr>
									

									<tr height=50>
										<td>갯수</td>
										<td>
											<select class="form-control custom-select" id="select4b" name="od_pack_num"  onchange="location.href='<?=$_SERVER[PHP_SELF]?>?mb_id=<?=$mb_id?>&od_pum=<?=$od_pum?>&od_pack_num='+this.value" style = "text-align:left;">
													<option value=""> 패키지 갯수를 선택하세요.</option>
													<option value="1" <? if  ($od_pack_num=='1')  echo 'selected'; ?>>1</option>
													<option value="2" <? if  ($od_pack_num=='2')  echo 'selected'; ?>>2</option>
													<option value="3" <? if  ($od_pack_num=='3')  echo 'selected'; ?>>3</option>
													<option value="4" <? if  ($od_pack_num=='4')  echo 'selected'; ?>>4</option>
													<option value="5" <? if  ($od_pack_num=='5')  echo 'selected'; ?>>5</option>
													<option value="6" <? if  ($od_pack_num=='6')  echo 'selected'; ?>>6</option>
													<option value="7" <? if  ($od_pack_num=='7')  echo 'selected'; ?>>7</option>
													<option value="8" <? if  ($od_pack_num=='8')  echo 'selected'; ?>>8</option>
													<option value="9" <? if  ($od_pack_num=='9')  echo 'selected'; ?>>9</option>
													
													<option value="10" <? if  ($od_pack_num=='10')  echo 'selected'; ?>>10</option>
													
												</select>
										</td>
									</tr>
									<?php 
											if ($od_pack_num>0) $pack_sum = $od_pum * 1100000 * $od_pack_num;
											
										?>
									<tr height=50>
										<td>신청 금액</td>
										<td>
											<input name="od_kum" type="text" readonly class="form-control" id="inputEmail3" placeholder="" value="<?=$pack_sum?>">											
										</td>
									</tr>
									
									<tr height=50>
										<td>아이디</td>
										<td>
											<table width=100%><tr>
												<td width=80%><input name="mb_id" type="text" class="form-control" value="<?=$mb[mb_id]?>"></td>
												<td width=20%><button type="button" class="btn btn-secondary btn-block" onClick="openCheckIdid();">아이디 확인</button></td>
											</tr></table>							
										</td>
									</tr>

									<tr height=50>
										<td>결재 &nbsp;&nbsp; </td>
										<td>
											<select class="select2 form-control custom-select" name="od_pay" value="" style="width: 100%; height:36px; font-size:14px;">
												<option value="" ></option>
												<option value="1">현금(입금)</option>
												<option value="2">R 포인트</option>
												<option value="3">카드</option>
												<option value="4">외상</option>
											</select>		
										</td>
									</tr>

									<tr height=50>
										<td>주문처리 &nbsp;&nbsp; </td>
										<td>
											<select class="select2 form-control custom-select" name="od_ipkum" value="<?=$ods[od_ipkum]?>" style="width: 100%; height:36px; font-size:14px;">
												<option value="" 	<? if ($ods[od_ipkum]== '') 	 echo 'selected'; ?>></option>
												<option value="1" 	<? if ($ods[od_ipkum]== '1') echo 'selected'; ?>>주문신청</option>
												<option value="2"	<? if ($ods[od_ipkum]== '2') echo 'selected'; ?>>입금확인</option>
												<option value="3"	<? if ($ods[od_ipkum]== '3') echo 'selected'; ?>>인정매출</option>
												<option value="4"	<? if ($ods[od_ipkum]== '4') echo 'selected'; ?>>회상매출</option>
											</select>		
										</td>
									</tr>	
									
									
									<tr height=50>
										<td>비고</td>
										<td>
											<input name="od_memo" type="text" class="form-control" id="inputEmail3" placeholder=" " value="">											
										</td>
									</tr>
									
									<tr height=50>
										<td>등록일</td>
										<td>
											<?php $od_date = date("Y-m-d", time()); ?>
											<div class="form-group">
												<input type="date" class="form-control" value="<?=$od_date?>" name="od_datetime">
											</div>
										</td>
									</tr>
									<tr height=50>
										<td colspan=2>
											<button type="submit" class="btn btn-info btn-lg btn-block">매출 등록 하기</button>
										</td>
									</tr>
								</table>		
 							</div>
 							<!-- /.card-body -->

 						</form>
 					</div>
 					<!-- /.card -->

 				</div>
 			</div>
 		</div><!-- /.container-fluid -->
 	</section>
 	<!-- /.content -->

	</div>	
<?php } ?>	
<?php include_once("index_footer_new.html"); ?>