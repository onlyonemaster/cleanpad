<?php include_once('_common.php'); 
if(!$member[mb_id]) goto_url('/bbs/login.php');
if($member[mb_level]==10) goto_url('/Admin/');

$page_title='보너스 내역';
include_once('../_header_no.html');
?>

    <!-- App Capsule -->
    <div id="appCapsule">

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
                               HGR 컨텐츠 
                            </a>
                        </li>
                                             
                    </ul>
                    <div class="tab-content mt-1">
                        <div class="tab-pane fade show active" id="overview" role="tabpanel">
                            <div class="table-responsive">
								<table class="table bg-">
									<thead>
										<tr>
											<th scope="col" class="text-center">No</th>
											<th scope="col" class="text-center">Serial No</th>
											<th scope="col" class="text-center">등록/종료</th>
										</tr>
									</thead>
									<tbody>
									<?php

										$rows = 10; // 페이징 수 설정										
										$total_count = sql_fetch("select count(mb_id) as cnt from ai_license where mb_id = '$member[mb_id]' ");
										$total_page  = ceil($total_count[cnt] / $rows);  // 전체 페이지 계산
										if (!$page) { $page = 1; } // 페이지가 없으면 첫 페이지 (1 페이지)
										$from_record = ($page - 1) * $rows; // 시작 열을 구함	
										
										//$sql = sql_query("select * from aleo_sudang_d2 where mb_id = '$member[mb_id]' order by sd_datetime desc limit $from_record, $rows");
										$no_num=0;
										$sql = sql_query("select * from ai_license where mb_id = '$member[mb_id]'  order by sd_no limit $from_record, $rows");
										for ($i=0; $datan=sql_fetch_array($sql); $i++) { 
											$no_num = $no_num + 1;
											$pg_num = $no_num + $from_record;
									?>
						
											<tr class="fw-semibold fs-9 text-gray-800 ">
												<td scope="row"><?=$pg_num?></td>															
												<td class="text-left">
													<font size=2><?=$datan[sd_serial]?></font>									
												</td>
												<td><?=$datan[mbd_id]?></td>									
											</tr>																					
										<? }  ?>
										<?  if($total_count[cnt] > $rows) { ?>
											<tr height=35>
												<td align=center colspan=3>
												<p align=center>
													<? echo get_paging($config[cf_write_pages], $page, $total_page, "".$_SERVER['PHP_SELF']."?from_record=".$from_record."&sort_cont=".$sort_cont."&sd_pay_date=".$sd_pay_date."&sfl=".$sfl."&stx=".$stx."&page="); ?>
												</p>
												</td>
											</tr>
										<?  } ?>	
										</tbody>
										
									</tbody>
								</table>
							</div>
                        </div>
                        
                       
                    </div>
                </div>
            </div>
        </div>	


    </div>
    <!-- * App Capsule -->





<?php include_once('../_footer_no.html'); ?>