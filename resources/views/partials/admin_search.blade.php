@php
    $branches = myBranches();
@endphp

<!-- <div class="container-fluid searchBar">
  <form id="searchForm">
    <div class="input-group" style="width: 100%;">
      <div class="input-group-btn" id="main-dropdown1">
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
      
          {{ null !== activeBranch() ? activeBranch()->branch_name : '' }} <span class="caret"></span>
        </button>
        <ul class="dropdown-menu">
          @foreach ($branches as $bran)
<li><a href="/change-branch?branch={{ $bran->branch_id }}" class="search_options">{{ $bran->branch?->branch_name }}</a></li>
@endforeach
          <li><a href="/admin/change_branch" class="search_options">All Branches</a></li>
        </ul>
      </div>
      <input type="text" class="form-control" name="search" id="search" placeholder="Search">
      <div class="input-group-btn">
        <button type="submit" class="btn btn-default" id="searchSubmit"><i class="fa fa-search" aria-hidden="true"></i></button>
      </div>
    </div>
  </form>
  <div class="searchBarResults py-0" id="searchBarResults">
    <div class="list-group" id="searchResults"></div>
  </div>
</div> -->
