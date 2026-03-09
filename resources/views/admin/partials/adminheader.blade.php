<div class="main-header">
    <!-- Logo Header -->
    <div class="logo-header" data-background-color="blue">

        <a href="{!! userUrl('dashboard') !!}" class="logo" style="font-size: 25px; color: #fff;">
            <!-- <img src="{{ asset('assets/img/logo.png') }}" alt="navbar brand" class="navbar-brand" width="115px;"> -->
            HIDAYA
        </a>
        <button class="navbar-toggler sidenav-toggler ml-auto" type="button" data-toggle="collapse" data-target="collapse" aria-expanded="false" aria-label="Toggle navigation">
            <span class="navbar-toggler-icon">
						<i class="icon-menu"></i>
					</span>
        </button>
        <button class="topbar-toggler more"><i class="icon-options-vertical"></i></button>
        <div class="nav-toggle">
            <button class="btn btn-toggle toggle-sidebar">
                <i class="icon-menu"></i>
            </button>
        </div>
    </div>
    <!-- End Logo Header -->

    <!-- Navbar Header -->
    <nav class="navbar navbar-header navbar-expand-lg" data-background-color="blue2">

        <div class="container-fluid">
            <!--div class="collapse" id="search-nav">
                <form class="navbar-left navbar-form nav-search mr-md-3">
                    <div class="input-group">
                        <div class="input-group-prepend">
                            <button type="submit" class="btn btn-search pr-1">
                                <i class="fa fa-search search-icon"></i>
                            </button>
                        </div>
                        <input type="text" placeholder="Search ..." class="form-control">
                    </div>
                </form>
            </div-->
            
            
            <ul class="navbar-nav topbar-nav ml-md-auto align-items-center">
                @if(isset($adminTenants) && $adminTenants->count() > 1)
                <li class="nav-item dropdown hidden-caret mr-2">
                    <a class="nav-link dropdown-toggle" href="#" id="tenantSwitcherDropdown" role="button"
                       data-toggle="dropdown" aria-haspopup="true" aria-expanded="false"
                       style="display:flex;align-items:center;gap:7px;background:rgba(255,255,255,.15);border-radius:20px;padding:5px 14px;border:1px solid rgba(255,255,255,.25);">
                        <i class="fa fa-building" style="font-size:13px;"></i>
                        <span style="font-size:13px;font-weight:600;max-width:150px;overflow:hidden;white-space:nowrap;text-overflow:ellipsis;">
                            {{ $adminCurrentTenant ? $adminCurrentTenant->name : 'Select Tenant' }}
                        </span>
                        @if($adminCurrentTenant)
                            <span style="font-size:10px;opacity:.75;font-weight:400;">({{ $adminCurrentTenant->short_code }})</span>
                        @endif
                    </a>
                    <div class="dropdown-menu dropdown-menu-right animated fadeIn" aria-labelledby="tenantSwitcherDropdown"
                         style="min-width:220px;border-radius:10px;box-shadow:0 5px 25px rgba(0,0,0,.15);border:none;overflow:hidden;padding:0;">
                        <div style="background:#1a6aab;padding:10px 15px;">
                            <span style="color:#fff;font-size:11px;font-weight:700;text-transform:uppercase;letter-spacing:.5px;opacity:.85;">
                                <i class="fa fa-building mr-1"></i> Select Tenant
                            </span>
                        </div>
                        @foreach($adminTenants as $t)
                            @php $isActive = isset($adminCurrentTenantId) && $adminCurrentTenantId == $t->id; @endphp
                            <a class="dropdown-item d-flex align-items-center justify-content-between"
                               href="{{ url()->current() }}?tenant_id={{ $t->id }}"
                               style="padding:10px 15px;{{ $isActive ? 'background:#f0f6ff;font-weight:600;' : '' }}">
                                <span>
                                    <span style="display:block;font-size:13px;">{{ $t->name }}</span>
                                    <small style="color:#999;font-size:11px;">{{ $t->short_code }}</small>
                                </span>
                                @if($isActive)
                                    <i class="fa fa-check-circle" style="color:#1a6aab;font-size:14px;"></i>
                                @endif
                            </a>
                            @if(!$loop->last)
                                <div class="dropdown-divider" style="margin:0;"></div>
                            @endif
                        @endforeach
                    </div>
                </li>
                @endif
                <li class="nav-item toggle-nav-search hidden-caret">
                    <a class="nav-link" data-toggle="collapse" href="#search-nav" role="button" aria-expanded="false" aria-controls="search-nav">
                        <i class="fa fa-search"></i>
                    </a>
                </li>
                <!--li class="nav-item dropdown hidden-caret">
                    <a class="nav-link dropdown-toggle" href="#" id="messageDropdown" role="button" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
                        <i class="fa fa-envelope"></i>
                    </a>
                    <ul class="dropdown-menu messages-notif-box animated fadeIn" aria-labelledby="messageDropdown">
                        <li>
                            <div class="dropdown-title d-flex justify-content-between align-items-center">
                                Messages
                                <a href="#" class="small">Mark all as read</a>
                            </div>
                        </li>
                        <li>
                            <div class="message-notif-scroll scrollbar-outer">
                                <div class="notif-center">
                                    <a href="#">
                                        <div class="notif-img">
                                            <img src="{{ asset('assets/img/jm_denis.jpg') }}" alt="Img Profile">
                                        </div>
                                        <div class="notif-content">
                                            <span class="subject">Jimmy Denis</span>
                                            <span class="block">
														How are you ?
													</span>
                                            <span class="time">5 minutes ago</span>
                                        </div>
                                    </a>
                                    <a href="#">
                                        <div class="notif-img">
                                            <img src="{{ asset('assets/img/chadengle.jpg') }}" alt="Img Profile">
                                        </div>
                                        <div class="notif-content">
                                            <span class="subject">Chad</span>
                                            <span class="block">
														Ok, Thanks !
													</span>
                                            <span class="time">12 minutes ago</span>
                                        </div>
                                    </a>
                                    <a href="#">
                                        <div class="notif-img">
                                            <img src="{{ asset('assets/img/mlane.jpg') }}" alt="Img Profile">
                                        </div>
                                        <div class="notif-content">
                                            <span class="subject">Jhon Doe</span>
                                            <span class="block">
														Ready for the meeting today...
													</span>
                                            <span class="time">12 minutes ago</span>
                                        </div>
                                    </a>
                                    <a href="#">
                                        <div class="notif-img">
                                            <img src="{{ asset('assets/img/talha.jpg') }}" alt="Img Profile">
                                        </div>
                                        <div class="notif-content">
                                            <span class="subject">Talha</span>
                                            <span class="block">
														Hi, Apa Kabar ?
													</span>
                                            <span class="time">17 minutes ago</span>
                                        </div>
                                    </a>
                                </div>
                            </div>
                        </li>
                        <li>
                            <a class="see-all" href="javascript:void(0);">See all messages<i class="fa fa-angle-right"></i> </a>
                        </li>
                    </ul>
                </li>
                <li class="nav-item dropdown hidden-caret">
                    <a class="nav-link dropdown-toggle" href="#" id="notifDropdown" role="button" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
                        <i class="fa fa-bell"></i>
                        <span class="notification">4</span>
                    </a>
                    <ul class="dropdown-menu notif-box animated fadeIn" aria-labelledby="notifDropdown">
                        <li>
                            <div class="dropdown-title">You have 4 new notification</div>
                        </li>
                        <li>
                            <div class="notif-scroll scrollbar-outer">
                                <div class="notif-center">
                                    <a href="#">
                                        <div class="notif-icon notif-primary"> <i class="fa fa-user-plus"></i> </div>
                                        <div class="notif-content">
                                            <span class="block">
														New user registered
													</span>
                                            <span class="time">5 minutes ago</span>
                                        </div>
                                    </a>
                                    <a href="#">
                                        <div class="notif-icon notif-success"> <i class="fa fa-comment"></i> </div>
                                        <div class="notif-content">
                                            <span class="block">
														Rahmad commented on Admin
													</span>
                                            <span class="time">12 minutes ago</span>
                                        </div>
                                    </a>
                                    <a href="#">
                                        <div class="notif-img">
                                            <img src="{{ asset('assets/img/profile2.jpg') }}" alt="Img Profile">
                                        </div>
                                        <div class="notif-content">
                                            <span class="block">
														Reza send messages to you
													</span>
                                            <span class="time">12 minutes ago</span>
                                        </div>
                                    </a>
                                    <a href="#">
                                        <div class="notif-icon notif-danger"> <i class="fa fa-heart"></i> </div>
                                        <div class="notif-content">
                                            <span class="block">
														Farrah liked Admin
													</span>
                                            <span class="time">17 minutes ago</span>
                                        </div>
                                    </a>
                                </div>
                            </div>
                        </li>
                        <li>
                            <a class="see-all" href="javascript:void(0);">See all notifications<i class="fa fa-angle-right"></i> </a>
                        </li>
                    </ul>
                </li>
                <li class="nav-item dropdown hidden-caret">
                    <a class="nav-link" data-toggle="dropdown" href="#" aria-expanded="false">
                        <i class="fas fa-layer-group"></i>
                    </a>
                    <div class="dropdown-menu quick-actions quick-actions-info animated fadeIn">
                        <div class="quick-actions-header">
                            <span class="title mb-1">Quick Actions</span>
                            <span class="subtitle op-8">Shortcuts</span>
                        </div>
                        <div class="quick-actions-scroll scrollbar-outer">
                            <div class="quick-actions-items">
                                <div class="row m-0">
                                    <a class="col-6 col-md-4 p-0" href="#">
                                        <div class="quick-actions-item">
                                            <i class="flaticon-file-1"></i>
                                            <span class="text">Generated Report</span>
                                        </div>
                                    </a>
                                    <a class="col-6 col-md-4 p-0" href="#">
                                        <div class="quick-actions-item">
                                            <i class="flaticon-database"></i>
                                            <span class="text">Create New Database</span>
                                        </div>
                                    </a>
                                    <a class="col-6 col-md-4 p-0" href="#">
                                        <div class="quick-actions-item">
                                            <i class="flaticon-pen"></i>
                                            <span class="text">Create New Post</span>
                                        </div>
                                    </a>
                                    <a class="col-6 col-md-4 p-0" href="#">
                                        <div class="quick-actions-item">
                                            <i class="flaticon-interface-1"></i>
                                            <span class="text">Create New Task</span>
                                        </div>
                                    </a>
                                    <a class="col-6 col-md-4 p-0" href="#">
                                        <div class="quick-actions-item">
                                            <i class="flaticon-list"></i>
                                            <span class="text">Completed Tasks</span>
                                        </div>
                                    </a>
                                    <a class="col-6 col-md-4 p-0" href="#">
                                        <div class="quick-actions-item">
                                            <i class="flaticon-file"></i>
                                            <span class="text">Create New Invoice</span>
                                        </div>
                                    </a>
                                </div>
                            </div>
                        </div>
                    </div>
                </li-->
                
                
                <li class="nav-item dropdown hidden-caret">
                    <a class="dropdown-toggle profile-pic" data-toggle="dropdown" href="#" aria-expanded="false">
                        <div class="avatar-sm">
                     <img src="{{Auth::guard('admin')->user()->profile_picture}}" class="avatar-img rounded-circle" alt="{{Auth::guard('admin')->user()->name}}"> 
                         
                        </div>
                    </a>
                    <ul class="dropdown-menu dropdown-user animated fadeIn">
                        <div class="dropdown-user-scroll scrollbar-outer">
                            <li>
                                <div class="user-box">
                                    <div class="avatar-lg"><img src="{{Auth::guard('admin')->user()->profile_picture}}" alt="image profile" class="avatar-img rounded"> </div>
                                    <div class="u-text">
                                        <h4>{{ ucfirst(Auth::guard('admin')->user()->name) }}</h4>
                                        <p class="text-muted">{{ ucfirst(Auth::guard('admin')->user()->email) }}</p>
                                        <!-- <a href="#" class="btn btn-xs btn-secondary btn-sm">{{ __('admin_lang.view').' '.__('admin_lang.profile')}}</a> -->
                                    </div>
                                </div>
                            </li>
                            <li>
                                <div class="dropdown-divider"></div>
                                    
                                <a class="dropdown-item" href="{{ userUrl('profile') }}">{{ __('admin_lang.my').' '.__('admin_lang.profile')}}</a>
                                @if(Auth::guard('admin')->user()->role_id==2)                                
                                <div class="dropdown-divider"></div> 
                                <a class="dropdown-item" href="{{ routeUser('user.edit',['type'=>'restaurant','id'=>encrypt(Auth::guard('admin')->user()->id)]) }}">{{ __('admin_lang.restaurant').' '.__('admin_lang.setting')}}</a>

                                <div class="dropdown-divider"></div> 
                                <a class="dropdown-item" href="{{ routeUser('staff.index',['type'=>'marchent_staff']) }}">{{ __('admin_lang.marchent_staff').' '.__('admin_lang.manage')}}</a>
                                @endif
                                 

                                <!--a class="dropdown-item" href="#">My Balance</a>
                                <a class="dropdown-item" href="#">Inbox</a-->
                                <!-- <div class="dropdown-divider"></div> -->
                                <!-- <a class="dropdown-item" href="#">{{ __('admin_lang.account').' '.__('admin_lang.setting')}}</a> -->
                                <div class="dropdown-divider"></div>
                                <a class="dropdown-item" href="#" onclick="event.preventDefault(); document.getElementById('logout-form').submit();">{{ __('admin_lang.logout')}}</a>
                                <form id="logout-form" action="{{ route('admin.logout') }}" method="POST" style="display: none;">
                                    @csrf
                                </form>
                            </li>
                        </div>
                    </ul>
                </li>
            </ul>
        </div>
    </nav>
    <!-- End Navbar -->
</div>











































<?php /*

<style type="text/css">
   .select-box{
   list-style: none;
   padding: 10px;
   float: left;
   }
</style>
<header class="main-header">
   <!-- Logo -->
   <a href="{!! userUrl('dashboard') !!}" class="logo">
      <!-- mini logo for sidebar mini 50x50 pixels -->
      <span class="logo-mini"><b style="color:#ffd800; font-size:6px;">Sanjivani Digital</b></span>
      <!-- logo for regular state and mobile devices -->
      <span class="logo-lg">
          <b style="color:#ffd800">Sanjivani Digital</b>     
      </span>
   </a>
   <!-- Header Navbar: style can be found in header.less -->
   <nav class="navbar navbar-static-top">
      <!-- Sidebar toggle button-->
      <a href="#" class="sidebar-toggle" data-toggle="offcanvas" role="button">
      <span class="sr-only">Toggle navigation</span>
      </a>
      <!-- Navbar Right Menu -->
      <div class="navbar-custom-menu">
         <?php /*<ul class="select-box">
            <li>
                <select name="language" class="form-control" onchange="location = this.value;">
                    <option value="{{ url('/lang-change?lang=en') }}" {{ app()->getLocale()=='en'? 'selected' : '' }}>English</option>
                    <option value="{{ url('/lang-change?lang=zh') }}" {{ app()->getLocale()=='zh'? 'selected' : '' }}>Chinese</option>
                </select>
            </li>
            </ul> 
         <ul class="nav navbar-nav">
            <!-- User Account: style can be found in dropdown.less -->
            <li class="dropdown user user-menu">
               <a href="#" class="dropdown-toggle" data-toggle="dropdown">


                   <img src="{{Auth::user()->profile_picture}}" class="user-image" alt="{{Auth::user()->name}}"> 
                  <span class="hidden-xs">{{ ucfirst(Auth::user()->name) }} <!--<i class="fa fa-angle-down pull-right"></i>--></span>
               </a>
               <ul class="dropdown-menu">
                  <!-- User image -->
                  <li class="user-header">
                <img src="{{Auth::user()->profile_picture}}" class="img-circle" alt="{{Auth::user()->name}}">

                <p>
                 {{Auth::user()->name}}
                  <small>{{ Auth::user()->email }}</small>
                </p>
              </li>
                  
                  <!-- Menu Footer-->
                  <li class="user-footer">
                     <div class="pull-left">
                        <a href="{{ userUrl('profile') }}" class="btn btn-default btn-flat">{{ trans("admin_lang.profile") }}</a>
                     </div>
                     <div class="pull-right">
                        <a href="#" onclick="event.preventDefault(); document.getElementById('logout-form').submit();" class="btn btn-default btn-flat">{{ trans("admin_lang.sign_out") }}</a>
                     </div>
                  </li>
               </ul>
            </li>
            <li>
            <a href="{{ userUrl('profile') }}"><i class="fa fa-gears"></i></a>
          </li>
            <!-- Control Sidebar Toggle Button -->
         </ul>
      </div>
   </nav>
</header>

*/?>