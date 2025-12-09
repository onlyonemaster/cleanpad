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
	
	if($mb_password) {
	
		$sqls = " update g5_member
					set 
						mb_name	 	= '$mb_name',
						mb_password = '".get_encrypt_string($mb_password)."',
						mb_hp 		= '$mb_hp',
						mb_email 	= '$mb_email',
						mb_uid 	= '$mb_uid',
						mb_wallet_usdt 	= '$mb_wallet_usdt',
						mb_wallet_fil 	= '$mb_wallet_fil',
						mb_1 	= '$mb_1',
						mb_2 	= '$mb_2',
						mb_3 	= '$mb_3',
						mb_4 	= '$mb_4',
						mb_5 	= '$mb_5',
						mb_6 	= '$mb_6'

					where mb_id = '$mb_id' ";              
		sql_query($sqls);
	
	} else {
		
		$sqls = " update g5_member
					set 
						mb_name	 	= '$mb_name',
						mb_hp 		= '$mb_hp',
						mb_email 	= '$mb_email',
						mb_wallet_usdt 	= '$mb_wallet_usdt',
						mb_wallet_fil 	= '$mb_wallet_fil',
						mb_uid 	= '$mb_uid',
						mb_1 	= '$mb_1',
						mb_2 	= '$mb_2',
						mb_3 	= '$mb_3',
						mb_4 	= '$mb_4',
						mb_5 	= '$mb_5',
						mb_6 	= '$mb_6'
					where mb_id = '$mb_id' ";              
		sql_query($sqls);
	}
	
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
          <div class="col-sm-10">
            <!--<h1>구매내역 수정</h1>-->
          </div>
          <div class="col-sm-10">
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
          <div class="col-10">
             <!-- general form elements -->
            <div class="card card-primary">
              <div class="card-header">
                <h3 class="card-title">회원정보 수정</h3>
              </div>
              <!-- /.card-header -->
              <!-- form start -->
              <form method=post action='#' >
				<input type=hidden name=mode value=input>
				<input type="hidden" name="mb_id" value="<?=$mb_id?>">
				
                <div class="card-body">

				  <!-- <div class="form-group">
                    <label for="exampleInputEmail1">TP DAO 회원</label>
                    <select id="cf_mobile_member_skin" name="tp_mb"  class="form-control" >
							<option value="tp" 	 >TP DAO 회원</option>
							<option value="" 	>데이터캡 회원</option>
							
							
						</select> 
                  </div>-->
				  
				   <div class="form-group">
                    <label for="exampleInputEmail1">비밀번호</label>
					<input  name="mb_password" type="password" class="form-control" placeholder=""  value='' >
                  </div>
				  
				  <div class="form-group">
                    <label for="exampleInputEmail1">성명</label>
					<input  name="mb_name" type="text" class="form-control" placeholder=""  value='<?=$MB[mb_name]?>' >
                  </div>
				  
				   <div class="form-group">
                    <label for="exampleInputEmail1">메타웨이브 ID</label>
					<input  name="mw_id" type="text" class="form-control" placeholder=""  value='<?=$MB[mw_id]?>' >
                  </div>
				  
				  
				  
				   <div class="form-group">
                    <label for="exampleInputEmail1">휴대폰</label>
					<input name="mb_hp" type="text" class="form-control" placeholder=""  value='<?=$MB[mb_hp]?>' >
                  </div>
				  
				  <div class="form-group">
                    <label for="exampleInputEmail1">이메일</label>
                    <input name="mb_email"  type="text" class="form-control" placeholder="" value='<?=$MB[mb_email]?>' >
                  </div>
				  
				  <!--<div class="form-group">
                    <label for="exampleInputEmail1">추천 아이디</label>
                    <input name="mb_chu"   type="text" class="form-control" id="exampleInputEmail1" placeholder="" value="<?=$MB[mb_chu]?>">
                  </div>
				   
				  <div class="form-group">
                    <label for="exampleInputEmail1">후원 아이디 </label>
                    <input name="mb_tree"   type="text" class="form-control" id="exampleInputEmail1" placeholder="" value="<?=$MB[mb_tree]?>">
                  </div>
				  
				  <div class="form-group">
                    <label for="exampleInputEmail1">좌우레그</label>
					<select name="mb_tree_check"  class="form-select form-control" id="exampleSelectBorder">
						<option value="" <? if($MB[mb_tree_check] == '') echo "selected"; ?>>레그선택</option>
						<option value="1" <? if($MB[mb_tree_check] == 1) echo "selected"; ?>>Left</option>
						<option value="2" <? if($MB[mb_tree_check] == 2) echo "selected"; ?>>Right  </option>
		
                  </select>                    
                  </div>
				  
				  <div class="form-group">
                    <label for="exampleInputEmail1">Depth (<?=$MB[mb_depth]?>)</label>
                    <input name="mb_depth"   type="text" class="form-control" id="exampleInputEmail1" placeholder="" value="<?=$MB[mb_depth]?>">
                  </div>
				 
                 <div class="form-group">
                    <label for="exampleInputEmail1">직급</label>
					<select name="mb_grd"  class="form-select form-control" id="exampleSelectBorder">
						<option value="" <? if($MB[mb_grd] == '') echo "selected"; ?>>직급선택</option>
						<option value="1" <? if($MB[mb_grd] == 1) echo "selected"; ?>>M1</option>
						<option value="2" <? if($MB[mb_grd] == 2) echo "selected"; ?>>M2  </option>
						<option value="3" <? if($MB[mb_grd] == 3) echo "selected"; ?>>M3  </option>
						<option value="4" <? if($MB[mb_grd] == 4) echo "selected"; ?>>M4  </option>
						<option value="5" <? if($MB[mb_grd] == 5) echo "selected"; ?>>M5  </option>
						<option value="6" <? if($MB[mb_grd] == 6) echo "selected"; ?>>M6  </option>
                  </select>                    
                  </div>-->
				  
				  <div class="form-group">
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
                    <label for="exampleInputEmail1">FIL 웰렛 </label>
                    <input name="mb_wallet_fil"   type="text" class="form-control" id="exampleInputEmail1" placeholder="" value="<?=$MB[mb_wallet_fil]?>">
                  </div>
				  
				  <div class="form-group">
                    <label for="exampleInputEmail1">USDT 웰렛 </label>
                    <input name="mb_wallet_usdt"   type="text" class="form-control" id="exampleInputEmail1" placeholder="" value="<?=$MB[mb_wallet_usdt]?>">
                  </div>
				  
                  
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