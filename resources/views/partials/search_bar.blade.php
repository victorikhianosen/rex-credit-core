 <!-- <div class="container-fluid searchBar">
   <form id="searchForm">
     <div class="input-group" style="width: 100%;">
       <div class="input-group-btn">
         <button type="button" class="btn btn-default dropdown-toggle" name="category" id="category" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false" value="Borrowers">
           Borrowers <span class="caret"></span>
         </button>
         <ul class="dropdown-menu">
           <li><a href="#" class="category">Borrowers</a></li>
           <li><a href="#" class="category">Loans</a></li>
           <li><a href="#" class="category">Savings</a></li>
           <li><a href="#" class="category">Investors</a></li>
         </ul>
       </div>
       <div class="input-group-btn">
         <button type="button" class="btn btn-default dropdown-toggle" name="search_options" id="search_options" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false" value="Branch #1">
           Branch #1 <span class="caret"></span>
         </button>
         <ul class="dropdown-menu">
           <li><a href="#" class="search_options">Branch #1</a></li>
           <li><a href="#" class="search_options">All Branches</a></li>
         </ul>
       </div>
       <input type="text" class="form-control" name="search" id="search" placeholder="Search">
       <div class="input-group-btn">
         <button type="button" class="btn btn-default" id="searchSubmit"><i class="fa fa-search" aria-hidden="true"></i></button>
       </div>
     </div>
   </form>
   <div class="searchBarResults py-0" id="searchBarResults">
     <div class="list-group" id="searchResults"></div>
   </div>
 </div>
 <script type="text/template" data-template="searchResultLineHeaderTemplate">
   <a href="#" class="list-group-item">Found ${count} results</a>
                    </script>

 <script type="text/template" data-template="searchResultLineTemplate">
   <a href="${url}" class="list-group-item searchBarElement" onClick="searchOpenURL(event, '${url}'); return false;">
                            <i class="searchBarNewWindow fa fa-external-link" aria-hidden="true"></i>
                            <h4 class="list-group-item-heading">${title}</h4>
                            <p class="list-group-item-text">${description}</p>
                        </a>
                    </script>
<script>
$(document).ready(function() {
    $('#searchSubmit').click(function(e) {
        e.preventDefault();

        var searchText = $('#search').val();
        var category = $('#category').val();
        var searchOption = $('#search_options').val();

        $.ajax({
            url: '/search',  // Define the route for search
            method: 'GET',
            data: {
                search: searchText,
                category: category,
                search_options: searchOption
            },
            success: function(response) {
                $('#searchResults').html(response);  // Show the search results in the search container
            }
        });
    });

    // Handle category and search option selection changes
    $('.category').click(function() {
        $('#category').text($(this).text());
    });

    $('.search_options').click(function() {
        $('#search_options').text($(this).text());
    });
});
</script> -->