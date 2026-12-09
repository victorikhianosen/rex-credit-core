
var input_placeholder = 'Type here to search in the settings';

/**Put the search box at its place */
//Get Content Header
var content_header = document.querySelector('.content-header');
if(content_header == undefined || content_header == '' || content_header == null) {
    console.log('Not found');
    alert("Error #1");
}

//Create the Element
var search_input = document.createElement('input');
search_input.setAttribute('placeholder', input_placeholder);
search_input.setAttribute('class', 'search_input');
    //Style the Input
    search_input.classList.add('form-control');

//Create Search results box
var search_results = document.createElement('div');
search_results.setAttribute('class', 'search_results');
search_results.innerHTML = '<ul></ul>';

//Get & Place the search to its place
content_header.insertAdjacentElement('beforeEnd', search_input);

//Get & Place the search to its place
search_input.insertAdjacentElement('afterEnd', search_results);

search_results.style.width = search_input.style.width;

search_input.addEventListener('keyup', o_search);

//All
var cnts = document.querySelectorAll('.col-sm-4 > a');
var cnts_h = document.querySelectorAll('.col-sm-4');
var rmarg = document.querySelectorAll('.box-header,.with-border > .row,.margin');

function o_search(e) {
    
    var input_data = search_input.value.toLocaleLowerCase(); /*the data to insert or search for*/

    /*Show all if none is entered*/
    if ( search_input.value == '' ) {
        for(var ii = 0; ii < rmarg.length; ii++) {
            rmarg[ii].style.display = '';
            if(rmarg[ii].nextElementSibling != null && rmarg[ii].nextElementSibling.tagName.toLocaleLowerCase() == 'hr') {
                rmarg[ii].nextElementSibling.style.display = '';
            }
        }

        for(var i3 = 0; i3 < cnts_h.length; i3++) {
            cnts_h[i3].style.display = '';
        }

        for(var i = 0; i < cnts.length; i++) {
            cnts[i].style.display = '';
            if(cnts[i].nextElementSibling != null && cnts[i].nextElementSibling.tagName.toLocaleLowerCase() == 'br') {
                cnts[i].nextElementSibling.style.display = '';
                if(cnts[i].classList.contains('new_cnt')) {
                    cnts[i].classList.remove('new_cnt');
                }
            }
        }
    }

    /*On type anything search*/
    if( (e.code !== 'Enter' || e.code !== 'NumpadEnter') && (search_input.value != '') ) {
        var list = '';
        for(var i = 0; i < cnts.length; i++) {
        var name = cnts[i];
        
        //Found
        if ( name.innerText.toLowerCase().indexOf(input_data) > -1 ) {
            cnts[i].style.display = '';
            list += '<li class="color-back" data-cnt-id="'+ i +'"><a href="' + cnts[i].getAttribute('href') + '">' + cnts[i].innerHTML + '</a></li>';            
            
            if(cnts[i].nextElementSibling.tagName.toLowerCase() == 'br') { 
                cnts[i].nextElementSibling.style.display = '';                
            }
            //Display head of it of course
            cnts[i].parentElement.style.display = '';
        } else {
            cnts[i].style.display = 'none';
            if(cnts[i].nextElementSibling.tagName.toLowerCase() == 'br') { 
                cnts[i].nextElementSibling.style.display = 'none';                
            }
            //Get ParentNode
            var this_parent = cnts[i].parentNode;
            if(this_parent == undefined) {
                return false;
            }

            var this_hidden = 1;
            
            var this_children = this_parent.children;
            for(c = 0; c < this_children.length; c++) {
                if(this_children[c].tagName.toLowerCase() != 'a') {
                    continue;
                }

                if(this_children[c].style.display != 'none') {
                    this_hidden = 2;
                }
            }

            if(this_hidden == 1) {
                this_parent.style.display = 'none';
            } else {
                this_parent.style.display = '';
            }

            
        }

        }
        search_results.firstElementChild.innerHTML = list;

        var ros = document.querySelectorAll('.row, .margin');
        for(rm = 0; rm < ros.length; rm++) {
            var this_row = ros[rm];
            var hide_row = [1,1,1];

            if(this_row.children[0] != undefined && this_row.children[0].style.display == 'none' ) {
                hide_row[0] = 2;                
            } else if (this_row.children[0] != undefined && this_row.children[0].style.display != 'none') {
                hide_row[0] = 1;
            } else {
                hide_row[0] = 2;
            }

            if(this_row.children[1] != undefined && this_row.children[1].style.display == 'none' ) {
                hide_row[1] = 2;
            } else if (this_row.children[1] != undefined && this_row.children[1].style.display != 'none') {
                hide_row[1] = 1;
            } else {
                hide_row[1] = 2;
            }

            if(this_row.children[2] != undefined && this_row.children[2].style.display == 'none' ) {
                hide_row[2] = 2;
            } else if (this_row.children[2] != undefined && this_row.children[2].style.display != 'none') {
                hide_row[2] = 1;
            } else {
                hide_row[2] = 2;
            }

            if(hide_row[0] == 2 && hide_row[1] == 2 && hide_row[2] == 2) {
                this_row.style.display = 'none';
                if(this_row.nextElementSibling != null && this_row.nextElementSibling.tagName.toLowerCase() == 'hr') {
                    this_row.nextElementSibling.style.display = 'none';
                }
            } else {
                this_row.style.display = '';
                if(this_row.nextElementSibling != null && this_row.nextElementSibling.tagName.toLowerCase() == 'hr') {
                    this_row.nextElementSibling.style.display = '';
                }
            }
        }
        
    } else {
        search_results.firstElementChild.innerHTML = '';
    }    
}

var old_id = -1;

search_results.addEventListener('mouseover', o_over);
search_results.addEventListener('mouseleave', o_out);

function o_over(e) {
    // console.log(e.target);
    
    e.preventDefault();
    e.stopPropagation();
    if(e.target.tagName.toLowerCase() != 'li') {
        return false;
    }

    var cnt_id = e.target.getAttribute('data-cnt-id');
    
    if(old_id != undefined && old_id != -1 && old_id != cnt_id) {
        cnts[old_id].classList.remove('new_cnt');
        cnts[old_id].classList.add('old_cnt');
    }
    old_id = cnt_id;

    cnts[old_id].classList.remove('old_cnt');
    cnts[old_id].classList.add('new_cnt');

}

function o_out(e) {
    cnts[old_id].classList.remove('new_cnt');
    cnts[old_id].classList.add('old_cnt');
}