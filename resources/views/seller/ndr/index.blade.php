<x-layout>
    <x-slot name="title">{{__('message.orders.page_title')}}</x-slot>
    <x-slot name="page_header_title">
        <h1 class="page-header-title">{{__('message.orders.heading_title')}}<span class="badge bg-soft-dark text-dark ms-2">{{ $counts['all'] ?? '0' }}</span></h1>        
    </x-slot>
    <x-slot name="headerbuttons">
        <div class="col-sm-auto">
            <a href="javascript:history.back()" class="btn btn-light btn-sm"><i class="bi bi-chevron-left"></i> {{__('message.back')}}</a>            
        </div>        
    </x-slot>
    <x-slot name="main">
        @if(session('success'))
        <div class="alert alert-soft-success alert-dismissible" role="alert">
            {!! session('success') !!}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
        <video autoplay muted playsinline class="img-fluid pm-animated-alert" id="AlertAnimation">
            <source src="{{ asset(env('PUBLIC_ASSETS') . '/images/others/Sign-success.webm') }}" type="video/webm">
        </video>
        @endif
        @if(session('error'))
        <div class="alert alert-soft-danger alert-dismissible" role="alert">
            {!! session('error') !!}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
        <video autoplay muted playsinline class="img-fluid pm-animated-alert" id="AlertAnimation">
            <source src="{{ asset(env('PUBLIC_ASSETS') . '/images/others/Sign-alert.webm') }}" type="video/webm">
        </video>        
        @endif
        
        @php
            $allowedIps = explode(',', env('REQUEST_RESPONSE_ALLOWED_IPS'));
            $ip = request('ip') ?? '';
        @endphp
        <ul class="nav nav-segment">
            <li class="nav-item">
                <a class="nav-link {{ $tab === 'und' ? 'active' : '' }}"
                    href="{{ route('seller.ndr_orders_list', ['tab' => 'und','limit'=>$page_size]) }}">
                    Undelivered <span class="badge bg-secondary rounded-pill">{{ $counts['und'] ?? '0' }}</span>
                </a>
            </li>          
           
            <li class="nav-item">
                <a class="nav-link {{ $tab === 'del' ? 'active' : '' }}"
                    href="{{ route('seller.ndr_orders_list', ['tab' => 'del','limit'=>$page_size]) }}">
                    Delivered <span class="badge bg-secondary rounded-pill">{{ $counts['del'] ?? '0' }}</span>
                </a>
            </li>    
             <li class="nav-item">
                <a class="nav-link {{ $tab === 'rto' ? 'active' : '' }}"
                    href="{{ route('seller.ndr_orders_list', ['tab' => 'rto','limit'=>$page_size]) }}">
                    RTO <span class="badge bg-secondary rounded-pill">{{ $counts['rto'] ?? '0' }}</span>
                </a>
            </li>       
            <li class="nav-item">
                <a class="nav-link {{ $tab === 'all' ? 'active' : '' }}"
                    href="{{ route('seller.ndr_orders_list', ['tab' => 'all','limit'=>$page_size]) }}">
                    ALL <span class="badge bg-secondary rounded-pill">{{ $counts['all'] ?? '0' }}</span>
                </a>
            </li>
        </ul>
        <meta name="csrf-token" content="{{ csrf_token() }}">
       <div class="pm-pagination fw-semibold pt-2">{{ $orders->links('pagination::bootstrap-5') }}</div>
        <div class="card">
            <div class="/*table-responsive*/ datatable-custom position-relative">
                    <!-- Header -->
                    <div class="card-header card-header-content-md-between">
                        <div>
                            <!-- Button to open the date range picker-->
                            <button type="button" id="js-daterangepicker-predefined" class="btn btn-white btn-sm" data-redirect="ndr">
                                <i class="bi-calendar-week me-1"></i>
                                <span class="js-daterangepicker-predefined-preview"></span>
                            </button>
                            <!-- Offcanvas -->
                            <button class="btn btn-white btn-sm position-relative" type="button" data-bs-toggle="offcanvas" data-bs-target="#offcanvasRight" aria-controls="offcanvasRight">
                                <i class="bi bi-funnel me-1"></i>{{__('message.orders.filters')}}
                                @if(!empty($order_filters))
                                    <span class="position-absolute top-0 start-50 translate-middle badge rounded-pill bg-primary">
                                        Filters Applied
                                    </span>
                                @endif
                            </button>
                            @if(!empty($order_filters))
                                <a href="{{ route('seller.ndr_orders_list', ['tab'=>$tab,'clear_filters' => 1]) }}" class="btn btn-danger btn-sm ms-2">Clear Filters</a>
                            @endif
                          
                            <!-- Product Filter Modal -->
                            <div class="offcanvas offcanvas-end" tabindex="-1" id="offcanvasRight" aria-labelledby="offcanvasRightLabel">
                                <div class="offcanvas-header">
                                    <h5 id="offcanvasRightLabel">{{__('message.orders.fliter')}}</h5>
                                    <button type="button" class="btn-close" data-bs-dismiss="offcanvas" aria-label="Close"></button>
                                </div>
                                <div class="offcanvas-body">
                                    <form class="needs-validation" action="{{route('seller.ndr_orders_list')}}" id="fiter-form" method="POST" enctype="multipart/form-data" novalidate>
                                        @csrf
                                        <div class="row">
                                            <input type="hidden" name="limit" value="{{$page_size}}" >
                                            <input type="hidden" name="tab" value="{{$tab}}" >
                                            <div class="col-sm-12 mb-3">
                                                <label for="date_type" class="form-label">Select Date Type</label>
                                                <div class="tom-select-custom tom-select-custom-with-tags">
                                                    <select class="js-select form-select" name="date_type" autocomplete="off"
                                                             data-hs-tom-select-options='{
                                                            "placeholder": "Select Date Type",
                                                            "hideSearch": true
                                                            }'>
                                                        <option value=""></option>
                                                        <option value="customer_order_date" @if(isset($filters['date_type']) && $filters['date_type']=='customer_order_date') selected @endif>Customer Order Date</option>
                                                        <option value="order_sync_date" @if(isset($filters['date_type']) && $filters['date_type']=='order_sync_date') selected @endif>Order Sync Date</option>
                                                        <option value="courier_booking_date" @if(isset($filters['date_type']) && $filters['date_type']=='courier_booking_date') selected @endif>Courier Booking Date</option>
                                                        
                                                        
                                                    </select>
                                                </div>
                                            </div>
                                            <div class="col-sm-12 mb-3">
                                                <label for="phone_number" class="form-label">Customer Phone Number</label>
                                                <input type="numeric" id="phone_number" name="phone_number" class="form-control" value="@if(isset($filters['phone_number'])) {{$filters['phone_number']}} @endif" placeholder="Customer phone number" minlength="10" maxlength="10">
                                            </div>
                                           
                                                
                                                <div class="col-sm-12 mb-3">
                                                    <label for="channel_title" class="form-label">Pick up Location</label>
                                                    <div class="tom-select-custom tom-select-custom-with-tags">
                                                        <select class="js-select form-select" name="pickup_location_id" autocomplete="off"
                                                                data-hs-tom-select-options='{
                                                                "placeholder": "Select Pickup Location",
                                                                "hideSearch": true
                                                                }'>
                                                            <option value=""></option>
                                                            @if($all_locations->isNotEmpty())
                                                                @foreach($all_locations as $location)
                                                                <option value="{{$location->id}}" @if(isset($filters['pickup_location_id']) && $filters['pickup_location_id'] == $location->id) selected @endif>{{$location->location_title}}</option>
                                                                @endforeach
                                                            @endif
                                                        </select>
                                                    </div>
                                                </div>
                                                <div class="col-sm-12 mb-3">
                                                    <label for="courier_ids" class="form-label">Courier</label>
                                                    <div class="tom-select-custom tom-select-custom-with-tags">
                                                        <select id="courier_ids" class="js-select form-select" name="courier_ids" autocomplete="off"
                                                                data-hs-tom-select-options='{
                                                                "placeholder": "Select Courier",
                                                                "hideSearch": false
                                                                }'>
                                                                <option value=""></option>
                                                            @if($all_couriers->isNotEmpty())
                                                                @foreach($all_couriers as $courier)
                                                                <option value="{{$courier->courier_id}}"  data-sub-main-courier-code="{{ $courier->courier_code }}"  @if(isset($filters['courier_ids']) && $filters['courier_ids'] == $courier->courier_id) selected @endif >{{$courier->courier_title}}</option>
                                                                @endforeach
                                                            @endif
                                                        </select>
                                                    </div>
                                                </div>
                                                {{-- ✅ Sub Courier Filters --}}
                                                @foreach($agg_couriers as $courier_code => $subCouriers)
                                                    <div class="col-sm-12 mb-3 sub-courier-block" data-parent="{{ $courier_code }}" style="display: none;">
                                                        <label class="form-label">Sub Courier</label>
                                                        <div class="tom-select-custom tom-select-custom-with-tags">
                                                            <select class="js-select form-select agg-select"
                                                                    name="agg_courier_name[{{ $courier_code }}]"                                                                    
                                                                    data-hs-tom-select-options='{"placeholder":"Select Sub Courier","hideSearch":false}'>
                                                                <option value=""></option>
                                                                @foreach($subCouriers as $agg)
                                                                    <option value="{{ $agg->courier_name }}"
                                                                        @if(!empty($filters['agg_courier_name'][$courier_code]) &&
                                                                            in_array($agg->courier_name, (array)$filters['agg_courier_name'][$courier_code]))
                                                                            selected
                                                                        @endif>
                                                                        {{ $agg->courier_name }}
                                                                    </option>
                                                                @endforeach
                                                            </select>
                                                        </div>
                                                    </div>
                                                @endforeach
                                                <div class="col-sm-12 mb-3">
                                                    <label for="tracking_numbers" class="form-label">Tracking Number</label>
                                                    <input type="text" id="tracking_numbers" name="tracking_numbers" class="form-control" value="@if(isset($filters['tracking_numbers'])) {{$filters['tracking_numbers']}} @endif" placeholder="Tracking with comma seprated">
                                                </div>
                                                <div class="col-sm-12 mb-3">
                                                    <label for="rto_risk" class="form-label">RTO Risk</label>
                                                    <div class="tom-select-custom tom-select-custom-with-tags">
                                                        <select class="js-select form-select" name="rto_risk" autocomplete="off"
                                                                 data-hs-tom-select-options='{
                                                                "placeholder": "Select RTO Risk",
                                                                "hideSearch": true
                                                                }'>
                                                            <option value=""></option>
                                                            <option value="low" @if(isset($filters['rto_risk']) && $filters['rto_risk']=='low') selected @endif>Low</option>
                                                            <option value="medium" @if(isset($filters['rto_risk']) && $filters['rto_risk']=='medium') selected @endif>Medium</option>
                                                            <option value="high" @if(isset($filters['rto_risk']) && $filters['rto_risk']=='high') selected @endif>High</option>
                                                            <option value="very_high" @if(isset($filters['rto_risk']) && $filters['rto_risk']=='very_high') selected @endif>Very High</option>
                                                        </select>
                                                    </div>
                                                </div>
                                                
                                                <div class="col-sm-12 mb-3">
                                                    <label for="shipment_status_code" class="form-label">Shipment Status</label>
                                                    <div class="tom-select-custom tom-select-custom-with-tags">
                                                        <select class="js-select form-select" name="shipment_status_code" autocomplete="off"
                                                                 data-hs-tom-select-options='{
                                                                "placeholder": "Select Order Status",
                                                                "hideSearch": true
                                                                }'>
                                                                <option value=""></option>
                                                                @if($parent_shipment_statuses->isNotEmpty())
                                                                    @foreach($parent_shipment_statuses as $parent_shipment_code=>$parent_shipment_name)
                                                                    <option value="{{$parent_shipment_code}}" @if(isset($filters['shipment_status_code']) && $filters['shipment_status_code'] == $parent_shipment_code) selected @endif >{{$parent_shipment_name}}</option>
                                                                    @endforeach
                                                                @endif
                                                        </select>
                                                    </div>
                                                </div>
                                            
                                            <div class="col-sm-12 mb-3">
                                                <label for="channel_ids" class="form-label">Channel</label>
                                                <div class="tom-select-custom tom-select-custom-with-tags">
                                                    <select class="js-select form-select" name="channel_id" autocomplete="off"
                                                             data-hs-tom-select-options='{
                                                            "placeholder": "Select Channel",
                                                            "hideSearch": true
                                                            }'>
                                                            <option value=""></option>
                                                        @if($all_channels->isNotEmpty())
                                                            @foreach($all_channels as $channel)
                                                            <option value="{{$channel->channel_id}}"   @if(isset($filters['channel_id']) && $filters['channel_id']==$channel->channel_id) selected @endif >{{$channel->channel_title}}</option>
                                                            @endforeach
                                                        @endif
                                                    </select>
                                                </div>
                                            </div>
                                            
                                            <div class="col-sm-12 mb-3">
                                                <label for="payment_mode" class="form-label">Payment Mode</label>
                                                <div class="tom-select-custom tom-select-custom-with-tags">
                                                    <select class="js-select form-select" name="payment_mode" autocomplete="off"
                                                             data-hs-tom-select-options='{
                                                            "placeholder": "Select Payment Mode",
                                                            "hideSearch": true
                                                            }'>
                                                        <option value=""></option>
                                                        <option value="cod" @if(isset($filters['payment_mode']) && $filters['payment_mode']=='cod') selected @endif>Cash on Delivery(COD)</option>
                                                        <option value="prepaid" @if(isset($filters['payment_mode']) && $filters['payment_mode']=='prepaid') selected @endif>Prepaid</option>
                                                    </select>
                                                </div>
                                            </div>
                                            <div class="col-sm-12 mb-3">
                                                <label for="vendor_order_numbers" class="form-label">Order Number</label>
                                                <input type="text" id="vendor_order_numbers"  name="vendor_order_numbers" class="form-control"  value="@if(isset($filters['vendor_order_numbers'])) {{$filters['vendor_order_numbers']}} @endif" placeholder="Order numbers with comma seprated">
                                            </div>
                                            
                                            <div class="col-sm-12 mb-3">
                                                <label for="product_sku" class="form-label">Product SKU</label>
                                                <input type="text" id="product_sku" name="sku" class="form-control" value="@if(isset($filters['sku'])) {{$filters['sku']}} @endif" placeholder="Product SKUs with comma seprated">
                                            </div>
                                                                                    

                                            <div class="col-sm-12 mb-3">
                                                <label for="order_history" class="form-label">Buyer Previous Order History</label>
                                                <div class="tom-select-custom tom-select-custom-with-tags">
                                                    <select class="js-select form-select" name="order_history" autocomplete="off"
                                                            data-hs-tom-select-options='{
                                                            "placeholder": "Select Buyer Previous Order History",
                                                            "hideSearch": true
                                                            }'>
                                                            <option value=""></option>
                                                            @foreach($customer_order_histories as $nooforders=>$novalue)
                                                            <option value="{{$nooforders}}" @if(isset($filters['order_history']) && $filters['order_history'] == $nooforders) selected @endif >{{$novalue}}</option>
                                                            @endforeach
                                                    </select>
                                                </div>
                                            </div>                                            

                                            <div class="col-sm-12 mb-3">
                                                <label for="order_weight" class="form-label">Order Weight</label>
                                                <div class="tom-select-custom tom-select-custom-with-tags">
                                                    <select class="js-select form-select" name="order_weight" autocomplete="off"
                                                            data-hs-tom-select-options='{
                                                            "placeholder": "Select Order Weight",
                                                            "hideSearch": true
                                                            }'>
                                                        <option value=""></option>
                                                        @foreach($orderweights as $weight=>$weightname)
                                                            <option value="{{$weight}}" @if(isset($filters['order_weight']) && $filters['order_weight'] == $weight) selected @endif >{{$weightname}}</option>
                                                        @endforeach                                                        
                                                    </select>
                                                </div>
                                            </div>
                                            <div class="col-sm-12 mb-3">
                                                <label for="ndr_reason" class="form-label">NDR Reason</label>
                                                <input type="text" id="ndr_reason_filter" name="ndr_reason" class="form-control" value="{{ $filters['ndr_reason'] ?? '' }}" placeholder="Reason contains">
                                            </div>
                                            <div class="col-sm-12 mb-3">
                                                <label for="reattempt_count" class="form-label">Minimum Reattempt Count</label>
                                                <select class="form-select" name="reattempt_count">
                                                    <option value="">Any</option>
                                                    @foreach([1, 2, 3] as $count)
                                                        <option value="{{ $count }}" @if(($filters['reattempt_count'] ?? '') == $count) selected @endif>{{ $count }}+</option>
                                                    @endforeach
                                                </select>
                                            </div>
                                            <div class="col-sm-12 mb-3">
                                                <label for="last_action_status" class="form-label">Last Action Status</label>
                                                <select class="form-select" name="last_action_status">
                                                    <option value="">Any</option>
                                                    <option value="REATTEMPT_REQUESTED" @if(($filters['last_action_status'] ?? '') == 'REATTEMPT_REQUESTED') selected @endif>Reattempt Requested</option>
                                                    <option value="RTO_REQUESTED" @if(($filters['last_action_status'] ?? '') == 'RTO_REQUESTED') selected @endif>RTO Requested</option>
                                                </select>
                                            </div>
                                            <div class="col-sm-12 mb-3">
                                                <label for="action_state" class="form-label">Action State</label>
                                                <select class="form-select" name="action_state">
                                                    <option value="">Any</option>
                                                    <option value="pending" @if(($filters['action_state'] ?? '') == 'pending') selected @endif>Action Pending</option>
                                                    <option value="taken" @if(($filters['action_state'] ?? '') == 'taken') selected @endif>Action Taken</option>
                                                </select>
                                            </div>
                                            <div class="col-sm-12 mb-3">
                                                <label for="ndr_supported" class="form-label">Courier Supports NDR Action</label>
                                                <select class="form-select" name="ndr_supported">
                                                    <option value="">Any</option>
                                                    <option value="yes" @if(($filters['ndr_supported'] ?? '') == 'yes') selected @endif>Yes</option>
                                                    <option value="no" @if(($filters['ndr_supported'] ?? '') == 'no') selected @endif>No</option>
                                                </select>
                                            </div>
                                            <div class="col-sm-12 mb-3">
                                                <label for="ndr_age" class="form-label">NDR Age</label>
                                                <select class="form-select" name="ndr_age">
                                                    <option value="">Any</option>
                                                    <option value="today" @if(($filters['ndr_age'] ?? '') == 'today') selected @endif>Today</option>
                                                    <option value="1" @if(($filters['ndr_age'] ?? '') == '1') selected @endif>1 day old</option>
                                                    <option value="2" @if(($filters['ndr_age'] ?? '') == '2') selected @endif>2+ days old</option>
                                                    <option value="critical" @if(($filters['ndr_age'] ?? '') == 'critical') selected @endif>Critical</option>
                                                </select>
                                            </div>
                                        </div>  
                                        <input type="hidden" name="select_all" value="false" id="selectAllInput">                     
                                    </form>
                                    </div>
                                    <div class="offcanvas-footer">
                                            <div class="col">
                                                <div class="d-grid">
                                                    <button type="submit" id="filter_buttonxx" class="btn btn-primary">Apply Filter</button>
                                                </div>
                                            </div>
                                        </div> 
                           
                               
                            </div>
                            <!-- End Product Filter Modal -->                                                       
                            <!-- End Offcanvas -->
                        </div>
                        <div class="d-grid d-sm-flex gap-2">
                            <!-- Datatable Info -->
                            <div id="datatableWithCheckboxSelectCounterInfo" class="align-content-center me-2" style="display: none;">
                                <span id="datatableWithCheckboxSelectCounter">0</span> Selected
                            </div>
                            <div id="datatableWithCheckboxSelectAllCounterInfo" class="align-content-center me-2" data-total-orders="{{ $counts[$tab] ?? '0' }}" style="display: none;">
                                Click here to select all <span id="datatableWithCheckboxSelectAllCounter">0</span> 
                            </div>                           
                            
                            <meta name="csrf-token" content="{{ csrf_token() }}">
                            <button type="button" class="btn btn-white btn-sm" id="downloadCSVButton" onclick="downloadCSV()">
                                <i class="bi bi-download"></i>
                            </button>
                            <!-- <button type="button" class="btn btn-white btn-sm" id="bulkNdrActionButton" data-bs-toggle="offcanvas" data-bs-target="#BulkNdrModal">
                                Bulk NDR
                            </button>
                            <button type="button" class="btn btn-white btn-sm whatsapp_address_confirmation" id="whatsapp_address_confirmation">
                                WhatsApp Follow-up
                            </button> -->
                            

                            <!-- End Dropdown -->
                        </div>
                    </div>
                   
                    @if($orders->isEmpty())
                    <div class="d-flex justify-content-center align-items-center">
                        <p class="text-center my-5">No data Found</p>
                    </div>
                    @else
                    <!-- Table -->
                    <table class="table table-lg table-borderless table-thead-bordered table-nowrap table-align-middle card-table">
                        <thead class="thead-light">
                            <tr>                                
                                <th class="table-column-pe-0">
                                    <div class="form-check">
                                        <input type="checkbox" class="form-check-input" id="datatableWithCheckboxSelectAll">
                                        <label class="form-check-label" for="datatableWithCheckboxSelectAll"></label>
                                    </div>
                                </th>
                                <th class="table-column-ps-0">{{__('message.orders.order_details')}}</th>
                               <th>Customer Shipping Address</th>  
                               <th>Payment</th>                                 
                                <th>Tracking</th>  
                                <th>Delivery Attempt Details</th>                          
                                <th>{{__('message.action')}}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($orders as $order)
                            @php
                                $ndrHistories = $orderNdrHistories[$order->id] ?? collect();
                                $latestNdr = $ndrHistories->first();
                                $reattemptCount = $ndrHistories->where('status', 'REATTEMPT_REQUESTED')->count();
                                $latestActionLabel = $latestNdr ? str_replace('_', ' ', ucfirst(strtolower($latestNdr->status ?? $latestNdr->action ?? ''))) : 'No action yet';
                                $lastReason = ($latestNdr && $latestNdr->ndr_reason) ? $latestNdr->ndr_reason : ($latestNdr->remarks??'N/A');
                                $latestDate = $latestNdr && $latestNdr->created_at ? \Carbon\Carbon::parse($latestNdr->created_at)->format('d M Y | h:i A') : null;
                                $preferredDate = $latestNdr && $latestNdr->preferred_delivery_date ? \Carbon\Carbon::parse($latestNdr->preferred_delivery_date)->format('d M Y') : null;
                                $courierCode = strtolower($order->courier_code ?? '');
                                $courierActions = $ndr_action_config[$courierCode] ?? [];
                                $supportedSubmitMethods = $ndr_submit_methods[$courierCode] ?? [];
                                $allowedSubmitActions = array_values(array_intersect(['reattempt', 'rto'], $courierActions, $supportedSubmitMethods));
                                $isNdrCourier = in_array($courierCode, $ndr_couriers ?? []);
                                $ndrSince = $latestNdr && $latestNdr->created_at ? $latestNdr->created_at : $order->current_status_date;
                                $ndrAgeDays = $ndrSince ? (int) floor(\Carbon\Carbon::parse($ndrSince)->diffInDays(now())) : null;
                                $urgencyClass = $ndrAgeDays === null ? 'bg-soft-secondary text-secondary' : ($ndrAgeDays >= 3 ? 'bg-soft-danger text-danger' : ($ndrAgeDays >= 2 ? 'bg-soft-danger text-danger' : ($ndrAgeDays >= 1 ? 'bg-soft-warning text-warning' : 'bg-soft-success text-success')));
                                $urgencyLabel = $ndrAgeDays === null ? 'Age N/A' : ($ndrAgeDays >= 3 ? 'Critical' : ($ndrAgeDays == 0 ? 'Today' : $ndrAgeDays.' day'.($ndrAgeDays == 1 ? '' : 's').' old'));
                                $reasonText = strtolower($lastReason);
                                $suggestedAction = 'Reattempt delivery';
                                $suggestedNote = 'Confirm delivery preference before submitting the request.';
                                if (str_contains($reasonText, 'address') || str_contains($reasonText, 'adi')) {
                                    $suggestedAction = 'Update address and reattempt';
                                    $suggestedNote = 'Check address, landmark, and pincode with buyer.';
                                } elseif (str_contains($reasonText, 'contact') || str_contains($reasonText, 'phone') || str_contains($reasonText, 'cna')) {
                                    $suggestedAction = 'Confirm phone and reattempt';
                                    $suggestedNote = 'Call or message buyer before reattempt.';
                                } elseif (str_contains($reasonText, 'refus') || str_contains($reasonText, 'cancel')) {
                                    $suggestedAction = 'Confirm buyer intent';
                                    $suggestedNote = 'Use RTO only after buyer confirmation.';
                                } elseif (str_contains($reasonText, 'cod') || str_contains($reasonText, 'cash')) {
                                    $suggestedAction = 'Confirm COD readiness';
                                    $suggestedNote = 'Ask buyer for preferred date when cash is available.';
                                }
                                $actionSubmittedToday = $ndrHistories->contains(function ($history) {
                                    return $history->created_at
                                        && \Carbon\Carbon::parse($history->created_at)->isToday()
                                        && in_array($history->status, ['REATTEMPT_REQUESTED', 'RTO_REQUESTED']);
                                });
                                $isTerminalNdr = in_array($order->current_status, ['DEL', 'RTO', 'RTOD']);
                                $maxReattemptReached = $reattemptCount >= 3;
                                $canTakeNdrAction = $isNdrCourier && !$isTerminalNdr && !$maxReattemptReached && !$actionSubmittedToday && !empty($allowedSubmitActions);
                                $disabledReason = '';
                                if (!$isNdrCourier) {
                                    $disabledReason = 'Courier does not support NDR action';
                                } elseif ($isTerminalNdr) {
                                    $disabledReason = '';
                                } elseif ($maxReattemptReached) {
                                    $disabledReason = 'Maximum reattempt limit reached';
                                } elseif ($actionSubmittedToday) {
                                    $disabledReason = 'Action already submitted today';
                                } elseif (empty($allowedSubmitActions)) {
                                    $disabledReason = 'No submit action enabled for this courier';
                                }
                                $buyerPhone = preg_replace('/\D+/', '', $order->s_phone ?? '');
                                $buyerMessage = 'Hi '.$order->fullname.', your shipment '.$order->tracking_id.' could not be delivered due to '.$lastReason.'. Please confirm your availability/address for delivery.';
                            @endphp
                            <tr class="order-row">                                
                                    <td class="table-column-pe-0">
                                        <div class="form-check">
                                            <input type="checkbox" class="form-check-input rowCheckbox" id="rowCheckbox_{{ $order->id }}" value="{{ $order->id }}">
                                            <label class="form-check-label" for="rowCheckbox_{{ $order->id }}"></label>
                                        </div>
                                    </td>
                                    <td class="table-column-ps-0">
                                        <div class="d-inline-flex gap-1 order-id-wrapper align-items-center">
                                            <a href="{{ route(panelPrefix().'.order_view', $order->id) }}"
                                            id="{{ $order->vendor_order_number }}"
                                            class="order-id">
                                                {{ $order->vendor_order_number }}
                                            </a>
                                            <a class="js-clipboard copy-icon"
                                            href="javascript:;"
                                            data-bs-toggle="tooltip"
                                            title="Copy Order ID"
                                            data-hs-clipboard-options='{
                                                "type": "tooltip",
                                                "successText": "Copied!",
                                                "contentTarget": "#{{ $order->vendor_order_number }}"
                                            }'>
                                                <i class="bi bi-clipboard"></i>
                                            </a>
                                        </div>
                                         <br>  
                                        <small>{{ \Carbon\Carbon::parse($order->channel_order_date)->format('d M Y H:i:s') }}</small>                                       
                                        <br>
                                        @if($order->order_tags)
                                            @php
                                                $tags = array_values(array_filter(array_map('trim', explode(',', $order->order_tags))));
                                                $visibleTags = array_slice($tags, 0, 2);
                                                $hiddenTags = array_slice($tags, 2);
                                            @endphp

                                            {{-- Show first 2 tags --}}
                                            @foreach($visibleTags as $tag)
                                                <span class="badge bg-soft-info text-info rounded-pill">{{ $tag }}</span>
                                            @endforeach

                                            {{-- Tooltip for remaining tags --}}
                                            @if(count($hiddenTags) > 0)
                                                <span
                                                    class="badge bg-soft-info text-info rounded-pill"
                                                    data-bs-toggle="tooltip"
                                                    data-bs-placement="top"
                                                    title="{{ implode(', ', $hiddenTags) }}">
                                                    +{{ count($hiddenTags) }} more
                                                </span>
                                            @endif
                                            <br>
                                        @endif
                                        @if(!is_null($order->cod_confirm))
                                            @if($order->cod_confirm == 0)
                                                <small><i class="bi bi-whatsapp text-info"><b> Order Not Yet Confirmed</b></i></small>
                                            @elseif($order->cod_confirm == 1)
                                                <small><i class="bi bi-whatsapp text-success"><b> Order Confirmed</b></i></small>
                                            @elseif($order->cod_confirm == 2)
                                                <small><i class="bi bi-whatsapp text-danger"><b> Order Cancelled</b></i></small>
                                            @elseif($order->cod_confirm == 3)
                                                <small><i class="bi bi-whatsapp text-danger"><b> Order Confirmation Failed</b></i></small>
                                            @endif
                                        @endif
                                        @if(!is_null($order->address_confirm))
                                            @if($order->address_confirm == 0)
                                                <small><i class="bi bi-whatsapp text-info"><b> Address Not Yet Confirmed</b></i></small>
                                            @elseif($order->address_confirm == 1)
                                                <small><i class="bi bi-whatsapp text-success"><b> Address Confirmed</b></i></small>
                                            @elseif($order->address_confirm == 2)
                                                <small><i class="bi bi-whatsapp text-success"><b> Address Updated</b></i></small>
                                            @elseif($order->address_confirm == 3)
                                                <small><i class="bi bi-whatsapp text-danger"><b> Address Confirmation Failed</b></i></small>
                                            @endif
                                        @endif
                                        @if(!is_null($order->cod_confirm) or !is_null($order->address_confirm))
                                            <br>
                                        @endif 

                                        @php
                                            $rto_recomendation = $vas['rto']??0;
                                        @endphp 
                                        @if($rto_recomendation && $order->risk_score)
                                            @php

                                            $riskColorClass = [
                                                'LOW' => 'bg-soft-success text-success',
                                                'MEDIUM' => 'bg-soft-warning text-warning',
                                                'HIGH' => 'bg-soft-warning text-danger',
                                                'CRITICAL' => 'bg-soft-danger text-danger',
                                            ];

                                            $riskStyle = [
                                                'LOW' => 'bg-success',
                                                'MEDIUM' => 'bg-warning',
                                                'HIGH' => 'bg-danger',
                                                'CRITICAL' => 'bg-danger',
                                            ];

                                            $factors = json_decode($order->factors, true) ?? [];

                                            $courierName = $all_couriers[$order->recommended_courier_id]['courier_title'] ?? 'N/A';

                                            $html = '
                                            <div class="text-start">

                                                <div><strong>Risk Level:</strong>'.ucfirst(strtolower($order->risk_level)).'</div>

                                                <div><strong>Risk Score:</strong>'.$order->risk_score.'% </div>

                                                <div><strong>Recommend Courier:</strong>'.$courierName.'</div>

                                                <div><strong>RTO Factors:</strong></div>
                                                <div>';
                                               $allowedFactors = [
                                                    'courier_rto_rate',
                                                    'pincode_rto_rate',
                                                    'courier_delivery_rate',
                                                ];

                                                foreach ($factors as $key => $value) {

                                                    if (!in_array($key, $allowedFactors, true)) {
                                                        continue;
                                                    }

                                                    $html .= '<div><strong>' . ucwords(str_replace('_', ' ', $key)) . ':</strong>' . (is_array($value) ? json_encode($value) : $value) . '%'.'</div>';
                                                }

                                            $html .= '</div>

                                                <hr class="my-1">

                                                <div><strong>Recommendation:</strong>'.$order->recommended_action.'</div>

                                                <hr class="my-1">

                                                <div><strong>Address Quality:</strong>'.$order->address_quality.'</div>

                                                <div><strong>Delivery Probability:</strong>'.$order->delivery_probability.'% </div>

                                                <div><strong>Grade:</strong>'.$order->grade.'</div>

                                                <div><strong>Address Score:</strong>'.$order->address_score.'%</div>

                                            </div>';

                                            @endphp

                                            <span class="badge {{ $riskColorClass[$order->risk_level] ?? 'bg-secondary' }} rounded-pill"
                                                data-bs-toggle="tooltip"
                                                data-bs-placement="top"
                                                data-bs-html="true"
                                                data-bs-custom-class="address-risk-tooltip"
                                                data-bs-title="{{ $html }}">

                                                <span class="legend-indicator {{ $riskStyle[$order->risk_level] ?? 'bg-secondary' }}"></span>

                                                {{ ucfirst(strtolower($order->risk_level)) }} Risk
                                            </span>

                                            <br>
                                        @endif
                                        @if($order->brand_logo)                                           
                                        <img src="{{ asset(env('PUBLIC_ASSETS') . '/images/channels/logos/' . $order->brand_logo) }}" style="width:50px;">
                                        @else
                                        <img src="{{ asset(env('PUBLIC_ASSETS') . '/images/channels/'. $order->channel_code.'.png') }}" style="width:50px;">
                                        @endif
                                    </td>
                                   <td>
                                        {{$order->fullname}}, {{$order->s_phone}}<br>
                                        {{$order->s_complete_address}},{{$order->s_city}}, 
                                        {{$order->s_state_code}} - {{$order->s_zipcode}}<br>                                            
                                    </td>
                                    <td>
                                        {{ getCurrencySymbol($order->currency_code) }}{{$order->order_total}}<br>
                                        @if(strtolower($order->payment_mode)=='cod')
                                            <span class="badge bg-primary rounded-pill">COD</span>
                                        @else 
                                            <span class="badge bg-success rounded-pill">Prepaid</span> 
                                        @endif
                                        @if(strtolower($order->financial_status)=='partially_paid')
                                            <span class="badge bg-danger rounded-pill">Partialy Paid</span> 
                                        @endif
                                    </td>                                   
                                    <td>
                                        @if(isset($order->courier_id))
                                           {{ ( $order->agrigation_coutier_name !=null && $order->courier_title != $order->agrigation_coutier_name) ? $order->courier_title . ' - ' . $order->agrigation_coutier_name : $order->courier_title }}</br>
                                            @if(isset($manageTracking->website_domain))
                                                @php
                                                    $trackingDomId = 'tracking-' . $order->id;
                                                @endphp
                                                <div class="d-inline-flex gap-1 order-id-wrapper align-items-center">
                                                    <a href="{{ route('track_details', [$manageTracking->website_domain, $order->tracking_id]) }}"
                                                    target="_blank"
                                                    id="{{ $trackingDomId }}"
                                                    class="order-id">
                                                        {{ $order->tracking_id ?? 'N/A' }}
                                                    </a>
                                                    <a class="js-clipboard copy-icon"
                                                    href="javascript:;"
                                                    data-bs-toggle="tooltip"
                                                    title="Copy Tracking ID"
                                                    data-hs-clipboard-options='{
                                                        "type": "tooltip",
                                                        "successText": "Copied!",
                                                        "contentTarget": "#{{ $trackingDomId }}"
                                                    }'>
                                                        <i class="bi bi-clipboard"></i>
                                                    </a>
                                                </div>
                                            @else
                                                {{$order->tracking_id??'N/A'}}
                                            @endif
                                            </br>
                                            @if(isset($shipment_statuses[$order->current_status]))
                                                <span class="badge {{$shipment_statuses[$order->current_status]['status_colour']}} rounded-pill">{{$shipment_statuses[$order->current_status]['name']}}</span>
                                            @endif
                                            <br><small>
                                            Last update received {{ (int) \Carbon\Carbon::parse($order->updated_at)->diffInDays(now()) }} days ago
                                            @if (in_array(request()->ip(), $allowedIps) || $ip == 1)                                                
                                                <span><i class="bi bi-arrow-repeat refreshStutusBtn" courier_id="{{$order->courier_id}}" tracking_id="{{$order->tracking_id}}"></i></span>
                                            @endif
                                        @else 
                                            N/A 
                                        @endif
                                    </td> 
                                    <td>
                                        <span class="badge bg-soft-info text-info rounded-pill mb-2">{{ $reattemptCount }} Request{{ $reattemptCount == 1 ? '' : 's' }}</span>
                                        <span class="badge {{ $urgencyClass }} rounded-pill mb-2">{{ $urgencyLabel }}</span><br>
                                        <small>
                                            <b>Seller Action: </b>
                                            <i>{{ $latestActionLabel }}</i><br>
                                            @if($latestDate)
                                                <b>Action Date: </b>
                                                <i>{{ $latestDate }}</i><br>
                                            @endif
                                            @if($preferredDate)
                                                <b>Preferred Delivery: </b>
                                                <i>{{ $preferredDate }}</i><br>
                                            @endif
                                            <!-- <b>Last Undelivered Reason:</b>
                                            <i>{{ $lastReason }}</i><br> -->
                                            @if($tab=='UND' || $order->current_status !='DEL')
                                            <b>Suggestion:</b>
                                            <i>{{ $suggestedAction }}</i>
                                            @endif
                                        </small>
                                    </td>    
                                    <td>
                                        <div class="btn-group" role="group" aria-label="Basic example">
                                            <button type="button" class="btn btn-light me-1 mb-1 btn-sm ndr-history-btn" data-bs-toggle="offcanvas" data-bs-target="#NdrHistoryModal" data-history-template="ndr-history-template-{{ $order->id }}">History</button>
                                            @if($canTakeNdrAction)
                                                <button type="button" class="btn btn-secondary me-1 mb-1" data-bs-toggle="offcanvas" data-bs-target="#NdrModal" data-order-id="{{ $order->id }}" data-order-number="{{ $order->vendor_order_number }}" data-courier-name="{{ $order->courier_title }}" data-tracking-id="{{ $order->tracking_id }}" data-customer-phone="{{ $order->s_phone }}" data-customer-address="{{ $order->s_complete_address }}, {{ $order->s_city }}, {{ $order->s_state_code }} - {{ $order->s_zipcode }}" data-latest-action="{{ $latestActionLabel }}" data-last-reason="{{ $lastReason }}" data-suggested-action="{{ $suggestedAction }}" data-suggested-note="{{ $suggestedNote }}" data-attempt-count="{{ $reattemptCount }}" data-actions='@json($allowedSubmitActions)' data-features='@json($courierActions)' aria-controls="NdrModal">Action</button>
                                            @elseif($isNdrCourier)
                                                <button type="button" class="btn btn-white btn-sm" disabled>{{ $disabledReason }}</button>
                                            @endif
                                        </div>
                                        <div class="d-flex gap-1 mt-2">
                                            @if($buyerPhone)
                                                <a class="btn btn-white btn-xs" href="tel:{{ $buyerPhone }}"><i class="bi bi-telephone-fill text-primary"></i></a>
                                                <a class="btn btn-white btn-xs" target="_blank" href="https://wa.me/{{ $buyerPhone }}?text={{ urlencode($buyerMessage) }}"><i class="bi bi-whatsapp text-success"></i></a>
                                            @endif                                            
                                        </div>
                                        <template id="ndr-history-template-{{ $order->id }}">
                                            <div class="mb-4">
                                                <h6 class="mb-1">{{ $order->vendor_order_number }}</h6>
                                                <span class="text-muted small">{{ $order->tracking_id ?? 'N/A' }}</span>
                                            </div>
                                            <div class="border-start ps-3 pb-4">
                                                <div class="d-flex align-items-center justify-content-between gap-2">
                                                    <span class="badge bg-soft-warning text-warning rounded-pill">Courier NDR Received</span>
                                                    <small class="text-muted">{{ $order->current_status_date ? \Carbon\Carbon::parse($order->current_status_date)->format('d M Y h:i A') : 'N/A' }}</small>
                                                </div>
                                                <div class="mt-2 small">
                                                    <b>Status:</b> {{ $shipment_statuses[$order->current_status]['name'] ?? $order->current_status ?? 'N/A' }}<br>
                                                    <b>Reason:</b> {{ $lastReason }}
                                                </div>
                                            </div>
                                            @forelse($ndrHistories as $history)
                                                <div class="border-start ps-3 pb-4">
                                                    <div class="d-flex align-items-center justify-content-between gap-2">
                                                        <span class="badge {{ ($history->status ?? '') === 'RTO_REQUESTED' ? 'bg-soft-danger text-danger' : 'bg-soft-primary text-primary' }} rounded-pill">
                                                            Seller {{ str_replace('_', ' ', $history->status ?? 'NDR') }}
                                                        </span>
                                                        <small class="text-muted">{{ $history->created_at ? \Carbon\Carbon::parse($history->created_at)->format('d M Y h:i A') : 'N/A' }}</small>
                                                    </div>
                                                    <div class="mt-2 small">
                                                        <b>Reason:</b> {{ $history->ndr_reason ?: 'N/A' }}<br>
                                                        @if($history->preferred_delivery_date)
                                                            <b>Preferred Date:</b> {{ \Carbon\Carbon::parse($history->preferred_delivery_date)->format('d M Y') }}<br>
                                                        @endif
                                                        @if($history->phone)
                                                            <b>Phone:</b> {{ $history->phone }}<br>
                                                        @endif
                                                        @if($history->address)
                                                            <b>Address:</b> {{ $history->address }}<br>
                                                        @endif
                                                        @if($history->remarks)
                                                            <b>Remarks:</b> {{ $history->remarks }}
                                                        @endif
                                                        @if($history->ndr_api_response)
                                                            <br><b>Courier API:</b> Response captured
                                                        @endif
                                                    </div>
                                                </div>
                                            @empty
                                                <div class="text-center py-5">
                                                    <i class="bi bi-clock-history display-6 text-muted"></i>
                                                    <p class="mt-3 mb-0">No NDR action history found for this order.</p>
                                                </div>
                                            @endforelse
                                        </template>
                                    </td>                                                           
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                    @endif
                    <!-- End Table -->
            </div>



            <div class="offcanvas offcanvas-end" tabindex="-1" id="NdrModal" aria-labelledby="offcanvasRightLabel">
            <div class="offcanvas-header">
                <div>
                    <h5 id="offcanvasRightLabel" class="mb-0">Action</h5>

                </div>
                <button type="button" class="btn-close" data-bs-dismiss="offcanvas" aria-label="Close"></button>
            </div>
            <div class="offcanvas-body">
                <form action="{{ route('seller.ndr_reattempt') }}" method="POST">
                @csrf

                <div class="modal-body">

                    <!-- Hidden Shipment ID -->
                    <input type="hidden" name="order_id" id="ndr_order_id">
                    <input type="hidden" name="ndr_reason" id="ndr_reason">
                    <div class="row g-3">
                        <div class="ccol-sm-12 mb-3">
                            <div class="d-flex flex-wrap gap-2 mb-2">
                                <span class="badge bg-soft-secondary text-secondary rounded-pill" id="ndr_order_number"></span>                                
                                <span class="badge bg-soft-secondary text-secondary rounded-pill" id="ndr_courier_name"></span>
                                <span class="badge bg-soft-secondary text-secondary rounded-pill" id="ndr_tracking_id"></span>
                            </div>
                            <span class="badge bg-soft-info text-info rounded-pill mb-2"><span id="ndr_attempt_count">0</span> requests</span><br>
                            <b>Latest Action: </b>
                            <i id="ndr_latest_action">No action yet</i><br>
                            <b>Last Undelivered Reason:</b>
                            <i id="ndr_last_reason">N/A</i>
                        </div>                  

                        <div class="col-sm-12 mb-3">
                            <div class="alert alert-soft-primary mb-0" role="alert">
                                <b>Suggested next step:</b>
                                <span id="ndr_suggested_action">Reattempt delivery</span><br>
                                <small id="ndr_suggested_note">Confirm delivery preference before submitting the request.</small>
                            </div>
                        </div>

                        <!-- Action -->
                        <div class="ccol-sm-12 mb-3">
                            <label class="form-label">Choose Action</label>
                            <select name="action" id="ndr_action" class="form-select" required>
                            </select>
                        </div>

                        
                        <!-- Updated Phone -->
                        <div class="col-sm-12 mb-3" id="ndr_preferred_date_group">
                            <label class="form-label">Selected preferred date for next delivery</label>
                            <!-- Preferred Reattempt Date -->
                            <!-- Flatpickr -->
                            <input type="text" name="preferred_date" id="ndr_preferred_date" class="js-flatpickr form-control flatpickr-custom" placeholder="Select dates" required
                                data-hs-flatpickr-options='{
                                    "dateFormat": "d/m/Y"
                                }'>
                            <!-- End Flatpickr -->    
                        </div>
                        <div class="col-sm-12 mb-3" id="ndr_phone_group">
                            <label class="form-label">Alternate phone</label>
                            <input type="text" name="phone" id="ndr_phone" class="form-control" placeholder="Customer phone number" minlength="10" maxlength="10">
                        </div>
                        <div class="col-sm-12 mb-3" id="ndr_address_group">
                            <label class="form-label">Delivery address instruction</label>
                            <textarea name="address" id="ndr_address" class="form-control" rows="3" placeholder="Address or delivery instruction"></textarea>
                        </div>
                        <!-- Remarks -->
                        <div class="col-sm-12 mb-3" id="ndr_remarks_group">
                            <label class="form-label">Remarks for internal use</label>
                            <textarea
                                name="remarks"
                                class="form-control"
                                rows="5"
                                placeholder="Internal remarks for this NDR reattempt request"
                            ></textarea>
                        </div>
                         <div class="col-sm-12">
                             <div class="d-grid">
                                 <button type="submit" class="btn btn-primary btn-sm w-100">Submit</button>
                             </div>
                         </div>
                    </div>
                </div>


            </form>
        </div>
        </div>

        <div class="offcanvas offcanvas-end" tabindex="-1" id="BulkNdrModal" aria-labelledby="BulkNdrModalLabel">
            <div class="offcanvas-header">
                <h5 id="BulkNdrModalLabel">Bulk NDR Action</h5>
                <button type="button" class="btn-close" data-bs-dismiss="offcanvas" aria-label="Close"></button>
            </div>
            <div class="offcanvas-body">
                <form action="{{ route('seller.ndr_bulk_action') }}" method="POST" id="bulk_ndr_form">
                    @csrf
                    <div id="bulk_ndr_order_inputs"></div>
                    <div class="mb-3">
                        <span class="badge bg-soft-info text-info rounded-pill"><span id="bulk_ndr_count">0</span> selected</span>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Choose Action</label>
                        <select name="action" class="form-select" required>
                            <option value="reattempt">Reattempt Delivery</option>
                            <option value="rto">Return to Origin (RTO)</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Preferred date</label>
                        <input type="text" name="preferred_date" class="js-flatpickr form-control flatpickr-custom" placeholder="Select date"
                            data-hs-flatpickr-options='{
                                "dateFormat": "d/m/Y"
                            }'>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Remarks</label>
                        <textarea name="remarks" class="form-control" rows="4" placeholder="Bulk NDR remarks"></textarea>
                    </div>
                    <button type="submit" class="btn btn-primary btn-sm w-100">Submit Bulk Action</button>
                </form>
            </div>
        </div>

        <div class="offcanvas offcanvas-end" tabindex="-1" id="NdrHistoryModal" aria-labelledby="NdrHistoryModalLabel">
            <div class="offcanvas-header">
                <h5 id="NdrHistoryModalLabel">History</h5>
                <button type="button" class="btn-close" data-bs-dismiss="offcanvas" aria-label="Close"></button>
            </div>
            <div class="offcanvas-body" id="ndr_history_content">
                <div class="text-center py-5">
                    <i class="bi bi-clock-history display-6 text-muted"></i>
                    <p class="mt-3 mb-0">Select an order to view NDR history.</p>
                </div>
            </div>
        </div>
                    

            <!-- End Card -->          
            <div class="card-footer">
                <div class="pm-pagination fw-semibold">{{ $orders->links('pagination::bootstrap-5') }}</div>
            </div>

        <!-- Go to -->
        <a class="js-go-to go-to position-fixed" href="javascript:;" style="visibility: hidden; right: 2rem; bottom: 2rem;"
        data-hs-go-to-options='{
            "offsetTop": 700,
            "position": {
            "init": {
                "right": 32
            },
            "show": {
                "bottom": 32
            },
            "hide": {
                "bottom": -32
            }
            }
        }'>
        <i class="bi-chevron-up"></i>
        </a>
        <!-- End Go to -->
      </div>
    </x-slot>
</x-layout>
<script>
document.addEventListener('DOMContentLoaded', function () {
    const ndrModal = document.getElementById('NdrModal');
    const ndrAction = document.getElementById('ndr_action');
    const preferredDate = document.getElementById('ndr_preferred_date');
    const actionLabels = {
        reattempt: 'Reattempt Delivery',
        rto: 'Return to Origin (RTO)'
    };

    function toggleActionFields(features = []) {
        if (!ndrAction || !preferredDate) return;

        const isReattempt = ndrAction.value === 'reattempt';
        const needsPreferredDate = isReattempt && features.includes('preferred_date');
        const needsPhone = features.includes('update_phone');
        const needsAddress = features.includes('update_address');
        const needsRemarks = features.includes('remarks_required');

        preferredDate.required = needsPreferredDate;
        document.getElementById('ndr_preferred_date_group').style.display = needsPreferredDate ? '' : 'none';
        document.getElementById('ndr_phone_group').style.display = needsPhone ? '' : 'none';
        document.getElementById('ndr_address_group').style.display = needsAddress ? '' : 'none';
        document.querySelector('#ndr_remarks_group textarea').required = needsRemarks;
    }

    ndrModal.addEventListener('show.bs.offcanvas', function (event) {
        const button = event.relatedTarget;

        if (!button) return;

        const orderId = button.getAttribute('data-order-id');
        const actions = JSON.parse(button.getAttribute('data-actions') || '["reattempt"]');
        const features = JSON.parse(button.getAttribute('data-features') || '[]');

        document.getElementById('ndr_order_id').value = orderId;
        document.getElementById('ndr_reason').value = button.getAttribute('data-last-reason') || '';
        document.getElementById('ndr_order_number').textContent = button.getAttribute('data-order-number') || '';
        document.getElementById('ndr_courier_name').textContent = button.getAttribute('data-courier-name') || '';
        document.getElementById('ndr_tracking_id').textContent = button.getAttribute('data-tracking-id') || '';
        document.getElementById('ndr_latest_action').textContent = button.getAttribute('data-latest-action') || 'No action yet';
        document.getElementById('ndr_last_reason').textContent = button.getAttribute('data-last-reason') || 'N/A';
        document.getElementById('ndr_suggested_action').textContent = button.getAttribute('data-suggested-action') || 'Reattempt delivery';
        document.getElementById('ndr_suggested_note').textContent = button.getAttribute('data-suggested-note') || 'Confirm delivery preference before submitting the request.';
        document.getElementById('ndr_attempt_count').textContent = button.getAttribute('data-attempt-count') || '0';
        document.getElementById('ndr_phone').value = button.getAttribute('data-customer-phone') || '';
        document.getElementById('ndr_address').value = button.getAttribute('data-customer-address') || '';
        if (ndrAction) {
            ndrAction.innerHTML = '';
            actions.forEach(function (action) {
                const option = document.createElement('option');
                option.value = action;
                option.textContent = actionLabels[action] || action;
                ndrAction.appendChild(option);
            });
            ndrAction.value = actions[0] || 'reattempt';
            ndrAction.dataset.features = JSON.stringify(features);
            toggleActionFields(features);
        }
    });

    if (ndrAction) {
        ndrAction.addEventListener('change', function () {
            toggleActionFields(JSON.parse(ndrAction.dataset.features || '[]'));
        });
        toggleActionFields([]);
    }

    document.querySelectorAll('.ndr-history-btn').forEach(function (button) {
        button.addEventListener('click', function () {
            const template = document.getElementById(button.getAttribute('data-history-template'));
            const target = document.getElementById('ndr_history_content');

            if (template && target) {
                target.innerHTML = template.innerHTML;
            }
        });
    });

    document.querySelectorAll('.copy-ndr-message').forEach(function (button) {
        button.addEventListener('click', function () {
            navigator.clipboard.writeText(button.getAttribute('data-message') || '');
            button.textContent = 'Copied';
            setTimeout(function () {
                button.textContent = 'Copy Message';
            }, 1500);
        });
    });

    const bulkNdrModal = document.getElementById('BulkNdrModal');
    if (bulkNdrModal) {
        bulkNdrModal.addEventListener('show.bs.offcanvas', function (event) {
            const selectedOrders = Array.from(document.querySelectorAll('.rowCheckbox:checked')).map(function (checkbox) {
                return checkbox.value;
            });

            if (selectedOrders.length === 0) {
                event.preventDefault();
                alert('Please select at least one order.');
                return;
            }

            document.getElementById('bulk_ndr_count').textContent = selectedOrders.length;
            document.getElementById('bulk_ndr_order_inputs').innerHTML = selectedOrders.map(function (orderId) {
                return '<input type="hidden" name="order_ids[]" value="' + orderId + '">';
            }).join('');
        });
    }
});
</script>

<script>
    const routes = {
        export_orders:"{{ route(panelPrefix().'.export.orders') }}",
        whatsapp_address_confirmation: "{{ route('whatsapp_address_confirmation')}}"
    };
    const total_orders = {{ $counts[$tab] ?? 0 }};
    const orderFilters = @json($filters);
    const { _token, ...orderFiltersWithoutToken } = orderFilters;
    document.getElementById('filter_buttonxx').addEventListener('click', function(event) {
    document.getElementById('fiter-form').submit(); 
     });   
    
    
    
</script>



<script src="{{ asset(env('PUBLIC_ASSETS') . '/js/pm-order-custom.js') }}"></script>
