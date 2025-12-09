<?php include_once('_common.php'); 
if(!$member[mb_id]) goto_url('/bbs/login.php');
if($member[mb_level]==10) goto_url('/Admin/');

$page_title='추천링크';
include_once('../../_header_app_join.html');

if($_POST[mode]=="input"){		//회원가입	시작 hangulro.net/app/join/?cid=hangul1
	
		

} else {
	
?>

	<!-- App Capsule -->
    <div id="appCapsule">

        <div class="section mt-2 text-center">
            <h1>추천링크</h1>
           <!-- <h4>Create an account</h4>-->
        </div>
        <div class="section mb-5 p-2">
           
                <div class="card">
                    <div class="card-body">
                        
						
						
						<div class="form-group boxed">
                            <div class="input-wrapper">
                                <label class="label" for="email1">나의 추천링크</label>
                                <input type="text" id="myInput" value="<?=$_SERVER["SERVER_NAME"]?><?=$ulink?>join/?id=<?=$member[mb_id]?>" class="form-control bg-" />
                                <i class="clear-input">
                                    <ion-icon name="close-circle"></ion-icon>
                                </i>
                            </div>
                        </div>

                        

                       <!-- <div class="custom-control custom-checkbox ">
                            <div class="form-check"><br>
                                <input type="checkbox" class="form-check-input" id="customCheckb1">
                                <label class="form-check-label" for="customCheckb1">
                                    <a href="/app/_role1/" data-bs-toggle="modal" data-bs-target="#termsModal">회원가입 약관</a> 동의합니다.
                                    
                                </label>
                            </div>
                        </div>-->

                    </div>
                </div>


				<p>&nbsp;</p>
                <div class=" transparent">
                    <button type="submit" class="btn btn-primary btn-block btn-lg" onclick="copy_to_clipboard()">추천링크 복사</button>
                </div>
				
				<script>
					function copy_to_clipboard() {
					  var copyText = document.getElementById("myInput");
					  copyText.select();
					  document.execCommand("Copy");
					  console.log('Copied!');
					  alert("추천링크가 복사되었습니다.");
					}
				</script>

           
        </div>
		


    </div>
    <!-- * App Capsule -->           
               
<?php 
	} 
	include_once('../../_footer_no.html'); 
?>