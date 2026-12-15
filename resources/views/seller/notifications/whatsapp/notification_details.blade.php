<x-layout>
   <x-slot name="title">WhatsApp Notification History</x-slot>
   <x-slot name="breadcrumbs"> WhatsApp Notification History</x-slot>
   <x-slot name="page_header_title">
      <h1 class="page-header-title">WhatsApp Notification History</h1>
   </x-slot>
   <x-slot name="headerbuttons">
      <div class="col-sm-auto">
            <a href="javascript:history.back()" class="btn btn-light btn-sm">
                <i class="bi bi-chevron-left"></i>{{ __('message.back') }}
            </a>
      </div>
   </x-slot>
   <x-slot name="main">
        @if(session('success'))
        <div class="alert alert-soft-success" role="alert">
            {{ session('success') }}
        </div>
        @endif
        <div class="row">
            <div class="col-lg-9">

                <div class="card">

                    @if($histories->isEmpty())

                        <p class="text-center my-4">
                            No notifications found.
                        </p>

                    @else

                        <div class="card-header">
                            <h4 class="card-header-title">
                                Notifications
                            </h4>
                        </div>
                        
                        <div class="table-responsive datatable-custom">

                            <table
                                id="datatable"
                                class="table table-lg table-borderless table-thead-bordered table-align-middle card-table"
                            >

                                <thead>

                                    <tr>
                                        <th>Order Id</th>
                                        <th>Ref Id</th>
                                        <th>Shipment Status</th>
                                        <th>Status</th>
                                        <th>Sent</th>
                                        <th>Delivered</th>
                                        <th>Read</th>
                                        <th>Failed Reason</th>
                                    </tr>

                                </thead>

                                <tbody>

                                    @foreach($histories as $history)
                                        @php
                                            $templateName = optional($history->template)->template_name;
                                         
                                            $failureReason = json_decode($history->failure_reason);
                                            $failedMessage =
                                                $failureReason->message
                                                ?? $failureReason->error
                                                ?? data_get($failureReason, 'entry.0.changes.0.value.statuses.0.errors.0.message')
                                                ?? $history->failure_reason;

                                        @endphp

                                        
                                        <tr>
                                            <td><a href="{{ route(panelPrefix().'.order_view', $history->order_id) }}">{{ $history->order->vendor_order_number }}</a></td>
                                             <td><a href="{{route(panelPrefix().'.wallet_history') }}?reference_id={{$history->id}}">{{ $history->id }}</a></td>
                                            <td>
                                            {{ ucwords($allStatuses[$templateName] ?? $templateName) }}
                                            </td>
                                            <td>
                                                <span class="badge @if($history->status == 'sent') bg-soft-info text-info @elseif($history->status == 'delivered') bg-soft-success text-success @elseif($history->status == 'read') bg-soft-success text-success @else bg-soft-danger text-danger @endif">
                                                    {{ ucfirst($history->status) }}
                                                </span>
                                            </td>
                                            <td>@if($history->sent_at) <i class="bi bi-check text-success fs-1"></i> @else -- @endif</td>                            
                                            </td>   
                                            <td>@if($history->delivered_at) <i class="bi bi-check text-success fs-1"></i> @else -- @endif</td>
                                            
                                            <td>@if($history->read_at) <i class="bi bi-check text-success fs-1"></i> @else -- @endif</td>
                                            
                                            <td>{{ $failedMessage }}</td>
                                        </tr>

                                    @endforeach

                                </tbody>

                            </table>

                        </div>

                        <div class="card-footer">
                            {{ $histories->links('pagination::bootstrap-5') }}
                        </div>

                    @endif

                </div>

            </div>

        
            <div class="col-lg-3">

                <div class="card">

                    <div class="card-header">
                        <h4 class="card-header-title">
                            Filters
                        </h4>
                    </div>

                    <div class="card-body">

                        <form method="GET">

                            <div class="mb-3">
                                <label class="form-label">Order Number</label>
                                <input type="text"  name="vendor_order_number" class="form-control" placeholder="Enter Order Number" value="{{ request('vendor_order_number') }}">
                            </div>

                            <div class="mb-3">
                                <label class="form-label">Mobile</label>
                                <input type="text" name="mobile" class="form-control" placeholder="Enter Mobile" value="{{ request('mobile') }}" >
                            </div>

                            <div class="mb-3">
                                <label class="form-label">Status </label>

                                <select name="status" class="form-select" >

                                    <option value="">All Status </option>

                                    <option  value="pending" {{ request('status') == 'pending' ? 'selected' : '' }} > Pending  </option>

                                    <option value="processing" {{ request('status') == 'processing' ? 'selected' : '' }} > Processing</option>

                                    <option value="sent" {{ request('status') == 'sent' ? 'selected' : '' }}  > Sent</option>

                                    <option value="delivered" {{ request('status') == 'delivered' ? 'selected' : '' }}> Delivered </option>

                                    <option  value="read" {{ request('status') == 'read' ? 'selected' : '' }} > Read</option>

                                    <option value="failed" {{ request('status') == 'failed' ? 'selected' : '' }}  > Failed </option>

                                </select>

                            </div>

                            <div class="d-grid gap-2">

                                <button type="submit" class="btn btn-primary"
                                > <i class="bi-search me-1"></i> Apply Filters
                                </button>
                                <a   href="{{ url()->current() }}" class="btn btn-white">Reset </a>

                            </div>
                        </form>

                    </div>

                </div>

            </div>

        </div>
     

   </x-slot>
   
</x-layout>
<script src="{{ asset(env('PUBLIC_ASSETS') . '/js/pm-order-custom.js') }}"></script>
