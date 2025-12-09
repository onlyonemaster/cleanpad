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
                    <div class="p-1">
                        <div class="text-center">
                            <h2 class="text-">EDT 출금신청</h2>
                            <!--<p>Fill the form to contact us</p>-->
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
							$cnts = sql_fetch("select count(mb_id) as cnt from ai_withdraw_tkn where od_ok = '' ");
							$sql = sql_query("select * from ai_withdraw_tkn where od_ok = '' order by sd_datetime desc");	
							for ($i=0; $datan=sql_fetch_array($sql); $i++) { 
								$mb=sql_fetch("select mb_name from g5_member where mb_id = '$datan[mb_id]'");
								$chu_fee = $datan[sd_kum] - ($datan[sd_kum]*$config[cf_5_subj]); //출금 수수료
						?>
			
								<tr class="fw-semibold fs-6 text-gray-500 text-center">									
									<td scope="row"><font size=2><?=substr($datan[sd_datetime],0,10)?></font></td>
									<td scope="row"><font size=2><?=$datan[mb_id]?><!--<br><?=$mb[mb_name]?>--></font></td>	
									<td class="text-right"><font size=2><?=number_format($datan[sd_kum])?><br><?=number_format($chu_fee)?></font></td>
									<!--<td>										
										<?php if($datan[od_pic1]) { ?><a href='/app/pack/action/images/<?=$datan[od_pic1]?>' target='_blank'> <img src='/app/pack/action/images/<?=$datan[od_pic1]?>' width=30 height=25></a><? } ?>
									</td>-->
									<td class="text-center">
										<a href="./adm03_order_up.php?sd_no=<?=$datan[sd_no]?>&mb_id=<?=$datan[mb_id]?>" class="btn btn-sm  btn-secondary square " onclick="return confirm('승인할까요?');">승인</a>
									</td>
								</tr>
							<?  }  ?>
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
    <!-- * App Capsule -->





<?php include_once('../_footer_no.html'); ?>