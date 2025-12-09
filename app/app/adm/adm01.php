<?php include_once('_common.php'); 
if(!$member[mb_id]) goto_url('/bbs/login.php');
if($member[mb_level]==10) goto_url('/Admin/');

$page_title='회원 정보관리';
include_once('../_header_no_adm.html');
?>

    <!-- App Capsule -->
    <div id="appCapsule">

        <div class="section mt-1 p-1">
            <div class="card">
                <div class="card-body">
                    <div class="p-0">
                        <div class="text-center">
                            <!--<h2 class="text-">패키지 구매신청</h2>
                            <p>Fill the form to contact us</p>-->
                        </div>
					</div>		


					<div class="table-responsive">
						<table class="table bg-">
							<thead>
								<tr>
									<th scope="col" class="text-center">구매신청</th>
									<th scope="col" class="text-center">ID</th>
									<th scope="col" class="text-center">금액</th>
									<th scope="col" class="text-center">비고</th>
								</tr>
							</thead>
							<tbody>
							<?php	
								$cnts = sql_fetch("select count(mb_id) as cnt from ai_order where od_ok = '' ");
								$sql = sql_query("select * from ai_order where od_ok = '' or od_pum_ok = '' order by od_datetime desc");	
								for ($i=0; $datan=sql_fetch_array($sql); $i++) { 
									$mb=sql_fetch("select mb_name from g5_member where mb_id = '$datan[mb_id]'");
							?>
				
									<tr class="fw-semibold fs-6 text-gray-500 text-center">									
										<td scope="row"><font size=2><?=substr($datan[od_datetime],0,10)?></font></td>
										<td scope="row"><font size=2><?=$datan[mb_id]?><!--<br><?=$mb[mb_name]?>--></font></td>	
										<td class="text-right"><font size=2><?=number_format($datan[od_won])?></font></td>
										<!--<td>										
											<?php if($datan[od_pic1]) { ?><a href='/app/pack/action/images/<?=$datan[od_pic1]?>' target='_blank'> <img src='/app/pack/action/images/<?=$datan[od_pic1]?>' width=30 height=25></a><? } ?>
										</td>-->
										<td class="text-center">
											<?php if ($datan[od_ok] == '') { ?>
												<a href="./adm01_order_up.php?od_no=<?=$datan[od_no]?>&mb_id=<?=$datan[mb_id]?>" class="btn btn-sm  btn-secondary square " onclick="return confirm('승인할까요?');">승인</a>
											<?php } else if ($datan[od_pum_ok] == '') { ?>	
												<a href="./adm01_order_pum_ok.php?od_no=<?=$datan[od_no]?>&mb_id=<?=$datan[mb_id]?>&pum_num=<?=$datan[od_pum]?>" class="btn btn-sm  btn-secondary square " onclick="return confirm('배정할까요?');">배정</a>
											<?php }  ?>	
										</td>
									</tr>
								<?  } ?>
								<?php if($cnts[cnt]<1) { ?>							
									<tr class="fw-semibold fs-6 text-gray-500 text-center">									
										<td scope="row" colspan=4 align=center>내역이 없습니다.</td>
									</tr>
								<?  }  ?>		
								</tbody>
							</tbody>
						</table>
					</div>
				</div>
            </div>
        </div>
		
		<div class="section mt-1 p-1">
            <div class="card">
                <div class="card-body">
                    <div class="p-0">
                        <div class="text-center">
                            <h2 class="text-">구매완료 내역</h2>
                            <!--<p>Fill the form to contact us</p>-->
                        </div>
					</div>		


					<div class="table-responsive">
						<table class="table bg-">
							<thead>
								<tr>
									<th scope="col" class="text-center">신청일자</th>
									<th scope="col" class="text-center">ID</th>
									<th scope="col" class="text-center">금액</th>
									<th scope="col" class="text-center">비고</th>
								</tr>
							</thead>
							<tbody>
							<?php	
								$cnts = sql_fetch("select count(mb_id) as cnt from ai_order where od_ok = 'ok' ");
								$sql = sql_query("select * from ai_order where od_ok = 'ok'  order by od_datetime desc");	
								for ($i=0; $datan=sql_fetch_array($sql); $i++) { 
									$mb=sql_fetch("select mb_name from g5_member where mb_id = '$datan[mb_id]'");
							?>
				
									<tr class="fw-semibold fs-6 text-gray-500 text-center">									
										<td scope="row"><font size=2><?=substr($datan[od_datetime],0,10)?></font></td>
										<td scope="row"><font size=2><a href='./adm_mb_info.php?mb_search=<?=$datan[mb_id]?>'><?=$datan[mb_id]?></a></font></td>	
										<td class="text-right"><font size=2><?=number_format($datan[od_won])?></font></td>
										<!--<td>										
											<?php if($datan[od_pic1]) { ?><a href='/app/pack/action/images/<?=$datan[od_pic1]?>' target='_blank'> <img src='/app/pack/action/images/<?=$datan[od_pic1]?>' width=30 height=25></a><? } ?>
										</td>-->
										<td class="text-center">
											<?php if ($datan[od_ok] == '') { ?>
												<a href="./adm01_order_up.php?od_no=<?=$datan[od_no]?>&mb_id=<?=$datan[mb_id]?>" class="btn btn-sm  btn-secondary square " onclick="return confirm('승인할까요?');">승인</a>
											<?php } else if ($datan[od_pum_ok] == '') { ?>	
												<a href="./adm01_order_pum_ok.php?od_no=<?=$datan[od_no]?>&mb_id=<?=$datan[mb_id]?>&pum_num=<?=$datan[od_pum]?>" class="btn btn-sm  btn-secondary square " onclick="return confirm('배정할까요?');">배정</a>
											<?php }  ?>	
										</td>
									</tr>
								<?  } ?>
								<?php if($cnts[cnt]<1) { ?>							
									<tr class="fw-semibold fs-6 text-gray-500 text-center">									
										<td scope="row" colspan=4 align=center>내역이 없습니다.</td>
									</tr>
								<?  }  ?>		
								</tbody>
							</tbody>
						</table>
					</div>
				</div>
            </div>
        </div>


    </div>
    <!-- * App Capsule -->





<?php include_once('../_footer_no.html'); ?>