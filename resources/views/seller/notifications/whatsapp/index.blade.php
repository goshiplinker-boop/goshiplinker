<x-layout>
   <x-slot name="title">WhatsApp Notifications</x-slot>
   <x-slot name="breadcrumbs"> WhatsApp Notifications</x-slot>
   <x-slot name="page_header_title">
      <h1 class="page-header-title">WhatsApp Notifications</h1>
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

                    @if($notifications->isEmpty())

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

                                <thead class="thead-light">
                                    <tr>
                                        <th>Order Number</th>
                                        <th>Mobile</th>
                                        <th>Count</th>
                                        <th class="text-end">
                                            {{ __('message.action') }}
                                        </th>
                                    </tr>
                                </thead>

                                <tbody>

                                    @foreach($notifications as $notification)

                                        <tr>

                                            <td>
                                                <a
                                                    href="{{ route('order_view', $notification->order_id) }}"
                                                    target="_blank"
                                                >
                                                    {{ $notification->vendor_order_number }}
                                                </a>
                                            </td>

                                            <td>
                                                {{ $notification->mobile }}
                                            </td>

                                            <td>
                                                {{ $notification->notification_count }}
                                            </td>

                                            <td class="text-end">

                                               <button  class="btn btn-white btn-sm view-history-btn"  data-id="{{ $notification->order_id }}" > <i class="bi-eye me-1"></i> </button>

                                            </td>

                                        </tr>

                                    @endforeach

                                </tbody>

                            </table>

                        </div>

                        <div class="card-footer">
                            {{ $notifications->links('pagination::bootstrap-5') }}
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
        <div class="modal fade" id="notificationHistoryModal" tabindex="-1">

    <div class="modal-dialog modal-lg modal-dialog-scrollable">

        <div class="modal-content">

            <div class="modal-header">

                <h5 class="modal-title" id="modal-title">
                    WhatsApp Notification History
                </h5>

                <button
                    type="button"
                    class="btn-close"
                    data-bs-dismiss="modal"
                ></button>

            </div>

            <div class="modal-body">

                <div id="notification-history-content">

                    <div class="text-center py-4">
                        Loading...
                    </div>

                </div>

            </div>

        </div>

    </div>

</div>

   </x-slot>
   
</x-layout>
<script src="{{ asset(env('PUBLIC_ASSETS') . '/js/pm-order-custom.js') }}"></script>

<script>

$(document).on(
    'click',
    '.view-history-btn',
    function () {

        let orderId = $(this).data('id');
        let mobile = $(this).closest('tr').find('td:nth-child(2)').text();
        let modal = new bootstrap.Modal(
            document.getElementById('notificationHistoryModal')
        );

        modal.show();
        $('#modal-title').html(`
            WhatsApp Notification History for Mobile ${mobile}
        `);
        $('#notification-history-content').html(`
            <div class="text-center py-4">
                Loading...
            </div>
        `);

        $.ajax({

            url: "{{ route('whatsapp_history',':orderId') }}".replace(':orderId', orderId),

            type: "GET",

            success: function (response) {

                $('#notification-history-content')
                    .html(response);
            },

            error: function (xhr) {

                console.log(xhr);

                $('#notification-history-content').html(`
                    <div class="text-danger text-center py-4">
                        Failed to load history
                    </div>
                `);
            }
        });
    }
);

</script>