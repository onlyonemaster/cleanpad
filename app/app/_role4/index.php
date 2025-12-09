<?php include_once('_common.php'); 
if(!$member[mb_id]) goto_url('/bbs/login.php');
if($member[mb_level]==10) goto_url('/Admin/');

$page_title='제3자 개인정보 제공동의';
include_once('../_header_no.html');
?>

	<!-- App Capsule -->
    <div id="appCapsule">


        <div class="section mt-2">
            <h2>
                제3자 개인정보 제공동의
            </h2> <br>
            
            <!--<div class="lead">
                Lorem ipsum dolor sit amet, consectetur adipiscing elit. Etiam aliquam fringilla euismod. Nulla viverra
                eu ante tincidunt viverra. Sed dignissim maximus turpis et dictum.
            </div>-->
        </div>

        <div class="section mt-2">
            <!--<p>
                Proin luctus viverra volutpat. Aenean hendrerit nisi quis consequat pretium. Maecenas ut vestibulum
                justo. Morbi eleifend ante eget arcu sodales malesuada. Nunc interdum ac diam ut bibendum. Proin gravida
                sit amet urna ac scelerisque. Vivamus consectetur ex vel felis bibendum fermentum.
            </p>
           
            <p>
                Nullam augue magna, dignissim sit amet libero eu, ultrices tempus metus. Ut finibus ac justo eu tempor.
                Quisque egestas lectus neque, quis sodales lacus volutpat id.
            </p>
            
            <h3>Pellentesque dictum</h3>
            <p>
                Pellentesque condimentum ornare nibh, nec iaculis purus faucibus ac. Etiam lacus ante, eleifend et
                aliquam a, tristique vel urna.
            </p>
            <p>
                Vivamus venenatis at purus at varius. Nam pharetra, magna et interdum dignissim, purus risus ullamcorper
                ipsum, et pharetra turpis ex vel orci. Nulla tincidunt nibh ac elit semper placerat. Fusce mattis,
                sapien vel vulputate scelerisque, ligula erat mollis elit, vitae condimentum ante leo quis quam. Vivamus
                sit amet quam ut eros varius venenatis et et orci. Pellentesque dictum egestas odio, sed auctor nulla
                euismod quis. Donec elementum feugiat ex, nec pharetra nulla sodales ac.
            </p>-->
        </div>

        <div class="section">
            <a href="#" class="btn btn-block btn-primary" data-bs-toggle="modal" data-bs-target="#actionSheetShare">
                <ion-icon name="share-outline"></ion-icon> 처음으로
            </a>
        </div>


        <div class="section mt-3">
            <h2>&nbsp;</h2>
            <div class="row mt-3">
                
            </div>
        </div>


    </div>
    <!-- * App Capsule --> 
           
               
<?php include_once('../_footer_no.html'); ?>