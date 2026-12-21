
<x-layout>
    <x-slot name="title">Edit Payment Gateway</x-slot>

    <x-slot name="breadcrumbs">Payment Gateway Edit</x-slot>

    <x-slot name="page_header_title">
        <h1 class="page-header-title">Edit Payment Gateway</h1>
    </x-slot>

    <x-slot name="headerbuttons">
        <div class="col-sm-auto">
            <a href="{{ route('admin.payment-gateways.index') }}"
               class="btn btn-light btn-sm">
                <i class="bi bi-chevron-left"></i>
                {{ __('message.back') }}
            </a>
        </div>
    </x-slot>

    <x-slot name="main">

        @if($errors->any())
            <div class="alert alert-soft-danger alert-dismissible" role="alert">
                <ul class="mb-0">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>

                <button type="button" class="btn-close"
                    data-bs-dismiss="alert"></button>
            </div>
        @endif

        <div class="card">

            <div class="card-header">
                <h4 class="card-header-title">
                    Update {{ $gateway->name }} Configuration
                </h4>
            </div>

            <div class="card-body">

                <form action="{{ route(
                    'admin.payment-gateways.update',
                    $gateway->id
                ) }}" method="POST">

                    @csrf
                    @method('PUT')

                    @include('admin.payment-gateways._form', [
                        'gateway' => $gateway
                    ])

                    <div class="mt-3 text-end">

                        <button type="submit" class="btn btn-primary">
                            <i class="bi bi-check-circle"></i>
                            Update Gateway
                        </button>

                        <a href="{{ route('admin.payment-gateways.index') }}"
                           class="btn btn-secondary">
                            Cancel
                        </a>

                    </div>

                </form>

            </div>

        </div>

    </x-slot>
</x-layout>
