<?php 
  include_once('./_common.php');
  if(!$member[mb_id]) goto_url('../bbs/login.php');  
 // include_once("_db_info.php"); 
  
  $page_title="회원 리스트"; 
  $chart="chart";  
  include_once("index_header.html"); 
  
  
 if($_POST[mode]=="input"){		//회원가입	시작
	
		$now_datetime = date("Y-m-d H:i:s", time());
		
		$key="wr_datetime,    	  mb_id,      wr_1,        wr_2 ";
		$value="'$now_datetime', 'holiday',  '$today_wr',  '$today_wr' ";
		$query="insert into g5_write_calendar_holiday ($key) values ($value)";
		$result=sql_query($query,false);			
		if(!$result){
			alert($LANB[ADM_MSG03], $g4[pathm]); //올바른 방법으로
		}
			  
	

	
	alert('회원등록이 완료되었습니다.'); // 회원등록 실패

} else {
  
?>

	<?php // include_once('index_header.html'); ?>
 	<!-- Main content -->
 	<section class="content p-1">
 		<div class="container-fluid">
 			<div class="row">
 				<div class="col-12">
 					<!-- general form elements -->
 					<div class="card card-primary">
 						<div class="card-header">
 							<h3 class="card-title">휴일 지정 
								<a href='index_menu_10.html'>
								
								</a>	
							</h3>
 						</div>

 						<form name=mailinglist method=post action='#' >
 							<input type=hidden name=mode value=input>

 							<div class="card-body">

								<table>

								<?php $mb_datetime = date("Y-m-d", time()); ?>	
									
									<tr height=50>
										<td>휴일 지정 &nbsp;</td>
										<td>
											<input name="today_wr" type="text" class="form-control" id="inputEmail3" value="<?=$f_date?>" >											
										</td>
									</tr>
									
									<tr height=50>
										<td colspan=2>
											<button type="submit" class="btn btn-info btn-lg btn-block">등록 하기</button>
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