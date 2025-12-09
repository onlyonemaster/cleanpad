 <?php
	if($btn1=='act') { $btn1 = 'primary'; } else { $btn1 = 'secondary'; }
	if($btn2=='act') { $btn2 = 'primary'; } else { $btn2 = 'outline-secondary'; }
	if($btn3=='act') { $btn3 = 'primary'; } else { $btn3 = 'outline-secondary'; }
	if($btn4=='act') { $btn4 = 'primary'; } else { $btn4 = 'outline-secondary'; }
	if($btn5=='act') { $btn5 = 'primary'; } else { $btn5 = 'outline-secondary'; }
 ?>
 
	<div class="section mt-0 p-2" >
	  <div class="row">
		<table width=100%>
			<tr>
			<td>
				<a href='../bns1/?btn1=act'>
					<button type="button" class="btn btn-<?=$btn1?> btn-   btn-block square me-1">
						지갑
					</button>
				</a>	
			</td>
			<!--<td>
				<a href='../bns2/?btn2=act'>
					<button type="button" class="btn btn-<?=$btn2?> btn-   btn-block square me-1">
						S.P
					</button>
				</a>	
			</td>-->
			<td>
				<a href='../bns3/?btn3=act'>
					<button type="button" class="btn btn-<?=$btn3?> btn-   btn-block square me-1">
						데일리
					</button>
				</a>	
			</td>

			<td>
				<a href='../bns4/?btn4=act'>
					<button type="button" class="btn btn-<?=$btn4?> btn-   btn-block square me-1">
						매칭
					</button>
				</a>	
			</td>
			<td>
				<a href='../bns5/?btn5=act'>
					<button type="button" class="btn btn-<?=$btn5?> btn-   btn-block square me-1">
						추천
					</button>
				</a>	
			</td>
			<td>
				<a href='../bns2/?btn2=act'>
					<button type="button" class="btn btn-<?=$btn2?> btn-   btn-block square me-1">
						토탈
					</button>
				</a>	
			</td>
			
			
		</tr>
		
		</table>
		  </div>
	 </div>
 