 <?php 
	include_once('./_common.php');
	include_once('../_data_header_no.html'); 
	
?>
	<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?php echo $config[cf_title]?></title>

  <!-- Google Font: Source Sans Pro -->
  <link rel="stylesheet" href="https://fonts.googleapis.com/css?family=Source+Sans+Pro:300,400,400i,700&display=fallback">
  <!-- Font Awesome -->
  <link rel="stylesheet" href="/AdminLTE/plugins/fontawesome-free/css/all.min.css">
  <!-- Ekko Lightbox -->
  <link rel="stylesheet" href="/AdminLTE/plugins/ekko-lightbox/ekko-lightbox.css">
  <!-- Theme style -->
  <link rel="stylesheet" href="/AdminLTE/dist/css/adminlte.min.css">
</head>
<body >

<?php	



if($_POST[mode]=="input"){

		$od=sql_fetch("select mb_id from aleonet_order where od_no = '$od_no'");
	
		$sqls = " update aleonet_order
					set 
						mb_id   = '$new_id',
						prev_id	= '$od[mb_id]'
					where od_no = '$od_no' ";              
		sql_query($sqls);
	
	
	echo(" 
				<script>
					alert('매출정보를 수정하였습니다. 창을 닫습니다.');
					opener.parent.location.reload();
					window.close();
				</script>
			");
	
}else{
	//DB 초기세팅값찾기
	$od=sql_fetch("select * from aleonet_order where od_no = '$od_no'");
	$MCD=sql_fetch("select * from g5_member where mb_id = '$od[mb_id]'");
	$now_datetime = date("Y-m-d H:i:s", time());

?>
    <!-- Content Header (Page header) -->
    <section class="content-header">
      <div class="container-fluid">
        <div class="row mb-2">
          <div class="col-sm-6">
            <!--<h1>구매내역 수정</h1>-->
          </div>
          <div class="col-sm-6">
            <ol class="breadcrumb float-sm-right">

            </ol>
          </div>
        </div>
      </div><!-- /.container-fluid -->
    </section>

    <!-- Main content -->
    <section class="content">
      <div class="container-fluid">
        <div class="row">
		
          <div class="col-6">
             <!-- general form elements -->
            <div class="card card-primary">
              <div class="card-header">
                <h3 class="card-title">Aleo B 현재 정보</h3>
              </div>
              <!-- /.card-header -->
              <!-- form start -->
              <form method=post action='#' >
				<input type=hidden name=mode value=input>			
				<input type="hidden" name="od_no" value="<?=$od_no?>">
                <div class="card-body">
                  
				  <div class="form-group">
                    <label for="exampleInputEmail1">아이디</label>
					<input  readonly type="text" class="form-control" readonly placeholder=""  value='<?=$MCD[mb_id]?>' >
                  </div>
				  
				   <div class="form-group">
                    <label for="exampleInputEmail1">성명</label>
					<input  type="text" class="form-control" readonly placeholder=""  value='<?=$MCD[mb_name]?>' >
                  </div>
				  
				  <div class="form-group">
                    <label for="exampleInputEmail1">구매일자</label>
                    <input name="od_datetime" required type="text" class="form-control" readonly placeholder="" value='<?=substr($od[od_datetime],0,10)?>' >
                  </div>
				  
                  <div class="form-group">
                    <label for="exampleInputEmail1">구매 패키지</label>
					<input name="od_pack"   type="text" class="form-control" readonly id="exampleInputEmail1" placeholder="" value="<?=$od[od_pack]?>">
					              
                  </div>
				  

                </div>
                <!-- /.card-body

                <div class="card-footer">
                  <button type="submit" class="btn btn-primary">확인</button>
                </div> -->
              </form>
            </div>
            <!-- /.card -->
          
          </div><!-- /.col -->
		  
		  
		   <div class="col-6">
             <!-- general form elements -->
            <div class="card card-primary">
              <div class="card-header">
                <h3 class="card-title">Aleo B 이동할 회원정보입력</h3>
              </div>
              <!-- /.card-header -->
              <!-- form start -->
              <form method=post action='#' >
				<input type=hidden name=mode value=input>			
				<input type="hidden" name="od_no" value="<?=$od_no?>">
                <div class="card-body">
                  
				  <div class="form-group">
                    <label for="exampleInputEmail1">이동할 아이디</label>
					<input  type="text" name="new_id"  class="form-control" placeholder=""  value='' >
                  </div>
				  

				  
                  <div class="form-group">
                    <label for="exampleInputEmail1">이동할 구매 패키지</label>
					<input name="od_pack" readonly type="text" class="form-control" id="exampleInputEmail1" placeholder="" value="<?=$od[od_pack]?>">
					<!--<select name="od_pack" required class="form-select form-control" id="exampleSelectBorder">
						
						<option value="0.1"  <? if ($od[od_pack]==0.1 )   echo 'selected'; ?>>0.1 P/S &nbsp;   100 USDT</option>
						<option value="1"  <? if ($od[od_pack]==1 )   echo 'selected'; ?>>1 P/S &nbsp;   1000 USDT</option>
						<option value="2"  <? if ($od[od_pack]==2 )   echo 'selected'; ?>>2 P/S &nbsp;   2000 USDT</option>
						<option value="3"  <? if ($od[od_pack]==3 )   echo 'selected'; ?>>3 P/S &nbsp;   3000 USDT</option>
						<option value="4"  <? if ($od[od_pack]==4 )   echo 'selected'; ?>>4 P/S &nbsp;   4000 USDT</option>
						<option value="5"  <? if ($od[od_pack]==5 )   echo 'selected'; ?>>5 P/S &nbsp;   5000 USDT</option>
						<option value="6"  <? if ($od[od_pack]==6 )   echo 'selected'; ?>>6 P/S &nbsp;   6000 USDT</option>
						<option value="7"  <? if ($od[od_pack]==7 )   echo 'selected'; ?>>7 P/S &nbsp;   7000 USDT</option>
						<option value="8"  <? if ($od[od_pack]==8 )   echo 'selected'; ?>>8 P/S &nbsp;   8000USDT</option>
						<option value="9"  <? if ($od[od_pack]==9 )   echo 'selected'; ?>>9 P/S &nbsp;   9000 USDT</option>
						<option value="10" <? if ($od[od_pack]==10 )   echo 'selected'; ?>>10 P/S &nbsp;   10000 USDT</option>
						<option value="20" <? if ($od[od_pack]==20 )   echo 'selected'; ?>>20 P/S &nbsp;   20000 USDT</option>
								
                  </select>-->                    
                  </div>
				  
				  

                </div>
                <!-- /.card-body -->

                <div class="card-footer">
                  <button type="submit" class="btn btn-primary">확인</button>
                </div>
              </form>
            </div>
            <!-- /.card -->
          
          </div><!-- /.col -->

        </div>
      </div><!-- /.container-fluid -->
    </section>
    <!-- /.content -->

<? } ?>
<?php include_once('./_page_footer_no.html'); ?>