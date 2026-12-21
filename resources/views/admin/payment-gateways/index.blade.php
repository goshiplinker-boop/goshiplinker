
<x-layout>
    <x-slot name="title">Payment Gateways</x-slot>
    <x-slot name="breadcrumbs">Payment Gateway Management</x-slot>

    <x-slot name="page_header_title">
        <h1 class="page-header-title">Payment Gateway Settings</h1>
    </x-slot>

    <x-slot name="headerbuttons">
        <div class="col-sm-auto">
            <a href="{{ route('admin.payment-gateways.create') }}"
               class="btn btn-primary btn-sm">
                <i class="bi bi-plus-circle"></i> Add Payment Gateway
            </a>
        </div>
    </x-slot>

    <x-slot name="main">

        @if(session('success'))
            <div class="alert alert-soft-success alert-dismissible" role="alert">
                {{ session('success') }}
                <button type="button" class="btn-close"
                    data-bs-dismiss="alert"></button>
            </div>
        @endif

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
                <h4 class="card-header-title">Configured Payment Gateways</h4>
            </div>

            <div class="card-body">

                <div class="table-responsive">

                    <table class="table table-bordered table-hover align-middle">

                        <thead class="table-light">
                            <tr>
                                <th>#</th>
                                <th>Gateway</th>
                                <th>Environment</th>
                                <th>Status</th>
                                <th>Default Gateway</th>
                                <th>Created Date</th>
                                <th width="220">Action</th>
                            </tr>
                        </thead>

                        <tbody>

                            @forelse($gateways as $gateway)

                                <tr>
                                    <td>{{ $loop->iteration }}</td>

                                    <td>
                                        <strong>{{ $gateway->name }}</strong>
                                        <br>
                                        <small class="text-muted">
                                            {{ strtoupper($gateway->code) }}
                                        </small>
                                    </td>

                                    <td>
                                        @if($gateway->environment == 'production')
                                            <span class="badge bg-success">
                                                Production
                                            </span>
                                        @else
                                            <span class="badge bg-warning text-dark">
                                                Sandbox
                                            </span>
                                        @endif
                                    </td>

                                    <td>
                                        @if($gateway->is_active)
                                            <span class="badge bg-success">
                                                Active
                                            </span>
                                        @else
                                            <span class="badge bg-secondary">
                                                Inactive
                                            </span>
                                        @endif
                                    </td>

                                    <td>
                                        @if($gateway->is_default)
                                            <span class="badge bg-primary">
                                                Default
                                            </span>
                                        @else
                                            -
                                        @endif
                                    </td>

                                    <td>
                                        {{ $gateway->created_at->format('d-m-Y') }}
                                    </td>

                                    <td>

                                        <a href="{{ route(
                                            'admin.payment-gateways.edit',
                                            $gateway->id
                                        ) }}"
                                           class="btn btn-info btn-sm">
                                            <i class="bi bi-pencil-square"></i>
                                            Edit
                                        </a>

                                        <form action="{{ route(
                                            'admin.payment-gateways.toggle',
                                            $gateway->id
                                        ) }}"
                                              method="POST"
                                              class="d-inline">

                                            @csrf

                                            <button type="submit"
                                                class="btn btn-sm {{ $gateway->is_active ? 'btn-warning' : 'btn-success' }}"
                                                onclick="return confirm('Are you sure you want to change gateway status?')">

                                                {{ $gateway->is_active ? 'Disable' : 'Enable' }}

                                            </button>

                                        </form>

                                        <!-- <form action="{{ route(
                                            'admin.payment-gateways.destroy',
                                            $gateway->id
                                        ) }}"
                                              method="POST"
                                              class="d-inline">

                                            @csrf
                                            @method('DELETE')

                                            <button type="submit"
                                                class="btn btn-danger btn-sm"
                                                onclick="return confirm('Are you sure you want to delete this gateway?')">

                                                <i class="bi bi-trash"></i>

                                            </button>

                                        </form> -->

                                    </td>
                                </tr>

                            @empty

                                <tr>
                                    <td colspan="7" class="text-center py-4">
                                        No payment gateways configured.
                                    </td>
                                </tr>

                            @endforelse

                        </tbody>

                    </table>

                </div>

            </div>
        </div>

    </x-slot>
</x-layout>
