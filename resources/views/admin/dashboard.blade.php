@extends('admin.layouts.layout')
@section('content')		
<div class="content">
	<div class="panel-header bg-primary-gradient">
		<div class="page-inner py-5">
			<div class="d-flex align-items-left align-items-md-center flex-column flex-md-row">
            	<div>
                  <h2 class="text-white pb-2 fw-bold">Dashboard</h2>
                </div>
			</div>
        </div>
	</div>
  <div class="page-inner mt--5">
        <div class="row mt--2">
            <div class="col-md-8">
                <div class="card full-height">
                    <div class="card-body">
                      <div class="card-title">Overall statistics (All tenants)</div>
                      <div class="card-category">Aggregated statistics across all tenants</div>
                        <div class="d-flex flex-wrap justify-content-around pb-2 pt-4">
                      <div class="col-6 col-sm-4 col-lg-3">
							<div class="card">
								<div class="card-body p-3 text-center">
                  <div class="h1 m-0">{{ $contentStats['user_count'] }}</div>
									<div class="text-muted mb-3">Total Users</div>
								</div>
							</div>
						</div>
                      <div class="col-6 col-sm-4 col-lg-3">
              <div class="card">
                <div class="card-body p-3 text-center">
                  <div class="h1 m-0">{{ $contentStats['dua_count'] }}</div>
                  <div class="text-muted mb-3">No. of Duas</div>
                </div>
              </div>
            </div>
                      <div class="col-6 col-sm-4 col-lg-3">
              <div class="card">
                <div class="card-body p-3 text-center">
                  <div class="h1 m-0">{{ $contentStats['anasheed_count'] }}</div>
                  <div class="text-muted mb-3">No. of Anasheed</div>
                </div>
              </div>
            </div>
                      <div class="col-6 col-sm-4 col-lg-3">
              <div class="card">
                <div class="card-body p-3 text-center">
                  <div class="h1 m-0">{{ $contentStats['athkar_count'] }}</div>
                  <div class="text-muted mb-3">No. of Athkar</div>
                </div>
              </div>
            </div>
						</div>
                    </div>
                </div>
            </div>
      <div class="col-md-4">
				<div class="card full-height">
                	<div class="card-body">
    	                  		<div class="card-title">Users by tenant</div>
    	                  		<div class="chart-container" style="min-height: 260px">
    	                  			<canvas id="usersByTenantChart"></canvas>
    	                  		</div>
              		</div>
                </div>
          </div>
		</div>
        <div class="row mt-2">
          <div class="col-md-12">
            <div class="card">
              <div class="card-body">
                <div class="card-title">Content by tenant</div>
                <div class="card-category">Comparison of Duas, Anasheed and Athkar per tenant</div>
                <div class="chart-container" style="min-height: 320px">
                  <canvas id="contentByTenantChart"></canvas>
                </div>
              </div>
            </div>
          </div>
        </div>
        <div class="row" style="display: none;">
              <div class="col-md-8">
            <div class="card">
                  <div class="card-header">
                <div class="card-head-row">
                      <div class="card-title">User Statistics</div>
                      <div class="card-tools"> <a href="#" class="btn btn-info btn-border btn-round btn-sm mr-2"> <span class="btn-label"> <i class="fa fa-pencil"></i> </span> Export </a> <a href="#" class="btn btn-info btn-border btn-round btn-sm"> <span class="btn-label"> <i class="fa fa-print"></i> </span> Print </a> </div>
                    </div>
              </div>
                  <div class="card-body">
                <div class="chart-container" style="min-height: 375px">
                      <canvas id="statisticsChart"></canvas>
                    </div>
                <div id="myChartLegend"></div>
              </div>
                </div>
          </div>
              <div class="col-md-4">
            <div class="card card-primary">
                  <div class="card-header">
                <div class="card-title">Daily Sales</div>
                <div class="card-category">March 25 - April 02</div>
              </div>
                  <div class="card-body pb-0">
                <div class="mb-4 mt-2">
                      <h1>$4,578.58</h1>
                    </div>
                <div class="pull-in">
                      <canvas id="dailySalesChart"></canvas>
                    </div>
              </div>
                </div>
            <div class="card">
                  <div class="card-body pb-0">
                <div class="h1 fw-bold float-right text-warning">+7%</div>
                <h2 class="mb-2">213</h2>
                <p class="text-muted">Transactions</p>
                <div class="pull-in sparkline-fix">
                      <div id="lineChart"></div>
                    </div>
              </div>
                </div>
          </div>
            </div>
        {{--<div class="row">
              <div class="col-md-6">
            <div class="card">
                  <div class="card-header">
                <div class="card-title">Best Selling Dishes</div>
              </div>
                  <div class="card-body pb-0">
                <div class="d-flex">
                      <div class="avatar"> <img src="{{ asset('assets/img/item-1.jpg')}}" alt="..." class="avatar-img rounded-circle"> </div>
                      <div class="flex-1 pt-1 ml-2">
                    <h6 class="fw-bold mb-1">Baked Pasta</h6>
                    <small class="text-muted">Lorem Ipsum is simply dummy text </small> </div>
                      <div class="d-flex ml-auto align-items-center">
                    <h3 class="text-info fw-bold">+$17</h3>
                  </div>
                    </div>
                <div class="separator-dashed"></div>
                <div class="d-flex">
                      <div class="avatar"> <img src="{{ asset('assets/img/item-2.jpg')}}" alt="..." class="avatar-img rounded-circle"> </div>
                      <div class="flex-1 pt-1 ml-2">
                    <h6 class="fw-bold mb-1">Instant Pot Carrot Halwa</h6>
                    <small class="text-muted">Lorem Ipsum is simply dummy text of the </small> </div>
                      <div class="d-flex ml-auto align-items-center">
                    <h3 class="text-info fw-bold">+$300</h3>
                  </div>
                    </div>
                <div class="separator-dashed"></div>
                <div class="d-flex">
                      <div class="avatar"> <img src="{{ asset('assets/img/item-3.jpg')}}" alt="..." class="avatar-img rounded-circle"> </div>
                      <div class="flex-1 pt-1 ml-2">
                    <h6 class="fw-bold mb-1">Baked Pasta</h6>
                    <small class="text-muted">Lorem Ipsum is simply dummy text of the printing</small> </div>
                      <div class="d-flex ml-auto align-items-center">
                    <h3 class="text-info fw-bold">+$350</h3>
                  </div>
                    </div>
                <div class="separator-dashed"></div>
                <div class="d-flex">
                      <div class="avatar"> <img src="{{ asset('assets/img/item-4.jpg')}}" alt="..." class="avatar-img rounded-circle"> </div>
                      <div class="flex-1 pt-1 ml-2">
                    <h6 class="fw-bold mb-1">Instant Pot Carrot Halwa</h6>
                    <small class="text-muted">Lorem Ipsum is simply dummy </small> </div>
                      <div class="d-flex ml-auto align-items-center">
                    <h3 class="text-info fw-bold">+$350</h3>
                  </div>
                    </div>
                <div class="separator-dashed"></div>
                <div class="d-flex">
                      <div class="avatar"> <img src="{{ asset('assets/img/item-5.jpg')}}" alt="..." class="avatar-img rounded-circle"> </div>
                      <div class="flex-1 pt-1 ml-2">
                    <h6 class="fw-bold mb-1">Angel Hair with Chicken</h6>
                    <small class="text-muted">Lorem Ipsum is simply dummy text of the printing </small> </div>
                      <div class="d-flex ml-auto align-items-center">
                    <h3 class="text-info fw-bold">+$350</h3>
                  </div>
                    </div>
                <div class="separator-dashed"></div>
                <!-- <div class="pull-in">
										<canvas id="topProductsChart"></canvas>
									</div> --> 
              </div>
                </div>
          </div>
              <div class="col-md-6">
            <div class="card">
                  <div class="card-body">
                <div class="card-title fw-mediumbold">Latest Order</div>
                <div class="card-list">
                      <div class="item-list">
                    <div class="avatar"> <img src="{{ asset('assets/img/jm_denis.jpg')}}" alt="..." class="avatar-img rounded-circle"> </div>
                    <div class="info-user ml-3">
                          <div class="username">Jimmy Denis</div>
                          <div class="status"><strong>Order id</strong>: 125489</div>
                        </div>
                    <button class="btn btn-icon btn-primary btn-round btn-xs"> <i class="fa fa-plus"></i> </button>
                  </div>
                      <div class="item-list">
                    <div class="avatar"> <img src="{{ asset('assets/img/chadengle.jpg')}}" alt="..." class="avatar-img rounded-circle"> </div>
                    <div class="info-user ml-3">
                          <div class="username">Chad</div>
                          <div class="status"><strong>Order id</strong>: 125488</div>
                        </div>
                    <button class="btn btn-icon btn-primary btn-round btn-xs"> <i class="fa fa-plus"></i> </button>
                  </div>
                      <div class="item-list">
                    <div class="avatar"> <img src="{{ asset('assets/img/talha.jpg')}}" alt="..." class="avatar-img rounded-circle"> </div>
                    <div class="info-user ml-3">
                          <div class="username">Talha</div>
                          <div class="status"><strong>Order id</strong>: 125488</div>
                        </div>
                    <button class="btn btn-icon btn-primary btn-round btn-xs"> <i class="fa fa-plus"></i> </button>
                  </div>
                      <div class="item-list">
                    <div class="avatar"> <img src="{{ asset('assets/img/mlane.jpg')}}" alt="..." class="avatar-img rounded-circle"> </div>
                    <div class="info-user ml-3">
                          <div class="username">John Doe</div>
                          <div class="status"><strong>Order id</strong>: 568941</div>
                        </div>
                    <button class="btn btn-icon btn-primary btn-round btn-xs"> <i class="fa fa-plus"></i> </button>
                  </div>
                      <div class="item-list">
                    <div class="avatar"> <img src="{{ asset('assets/img/talha.jpg')}}" alt="..." class="avatar-img rounded-circle"> </div>
                    <div class="info-user ml-3">
                          <div class="username">Talha</div>
                          <div class="status"><strong>Order id</strong>: 125488</div>
                        </div>
                    <button class="btn btn-icon btn-primary btn-round btn-xs"> <i class="fa fa-plus"></i> </button>
                  </div>
                      <div class="item-list">
                    <div class="avatar"> <img src="{{ asset('assets/img/jm_denis.jpg')}}	" alt="..." class="avatar-img rounded-circle"> </div>
                    <div class="info-user ml-3">
                          <div class="username">Jimmy Denis</div>
                          <div class="status"><strong>Order id</strong>: 598764</div>
                        </div>
                    <button class="btn btn-icon btn-primary btn-round btn-xs"> <i class="fa fa-plus"></i> </button>
                  </div>
                    </div>
              </div>
                </div>
          </div>
            </div>--}}


</div>
			</div>
@endsection
@section('script')	
<!-- jQuery UI -->
        <script src="{{ asset('assets/js/jquery.form.js') }}"></script> 
	<script src="{{ asset('assets/js/plugin/jquery-ui-1.12.1.custom/jquery-ui.min.js') }}"></script>
	<script src="{{ asset('assets/js/plugin/jquery-ui-touch-punch/jquery.ui.touch-punch.min.js') }}"></script>

	<!-- jQuery Scrollbar -->
	<script src="{{ asset('assets/js/plugin/jquery-scrollbar/jquery.scrollbar.min.js') }}"></script>


	<!-- Chart JS -->
	<script src="{{ asset('assets/js/plugin/chart.js/chart.min.js') }}"></script>

	<!-- jQuery Sparkline -->
	<script src="{{ asset('assets/js/plugin/jquery.sparkline/jquery.sparkline.min.js') }}"></script>

	<!-- Chart Circle -->
	<script src="{{ asset('assets/js/plugin/chart-circle/circles.min.js') }}"></script>
        <script src="{{ asset('assets/js/plugin/jqvmap/jquery.vmap.min.js') }}"></script>
	<script src="{{ asset('assets/js/plugin/jqvmap/maps/jquery.vmap.world.js') }}"></script>
        	<!-- Atlantis DEMO methods, don't include it in your project! -->
	<script src="{{ asset('assets/js/setting-demo.js') }}"></script>
	<script src="{{ asset('assets/js/demo.js') }}"></script>
        
    <script>
      var tenantChartData = @json($tenantChart);

      var usersByTenantCanvas = document.getElementById('usersByTenantChart');
      if (usersByTenantCanvas) {
        var usersByTenantChart = new Chart(usersByTenantCanvas.getContext('2d'), {
          type: 'bar',
          data: {
            labels: tenantChartData.labels,
            datasets: [{
              label: 'Users',
              backgroundColor: '#177dff',
              borderColor: '#177dff',
              data: tenantChartData.users
            }]
          },
          options: {
            responsive: true,
            maintainAspectRatio: false,
            legend: {
              display: false
            }
          }
        });
      }

      var contentByTenantCanvas = document.getElementById('contentByTenantChart');
      if (contentByTenantCanvas) {
        var contentByTenantChart = new Chart(contentByTenantCanvas.getContext('2d'), {
          type: 'bar',
          data: {
            labels: tenantChartData.labels,
            datasets: [{
              label: 'Duas',
              backgroundColor: '#f3545d',
              borderColor: '#f3545d',
              data: tenantChartData.duas
            }, {
              label: 'Anasheed',
              backgroundColor: '#ffa534',
              borderColor: '#ffa534',
              data: tenantChartData.anasheed
            }, {
              label: 'Athkar',
              backgroundColor: '#31ce36',
              borderColor: '#31ce36',
              data: tenantChartData.athkar
            }]
          },
          options: {
            responsive: true,
            maintainAspectRatio: false,
            legend: {
              display: true
            }
          }
        });
      }
  	</script>

@endsection
<?php  /*
@extends('admin.layouts.layout')

@section('styles')
<style type="text/css">
    span.info-box-number a {
        font-weight: normal;
        font-size: 15px;
    }
    .customheight{
        height: 104px;
    }
</style>
@endsection
@section('content')

<!-- Content Wrapper. Contains page content -->
<div class="content-wrapper">
    <!-- Content Header (Page header) -->
    <section class="content-header">
        <h1>
            {{ trans("admin_lang.dashboard") }}
            <small><!-- Version 2.0 --></small>
        </h1>
        <ol class="breadcrumb">
            <li class="active"><i class="fa fa-dashboard"></i> {{ trans("admin_lang.home") }}</li>
        </ol>
    </section>

    <!-- Main content -->
    <section class="content">
        <div class="row">
        <div class="col-lg-3 col-xs-6">
          <!-- small box -->
          <div class="small-box bg-aqua">
            <div class="inner">
              <h3>{{$total_user}}</h3>
              <p>{{__('admin_lang.total').' '.__('admin_lang.user')}}</p>
            </div>
            <div class="icon">
              <i class="fa fa-user"></i>
            </div>              
            <a href="{{ routeUser('user.index') }}" class="small-box-footer">More info <i class="fa fa-arrow-circle-right"></i></a>           
          </div>
        </div>
        </div>
    </section>
</div>
@endsection
 * */
 ?>