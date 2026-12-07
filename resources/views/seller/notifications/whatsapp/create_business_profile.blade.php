<x-layout>

    <x-slot name="title">
        Create Whatsapp Business Profile
    </x-slot>

    <x-slot name="breadcrumbs">
         Create Whatsapp Business Profile
    </x-slot>

    <x-slot name="page_header_title">
        <h1 class="page-header-title">
            Create Whatsapp Business Profile
        </h1>
    </x-slot>

    <x-slot name="headerbuttons">

        <div class="col-sm-auto">

            <a
                href="{{ route(panelPrefix().'.business_profiles') }}"
                class="btn btn-light btn-sm"
            >

                <i class="bi bi-chevron-left"></i>

                Back

            </a>

        </div>

    </x-slot>

    <x-slot name="main">
         @if(session('success'))
        <div class="alert alert-soft-success alert-dismissible" role="alert">
            {!! session('success') !!}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
        @endif
        @if(session('error'))
        <div class="alert alert-soft-danger alert-dismissible" role="alert">
            {!! session('error') !!}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
            
        @endif
        <div class="card">

            <div class="card-body">

                <form
                    class="js-validate needs-validation"
                    action="{{ route(panelPrefix().'.business_profile_store') }}"
                    method="POST"
                    novalidate
                >
                    @csrf

                    <div class="row">

                       

                        <div class="col-md-6">

                            <div class="mb-4">

                                <label class="form-label">
                                    Company Name
                                </label>

                                <input
                                    type="text"
                                    name="business_name"
                                    class="form-control"
                                    placeholder="Enter Company Name"
                                    value="{{ old('business_name') }}"
                                    required
                                >

                                @error('business_name')

                                    <div class="text-danger">
                                        {{ $message }}
                                    </div>

                                @enderror

                                <span class="invalid-feedback">
                                    Company name is required
                                </span>

                            </div>

                        </div>
                        <div class="col-md-6">

                            <div class="mb-4">

                                <label class="form-label">
                                    Whatsapp Number
                                </label>

                                <input
                                    type="text"
                                    name="contact" 
                                    minlength="10"
                                    maxlength="10"
                                    class="form-control"
                                    placeholder="Enter Whatsapp Phone Number"
                                    value="{{ old('contact') }}"
                                    required
                                >

                                @error('contact')

                                    <div class="text-danger">
                                        {{ $message }}
                                    </div>

                                @enderror

                                <span class="invalid-feedback">
                                    Whatsapp number is required
                                </span>

                            </div>

                        </div>

                    </div>

                    <div class="row">
                         <div class="col-md-6">

                            <div class="mb-4">

                                <label class="form-label">
                                    Whatsapp Display Name
                                </label>

                                <input
                                    type="text"
                                    name="display_name"
                                    class="form-control"
                                    placeholder="Enter Whatsapp Display Name"
                                    value="{{ old('display_name') }}"
                                    required
                                >

                                @error('display_name')

                                    <div class="text-danger">
                                        {{ $message }}
                                    </div>

                                @enderror

                                <span class="invalid-feedback">
                                    Display name is required
                                </span>

                            </div>

                        </div>

                        <div class="col-md-6">

                            <div class="mb-4">

                                <label class="form-label">
                                    Email
                                </label>

                                <input
                                    type="email"
                                    name="email"
                                    class="form-control"
                                    placeholder="Enter Email"
                                    value="{{ old('email') }}"
                                    required
                                >

                                @error('email')

                                    <div class="text-danger">
                                        {{ $message }}
                                    </div>

                                @enderror

                                <span class="invalid-feedback">
                                    Email is required
                                </span>

                            </div>

                        </div>
                        

                    </div>

                    <div class="row">

                        <div class="col-md-12 text-end">

                            <button
                                type="submit"
                                class="btn btn-primary btn-sm"
                            >Create</button>

                        </div>

                    </div>

                </form>

            </div>

        </div>

    </x-slot>

</x-layout>