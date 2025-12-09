<?php include_once('_common.php'); 
if(!$member[mb_id]) goto_url('/bbs/login.php');
if($member[mb_level]==10) goto_url('/Admin/');

$page_title='추천 관리';
include_once('../_header_no.html');
?>

<!-- App Capsule -->
    <div id="appCapsule">

		<!--<div class="listview-title mt-2"></div>
		<ul class="listview simple-listview inset">
            <li>공지사항</li>
        </ul>-->
        <div class="section mb-5 p-2">
			
		  <div class="row"><br>
                <div class="col">
					<a href='index_chu10man.php'>
						<button type="button" class="btn btn-primary btn- me-1 mb-1  btn-block">
							<!--<ion-icon name="add-circle-outline"></ion-icon>-->
							추천수익 목록
						</button>
					</a>
                </div>
                <div class="col">
					<a href='index_chu10man1.php'>
						<button type="button" class="btn btn-secondary btn- me-1 mb-1  btn-block">
							<!--<ion-icon name="remove-circle-outline"></ion-icon>-->
							현금지급
						</button>
					</a>
                </div>
				<div class="col">
					<a href='index_chu10man2.php'>
						<button type="button" class="btn btn-secondary btn- me-1 mb-1  btn-block">
							<!--<ion-icon name="remove-circle-outline"></ion-icon>-->
							2.5 재테크
						</button>
					</a>
                </div>
            </div>
		
		<div class="card">
	
		</div>
		<br>
			<div class="card">
				<div class="card-body">
					
					 <div class="table-responsive">
						<table class="table">
							<thead>
								<tr>
									<th scope="col">날짜/아이디</th>
									<th scope="col">금액</th>
									<th scope="col">신청</th>
								</tr>
							</thead>
							<?

								$sql = sql_query("select * from dmc_chu_usd where mb_id = '$member[mb_id]' and cs_sd_chu_in > 0 and cs_gubun = '' ");  //and cs_memo = 'jkc' 
								
							for ($i=0; $datan=sql_fetch_array($sql); $i++) { 
							
								//$chuod=sql_fetch("select sum(od_usd) as sm from dmc_chu_usd where mb_id='$datan[mb_id]' and cs_memo = 'jkc' ");
								
								if($datan[cs_memo]=='jkc') { $gubun='직추'; } else
								if($datan[cs_memo]=='ct') { $gubun='센터'; } else 
								if($datan[cs_memo]=='ctc') { $gubun='센추'; } else { $gubun=''; }									
									
								$sd_kum = $datan[cs_sd_chu_in]*1300;
							?>
							<!--begin::Table body-->
							<tbody>
								<tr>
									<td ><?=substr($datan[cs_datetime],2,8)?><br><?=$datan[bmb_id]?> (<?=$gubun?>)</td>
									<td align=center>$<?=number_format($datan[cs_sd_chu_in])?></td>
									<td align=center>
										<a href='index_chu10man_up.php?cs_no=<?=$datan[cs_no]?>' onclick="return confirm('현금지급 신청을 하시겠습니까? 정확한 [계좌정보]가 아니면 지급이 불가합니다.');"><button type="button" class="btn btn-sm btn-primary  me-1 mb-1">지급신청</button>
									<?php if(!$member[mb_1] || !$member[mb_2] || !$member[mb_3]) { ?> 
										<!--<a href='#' onclick="return confirm('[계좌정보]가 정확하지 않으면 지급신청이 불가합니다.');"><button type="button" class="btn btn-sm btn-primary  me-1 mb-1">지급신청</button></a>-->
										<a href='/app/account/index_bank.php?mb_id=<?=$datan[mb_id]?>' onclick="return confirm('계좌정보를 변경 하시겠습니까?');"><button type="button" class="btn btn-sm btn-primary  me-1 mb-1">계좌정보</button></a>
										<!--<a href='index_chu10man2_up.php?cs_no=<?=$datan[cs_no]?>&kum=<?=number_format($datan[cs_sd_chu_in])?>&mb_id=<?=$datan[mb_id]?>' onclick="return confirm('2.5배 재테크 신청을 하시겠습니까?');"><button type="button" class="btn btn-sm btn-primary  me-1 mb-1">2.5 재테크</button></a>-->
									<?php } else { ?>
										<!--<a href='#' onclick="return confirm('지금신청');"><button type="button" class="btn btn-sm btn-secondary  me-1 mb-1">지급신청</button></a>
										<a href='index_chu10man_up.php?cs_no=<?=$datan[cs_no]?>' onclick="return confirm('현금지급 신청을 하시겠습니까? 정확한 [계좌정보]가 아니면 지급이 불가합니다.');"><button type="button" class="btn btn-sm btn-primary  me-1 mb-1">지급신청</button></a>-->
										<a href='/app/account/index_bank.php?mb_id=<?=$datan[mb_id]?>' onclick="return confirm('계좌정보를 변경 하시겠습니까?');"><button type="button" class="btn btn-sm btn-primary  me-1 mb-1">계좌정보</button></a>
									<?php } ?>	
									</td>
								</tr>
								
								
							<?  } ?>
							<tr height=35>
								<td align=center colspan=4>
								<p align=center>
									<? echo get_paging($config[cf_write_pages], $page, $total_page, "./_dw_cash.html?from_record=".$from_record."&sort_cont=".$sort_cont."&s_tag=".$s_tag."&sfl=".$sfl."&stx=".$stx."&page="); ?>
								</p>
								</td>
							</tr>
							
							<tr height=35>
								<td align=center colspan=4>
								<p align=center>
									홍보보너스(10%)는 <b>매주 월~일요일까지 <br>신청 건을 익주 월요일에 일괄지급합니다.</b>.
									<!--재테크 선택시 금액의 25배를 <b>자산으로 즉시 추가</b>.-->
									
								</p>
								</td>
							</tr>
							
							</tbody>
						</table>
								
				</div>
			</div>
		</div>

     </div>
    <!-- * App Capsule -->            
               
<?php include_once('../_footer_no.html'); ?>