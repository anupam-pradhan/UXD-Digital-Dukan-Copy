<div class="sidebar-wrapper" data-simplebar="true">
    <div class="sidebar-header">
        <div>
            <img src="{{ asset('assets/images/logo-icon.png') }}" class="logo-icon" alt="logo icon">
        </div>
        <div>
            <h4 class="logo-text">
                {{ env('APP_NAME') }}
            </h4>
        </div>
        <div class="mobile-toggle-icon ms-auto"><i class='bx bx-x'></i>
        </div>
    </div>
    <!--navigation-->
    <ul class="metismenu" id="menu">
        <li>
            <a href="{{ route('admin.dashboard') }}">
                <div class="parent-icon"><i class="bx bx-home-alt"></i></div>
                <div class="menu-title">Dashboard</div>
            </a>
        </li>
    <li>
        <a href="{{ route('admin.google-analytics.index') }}">
            <div class="parent-icon"><i class="bx bx-line-chart"></i></div>
            <div class="menu-title">Google Analytics</div>
        </a>
    </li>


     
        <li>
            <a href="javascript:;" class="has-arrow">
                <div class="parent-icon"><i class="bx bx-pie-chart-alt"></i>
                </div>
                <div class="menu-title">Customer</div>
            </a>
            <ul>

                <?php //if(Auth::user()->role == 'Super Admin' || Auth::user()->role == 'Operation Manager'|| Auth::user()->role == 'Team Leader'){
                ?>
                <li> <a href="{{ route('admin.customers.index') }}"><i class='bx bx-radio-circle'></i>Customers</a></li>
                <li> <a href="{{ route('admin.customers.create') }}"><i class='bx bx-radio-circle'></i>Add</a>
                </li>

            </ul>
        </li>

        <li>
            <a href="{{ route('admin.subscription.index') }}">
                <div class="parent-icon"><i class="bx bx-shield-quarter"></i></div>
                <div class="menu-title">Subscription</div>
            </a>
        </li>

        <li>
            <a href="{{ route('admin.industry.index') }}">
                <div class="parent-icon"><i class="bx bx-cube"></i></div>
                <div class="menu-title">Industry</div>
            </a>
        </li>




        {{-- <li>
            <a href="javascript:;" class="has-arrow">
                <div class="parent-icon"><i class="bx bx-category"></i>
                </div>
                <div class="menu-title">Profile</div>
            </a>
            <ul>
                <li> <a href="<?php //echo Hyperlink('profile/index.php');
                ?>"><i class='bx bx-radio-circle'></i>Profile</a>
                </li>
                <?php //if(Auth::user()->role == 'Super Admin' || Auth::user()->role == 'Operation Manager' || Auth::user()->role == 'Team Leader'){
                ?>
                <li> <a href="<?php //echo Hyperlink('profile/agent-profile.php');
                ?>"><i class='bx bx-radio-circle'></i>Agent Profile</a>
                </li>
                <li> <a href="<?php //echo Hyperlink('profile/agent-profile.php?filter=Ex-employee');
                ?>"><i class='bx bx-radio-circle'></i>Ex-Employee</a>
                </li>
                <?php //if(Auth::user()->role == 'Super Admin'){
                ?>
                <li> <a href="<?php //echo Hyperlink('profile/add-profile.php')
                ?>"><i class='bx bx-radio-circle'></i>Add</a>
                </li>
                <?php //}
                ?>
                <?php //}
                ?>
            </ul>
        </li> --}}

    </ul>
    <!--end navigation-->
</div>
