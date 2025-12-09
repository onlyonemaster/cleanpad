<?php
include_once('./_common.php');
if(!$lang) $lang='ko_KR';
//include_once('/lang/'.$lang.'.php');
if(!$member[mb_id]) goto_url('../bbs/login.php');	
include('./_balance_mb.php');
?>



<?php 
	$page_title = '2배 Up 전환하기';
	include('_header_no.html'); 
	//include('_header_body_no2.html');  
?>
	<!--begin::Content wrapper-->
	<div class="d-flex flex-column flex-column-fluid">
	<!--begin::Toolbar-->
					
		<script src="https://code.jquery.com/jquery-3.4.1.min.js"
        integrity="sha256-CSXorXvZcTkaix6Yvo6HppcZGetbYMGWSFlBw8HfCJo="
        crossorigin="anonymous"></script>
						<!--begin::Content wrapper-->
						<div class="d-flex flex-column flex-column-fluid">
							<!--begin::Toolbar-->
							<div id="kt_app_toolbar" class="app-toolbar py-3 py-lg-6">
								<!--begin::Toolbar container-->
								<div id="kt_app_toolbar_container" class="app-container container-fluid d-flex flex-stack">
									<!--begin::Page title-->
									<div class="page-title d-flex flex-column justify-content-center flex-wrap me-3">
										<!--begin::Title-->
										<h1 class="page-heading d-flex text-dark fw-bold fs-3 flex-column justify-content-center my-0"><?php echo $page_title;?></h1>
										<!--end::Title-->
										
									</div>
									<!--end::Page title-->
									<!--begin::Actions-->
									<div class="d-flex align-items-center gap-2 gap-lg-3">
										<!--begin::Secondary button- ->
										<a href="#" class="btn btn-sm fw-bold bg-body btn-color-gray-700 btn-active-color-primary" data-bs-toggle="modal" data-bs-target="#kt_modal_create_app">Rollover</a>
										<!--end::Secondary button-->
										<!--begin::Primary button- ->
										<a href="#" class="btn btn-sm fw-bold btn-primary" data-bs-toggle="modal" data-bs-target="#kt_modal_new_target">Add Target</a>
										<!--end::Primary button-->
									</div>
									<!--end::Actions-->
								</div>
								<!--end::Toolbar container-->
							</div>
							<!--end::Toolbar-->
							
							<!--begin::Toolbar-->
							<div id="kt_app_toolbar" class="app-toolbar py-3 py-lg-6">
								<!--begin::Toolbar container-->
								<div id="kt_app_toolbar_container" class="app-container container-fluid d-flex flex-stack">
									
									
								</div>
								<!--end::Toolbar container-->
							</div>
							<!--end::Toolbar-->
							
							<!--begin::Content-->
							<div id="kt_app_content" class="app-content flex-column-fluid">
								<!--begin::Content container-->
								<div id="kt_app_content_container" class="app-container container-fluid">
									<!--begin::Row
									<div class="row g-5 g-xl-10 mb-1 mb-xl-10">-->
									<?php 
										$CAIN = sql_fetch("select SUM(cs_cash_in) as dd from dmc_cashop_in where mb_id = '$member[mb_id]'  ");
										$CAINcb = sql_fetch("select SUM(cs_cash_in) as dd from dmc_cashop_in_cb where mb_id = '$member[mb_id]' ");
										$CAOT = sql_fetch("select SUM(cs_cash_out) as dd from dmc_cash_out where mb_id = '$member[mb_id]' ");
										$MY_CASH = $CAIN[dd] + $CAINcb[dd] - $CAOT[dd];
										
										$MY_CASHs=$MY_CASH - floor($MY_CASH);								
										$MY_CASHn=$MY_CASHs*100;
										
										$AB_mycachs = $MY_CASH % 50; //나머지
										$AB_mycach = $MY_CASH - $AB_mycachs;
									?>
									<form name=mailinglist method=post action='_reinvestx25_up.php' >
										<input type="hidden" name="mb_id" value="<?=$member[mb_id]?>">
										<table align=center>
											<tr>
												<tr>
													<td colspan=4><br /> <br /> <br /> <br />
													<p  align=center><b> DW 50 Cash 이상 자산전환이 가능합니다. </b></a>
													<br />  <br /> 
													
													</td>
													
												</tr>
												
												<td align=center colspan=4>
													DW Cash &nbsp;&nbsp;&nbsp;
													<font size=7 color=#6236ff><?=number_format(floor($MY_CASH))?></font><font size=5>.<?=number_format(floor($MY_CASHn))?></font> 
												</td>
												
											</tr>
											<!--<tr>
												<td colspan=4>&nbsp; </td>
												
											</tr>-->

											
											<tr>
												<td colspan=4>
													<div class="form-group boxed">
														<div class="input-wrapper">
															<input type="text" name="line1" readonly value="0" class="line form-control" id="text4b" value="<?=$line1?>"  max=<?=$MY_CASH?>>
															<i class="clear-input">
																<ion-icon name="close-circle"></ion-icon>
															</i>
														</div>
													</div>
												</td>	
												<!--<input type="number" name="line1"  value="0" class="line form-control form-control- form-control-solid" style="font-size:18px;" value="<?=$line1?>" max=<?=$MY_CASH?>>
												 type="text" max="5" -->
											</tr>
											
											<tr>
												<td>&nbsp; </td>
												
											</tr>
											
											<tr>
												 <td><button id="btn_add" a href="#add_one" class="btn btn-lg btn-outline btn-outline-dashed btn-outline-primary  btn-active-light-primary">50</button></td>
												 <td><button id="btn_add2" a href="#add_one" class="btn btn-lg btn-outline btn-outline-dashed btn-outline-primary  btn-active-light-info">100</button></td>
												 <td><button id="btn_add3" a href="#add_one" class="btn btn-lg btn-outline btn-outline-dashed btn-outline-primary  btn-active-light-success">500</button></td>
												 <td><button id="btn_add4" a href="#add_one" class="btn btn-lg btn-outline btn-outline-dashed btn-outline-primary  btn-active-light-danger">1000</button></td>
											</tr>
											<tr>
												<td>&nbsp; </td>
												
											</tr>
											
											<tr>
												<td colspan=4>
												 
												<div class="d-grid mb-10">
													<button type="submit" class="btn btn-danger btn-lg btn-block">2.5배 UP 전환하기</button>
												
				
												</div>
												<!--end::Submit button-->
											</form>	
	
										</div>
										<!--end::Col--></td>
												
											</tr>
										 </table>

										<!--<button id="btn_add5" a href="#add_one">5000</button>--><br>
										

										<script>
										$('#btn_add').click(function(evt) {
											$('.line').each(function(idx, ele) {
												$(ele).val(parseInt($(ele).val())+50);
											});
											evt.preventDefault();
										});
										$('#btn_add2').click(function(evt) {
											$('.line').each(function(idx, ele) {
												$(ele).val(parseInt($(ele).val())+100);
											});
											evt.preventDefault();
										});
										$('#btn_add3').click(function(evt) {
											$('.line').each(function(idx, ele) {
												$(ele).val(parseInt($(ele).val())+500);
											});
											evt.preventDefault();
										});
										$('#btn_add4').click(function(evt) {
											$('.line').each(function(idx, ele) {
												$(ele).val(parseInt($(ele).val())+1000);
											});
											evt.preventDefault();
										});
										$('#btn_add5').click(function(evt) {
											$('.line').each(function(idx, ele) {
												$(ele).val(parseInt($(ele).val())+5000);
											});
											evt.preventDefault();
										});
										</script>
																				

										
										
						
						
									</div>
									<!--end::Row-->

								</div>
								<!--end::Content container-->
							</div>
							
							
							
							
						</div>
						<!--end::Content wrapper-->
										</div>
										<!--end::Content-->
									</div>
									<!--end::Basic info-->
									
									
														
													
												
												<!--end::Body-->
											</div>
											<!--end::LIst widget 26-->
										</div>
										<!--end::Col-->
									</div>
									<!--end::Row-->

								</div>
								<!--end::Content container-->
							</div>
							<!--end::Content-->
						</div>
						<!--end::Content wrapper--> 
						
						<!--end::Input group=--><!--begin::Submit button-->
																		
<?php 
	include('_footer_no.html'); 
?>
								