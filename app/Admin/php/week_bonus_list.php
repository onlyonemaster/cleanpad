 <?php
include_once('./_common.php');
if(!$member[mb_id]) goto_url('/bbs/login.php');
if($member[mb_level] < 10) goto_url('../../');
$page_title="회원목록";
include_once('./_data_header_assign.html');
include_once('./_data_header_no.html');
?>

  <!-- Content Wrapper. Contains page content -->
  <div class="content-wrapper">
    <!-- Content Header (Page header) -->

    <!-- Main content -->
    <section class="content">
      <div class="container-fluid">	  
	      
	  <div class="row">		 
          <div class="col-6">
            <div class="card">
              <div class="card-header">
                 <p align=center> <font size=5>전체 보너스</font> &nbsp;&nbsp; <font size=4><?=$stdate?> ~ <?=$todate?></font></p>
              </div>
              <!-- /.card-header -->
              <div class="card-body">
				<?php
					// $sql = sql_query("select * from $bns1 where sd_datetime >= '$stdate' and  sd_datetime <= '$todate' order by mb_id  ");
					$sql = sql_query("
						(SELECT sd_datetime, mb_id, sd_kum, sd_code, sd_pay_date from aspd50_sudang_m1 where  sd_datetime >= '$stdate' and sd_datetime <= '$todate') 
						UNION ALL 
						(SELECT sd_datetime, mb_id, sd_kum, sd_code, sd_pay_date from aspd50_sudang_m2 where  sd_datetime >= '$stdate' and sd_datetime <= '$todate') 
						UNION ALL 
						(SELECT sd_datetime, mb_id, sd_kum, sd_code, sd_pay_date from aspd50_sudang_m3 where  sd_datetime >= '$stdate' and sd_datetime <= '$todate') 		
						UNION ALL 
						(SELECT sd_datetime, mb_id, sd_kum, sd_code, sd_pay_date from aspd50_sudang_m4 where  sd_datetime >= '$stdate' and sd_datetime <= '$todate')						
						");
				?>
                <table id="example1" class="table table-bordered table-striped">
                  <thead>
                  <tr>
					<th> No </th> 
					 <th> 날짜 </th>
					 <th> 보너스</th>
					 <th> 아이디</th>
					 <th> 금액 </th>
                  </tr>
                  </thead>
				  <tbody>
				 <?
					$no_num = 0;
					for ($i=0; $data=sql_fetch_array($sql); $i++) {
						$no_num++;
						$pg_num = $no_num + $from_record;
				?>                
					<tr>
						<td  align=center><?=$pg_num?></td>
						<td  align=center><?=substr($data[sd_datetime],0,10)?></td>
						<td align=center ><?=substr($data[sd_code],0,2)?></td>
						<td align=center ><?=$data[mb_id]?></td>
						
						<td align=center ><?=number_format($data[sd_kum],8)?></td>
					</tr>
					<? } ?>	
				
				</tbody>
                  
				  <!--<tfoot>
                  <tr>
                    <th>Rendering engine</th>
                    <th>Browser</th>
                    <th>Platform(s)</th>
                    <th>Engine version</th>
                    <th>CSS grade</th>
                  </tr>
                  </tfoot>-->
                </table>
				
              </div>
              <!-- /.card-body -->
            </div>
            <!-- /.card -->
          </div>
          <!-- /.col -->
        </div>
        <!-- /.row -->
      </div>
      <!-- /.container-fluid -->
    </section>
    <!-- /.content -->
  </div>
  <!-- /.content-wrapper -->
  
 <?php include_once('./_data_footer_no.html'); ?>