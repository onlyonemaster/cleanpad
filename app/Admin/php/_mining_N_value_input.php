<?php
include_once('./_common.php');
if(!$member[mb_id]) goto_url('../../bbs/login.php');
//if($member[mb_level] < 10) goto_url('../../');
include_once "./lang/".$lang.".php";
$menu1 = "active";
$menu150 = "active";
$true1="true";
$show1="show"; 
$page_title=$ADM[m1_46];
include_once('./index_header_no.html');
?>  
  
 <?php

//if(!$mcd) alert('추천인 아이디가 없습니다.', '../');
if($_POST[mode]=="input"){
	

	//동일한 날짜 중복 삭제
	$sql = " delete from aj_mining_who_list_val where spn_date = '$too_date'";              
	sql_query($sql);
	
	
	//회원등록

	$sql = sql_query("select * from aj_mining_who_list_sum "); // 
	$cnt=0;
	for ($i=0; $data=sql_fetch_array($sql); $i++) {
	
		//$whon_val = 3.6367903394423 * $whun_val * $data[rates]/$data[points];
		$whon_val = $who_data*$data[rates]/$data[points];
		$spn_memo = $who_data/4;
			
		$key="spn_date, 		spn_times, 			spn_point_value,    spn_memo	";		
		$value="'$too_date',  	'$data[spn_no]',   	'$whon_val', 		'$spn_memo'	 ";
		$query="insert into aj_mining_who_list_val ($key) values ($value)";
		$result=sql_query($query,false);
		
	}	
				
		echo(" 
				<script>
					alert('마이닝 데이터 입력완료.');
					opener.parent.location.reload();
					window.close();
				</script>
			");
	

}else{
	
	if(!$member[mb_id]) {
		$chuidn = $mcd;
	} else {
		$chuidn = $member[mb_id];
	}
	
	//DB 초기세팅값찾기
	$sql="select * from aj_dbset where st_title='ME' ";
	$rst=sql_query($sql);
	$SET=sql_fetch_array($rst);
	
	$od=sql_fetch("select * from aj_order where od_no = '$od_no'");
	$MCD=sql_fetch("select * from g5_member where mb_id = '$od[mb_id]'");

	$STC_title = 'ME';
?>



<?php
	//$now_datetime = date("Y-m-d H:i:s", time());
	//$now_datetime = date("Y-m-d", time());
	
	$lase_week = strtotime($too_date.'-7 days');
	$last_date=date("Y-m-d", $lase_week);
	

	
?>
<div class="content">
	<div class="row">
	  <div class="col-md-12 ">
		
         
            <div class="card">
              <div class="card-header">
                <h3 class="card-title">&nbsp;  [주차별] 후원N값 입력 <font color=><?php echo $too_date; ?></font> </h4>
				<br><br><br>
              </div>
              <div class="card-body">
                <!--<form class="form-horizontal">-->
				
				<form name=mailinglist method=post action='#' >
				<input type=hidden name=mode value=input>			

					<div class="row"
						<label class="col-sm-3 col-form-label"><br><br><font size=4>후원재원 입력</font></label>
						<div class="col-sm-8">
						  <div class="form-group">
						  
							<input name="who_data" required type="text" class="form-control" placeholder=""  >
						  </div>
						</div>
					</div>				
					<br>

					<div class="col-md-offset-0 col-md-12">
						<button class="btn btn-info btn- btn-block" type="submit">
							<i class="ace-icon fa fa-check bigger-110"></i>
							확인
						</button>

						<!--&nbsp; &nbsp; &nbsp;
						<button class="btn" type="reset">
							<i class="ace-icon fa fa-undo bigger-110"></i>
							Reset
						</button>-->
					</div>
							
			
			</div><!-- /.page-content -->
		</div>
	</div><!-- /.main-content -->

</form>
		
		
<!--				

				<table width=100%>
 <thead class=" text-blue">
   <tr>
	 <td align=center>마감일  </th> 
	 <td align=center>주차  </th>
	  <td align=center>테라수</th>
	  <td align=center>배분율</th>
	  <td align=center>포인트</th>
	  <td align=center>후원N값</th>

   </tr>
	</thead>
	
<?

	$rows = 7; // 페이징 수 설정
	$total_count = sql_fetch("select count(mb_id) as cnt from aj_mining_sum ");
	$total_page  = ceil($total_count[cnt] / $rows);  // 전체 페이지 계산
	if (!$page) { $page = 1; } // 페이지가 없으면 첫 페이지 (1 페이지)
	$from_record = ($page - 1) * $rows; // 시작 열을 구함
	
	$sql = sql_query("select * from aj_mining_who_list_sum  order by spn_date ");
	$no_num = 0;
	for ($i=0; $data=sql_fetch_array($sql); $i++) {
		$no_num = $no_num + 1;
		$pg_num = $no_num + $from_record;					
		
		//$whun_val = $whun_val-($whun_val*0.05);
		
		$whon_val = 3.6367903394423 * $whun_val * $data[rates]/$data[points];
?>

			<tbody>			
			<tr height=30px>
				<td  align=center><font size=2 color= ><?=$data[spn_no]?></font></td>
				<td  align=center><font size=2 color= ><?=$data[spn_date]?></font></td>
				<td  align=center><font size=2 color=gray><?=number_format($data[teras])?></font></td>
				<td  align=center><font size=2 color=gray><?=number_format($data[rates],6)?></font></td>
				<td  align=center><font size=2 color=gray><?=number_format($data[points])?></font></td>	
				<td  align=center><font size=2 color=gray><?=number_format($whon_val,6)?></font></td>
			</tr>
		
	<? } ?>
	</tbody></table>
	


	</div>

				
			</div>				
			

			
							
			
			</div>
		</div>
	</div><!-- /.main-content -->



	

<?
}
?>



 
  <!--              ---> 
  
<?php
include_once('./index_footer_no.html');
?>
    