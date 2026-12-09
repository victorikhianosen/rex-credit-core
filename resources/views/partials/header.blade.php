<header class="main-header">
  <!-- Logo -->
  <a href="/" class="logo">
    <!-- mini logo for sidebar mini 50x50 pixels -->
    <!-- logo for regular state and mobile devices -->
     @php 
      $logo = website() == 'web.rexmfbank.com'? 'https://web.rexmfbank.com/assets/images/rexlogo.png' : 'RexBank';

     @endphp
    <span class="logo-lg">
      <b>Rex</b>
    </span>
    </span>
  </a>

  <!-- Header Navbar -->
  <nav class="navbar navbar-static-top" role="navigation">
    <!-- Sidebar toggle button-->

    <div class="navbar-header">
      <a href="#" class="sidebar-toggle" data-toggle="offcanvas" role="button" aria-label="Toggle navigation menu" aria-expanded="false">
        <span class="sr-only">Toggle navigation menu</span>
      </a>
      <span class="navbar-business-date hidden-xs">
        Financial Date: {{ optional(\App\Models\Company::find(auth()->user()?->company_id))->business_date . ' ' . date('H:i:s') ?? '—' }}
      </span>
    </div>
    <!-- Navbar Right Menu -->
    <div class="collapse navbar-collapse pull-right" id="navbar-collapse">

      <!-- Top Menu -->
      <ul class="nav navbar-nav">

        @php $headerCan = fn ($p) => (bool) optional(optional(auth()->user())->staff)->hasPermission($p); @endphp

        @if($headerCan('staff_view_all'))
        <li>
          <a href="/staff/view_staff_account"><i class="fa fa-gears"></i> <span>Manage Staff</span></a>
        </li>
        @endif

        @if($headerCan('admin_dashboard_view'))
        <li>
          <a href="/admin/index"><i class="fa fa-gears"></i> <span>Configurations</span></a>
        </li>
        @endif

        <li class="dropdown">
          <a href="#" class="dropdown-toggle" data-toggle="dropdown">{{auth()->user()->first_name . ' ' . auth()->user()->last_name}} <span style="font-size:7px;">{{auth()->user()->staff && auth()->user()->staff->role && auth()->user()->staff->role->role_name ? auth()->user()->staff->role->role_name: ''}}</span> <span class="caret"></span></a>
          <ul class="dropdown-menu pass" role="menu">
            <li>
              <!-- <a href="/billing/billing">Billing</a> -->
            </li>
            <li>
              <a href="/home/change_password">Change Password</a>
            </li>
            <li>
              <!-- <a href="/staff/two_factor_authentication/setup_two_factor_authentication">Two-Factor Authentication</a> -->
            </li>
            <li>
              <a href="/logout">Logout</a>
            </li>
          </ul>
        </li>
        <li>
          <!-- <a href="/helpdesk_login" target="_blank"><i class="fa fa-support"></i> <span>Help</span></a> -->
        </li>
      </ul>
    </div>

  </nav>
  <style>
    .dropdown-menu {
      left: -60px;
    }
    .navbar-business-date {
      display: inline-block;
      color: #333;
      font-weight: 600;
      margin-top: 15px;
      margin-left: 10px;
    }

    /* Phones: keep Manage Staff / Configurations / user menu visible in the
       top bar instead of hiding them behind a collapse button. */
    @media (max-width: 767px) {
      .main-header {
        max-height: none;
      }
      .main-header .navbar {
        display: flex;
        align-items: center;
        min-height: 50px;
      }
      .main-header .navbar-header {
        flex: 0 0 auto;
        margin: 0 !important;
      }
      .main-header #navbar-collapse {
        display: block !important;
        height: auto !important;
        flex: 1 1 auto;
        min-width: 0;
        float: none !important;
        margin: 0 !important;
        padding: 0 4px 0 0;
        border: 0;
        box-shadow: none;
        overflow: visible !important;
      }
      .main-header #navbar-collapse > .navbar-nav {
        display: flex;
        flex-wrap: wrap;
        justify-content: flex-end;
        align-items: center;
        margin: 0;
      }
      .main-header #navbar-collapse > .navbar-nav > li {
        position: relative;
      }
      .main-header #navbar-collapse > .navbar-nav > li > a {
        padding: 8px 7px;
        font-size: 12.5px;
        line-height: 18px;
        white-space: nowrap;
      }
      .main-header #navbar-collapse .dropdown-menu {
        position: absolute;
        left: auto;
        right: 0;
        float: none;
        min-width: 170px;
        background: #fff;
        border: 1px solid #e7ecf2;
        box-shadow: 0 10px 24px rgba(15, 23, 42, 0.12);
      }
      .main-header #navbar-collapse .dropdown-menu > li > a {
        padding: 10px 16px;
        color: #1f2a37;
      }
    }
  </style>
</header>
