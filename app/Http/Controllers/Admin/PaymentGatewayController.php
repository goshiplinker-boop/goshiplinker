<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use App\Models\PaymentGateway;
class PaymentGatewayController extends Controller
{
    private function authorizeAdmin(): void
    {
        abort_unless(
            (int) session('role_id') === 1,
            403,
            'Unauthorized access.'
        );
    }

    public function index()
    {
        $this->authorizeAdmin();

        $gateways = PaymentGateway::orderBy('id')->get();

        return view('admin.payment-gateways.index', compact('gateways'));
    }

    public function create()
    {
        $this->authorizeAdmin();

        $supportedGateways = PaymentGateway::supportedGateways();

        return view(
            'admin.payment-gateways.create',
            compact('supportedGateways')
        );
    }

    public function store(Request $request)
    {
        $this->authorizeAdmin();

        $supportedGateways = PaymentGateway::supportedGateways();

        $validated = $request->validate([
            'code' => [
                'required',
                'string',
                Rule::in(array_keys($supportedGateways)),
                'unique:payment_gateways,code',
            ],
            'environment' => 'required|in:sandbox,production',
            'is_active' => 'nullable|boolean',
            'is_default' => 'nullable|boolean',
            'credentials' => 'nullable|array',
            'credentials.*' => 'nullable|string|max:1000',
        ]);

        $gatewayInfo = $supportedGateways[$validated['code']];

        $credentials = [];

        foreach ($gatewayInfo['fields'] as $key => $label) {
            $credentials[$key] = $request->input("credentials.$key");
        }

        $isActive = $request->boolean('is_active');
        $isDefault = $request->boolean('is_default');

        if ($isActive) {
            $this->validateCredentials($credentials, $gatewayInfo);
        }

        DB::transaction(function () use (
            $validated,
            $gatewayInfo,
            $credentials,
            $isActive,
            $isDefault
        ) {
            if ($isDefault) {
                PaymentGateway::query()->update([
                    'is_default' => false,
                ]);
            }

            PaymentGateway::create([
                'name' => $gatewayInfo['name'],
                'code' => $validated['code'],
                'credentials' => $credentials,
                'environment' => $validated['environment'],
                'is_active' => $isActive,
                'is_default' => $isActive && $isDefault,
            ]);
        });

        return redirect()
            ->route('admin.payment-gateways.index')
            ->with('success', 'Payment gateway added successfully.');
    }

    public function edit($id)
    {
        $this->authorizeAdmin();

        $gateway = PaymentGateway::findOrFail($id);

        $supportedGateways = PaymentGateway::supportedGateways();

        return view(
            'admin.payment-gateways.edit',
            compact('gateway', 'supportedGateways')
        );
    }

    public function update(Request $request, $id)
    {
        $this->authorizeAdmin();

        $gateway = PaymentGateway::findOrFail($id);

        $gatewayInfo = PaymentGateway::supportedGateways()[$gateway->code];

        $validated = $request->validate([
            'environment' => 'required|in:sandbox,production',
            'is_active' => 'nullable|boolean',
            'is_default' => 'nullable|boolean',
            'credentials' => 'nullable|array',
            'credentials.*' => 'nullable|string|max:1000',
        ]);

        // Keep existing credentials if input is left blank.
        $credentials = $gateway->credentials ?? [];

        foreach ($gatewayInfo['fields'] as $key => $label) {
            $value = $request->input("credentials.$key");

            if ($value !== null && $value !== '') {
                $credentials[$key] = $value;
            }
        }

        $isActive = $request->boolean('is_active');
        $isDefault = $request->boolean('is_default');

        if ($isActive) {
            $this->validateCredentials($credentials, $gatewayInfo);
        }

        DB::transaction(function () use (
            $gateway,
            $validated,
            $credentials,
            $isActive,
            $isDefault
        ) {
            if ($isDefault) {
                PaymentGateway::whereKeyNot($gateway->id)
                    ->update(['is_default' => false]);
            }

            $gateway->update([
                'credentials' => $credentials,
                'environment' => $validated['environment'],
                'is_active' => $isActive,
                'is_default' => $isActive && $isDefault,
            ]);
        });

        return redirect()
            ->route('admin.payment-gateways.index')
            ->with('success', 'Payment gateway updated successfully.');
    }

    public function toggle($id)
    {
        $this->authorizeAdmin();

        $gateway = PaymentGateway::findOrFail($id);

        if (!$gateway->is_active) {
            $gatewayInfo = PaymentGateway::supportedGateways()[$gateway->code];

            $this->validateCredentials(
                $gateway->credentials ?? [],
                $gatewayInfo
            );
        }

        $gateway->update([
            'is_active' => !$gateway->is_active,
            'is_default' => $gateway->is_active
                ? false
                : $gateway->is_default,
        ]);

        return back()->with(
            'success',
            'Payment gateway status updated successfully.'
        );
    }

    public function destroy($id)
    {
        $this->authorizeAdmin();

        $gateway = PaymentGateway::findOrFail($id);

        $gateway->delete();

        return redirect()
            ->route('admin.payment-gateways.index')
            ->with('success', 'Payment gateway deleted successfully.');
    }

    private function validateCredentials(
        array $credentials,
        array $gatewayInfo
    ): void {
        $missing = [];

        foreach ($gatewayInfo['fields'] as $key => $label) {
            if (empty($credentials[$key])) {
                $missing[] = $label;
            }
        }

        if (!empty($missing)) {
            throw \Illuminate\Validation\ValidationException::withMessages([
                'credentials' => [
                    'Please enter the following required credentials: '
                    . implode(', ', $missing),
                ],
            ]);
        }
    }
}

