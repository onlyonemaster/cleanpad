 <?php 
	include_once('./_common.php');
	include_once('../index_header_no.html');
	include_once("../_db_info.php");

if($_POST[mode]=="input"){
	
		$sqls = " update $member
					set 
						mb_name	 		= '$mb_name',
						mb_chu 			= '$mb_chu',
						mb_tree 		= '$mb_tree',
						mb_tree_check 	= '$mb_tree_check',
						mb_depth 		= '$mb_depth'
						
					where mb_id = '$mb_id' ";              
		sql_query($sqls);
	

		
		
		/*$sqls = " update g5_member
					set 
						mb_name	 	= '$mb_name'
						
					where mb_id = '$mb_id' ";              
		sql_query($sqls); */
	
	echo(" 
				<script>
					alert('회원정보를 수정하였습니다. 창을 닫습니다.');
					opener.parent.location.reload();
					window.close();
				</script>
			");
	

}else{
	
	//$now_datetime = date("Y-m-d H:i:s", time());
	$now_datetime = date("Y-m-d H:i:s", time());
	
	$MB=sql_fetch("select * from g5_member where mb_id = '$mb_id'");
	$amb=sql_fetch("select * from aleonet_member where mb_id = '$mb_id'");
	$chu=sql_fetch("select * from aleonet_member where mb_id = '$amb[mb_chu]'");
	$who=sql_fetch("select * from aleonet_member where mb_id = '$amb[mb_tree]'");
	
	//if($MB[mb_id]) { $userid = $MB[mb_id]; $mb_name = $MB[mb_name]; }
	//if($CHU[mb_id])	{ $chuid = $CHU[mb_id]; $chu_name = $CHU[mb_name]; }
	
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
                <h3 class="card-title"><?=$mtitle?> 회원정보 수정</h3>
              </div>
              <!-- /.card-header -->
              <!-- form start -->
              <form method=post action='#' >
				<input type=hidden name=mode value=input>
				<input type="hidden" name="mb_id" value="<?=$mb_id?>">
				
                <div class="card-body">
				  
				   <div class="form-group">
                    <label for="exampleInputEmail1">성명</label>
					<input  name="mb_name" type="text" class="form-control" placeholder=""  value='<?=$amb[mb_name]?>' >
                  </div>
				  
				  
				  <div class="form-group">
                    <label for="exampleInputEmail1">추천 (<?=$amb[mb_chu]?>)</label>
                    <input name="mb_chu"   type="text" class="form-control" id="exampleInputEmail1" placeholder="" value="<?=$amb[mb_chu]?>">
                  </div>
				  
				  
				  <div class="form-group">
                    <label for="exampleInputEmail1">후원 (<?=$amb[mb_tree]?>)</label>
                    <input name="mb_tree"   type="text" class="form-control" id="exampleInputEmail1" placeholder="" value="<?=$amb[mb_tree]?>">
                  </div>
				  
                  <div class="form-group">
                    <label for="exampleInputEmail1">좌우 레그선택</label>
					<select name="mb_tree_check"  class="form-select form-control" id="exampleSelectBorder">
						<option value="" <? if($amb[mb_tree_check] == '') echo "selected"; ?>>좌우선택</option>
						<option value="1" <? if($amb[mb_tree_check] == 1) echo "selected"; ?>>좌측레그</option>
						<option value="2" <? if($amb[mb_tree_check] == 2) echo "selected"; ?>>우측레그  </option>
                  </select>                    
                  </div>
				  
				  <div class="form-group">
                    <label for="exampleInputEmail1">뎁스 (후원뎁스 : <?=$who[mb_depth]?>, 본인뎁스 : <?=$amb[mb_depth]?>) </label>
                    <input name="mb_depth"   type="text" class="form-control" id="exampleInputEmail1" placeholder="" value="<?=$amb[mb_depth]?>">
                  </div>
				  
				 <!-- <div class="form-group">
                    <label for="exampleInputEmail1">은행명 </label>
                    <input name="mb_1"   type="text" class="form-control" id="exampleInputEmail1" placeholder="" value="<?=$MB[mb_1]?>">
                  </div>
				  
				  <div class="form-group">
                    <label for="exampleInputEmail1">입금계좌 </label>
                    <input name="mb_2"   type="text" class="form-control" id="exampleInputEmail1" placeholder="" value="<?=$MB[mb_2]?>">
                  </div>
				  
				  <div class="form-group">
                    <label for="exampleInputEmail1">예금주 </label>
                    <input name="mb_3"   type="text" class="form-control" id="exampleInputEmail1" placeholder="" value="<?=$MB[mb_3]?>">
                  </div>
				  
				  <div class="form-group">
                    <label for="exampleInputEmail1">주민번호1 </label>
                    <input name="mb_4"   type="text" class="form-control" id="exampleInputEmail1" placeholder="" value="<?=$MB[mb_4]?>">
                  </div>
				  
				  <div class="form-group">
                    <label for="exampleInputEmail1">주민번호2 </label>
                    <input name="mb_5"   type="text" class="form-control" id="exampleInputEmail1" placeholder="" value="<?=$MB[mb_5]?>">
                  </div>
				  
				  <div class="form-group">
                    <label for="exampleInputEmail1">주소 </label>
                    <input name="mb_6"   type="text" class="form-control" id="exampleInputEmail1" placeholder="" value="<?=$MB[mb_6]?>">
                  </div>
				  
				  <div class="form-group">
                    <label for="exampleInputEmail1">웰렛 </label>
                    <input name="mb_wallet_fil" required  type="text" class="form-control" id="exampleInputEmail1" placeholder="" value="<?=$MB[mb_wallet_fil]?>">
                  </div>-->
				  
				  
                  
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
<?php include_once('../index_footer_no.html'); ?>