<x-layout>
    <x-slot name="title">
        Template List
    </x-slot>
    <x-slot name="breadcrumbs">
        {{ Breadcrumbs::render('notification_list') }}
    </x-slot>
    <x-slot name="page_header_title">
        <h1 class="page-header-title">
            Manage Template
        </h1>
    </x-slot>
    <x-slot name="headerbuttons">
            <div class="col-sm-auto">
                <a href="javascript:history.back()" class="btn btn-light btn-sm"><i class="bi bi-chevron-left"></i> {{__('message.back')}}</a>
                @if(Request::segment(1)=='superadmin')
                <a class="btn btn-primary btn-sm" href="{{ route('superadmin.whatsapp_template_create') }}"><i class="bi bi-plus-circle me-1"></i>Create Whatsapp Template</a>
                @endif
            </div>
    </x-slot>
    <x-slot name="main">

        @if(session('success'))

            <div
                class="alert alert-soft-success alert-dismissible"
                role="alert"
            >

                {!! session('success') !!}

                <button
                    type="button"
                    class="btn-close"
                    data-bs-dismiss="alert"
                ></button>

            </div>

        @endif


        @if(session('error'))

            <div
                class="alert alert-soft-danger alert-dismissible"
                role="alert"
            >

                {!! session('error') !!}

                <button
                    type="button"
                    class="btn-close"
                    data-bs-dismiss="alert"
                ></button>

            </div>

        @endif


        <div class="card">

            <div class="table-responsive datatable-custom">

                <table
                    id="datatable"
                    class="table table-lg table-borderless table-thead-bordered table-nowrap table-align-middle card-table"
                >

                    <thead class="thead-light">

                        <tr>
                            <th>
                                Template Name
                            </th>
                            <th>
                                Template Code
                            </th>
                            <th class="text-end">
                                Meta Status
                            </th>
                            <th class="text-end">Test Message</th>
                            <th class="text-end"> View</th>
                            <th>Price</th>
                            <th class="text-end">Status</th>
                        </tr>
                    </thead>
                    <tbody>                        
                        @foreach($templates as $template)
                            <tr>
                                <td>{{ ucwords($shiment_statuses->get(optional($template)->template_name) ?? ($order_statuses[optional($template)->template_name] ?? optional($template)->template_name)) }}</td>
                                <td>{{ $template->template_code ?? 'N/A' }}</td>
                                <td class="text-end">{{ $template->provider_status??'N/A' }}</td>
                                <td class="text-end"><button type="button"  class="btn send-test-btn" data-bs-toggle="modal" data-bs-target="#testWhatsappModal" data-status_code="{{ $template->template_name }}"><i class="bi bi-whatsapp text-success"></i> Test</button></td>
                                <td class="text-end"><button  type="button" class="btn btn-white btn-sm preview-template-btn" > <i class="bi bi-eye"></i></button>                                </td>
                                <td>Rs.
                                    {{
                                        number_format(($template->template_name == 'COC' or $template->template_name == 'WAC' or $template->template_name == 'WACT')
                                        ? (optional($template->whatsapp_pricing)->utility_confirmation_price ?? env('WHATSAPP_UTILITY_CONFIRMATION_PRICE'))
                                        : (optional($template->whatsapp_pricing)->utility_price ?? env('WHATSAPP_UTILITY_PRICE')),2)
                                    }}
                                </td>
                                <td class="text-end">
                                    <div class="form-check form-switch d-inline-block">
                                        <input
                                            class="form-check-input template-status-switch"
                                            type="checkbox"
                                            data-id="{{ $template->id }}"
                                            {{ $template->status == '1' ? 'checked' : '' }} >
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
        {{-- MODAL --}}
        <div
            class="modal fade"
            id="templatePreviewModal"
            tabindex="-1"
        >
            <div class="modal-dialog modal-xl modal-dialog-centered">

                <div class="modal-content border-0 shadow-lg">

                    <div class="modal-header border-0">

                        <div>

                            <h4 class="modal-title fw-bold mb-0">
                                Preview
                            </h4>
                        </div>

                        <button
                            type="button"
                            class="btn-close"
                            data-bs-dismiss="modal"
                        ></button>

                    </div>

                    <div class="modal-body p-0">

                        <div class="row g-0">

                            {{-- LEFT SIDE --}}

                            <div class="col-lg-4 border-end">

                                <div
                                    class="list-group list-group-flush preview-template-list"
                                    style="height:650px; overflow-y:auto;"
                                >

                                    @foreach($templates as $template)

                                        <button
                                            type="button"
                                            class="list-group-item list-group-item-action preview-item"
                                            data-message="{{ $template->body }}" data-variables="{{ json_encode($template->variables) }}"
                                        >

                                           {{ ucwords($shiment_statuses->get(optional($template)->template_name) ?? ($order_statuses[optional($template)->template_name] ?? optional($template)->template_name)) }}

                                        </button>

                                    @endforeach

                                </div>

                            </div>


                            {{-- RIGHT SIDE --}}

                            <div class="col-lg-8 bg-light">

                                <div class="d-flex justify-content-center py-4">

                                    <div class="whatsapp-phone">

                                        {{-- HEADER --}}

                                        <div class="whatsapp-header">

                                            <div class="d-flex align-items-center">

                                                <div class="profile-circle me-2"></div>

                                                <div>

                                                    <div class="fw-bold text-white small">
                                                        Parcelmind
                                                    </div>

                                                    <small class="text-white-50">
                                                        online
                                                    </small>

                                                </div>

                                            </div>

                                        </div>


                                        {{-- BODY --}}

                                        <div class="whatsapp-body">

                                            <div class="whatsapp-message-box">

                                                <div
                                                    id="preview-template-message"
                                                    class="whatsapp-message-text"
                                                >

                                                    Click template to preview.

                                                </div>

                                                <div class="text-end mt-2">

                                                    <small class="text-muted">
                                                        14:37
                                                    </small>

                                                </div>

                                            </div>

                                        </div>

                                    </div>

                                </div>

                            </div>

                        </div>

                    </div>

                </div>

            </div>

        </div>
        <!-- Test WhatsApp Message Modal -->

        <div class="modal fade" id="testWhatsappModal" tabindex="-1">
            <div class="modal-dialog">
                <div class="modal-content">

                    <form method="POST" action="{{ route('send_test_message') }}">
                        @csrf

                        <div class="modal-header">
                            <h5 class="modal-title">Send Test WhatsApp Message</h5>

                            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                        </div>

                        <div class="modal-body">

                            <div class="mb-3">
                                <label class="form-label">Mobile Number</label>
                                <input type="hidden" name="status_code" id="status_code">
                                <input type="text" name="mobile" class="form-control" placeholder="Enter 10 digit mobile number" maxlength="10" required>
                            </div>                           

                        </div>

                        <div class="modal-footer">

                            <button type="button" class="btn btn-white" data-bs-dismiss="modal">
                                Close
                            </button>

                            <button type="submit" class="btn btn-primary">
                                <i class="bi bi-whatsapp me-1"></i> Send Message
                            </button>

                        </div>

                    </form>

                </div>
            </div>
        </div>

    </x-slot>

</x-layout>



<style>

.whatsapp-phone {
    width: 320px;
    height: 650px;
    background: #efeae2;
    border-radius: 35px;
    overflow: hidden;
    border: 8px solid #ddd;
    box-shadow: 0 10px 30px rgba(0,0,0,0.15);
}

.whatsapp-header {
    background: #075E54;
    padding: 15px;
}

.profile-circle {
    width: 40px;
    height: 40px;
    border-radius: 50%;
    background: #d9d9d9;
}

.whatsapp-body {
    padding: 20px;
    height: calc(100% - 70px);
    overflow-y: auto;

    background-image:
        radial-gradient(circle at 25px 25px, rgba(0,0,0,.03) 2%, transparent 0%),
        radial-gradient(circle at 75px 75px, rgba(0,0,0,.03) 2%, transparent 0%);

    background-size: 100px 100px;
}

.whatsapp-message-box {
    background: white;
    padding: 14px;
    border-radius: 10px;
    max-width: 90%;
    font-size: 14px;
    line-height: 1.7;
    box-shadow: 0 1px 2px rgba(0,0,0,0.1);
}

.whatsapp-message-text {
    white-space: pre-line;
    word-break: break-word;
}

.preview-item.active {
    background: #e7f1ff !important;
    color: #0d6efd !important;
    border-left: 3px solid #0d6efd;
}

</style>

<script>
$(document).on('click', '.send-test-btn', function () {

    let statusCode = $(this).data('status_code');

    $('#status_code').val(statusCode);

    $('#status_code_text').val(statusCode);
});
</script>

<script>

$(document).on('change', '.template-status-switch', function () {

    let templateId = $(this).data('id');

    let status = $(this).is(':checked')
        ? 1
        : 0;

    $.ajax({

        url: "{{ route('whatsapp_template_update_status') }}",

        type: "POST",

        data: {

            _token: "{{ csrf_token() }}",

            id: templateId,

            status: status
        },

        success: function (response) {

        },

        error: function () {

            alert('Something went wrong');
        }
    });

});



$(document).on(
    'click',
    '.preview-template-btn',
    function () {

        let modal = new bootstrap.Modal(
            document.getElementById('templatePreviewModal')
        );

        modal.show();

        setTimeout(function () {

            $('.preview-item:first').trigger('click');

        }, 200);
    }
);



$(document).on(
    'click',
    '.preview-item',
    function () {

        $('.preview-item').removeClass('active');

        $(this).addClass('active');

        let message = $(this).data('message');
        let variables = $(this).data('variables') ?? [];
        //console.log(message);
        //console.log(variables);
        $.each(variables, function (index, variable) {

            if(variable == 'customer_name') {

                variable = '<b>Jason Roy</b>';

            } else if(variable == 'order_id') {

                variable = '<b>ORD123456</b>';

            } else if(variable == 'amount') {

                variable = '<b>2480</b>';

            } else if(variable == 'store') {

                variable = '<b>Parcelmind</b>';

            } else if(variable == 'regards') {

                variable = '<b>Parcelmind</b>';

            } else if(variable == 'payment_method') {

                variable = '<b>Cash on Delivery</b>';

            } else if(variable == 'shipping_address') {

                variable = '<b>Sector 49 sohana road,gurgaon,HR,122018</b>';

            }else if(variable == 'product_name') {

                variable = '<b>Men T-Shirt</b>';

            }  else if(variable == 'expected_delivery_date') {

                let futureDate = new Date();

                futureDate.setDate(futureDate.getDate() + 3);

                variable = futureDate.toLocaleDateString(
                    'en-IN',
                    {
                        day: '2-digit',
                        month: 'short',
                        year: 'numeric'
                    }
                );
                variable = '<b>Expected delivery:' + variable + '</b>';
            }
           
            
            message = message.replace(
                new RegExp(
                    '\\{\\{' + (index + 1) + '\\}\\}',
                    'g'
                ),
                variable
            );

        });
        

        $('#preview-template-message').html(message);
    }
);

</script>