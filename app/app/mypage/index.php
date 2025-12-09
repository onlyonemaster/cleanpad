<?php include_once('_common.php'); 
  include_once('../_db_info.php');
  
  $page_title='마이 페이지';
  include_once('../_header_no.html');
?>
	<?php include_once('../_php/_bns_list.php'); ?>
    <!-- App Capsule -->
    <div id="appCapsule">
		<div class="section mt-2 text-center">
            <h1><?=$page_title?></h1>
        </div>
			<div class="section mt-2 p-2">
			<div class="transactions">

				
				
				<!--begin::Table - ->
				<div class="card">
                <div class="card-body">
                    <ul class="nav nav-tabs capsuled" role="tablist">
                        <li class="nav-item">
                            <a class="nav-link active" data-bs-toggle="tab" href="#overview" role="tab">
                               <font size=3>ALEO 마이닝 내역</font>
                            </a>
                        </li>                  
                    </ul>
                    <div class="tab-content mt-1">
                       
						<div class="mb-14">
							<div class="table-responsive">
								<table class="table table-row-dashed table-row-gray-300 align-middle gs-0 gy-4">
									<thead>
										<tr class="fw-bold fs-6 text-gray-800 text-center border-0 bg-light">
											<th class="min-w-120px">시작일</th>
											<th class="min-w-120px">종료일</th>
											<th class="min-w-100px rounded-end">P/s</th>
										</tr>
									</thead>
									<!--end::Table head- ->
									<?
										$s_tag = "asc";
										$sort_cont = 'mb_id';
										$rows = 40; // 페이징 수 설정
										
										$total_count = sql_fetch("select count(mb_id) as cnt from $orders where mb_id = '$member[mb_id]'  order by $sort_cont $s_tag");

										$total_page  = ceil($total_count[cnt] / $rows);  // 전체 페이지 계산
										if (!$page) { $page = 1; } // 페이지가 없으면 첫 페이지 (1 페이지)
										$from_record = ($page - 1) * $rows; // 시작 열을 구함	
										
										$sql = sql_query("select * from $orders where mb_id = '$member[mb_id]' order by od_datetime limit $from_record, $rows");
										
									for ($i=0; $datan=sql_fetch_array($sql); $i++) { 

									?>
									<tbody class="border-bottom border-dashed">
										<tr class="fw-semibold fs-6 text-gray-500 text-center">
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
								</table>
							</div>
						</div>
                    </div>
                </div>
            </div><br>
                <!-- * item -->	
			
			<!-- waiting tab -->
            <div class="tab-pane fade show active" id="waiting" role="tabpanel">
				<div class="row">
                    <div class="col-12 mb-1">
                        <div class="bill-box">
                            <a href="#" class="btn btn-outline-primary btn-block btn-lg">본인 : <?=number_format($mb[mb_chusum_btc])?> U</a>
                        </div>
                    </div>
                    <div class="col-12 mb-1">
                        <div class="bill-box">
                            <a href="#" class="btn btn-outline-primary btn-block btn-lg">팀 : <?=number_format($mb[mb_legsum_btc])?> U</a>
                        </div>
                    </div>
                </div>
            </div>
            <!-- * waiting tab -->
						
		
				
				<!-- item - ->
				<div class="card">
                <div class="card-body">
				<font size=3>
				   <ul class="listview flush transparent simple-listview no-space mt-0">
					<li>
						<strong>ALEO 수익현황</strong>
							
					</li>
					<li>
						
						<strong>&nbsp; ○ 추천 보너스</strong>
							<a href='../bns1/?btn1=act'><span><?=number_format($bns10[sm])?>  <font color=gray>원</font></span></a>							
					</li>
					<li>
						<strong>&nbsp; ○ 매칭 보너스</strong>
						<a href='../bns2/?btn2=act'>	<span><?=number_format($bns20[sm])?>  <font color=gray>원</font></span></a>	
					</li>
					<li>
						<strong>&nbsp; ○ 데일리 마이닝</strong>
						<a href='../bns3/?btn3=act'>	<span><?=number_format($bns30[sm],8)?>  <font color=gray>Aleo</font></span></a>	
					</li>
					<li>
						<strong>&nbsp; ○ 추천 마이닝</strong>
						<a href='../bns3/?btn3=act'>	<span><?=number_format($bns30[sm],8)?>  <font color=gray>Aleo</font></span></a>	
					</li>
					<li>
						<strong>&nbsp; ○ 매칭 마이닝</strong>
						<a href='../bns4/?btn4=act'>	<span><?=number_format($bns40[sm],8)?>  <font color=gray>Aleo</font></span></a>	
					</li>
					
					
				</ul>
			    </font>
                </div>
            </div><br>
                <!-- * item -->
				
				
				
		</div>
			
			
			
			
			
        </div>
		
			<div class="listview-title mt-0"></div>
			
			<ul class="listview image-listview inset">
				<li>
					<div class="item">
						<div class="icon-box bg-primary">
							<ion-icon name="wallet-outline"></ion-icon>
						</div>
						<div class="in">
							
								<div><a href='./?open=<?=$step_no?>'><font size=3>제 <?=$step_no?> 팀 &nbsp;&nbsp;&nbsp; <?=$dep[cnt]?>명 </font></a></div>
								<span class="text-muted"><font size=<?=$sizett?>><?=number_format($dep[uts])?> Units</font></span>
							
						</div>
					</div>
				</li>			
			</ul>
		
		<div class="section mt-2 p-0">
			<ul class="listview image-listview inset mb-0 p-0">
				<!--<li>
					<div class="item">
						<div class="icon-box bg-primary">
							<ion-icon name="moon-outline"></ion-icon>
						</div>
						<div class="in">
							<div><font size=3>Dark Mode</font></div>
							<div class="form-check form-switch  ms-2">
								<input class="form-check-input dark-mode-switch" type="checkbox" id="darkmodeSwitch">
								<label class="form-check-label" for="darkmodeSwitch"></label>
							</div>
						</div>
					</div>
				</li>-->
				<li>
					<a href="/bbs/logout.php" class="item" onclick="return confirm('로그아웃 할까요?');">
						<div class="icon-box bg-secondary">
							<ion-icon name="cube-outline"></ion-icon>
						</div>
						<div class="in">
						   <font size=3>로그아웃</font>
						</div>
					</a>
				</li>
			</ul>
        </div>    
			
			
		

   </div>
   
   
    <!-- * App Capsule -->

<?php include_once('../_footer_no.html'); ?>