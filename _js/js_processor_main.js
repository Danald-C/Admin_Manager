// JavaScript Document


$(document).ready(function(){
	//$("form").css( {border: "2px solid red"} );
	$("form#dec-sub input[type=button]").click(function(){
		var parent = $(this).closest("form");
		var client_id = parent.find("input[type=text]").val();
		var sel_soft = parent.find("input[type=hidden]").val();
		//console.log(sel_soft);
		process_data([0, client_id], "processor");
	});
});

// LOAD DIRECTLY FROM A FILE
function att_get_downloadedMems_data(){
	var path="../logs/mems_list/", full_path=path+window.sub_menu+".json";
	$.getJSON(full_path, function(data){
		
		// Search Type, Search Value, Search Mode, Get list returned
		var arr = [window.att_store_data, "", "", false, window.list_return_mode];
		att_show_list_2(arr);
	});
}

function process_data(action, mode){
	var postData = {mode: mode, action: action};
	$.ajax({
		url: "ajax/async_req.php",
		type: "POST",
		data: postData,
		dataType : "json",
		beforeSend: function() {
		},
		success: successFn,
		error: errorFn,
		
		// code to run regardless of success or failure
		complete: function( xhr, status ) {
			//console.log("The request is complete!");
		}
	});
	
	function successFn(result){
		var list = result.return_data.split("_"), labels = ["Client/Product ID", "Total", "Actives", "Non-Actives", "Each A Per/Month", "Each N/A Per/Month"], compose = "<ul>", compose_1 = compose;
		var c_n = "";
		for(var i=0; i<list.length; i++){
			compose += "<li>"+list[i]+"</li>";
			compose_1 += "<li>"+labels[i]+":</li>";
			if(i == 0){
				c_n = list[i];
			}
			//console.log(result.return_data.split("_"));
		}
		compose += "</ul>";
		compose_1 += "</ul>";
		$("form#dec-sub div").html(compose_1+compose);
		$("form#gen-sub input[type=text]#client-name").val(c_n);
	}
	
	function errorFn(){
		console.log("Something must have happened.");
	}
}