<?php
	error_reporting( E_ALL );
	ini_set( "display_errors", 1 );
	include_once('./_common.php');
	if(!$member["mb_id"]) alert($LANB["com_001"], '../bbs/login.php?url='.$_SERVER['REQUEST_URI']);
	//$lim_depth=$member["mb_depth"]+3; and mb_depth <= '$lim_depth'
	
	if(!$search_id) $search_id = 'sdm';
	
	$mbCheck=sql_fetch("select * from g5_member where mb_id='$search_id'");
	if(!$mbCheck["mb_id"]) alert('없는 아이디입니다.');
	
	if($mbCheck["mb_id"] == 'sdm' || $mbCheck["mb_id"] == 'thinktank') {
		$my_depth = $mbCheck["mb_depth_chu"];
		$my_depth2 = $my_depth + 100;
	} else {
		$my_depth = $mbCheck["mb_depth_chu"];
		$my_depth2 = $my_depth + 1;
	}		
	
	//$sql = sql_query("select mb_id, mb_name, mb_grd, mb_datetime, mb_talis_sum, mb_lesum, mb_tot_grd, mb_risum, mb_chu, mb_chulegsum, mb_chusum, mb_depth_chu  from g5_member order by mb_depth_chu ");
	$sql = sql_query("select mb_id, mb_name, mb_datetime,  mb_nation, mb_grade, mb_chu, mb_mysum, mb_chusum, mb_chulegsum, mb_depth_chu  from g5_member where (mb_level = 2 or mb_level = 0) and mb_depth_chu <= '$my_depth2' order by mb_depth_chu, mb_no ");
	//$sql = sql_query("select mb_id, mb_name, mb_depth_chu, mb_datetime, mb_usd, mb_chu from g5_member where mb_chu !='' order by mb_depth_chu desc, mb_treeno desc;");
	//$search_id = $member["mb_id"];
	
	
	//나의 하위 추천이 없을 때
	$treeCheck=sql_fetch("select * from g5_member where mb_chu='$search_id'");
	if(!$treeCheck["mb_id"]){ $search_id = $mbCheck["mb_chu"]; } 
	
	$topid = "[".$search_id."]";
	$j=0;
	for ($i=0; $data=sql_fetch_array($sql); $i++) {
		$pos = strpos($topid, strtolower("[".$data["mb_chu"]."]"));
		if ($pos === false) {
		}else{
			
			//if ($data["mb_vip"]=="VIP"){$mb_grd.=" - VIP";}
			//$data["mb_name"] = "<a href='./130.html?srch_id=".$data["mb_id"]."'>".$data["mb_name"]."</a>";
			
			$Thickness=5;
			
			//if ($data["mb_vip"]=="VIP"){$mb_grd.=" - VIP";}
			//$data["mb_name"] = "<a href='./130.html?srch_id=".$data["mb_id"]."'>".$data["mb_name"]."</a>";
			
			if ($j==0){
			$top_data = sql_fetch("select mb_id, mb_name,  mb_datetime, mb_nation, mb_grade, mb_mysum, mb_chusum, mb_chulegsum, mb_chu, mb_treeno, mb_depth_chu from g5_member where mb_level = 2 and mb_id='".$search_id."';");
			/* if ($top_data["mb_mb"] == 'tp'){
				$mb_color="#bed8fe"; $mb_grade="PLANET";
			} else 	{
				$Thickness=0; $mb_color="#a6c8fc"; $mb_grade="Member";
			} */
			$Thickness=0; $mb_color="#B5C5C1"; $mb_grade="Member"; //B5C5C1
			//if($top_data["mb_treeno"]==1) { $top_data["mb_treeno"]="(L)"; }
			//if($top_data["mb_treeno"]==2) { $top_data["mb_treeno"]="(R)"; }
			 if($top_data["mb_grade"]>0) { $top_data["mb_grade"]=" (".$top_data["mb_grade"].")"; }
			$arr_data='{ key: "'.strtolower($top_data["mb_id"]).'", name: "'.$top_data["mb_name"].$top_data["mb_grade"].'", nation: "'.$top_data["mb_nation"].'", title: "'.strtolower($top_data["mb_id"]).'", Regdate: "'.substr($top_data["mb_datetime"],2,8).'"  , Mysum:"'.number_format($top_data["mb_mysum"]).'", Chusum:"'.number_format($top_data["mb_chusum"]).'", Legsum:"'.number_format($top_data["mb_chulegsum"]).'", Risum:"'.number_format($top_data["mb_risum"]).'", gcolor:"'.$mb_color.'", Thickness:'.$Thickness.', Grade:"'.$mb_grd.'"}';
			}
			/* if ($data["mb_mb"] == 'tp'){
				$mb_color="#bed8fe"; $mb_grade="PLANET";
			} else 	{
				$Thickness=0; $mb_color="#a6c8fc"; $mb_grade="Member";
			} */
			
			if(!$treeCheck["mb_id"]) {
				$new_data["mb_treeno"] = "(".$new_data["mb_treeno"].")";
			//$arr_data='{ key: "'.strtolower($data["mb_id"]).'", name: "'.$data["mb_id"].'", nation: "'.$data["mb_depth_chu"].'", title: "'.strtolower($data["mb_id"]).'", Regdate: "'.substr($data["mb_datetime"],2,8).'"  , Mysum:"'.number_format($data["mb_chusum"]).'", Lesum:"'.number_format($data["mb_leftsum"]).'", Risum:"'.number_format($data["mb_rightsum"]).'", color:"'.$mb_color.'", Thickness:'.$Thickness.', Grade:"'.$mb_grd.'"}';
				$new_data = sql_fetch("select mb_id, mb_name,  mb_datetime, mb_nation, mb_grade, mb_mysum, mb_chusum, mb_chulegsum, mb_chu, mb_treeno, mb_depth_chu from g5_member where mb_level = 2 and mb_id='".$member["mb_id"]."';");
				//if($new_data["mb_grade"]==1) { $new_data["mb_treeno"]="(L)"; }
			   // if($new_data["mb_treeno"]==2) { $new_data["mb_treeno"]="(R)"; }
			   if($new_data["mb_grade"]>0) { $new_data["mb_grade"]=" (".$new_data["mb_grade"].")"; }
				$arr_data=' { key: "'.strtolower($new_data["mb_id"]).'", boss: "'.strtolower($new_data["mb_chu"]).'", name: "'.$new_data["mb_name"].$new_data["mb_grade"].'", nation: "'.$new_data["mb_nation"].'", title: "'.strtolower($new_data["mb_id"]).'", Regdate: "'.substr($new_data["mb_datetime"],2,8).'" , Mysum:"'.number_format($new_data["mb_mysum"]).'", Chusum:"'.number_format($new_data["mb_chusum"]).'", Legsum:"'.number_format($data["mb_chulegsum"]).'", Risum:"'.number_format($data["mb_risum"]).'", gcolor:"'.$mb_color.'", Thickness:'.$Thickness.', Grade:"'.$mb_grd.'"}';
			} else {
				$mby_depth = $data["mb_depth_chu"] - $my_depth;
				if($member["mb_id"]=='thinktank' || $member["mb_id"]=='sdm' || $member["mb_level"]==10) {
					if($data["mb_grade"]>0) { $data["mb_grade"]=" (".$data["mb_grade"].")"; }
					//if($data["mb_treeno"]==1) { $data["mb_treeno"]="(L)"; }
					//if($data["mb_treeno"]==2) { $data["mb_treeno"]="(R)"; }
					
					//$MIS=sql_fetch("select mb_id from aj_order where mb_id = '$data[mb_id]' and od_ok = '' ");
					//if($MIS["mb_id"]) { $mb_color="#FFC107"; } else { $mb_color="#007bff"; }
					
					//$data["mb_treeno"] = "(".$data["mb_treeno"].")";
					$arr_data.=', { key: "'.strtolower($data["mb_id"]).'", boss: "'.strtolower($data["mb_chu"]).'", name: "'.$data["mb_name"].$data["mb_grade"].'", nation: "'.$data["mb_nation"].'", title: "'.strtolower($data["mb_id"]).'", Regdate: "'.substr($data["mb_datetime"],2,8).'" , Mysum:"'.number_format($data["mb_mysum"]).'", Chusum:"'.number_format($data["mb_chusum"]).'", Legsum:"'.number_format($data["mb_chulegsum"]).'", Risum:"'.number_format($data["mb_risum"]).'", gcolor:"'.$mb_color.'", Thickness:'.$Thickness.', Grade:"'.$mb_grd.'"}';
				} else {
					if($data["mb_grade"]>0) { $data["mb_grade"]=" (".$data["mb_grade"].")"; }
					//if($data["mb_treeno"]==1) { $data["mb_treeno"]="(L)"; }
					//if($data["mb_treeno"]==2) { $data["mb_treeno"]="(R)"; }
					$arr_data.=', { key: "'.strtolower($data["mb_id"]).'", boss: "'.strtolower($data["mb_chu"]).'", name: "'.$data["mb_id"].$data["mb_grade"].'", nation: "'.$data["mb_nation"].'", title: "'.strtolower($data["mb_id"]).'", Regdate: "'.substr($data["mb_datetime"],2,8).'" , Mysum:"'.number_format($data["mb_mysum"]).'", Legsum:"'.number_format($data["mb_chulegsum"]).'", Risum:"'.number_format($data["mb_risum"]).'", gcolor:"'.$mb_color.'", Thickness:'.$Thickness.', Grade:"'.$mb_grd.'"}';
				}
			}	
				
			//$arr_data.=', { key: "'.strtolower($data["mb_id"]).'", boss: "'.strtolower($data["mb_chu"]).'", name: "'.$data["mb_id"].'", nation: "'.$data["mb_depth_chu"].'", title: "'.strtolower($data["mb_id"]).'", Regdate: "'.substr($data["mb_datetime"],2,8).'" , Mysum:"'.number_format($data["mb_chusum"]).'", Lesum:"'.number_format($data["mb_leftsum"]).'", Risum:"'.number_format($data["mb_leg_sum"]).'", color:"'.$mb_color.'", Thickness:'.$Thickness.', Grade:"'.$mb_grd.'"}';
			$j++;
			$topid .= ",[".strtolower($data["mb_id"])."]";
			
			
		}
	}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8"/>
<meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no, viewport-fit=cover"/>
<meta name="description" content="A larger org chart with an Overview and searching capability."/> 
<link rel="stylesheet" href="./orgChart/assets/css/style.css"/> 
<title>조직도</title>
</head>
<style>
body {
    background-color: #589A8D;
}
</style>
<body>
    <script src="./orgChart/release/go.js"></script>
    <div class="p-4 w-full">

  <style type="text/css">
    #myOverviewDiv {
      position: absolute;
      width: 180px;
      height: 72px;
      top: 38px;
      left: 5px;
      background-color: #007566;
      z-index: 300; /* make sure its in front */
      border: solid 1px #015B4F;
    }
  </style>
  <link href="https://fonts.googleapis.com/css?family=Roboto:400,500" rel="stylesheet" type="text/css">
    <script id="code">
    function init() {
      var $ = go.GraphObject.make;  // for conciseness in defining templates

      // some constants that will be reused within templates
      var mt8 = new go.Margin(8, 0, 0, 0);
      var mr8 = new go.Margin(0, 8, 0, 0);
      var ml8 = new go.Margin(0, 0, 0, 8);
      var roundedRectangleParams = {
        parameter1: 2,  // set the rounded corner
        spot1: go.Spot.TopLeft, spot2: go.Spot.BottomRight  // make content go all the way to inside edges of rounded corners
      };

      myDiagram =
        $(go.Diagram, "myDiagramDiv",  // the DIV HTML element
          {
            // Put the diagram contents at the top center of the viewport
			isReadOnly: true,
			isModelReadOnly: true,
            initialDocumentSpot: go.Spot.Top,
            initialViewportSpot: go.Spot.Top,
            // OR: Scroll to show a particular node, once the layout has determined where that node is
            // "InitialLayoutCompleted": function(e) {
            //  var node = e.diagram.findNodeForKey(28);
            //  if (node !== null) e.diagram.commandHandler.scrollToPart(node);
            // },
            layout:
              $(go.TreeLayout,  // use a TreeLayout to position all of the nodes
                {
                  isOngoing: false,  // don't relayout when expanding/collapsing panels
                  //treeStyle: go.TreeLayout.StyleLastParents,
                  // properties for most of the tree:
                  angle: 90,
                  layerSpacing: 80,
                  // properties for the "last parents":
                  alternateAngle: 0,
                  alternateAlignment: go.TreeLayout.AlignmentStart,
                  alternateNodeIndent: 15,
                  alternateNodeIndentPastParent: 1,
                  alternateNodeSpacing: 15,
                  alternateLayerSpacing: 40,
                  alternateLayerSpacingParentOverlap: 1,
                  alternatePortSpot: new go.Spot(0.001, 1, 20, 0),
                  alternateChildPortSpot: go.Spot.Left
                })
          });

      // This function provides a common style for most of the TextBlocks.
      // Some of these values may be overridden in a particular TextBlock.
      function textStyle(field) {
        return [
          {
            font: "12px Roboto, sans-serif", stroke: "rgba(0, 0, 0, .60)",
            visible: false  // only show textblocks when there is corresponding data for them
          },
          new go.Binding("visible", field, function(val) { return val !== undefined; })
        ];
      }

     // define Converters to be used for Bindings
      function theNationFlagConverter(nation) {
        return "/img/flag/" + nation + ".png";
	   //return "https://www.nwoods.com/images/emojiflags/" + nation + ".png";
      }

     // define the Node template
      myDiagram.nodeTemplate =
        $(go.Node, "Auto",
          {
            locationSpot: go.Spot.Top,
            isShadowed: true, shadowBlur: 1,
            shadowOffset: new go.Point(0, 1),
            shadowColor: "rgba(0, 0, 0, .14)", 
            selectionAdornmentTemplate:  // selection adornment to match shape of nodes
              $(go.Adornment, "Auto",
                $(go.Shape, "RoundedRectangle", roundedRectangleParams,
                  { fill: null, stroke: "gcolor", strokeWidth: 0 }
                ),
                $(go.Placeholder)
              )  // end Adornment
			  
          },
          $(go.Shape, "RoundedRectangle", roundedRectangleParams, 
            { name: "SHAPE", fill: "gcolor", strokeWidth: 3 },
            // gold if highlighted, white otherwise
			new go.Binding("fill", "gcolor"),
            new go.Binding("stroke", "gcolor"),
            new go.Binding("strokeWidth", "Thickness"),
            //new go.Binding("fill", "isHighlighted", function(h) { return h ? "#ffffaa" : "#b8d7fc"; }).ofObject()
			//new go.Binding("fill", "isHighlighted", function(h) { return h ? "#ffffaa" : "#b8d7fc"; }).ofObject()
			//new go.Binding("fill", "isHighlighted", h => h ? "gold" : "#b8d7fc").ofObject()
          ),
		//  $(go.Shape, "Rectangle",
         //   {
          //    name: "SHAPE", fill: "#333333", stroke: 'white', strokeWidth: 3.5,
              // set the port properties:
         //     portId: "", fromLinkable: true, toLinkable: true, cursor: "pointer"
        //    }),
          $(go.Panel, "Vertical", 
            $(go.Panel, "Horizontal", 
              { margin: 8 },
              $(go.Picture,  // flag image, only visible if a nation is specified
                { margin: mr8, visible: false, desiredSize: new go.Size(25, 20) },
                new go.Binding("source", "nation", theNationFlagConverter),
                new go.Binding("visible", "nation", function(nat) { return nat !== undefined; })
              ),
              $(go.Panel, "Table", 
                $(go.TextBlock, 
                  {
                    row: 0, alignment: go.Spot.Left,
                    font: "16px Roboto, sans-serif",
                    stroke: "rgba(0, 0, 0, .87)",
                    minSize: new go.Size(99, NaN),
                    maxSize: new go.Size(60, NaN)
                  },
                  new go.Binding("text", "name")
                ),
                $(go.TextBlock, textStyle("title"), 
                  {
                    row: 1, alignment: go.Spot.Left,
                    maxSize: new go.Size(160, NaN)
                  },
                  new go.Binding("text", "title")
                ),
                $("PanelExpanderButton", "INFO",
                  { row: 0, column: 1, rowSpan: 2, margin: ml8 }
                )
              )
            ),
            $(go.Shape, "LineH", 
              {
                stroke: "rgba(0, 0, 0, .60)", strokeWidth: 1,
                height: 1, stretch: go.GraphObject.Horizontal
              },
              new go.Binding("visible").ofObject("INFO")  // only visible when info is expanded
            ),
            $(go.Panel, "Vertical", 
              {
                name: "INFO",  // identify to the PanelExpanderButton
                stretch: go.GraphObject.Horizontal,  // take up whole available width
                margin: 8,
                defaultAlignment: go.Spot.Left,  // thus no need to specify alignment on each element
              },
			  
              //$(go.TextBlock, textStyle("Regdate"),
              //  new go.Binding("text", "Regdate", function(regdate) { return "Date: " + regdate; })
              //),
             // $(go.TextBlock, textStyle("Grade"),
             //   new go.Binding("text", "Grade", function(grade) { return "Rank : " + grade; })
             // ),
             // $(go.TextBlock, textStyle("boss"),
             //   new go.Binding("margin", "headOf", function(head) { return mt8; }), // some space above if there is also a headOf value
             //   new go.Binding("text", "boss", function(boss) {
             //     var boss = myDiagram.model.findNodeDataForKey(boss);
             //     if (boss !== null) {
             //       return "Ref : " + boss.name;
              //    }
             //     return "";
             //   })
             // ),
            //  $(go.TextBlock, textStyle("Mysum_b"), 
			 // "Diagram.isReadOnly == true",
              //  new go.Binding("text", "Mysum_b", function(mysum_b) { return "SDM : " + mysum_b + " "; })
              //),
			  
			  $(go.TextBlock, textStyle("Mysum"), 
			  "Diagram.isReadOnly == true",
                new go.Binding("text", "Mysum", function(mysum) { return "MY : " + mysum + " "; })
              ),
			   //$(go.TextBlock, textStyle("Chusum"), 
			   // "Diagram.isReadOnly == true",
               //  new go.Binding("text", "Chusum", function(chusum) { return "DR : " + chusum + " "; })
               //),
			  $(go.TextBlock, textStyle("Legsum"),
                new go.Binding("text", "Legsum", function(Legsum) { return "TM : " + Legsum + " "; })
              ) /*,
			 
			 /*  $(go.TextBlock, textStyle("Lesum"),
                new go.Binding("text", "Lesum", function(lesum) { return "Left : " + lesum; })
              ),
			  $(go.TextBlock, textStyle("Risum"),
                new go.Binding("text", "Risum", function(risum) { return "Right: " + risum; })
              ), 
			  $(go.TextBlock, textStyle("nation"),
                new go.Binding("text", "nation", function(nation) { return "Depth: " + nation; })
              ) */

            )
          )
        );

      // define the Link template, a simple orthogonal line
      myDiagram.linkTemplate =
        $(go.Link, go.Link.Orthogonal,
          { corner: 5, selectable: false },
          $(go.Shape, { strokeWidth: 3, stroke: "#424242" }));  // dark gray, rounded corner links


      // set up the nodeDataArray, describing each person/position
      var nodeDataArray = [<?=$arr_data?>];

      // create the Model with data for the tree, and assign to the Diagram
      myDiagram.model =
        $(go.TreeModel,
          {
            nodeParentKeyProperty: "boss",  // this property refers to the parent node data
            nodeDataArray: nodeDataArray
          });

      // Overview
      myOverview =
        $(go.Overview, "myOverviewDiv",  // the HTML DIV element for the Overview
          { observed: myDiagram, contentAlignment: go.Spot.Center });   // tell it which Diagram to show and pan
		  
	  diagram.add($(go.Part,  // this is just a visual comment
              { location: new go.Point(200, 50) },
              $(go.TextBlock, "Diagram.isReadOnly == true",
                { font: "12pt bold", stroke: "red" })
            ));
    }
	
	  

    // the Search functionality highlights all of the nodes that have at least one data property match a RegExp
    function searchDiagram() {  // called by button
      var input = document.getElementById("mySearch");
      if (!input) return;
      myDiagram.focus();

      myDiagram.startTransaction("highlight search");

      if (input.value) {
        // search four different data properties for the string, any of which may match for success
        // create a case insensitive RegExp from what the user typed
        var regex = new RegExp(input.value, "i");
        var results = myDiagram.findNodesByExample({ name: regex },
          { key: regex });
        myDiagram.highlightCollection(results);
        // try to center the diagram at the first node that was found
        if (results.count > 0) myDiagram.centerRect(results.first().actualBounds);
      } else {  // empty string only clears highlighteds collection
        myDiagram.clearHighlighteds();
      }

      myDiagram.commitTransaction("highlight search");
    }
    window.addEventListener('DOMContentLoaded', init);
  </script>
		<div id="sample" style="position: relative;">
		
		  <input type="search" id="mySearch" onkeypress="if (event.keyCode === 13) searchDiagram()" style="height:35px"/ value="<?=$member["mb_id"]?>">
		  <button onclick="searchDiagram()"  style="height:33px">&nbsp; Search &nbsp;</button>
		  <?php if($member["mb_level"]==10 || $member["mb_id"]=='thinktank' || $member["mb_id"]=='sdm100') { ?>
			<a href='../update_leg_u.php'><button onclick="searchDiagram()"  style="height:33px">&nbsp; Update &nbsp;</button></a>
		  <?php } ?>
		  <div id="myDiagramDiv" style="background-color: #589A8D; border: solid 1px black; width: 100%; height:91vh;"></div>
		  <div id="myOverviewDiv"></div> 
		</div>
    </div>
  </div>
</body>
</html>
