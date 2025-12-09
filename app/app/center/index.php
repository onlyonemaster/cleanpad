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
                            <h2 class="text-">센터관리</h2>
                            <!--<p>Fill the form to contact us</p>-->
                        </div>
					</div>		


					<div class="table-responsive">
						<table class="table bg-">
							<thead>
								<tr>
									<th scope="col" class="text-center">날짜</th>
									<th scope="col" class="text-center">센터</th>
									<th scope="col" class="text-center">수수료</th>
									<th scope="col" class="text-center">회원수</th>
								</tr>
							</thead>
							<tbody>
							<?php	
								$cnts = sql_fetch("select count(mb_center) as cnt from ai_center where cnt_ok = 'ok' ");
								$sql = sql_query("select * from ai_center where cnt_ok = 'ok' ");	
								for ($i=0; $datan=sql_fetch_array($sql); $i++) { 
									$mb=sql_fetch("select mb_name from g5_member where mb_id = '$datan[mb_id]'");
									$cntm = sql_fetch("select count(mb_center) as cnt from g5_member where mb_center = '$datan[mb_center]' ");
									$cntfee = sql_fetch("select sum(mb_cnt_fee) as sm from ai_order where mb_center = '$datan[mb_center]' ");
							?>
				
									<tr class="fw-semibold fs-6 text-gray-500 text-center">									
										<td scope="row"><font size=2><?=substr($datan[cnt_sdate],0,10)?></font></td>										
										<td scope="row"><font size=2><a href='./index.php?mb_centers=<?=$datan[mb_center]?>'><?=$datan[mb_center]?></font></a></td>	
										<td scope="row"><font size=2><?=number_format($cntfee[sm])?></font></td>	
										<td class="text-right"><font size=2>
											<?=number_format($cntm[cnt])?> &nbsp;
											<a href='./center_legfix.php?mb_center=<?=$datan[mb_center]?>'><span class="badge badge-secondary">UP</span></a>
											</font>
										</td>
										<!--<td>										
											<?php if($datan[od_pic1]) { ?><a href='/app/pack/action/images/<?=$datan[od_pic1]?>' target='_blank'> <img src='/app/pack/action/images/<?=$datan[od_pic1]?>' width=30 height=25></a><? } ?>
										</td>
										<td class="text-center">
											<?php if ($datan[od_ok] == '') { ?>
												<a href="./adm01_order_up.php?od_no=<?=$datan[od_no]?>&mb_id=<?=$datan[mb_id]?>" class="btn btn-sm  btn-secondary square " onclick="return confirm('승인할까요?');">승인</a>
											<?php } else if ($datan[od_pum_ok] == '') { ?>	
												<a href="./adm01_order_pum_ok.php?od_no=<?=$datan[od_no]?>&mb_id=<?=$datan[mb_id]?>&pum_num=<?=$datan[od_pum]?>" class="btn btn-sm  btn-secondary square " onclick="return confirm('배정할까요?');">배정</a>
											<?php }  ?>	
										</td>-->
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
		
		<?php if($mb_centers!='') { ?>	
		<div class="section mt-1 p-1">
            <div class="card">
                <div class="card-body">
                    <div class="p-0">
                        <div class="text-center">
                            <h2 class="text-"><?=$mb_centers?> 센터 회원</h2>
                            <!--<p>Fill the form to contact us</p>-->
                        </div>
					</div>		


					<div class="table-responsive">
						<table class="table bg-">
							<thead>
								<tr>
									<th scope="col" class="text-center">신청일자</th>
									<th scope="col" class="text-center">ID</th>
									<th scope="col" class="text-center">이름</th>
									<th scope="col" class="text-center">매출</th>
								</tr>
							</thead>
							<tbody>
							<?php	
								$cnts = sql_fetch("select count(mb_id) as cnt from g5_member where mb_center = '$mb_centers' ");
								$sql = sql_query("select * from g5_member where mb_center = '$mb_centers'");	
								for ($i=0; $datan=sql_fetch_array($sql); $i++) { 
									
							?>
				
									<tr class="fw-semibold fs-6 text-gray-500 text-center">									
										<td scope="row"><font size=2><?=substr($datan[mb_datetime],0,10)?></font></td>
										<td scope="row"><font size=2><a href='/app/adm/adm_mb_info.php?mb_search=<?=$datan[mb_id]?>'><?=$datan[mb_id]?></a></font></td>	
										<td class="text-center"><font size=2><?=$datan[mb_name]?></font></td>
										<td class="text-right"><font size=2><?=number_format($datan[mb_mysum])?></font></td>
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
		<?php } ?>

    </div>
    <!-- * App Capsule -->





<?php include_once('../_footer_no.html'); ?>