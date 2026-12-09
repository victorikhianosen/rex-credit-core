function deal_plus(result, tr) {
    var back = JSON.parse(result);

    if(back == null || back == undefined || back == '') {
        tr.children[3].innerHTML = '';
        tr.children[4].innerHTML = '';
        tr.children[5].innerHTML = '';
        tr.children[6].innerHTML = '';
        tr.children[7].innerHTML = '';
    } else {
        tr.children[3].innerHTML = back['a'];
        tr.children[4].innerHTML = back['b'];
        tr.children[5].innerHTML = back['c'];
        tr.children[6].innerHTML = back['d'];
        tr.children[7].innerHTML = back['e'];        
    } 
}

/*Deal with AJAX calls
*type:true=post;*/
function ajax(data, tr, func = deal_plus, type= true) {

    if(type == true) {
      type = 'POST';
    } else {
      type = 'GET';
    }

    var data = 'id=' + data; 
  
    //Send a request
    var request = new XMLHttpRequest();
    
    request.onreadystatechange = function() {
      switch(request.readyState) {
        case 0:
          console.log('Waiting for something to happen');
          break;
        case 1:
          console.log('Waiting request to be sent');
          break;
        case 2:
          console.log('Request sent, waiting back');
          break;
        case 3:
          console.log('Loading');
          break;
      }
      if(request.readyState == 4 && request.status == 200) {
        return func(request.responseText, tr);
      }
    };
  
    request.open(type, 'ajax_job_view_schedule.php');
    request.setRequestHeader('Content-Type', 'application/x-www-form-urlencoded');
    request.send(data);
  
  }

  function ajax_disable_default_value() {

    var data = 'disable_default_value=1';

    //Send a request
    var request = new XMLHttpRequest();

    request.open('POST', 'ajax_job_view_schedule.php');
    request.setRequestHeader('Content-Type', 'application/x-www-form-urlencoded');
    request.send(data);
  }