 <?php 
	include_once('./_common.php');
	include_once('./index_header_no.html'); 

if($_POST[mode]=="input"){
	
	$mb_id=$mb_id;
	$chuid=$_POST[chuid];
	$in_name=$_POST[in_name];
	$mb_name=$_POST[mb_name];
	$now_datetime = date("Y-m-d H:i:s", time());
	//$mb_hp = $_POST[mb_hp];
	
	$in_ct_id = $_POST[ct_id];
	$mb_3 = $_POST[mb_3];
	$mb_4 = $_POST[mb_4];
	$mb_5 = $_POST[mb_5];
	$mb_inpack = $_POST[mb_inpack];
	$mb_certify = $_POST[mb_certify];
	$mb_wallet = $_POST[mb_wallet];
	$mb_email = $_POST[mb_email];
	$mb_datetime = $_POST[mb_datetime];
	
	$mb_hp = str_replace("-", "", $_POST[mb_hp]);
		
	$nowDate = date("Y-m-d H:i:s",time());	
	/**/
	
	
	
	echo(" 
				<script>
					alert('회원정보를 수정하였습니다. 창을 닫습니다.');
					window.open('','_self').close();
					//window.close();
				</script>
			");
	

}else{
	
	//$now_datetime = date("Y-m-d H:i:s", time());
	$now_datetime = date("Y-m-d H:i:s", time());
	
	$MB=sql_fetch("select * from g5_member where mb_id = '$mb_id'");
	$CHU=sql_fetch("select * from g5_member where mb_id = '$chu_id'");
	
	if($MB[mb_id]) { $userid = $MB[mb_id]; $mb_name = $MB[mb_name]; }
	if($CHU[mb_id])	{ $chuid = $CHU[mb_id]; $chu_name = $CHU[mb_name]; }
	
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
          <div class="col-12">
             <!-- general form elements -->
            <div class="card card-primary">
              <div class="card-header">
                <h3 class="card-title">상위후원 계보</h3>
              </div>
              <!-- /.card-header -->
              <!-- form start -->
              <form method=post action='#' >
				<input type=hidden name=mode value=input>
				<input type="hidden" name="mb_id" value="<?=$mb_id?>">
				
                <div class="card-body">
					<div class="form-group">
						  <!--<label for="exampleInputEmail1"> <? echo "\t"?>  <? echo "\t"?>  <? echo "\t"?>  </label>-->
						  <table width=80%><tr>
							<td width=20% align=center><b>이름</td>
							<td width=20% align=center><b>아이디</td>
							<td width=20% align=center><b>본인TiB</td>
							<td width=20% align=center><b>좌측</td>
							<td width=20% align=center><b>우측</td>
							<td width=20% align=center><b>Depth</td>
						  </tr></table>	
						 <!-- <input  name="mb_name" type="text" class="form-control" placeholder=""  value='<?=$MB[mb_name]?>' >-->
						</div>

					<?
					$chu_up_id = $search_id;
					$lv_cnt = 100;
					
					do {			
						$CHUP=sql_fetch("select mb_id, mb_tree, mb_name, mb_mysum, mb_lesum, mb_risum, mb_depth from g5_member where mb_id = '$chu_up_id'");
						//직추천 찾기
					?>
						<div class="form-group">
						  <!--<label for="exampleInputEmail1"> <? echo "\t"?>  <? echo "\t"?>  <? echo "\t"?>  </label>-->
						  <table width=80%><tr>
							<td width=20% align=center><?=$CHUP[mb_name]?></td>
							<td width=20% align=center><?=$CHUP[mb_id]?></td>
							<td width=20% align=center><?=$CHUP[mb_mysum]?></td>
							<td width=20% align=center><?=$CHUP[mb_lesum]?></td>
							<td width=20% align=center><?=$CHUP[mb_risum]?></td>
							<td width=20% align=center><?=$CHUP[mb_depth]?></td>
						</tr></table>	
						 <!-- <input  name="mb_name" type="text" class="form-control" placeholder=""  value='<?=$MB[mb_name]?>' >-->
						</div>	
					<?php
						if($CHUP[mb_id]=='304478') $lv_cnt = 0;
						$lv_cnt--;
						$chu_up_id = $CHUP[mb_tree];		
						
					} while($lv_cnt > 0);
				
				?>	
							
							
					  
				  
				 
				  
                  
                </div>
                <!-- /.card-body -->

                <div class="card-footer">
                  <button type="submit" class="btn btn-primary btn-block">확인</button>
                </div>
              </form>
            </div>
            <!-- /.card -->
          
          </div>
        </div>
      </div><!-- /.container-fluid -->
    </section>
    <!-- /.content -->

<? } ?>
<?php include_once('./index_footer_no.html'); ?>