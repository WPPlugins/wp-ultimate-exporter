function wue_enableExportFilter(id){
	if(document.getElementById(id).checked == true) {
                if(id == 'getdata_for_specificperiod') {
                        document.getElementById('specific_periodexport').style.display = '';
                        document.getElementById('period_startfrom').style.display = '';
                        document.getElementById('postdatefrom').style.display = '';
                        document.getElementById('periodendto').style.display = '';
                        document.getElementById('postdateto').style.display = '';
                }
                if(id == 'getdatawithspecificstatus') {
                        document.getElementById('specificstatusexport').style.display = '';
                        document.getElementById('status').style.display = '';
                        document.getElementById('postwithstatus').style.display = '';
                }
                if(id == 'getdatabyspecificauthors') {
                        document.getElementById('specificauthorexport').style.display = '';
                        document.getElementById('authors').style.display = '';
                        document.getElementById('postauthor').style.display = '';
                }
                if(id == 'getdatabasedonexclusions') {
                        document.getElementById('exclusiongrouplist').style.display = '';
                }
                if(id == 'get_data_with_delimiter'){
                        document.getElementById('delimiterstatus').style.display = '';
                }
        } else if (document.getElementById(id).checked == false) {	
		if(id == 'getdata_for_specificperiod') {
                        document.getElementById('specific_periodexport').style.display = 'none';
                        document.getElementById('period_startfrom').style.display = 'none';
                        document.getElementById('postdatefrom').style.display = 'none';
                        document.getElementById('periodendto').style.display = 'none';
                        document.getElementById('postdateto').style.display = 'none';
                }
                if(id == 'getdatawithspecificstatus') {
                        document.getElementById('specificstatusexport').style.display = 'none';
                        document.getElementById('status').style.display = 'none';
                        document.getElementById('postwithstatus').style.display = 'none';
                }
                if(id == 'getdatabyspecificauthors') {
                        document.getElementById('specificauthorexport').style.display = 'none';
                        document.getElementById('authors').style.display = 'none';
                        document.getElementById('postauthor').style.display = 'none';
                }
                if(id == 'getdatabasedonexclusions') {
                        document.getElementById('exclusiongrouplist').style.display = 'none';
                }
                if(id == 'get_data_with_delimiter'){
                        document.getElementById('delimiterstatus').style.display = 'none';
                }
        }
}


function wue_validate_exportModule() {
    var get_selected_module = document.getElementsByName('export_name');
    for (var i = 0, length = get_selected_module.length; i < length; i++) {
        if (get_selected_module[i].checked) {
		if(get_selected_module[i].value == "custompost")
		{
			var custompost_name = document.getElementById('export_post_type_name').value;
			if(custompost_name == "--Select--"){
				WUE_DisplayNotices('error', 'Please select any Custom Post name');
				document.getElementById('export_post_type_name').focus();
				return false;
			}
		}		
            // do whatever you want with the checked radio
            // only one radio can be logically checked, don't check the rest
            return true;
        }
    }
    WUE_DisplayNotices('error', 'Please choose one module to export the records!');
    return false;
}

function wue_validate_exportDelimeter(){
	if (document.getElementById('post_withdelimiter').selectedIndex == '0') { 
		document.getElementById('othersdelimiter').style.display='';
		document.getElementById('otherdeli').style.display='';
	}
	else if (document.getElementById('post_withdelimiter').selectedIndex != '0'){
		document.getElementById('othersdelimiter').style.display='none';
		document.getElementById('otherdeli').style.display='none';
	}
}

function wue_validate_dateIntervals(){
	var start_date = document.getElementById('postdatefrom').value;
	var end_date = document.getElementById('postdateto').value;
	var start_date_limit = Date.parse(start_date);
	var end_date_limit = Date.parse(end_date);
	if(start_date_limit > end_date_limit){
		document.getElementById('postdateto').value= '';
		WUE_DisplayNotices('error', 'End date must be greater than start date');
	}
}

function WUE_DisplayNotices(alertType, msg) {
    jQuery.ajax({
        type: 'POST',
        url: ajaxurl,
        data: {
            'action': 'wue_display_notices',
            'type': alertType,
            'message': msg,
        },
        success: function (response) {
            //      alert(response);
        },
        error: function (errorThrown) {
            console.log(errorThrown);
        },
    });
    document.getElementById('show_Msg').innerHTML = msg;
    document.getElementById('show_Msg').className += ' ' + alertType;
    document.getElementById('show_Msg').style.display = '';
    jQuery("#show_Msg").fadeOut(10000);
}

function wue_unset_customPost() {
    jQuery('#export_post_type_name').prop('selectedIndex',0);
}
