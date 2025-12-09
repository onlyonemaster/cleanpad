<?php include_once('_common.php'); 
  include_once('../_db_info.php');
  
  $page_title='BTC 구매내역';
  include_once('../_header_app_join.html');
?>

    <!-- App Capsule -->
    <div id="appCapsule">
		<div class="section mt-2 text-center">
            <h1><?=$page_title?></h1>
        </div>
        <?php
			if ($tab1=='' && $tab2=='') $tab1='active';
		 ?>
		 <div class="section mt-0 p-1" >
            <div class="section-title"></div>
            <div class="card">
                <div class="card-body">
                    <ul class="nav nav-tabs capsuled" role="tablist">
                        <li class="nav-item">
                            <a class="nav-link active" data-bs-toggle="tab" href="#overview" role="tab">
                               <font size=3>패키지 구매내역</font>
                            </a>
                        </li>
                                             
                    </ul>
                    <div class="tab-content mt-1">
                        <!--begin::Table--><!--begin::Table--><!--begin::Table-->
										<div class="mb-14">
											<!--begin::Table container-->
											<div class="table-responsive">
												<!--begin::Table-->
												<table class="table table-row-dashed table-row-gray-300 align-middle gs-0 gy-4">
													<!--begin::Table head-->
													<thead>
														<tr class="fw-bold fs-6 text-gray-800 text-center border-0 bg-light">
															<th class="min-w-120px">시작일</th>
															<th class="min-w-120px">종료일</th>
															<th class="min-w-100px rounded-end">TH/s</th>
														</tr>
													</thead>
													<!--end::Table head-->
													<?
														$sql = sql_query("select * from $orders_bit where mb_id = '$member[mb_id]' and od_ok = 'ok' order by od_datetime ");
														
													for ($i=0; $datan=sql_fetch_array($sql); $i++) { 
													
														//$fed = sql_fetch("select  mb_id  from aj_feeding WHERE mb_id = '$datan[mb_id]' ");	
														
													?>
													<!--begin::Table body-->
													<tbody class="border-bottom border-dashed">
														<tr class="fw-semibold fs-6 text-gray-800 text-center">
															<td><?=substr($datan[od_stdate],2,8)?></td>
															<td><?=substr($datan[od_endate],2,8)?></td>
															<td><a href='#'><?=number_format($datan[od_pack])?></a></td>
														</tr>
														
														
													<?  } ?>
													<?php if($member[mb_id] == '2875811') { ?>
														
														<tr class="fw-semibold fs-6 text-gray-800 text-center">
															<td>2022-10-18</td>
															<td><a href='#'>10 TiB</a></td>
															<td> 3 년</td>
														</tr>
														
														
													<?  } ?>
														
													</tbody>
													<!--end::Table body-->
												</table>
												<!--end::Table-->
												<!--<p> <a href='#'> Aleo 채굴상품</a>은 메인넷 오픈으로부터 각기 계약조건에 따라 <a href='#'>3년동안 채굴보상</a>이 이루어 지는 상품입니다.</p>-->
											</div>
											<!--end::Table container-->
										</div>
                        
                       
                    </div>
                </div>
            </div>
        </div>	


    </div>
    <!-- * App Capsule -->





<?php include_once('../_footer_no.html'); ?>