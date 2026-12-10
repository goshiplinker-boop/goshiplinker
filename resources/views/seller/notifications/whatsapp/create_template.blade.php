<x-layout>

<x-slot name="title">Create WhatsApp Template</x-slot>

<x-slot name="breadcrumbs">
    Create WhatsApp Template
</x-slot>

<x-slot name="page_header_title">
    <h1 class="page-header-title">Create WhatsApp Template</h1>
</x-slot>
<x-slot name="headerbuttons">
        <div class="col-sm-auto">
            <a href="javascript:history.back()" class="btn btn-light btn-sm"><i class="bi bi-chevron-left"></i> {{__('message.back')}}</a>            
        </div>
</x-slot>
<x-slot name="main">

@if(session('success'))
<div class="alert alert-soft-success alert-dismissible fade show" role="alert">
    {{ session('success') }}
    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
</div>
@endif

@if(session('error'))
<div class="alert alert-soft-danger alert-dismissible fade show" role="alert">
    {{ session('error') }}
    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
</div>
@endif

@if ($errors->any())
<div class="alert alert-danger">
    <ul class="mb-0">
        @foreach ($errors->all() as $error)
        <li>{{ $error }}</li>
        @endforeach
    </ul>
</div>
@endif

<div class="card">

<div class="card-body">

<form method="POST" action="{{ route(panelPrefix().'.whatsapp_template_store') }}" id="templateForm" >

@csrf

<div class="row">

<div class="col-lg-6 mb-3">
<label class="form-label">Seller</label>

<select class="form-select @error('company_id') is-invalid @enderror" id="company_id" name="company_id">

    <option value="0">Superadmin</option>

    @foreach($companies as $company)

    <option value="{{ $company->company_id }}" {{ old('company_id') == $company->company_id ? 'selected' : '' }}>
        {{ $company->display_name ?: $company->business_name }}
    </option>

    @endforeach

</select>

@error('company_id')
<div class="invalid-feedback">{{ $message }}</div>
@enderror

</div>

<div class="col-lg-6 mb-3">

<label class="form-label">Template Name</label>

<select class="form-select @error('template_name') is-invalid @enderror" id="template_name" name="template_name" required>

    <option value="">Select Template</option>

    @foreach($order_statuses as $key => $order_status)

    <option value="{{ $key }}" {{ old('template_name') == $key ? 'selected' : '' }}>
        {{ $order_status }}
    </option>

    @endforeach

</select>

@error('template_name')
<div class="invalid-feedback">{{ $message }}</div>
@enderror

</div>

<div class="col-lg-6 mb-3">

<label class="form-label">Template Code</label>

<input type="text" name="template_code" class="form-control @error('template_code') is-invalid @enderror" value="{{ old('template_code') }}" required>

@error('template_code')
<div class="invalid-feedback">{{ $message }}</div>
@enderror

</div>

<div class="col-lg-6 mb-3">

<label class="form-label">Category</label>

<select name="category" class="form-select @error('category') is-invalid @enderror" required>

<option value="UTILITY" {{ old('category') == 'UTILITY' ? 'selected' : '' }}>UTILITY</option>

<option value="MARKETING" {{ old('category') == 'MARKETING' ? 'selected' : '' }}>MARKETING</option>

<option value="AUTHENTICATION" {{ old('category') == 'AUTHENTICATION' ? 'selected' : '' }}>AUTHENTICATION</option>

</select>

@error('category')
<div class="invalid-feedback">{{ $message }}</div>
@enderror

</div>

<div class="col-lg-6 mb-3">

<label class="form-label">Language</label>

<select name="language" class="form-select @error('language') is-invalid @enderror">

<option value="en" {{ old('language') == 'en' ? 'selected' : '' }}>English</option>

<option value="hi" {{ old('language') == 'hi' ? 'selected' : '' }}>Hindi</option>

</select>

@error('language')
<div class="invalid-feedback">{{ $message }}</div>
@enderror

</div>

<div class="col-lg-6 mb-3">

<label class="form-label">Header Type</label>

<select name="header_type" id="header_type" class="form-select @error('header_type') is-invalid @enderror">

    <option value="NONE" {{ old('header_type') == 'NONE' ? 'selected' : '' }}>No Header</option>

    <option value="TEXT" {{ old('header_type') == 'TEXT' ? 'selected' : '' }}>TEXT</option>

    <option value="IMAGE" {{ old('header_type') == 'IMAGE' ? 'selected' : '' }}>IMAGE</option>

    <option value="VIDEO" {{ old('header_type') == 'VIDEO' ? 'selected' : '' }}>VIDEO</option>

    <option value="FILE" {{ old('header_type') == 'FILE' ? 'selected' : '' }}>FILE</option>
    <option value="LOCATION" {{ old('header_type') == 'LOCATION' ? 'selected' : '' }}>LOCATION</option>

</select>

@error('header_type')
<div class="invalid-feedback">{{ $message }}</div>
@enderror

</div>

<div class="col-lg-12 mb-3 {{ old('header_type') == 'TEXT' ? '' : 'd-none' }}" id="header_text_div">

<label class="form-label">Header Text</label>

<input type="text" name="header_text" class="form-control @error('header_text') is-invalid @enderror" value="{{ old('header_text') }}" placeholder="Enter Header Text">

@error('header_text')
<div class="invalid-feedback">{{ $message }}</div>
@enderror

</div>

<div class="col-lg-12 mb-3 {{ in_array(old('header_type'), ['IMAGE','VIDEO','DOCUMENT']) ? '' : 'd-none' }}" id="media_url_div">

<label class="form-label">Media URL</label>

<input type="text" name="media_url" class="form-control @error('media_url') is-invalid @enderror" value="{{ old('media_url') }}" placeholder="Enter Media URL">

@error('media_url')
<div class="invalid-feedback">{{ $message }}</div>
@enderror

</div>
<div class="col-lg-12 mb-3">
    <label class="form-label">Body</label>
    <div class="quill-custom">
        <div class="js-quill" style="min-height: 200px;"></div>
    </div>
   <input type="hidden" name="body" id="body" placeholder="Hi {{1}}, your order {{2}} shipped">
   <small class="text-muted">Use variables like @{{1}}, @{{2}}</small>
    @error('body')
        <div class="text-danger">{{ $message }}</div>
    @enderror
</div>


<div class="col-lg-12 mb-3">

<label class="form-label">Footer Text</label>

<input type="text" name="footer_text" class="form-control @error('footer_text') is-invalid @enderror" value="{{ old('footer_text') }}">

@error('footer_text')
<div class="invalid-feedback">{{ $message }}</div>
@enderror

</div>

<div class="col-lg-12">

<div class="d-flex justify-content-between mb-3">

<h5>Buttons</h5>

<button type="button" class="btn btn-sm btn-primary" id="addButton">
    Add Button
</button>

</div>

<div id="buttonContainer">

@if(old('buttons'))

@foreach(old('buttons') as $index => $button)

<div class="card p-3 mb-3 button-item">

<div class="row">

<div class="col-lg-4">
<label>Button Type</label>

<select name="buttons[{{ $index }}][type]" class="form-select">

<option value="QUICK_REPLY" {{ $button['type'] == 'QUICK_REPLY' ? 'selected' : '' }}>QUICK_REPLY</option>

<option value="URL" {{ $button['type'] == 'URL' ? 'selected' : '' }}>URL</option>

<option value="PHONE_NUMBER" {{ $button['type'] == 'PHONE_NUMBER' ? 'selected' : '' }}>PHONE_NUMBER</option>

</select>

</div>

<div class="col-lg-4">

<label>Button Text</label>

<input type="text" name="buttons[{{ $index }}][text]" class="form-control" value="{{ $button['text'] ?? '' }}">

</div>

<div class="col-lg-3">

<label>URL / Phone</label>

<input type="text" name="buttons[{{ $index }}][value]" class="form-control" value="{{ $button['value'] ?? '' }}">

</div>

<div class="col-lg-1 d-flex align-items-end">

<button type="button" class="btn btn-danger removeButton">
    X
</button>

</div>

</div>

</div>

@endforeach

@endif

</div>

</div>
<div class="col-lg-12 mb-3">

<label class="form-label">Variables</label>

<input type="text" name="variables" placeholder="customer_name,order_id" required class="form-control @error('variables') is-invalid @enderror" value="{{ old('variables') }}">
<small class="text-muted">Add coma(,) seperated variables</small>
@error('variables')
<div class="invalid-feedback">{{ $message }}</div>
@enderror

</div>

<div class="col-lg-12 mt-4 text-end">

<button type="submit" class="btn btn-success">
    Create Template
</button>

</div>

</div>

</form>
 <!-- VARIABLES -->
        <div class="accordion mt-3" id="accordionExample">
            <div class="accordion-item">
                <div class="accordion-header">
                    <button class="accordion-button collapsed" data-bs-toggle="collapse" data-bs-target="#collapseTwo">
                        MORE VARIABLE
                    </button>
                </div>

                <div id="collapseTwo" class="accordion-collapse collapse">
                    <div class="accordion-body">
                        <table class="table">
                            <tr><td>{customer_name}</td><td>Customer Name</td></tr>
                            <tr><td>{order_id}</td><td>Order ID</td></tr>
                             <tr><td>{tracking_id}</td><td>Tracking Number</td></tr>
                            <tr><td>{tracking_url}</td><td>Tracking Url</td></tr>
                            <tr><td>{amount}</td><td>Order Amount</td></tr>
                            <tr><td>{payment_method}</td><td>Payment Mode</td></tr>
                            <tr><td>{store}</td><td>Store Name</td></tr>
                            <tr><td>{product_name}</td><td>Product Nname</td></tr>
                            <tr><td>{shipping_address}</td><td>Shipping Address</td></tr>
                            <tr><td>{expected_delivery_date}</td><td>Expected Delivery Date</td></tr>
                            <tr><td>{regards}</td><td>Regards</td></tr>
                        </table>
                    </div>
                </div>
            </div>
        </div>
</div>

</div>

</x-slot>

</x-layout>

{{-- Pass initial content --}}
<script src="https://cdn.quilljs.com/1.3.6/quill.min.js"></script>
<script>
    var initialTemplate = @json(old('body', ''));
</script>
<script>
document.addEventListener('DOMContentLoaded', function () {

    const quill = new Quill('.js-quill', {
        theme: 'snow',
        placeholder: 'Hi @{{1}}, your order @{{2}} shipped',
        modules: {
            toolbar: [
                ['bold', 'italic', 'underline', 'strike'],
                ['blockquote', 'code']
            ]
        }
    });

    // Set existing content correctly
    quill.setText(initialTemplate);

    // Save content on submit
    document.getElementById('templateForm').addEventListener('submit', function () {
        document.getElementById('body').value = quill.getText();
    });

});
</script>
<script>

$('#header_type').on('change', function () {

    let type = $(this).val();

    $('#header_text_div').addClass('d-none');
    $('#media_url_div').addClass('d-none');

    if(type == 'TEXT') {
        $('#header_text_div').removeClass('d-none');
    }

    if(type == 'IMAGE' || type == 'VIDEO' || type == 'FILE' || type == 'LOCATION') {
        $('#media_url_div').removeClass('d-none');
    }
});


let buttonIndex = {{ old('buttons') ? count(old('buttons')) : 0 }};

$('#addButton').on('click', function () {

    let html = `
    <div class="card p-3 mb-3 button-item">

        <div class="row">

            <div class="col-lg-4">

                <label>Button Type</label>

                <select name="buttons[${buttonIndex}][type]" class="form-select">

                    <option value="QUICK_REPLY">QUICK_REPLY</option>

                    <option value="URL">URL</option>

                    <option value="PHONE_NUMBER">PHONE_NUMBER</option>

                </select>

            </div>

            <div class="col-lg-4">

                <label>Button Text</label>

                <input type="text" name="buttons[${buttonIndex}][text]" class="form-control">

            </div>

            <div class="col-lg-3">

                <label>URL / Phone</label>

                <input type="text" name="buttons[${buttonIndex}][value]" class="form-control">

            </div>

            <div class="col-lg-1 d-flex align-items-end">

                <button type="button" class="btn btn-danger removeButton">
                    X
                </button>

            </div>

        </div>

    </div>
    `;

    $('#buttonContainer').append(html);

    buttonIndex++;

});

$(document).on('click', '.removeButton', function () {

    $(this).closest('.button-item').remove();

});

</script>