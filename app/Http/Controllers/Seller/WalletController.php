<?php

namespace App\Http\Controllers\Seller;

use App\Http\Controllers\Controller;
use App\Models\SellerWalletLedger;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Session;
use App\Models\PaymentGateway;
use App\Models\SellerWallet;
use App\Models\SellerPaymentHistory;
use App\Models\WalletTransaction;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
class WalletController extends Controller
{
    public function index(Request $request){
    
        $companyId = session('company_id');
        $query = SellerWalletLedger::where('company_id', $companyId);

        if ($request->filled('transaction_type')) {
            $query->where('transaction_type', $request->transaction_type);
        }

        if ($request->filled('direction')) {
            $query->where('direction', $request->direction);
        }

        if ($request->filled('date_from')) {
            $query->whereDate('created_at', '>=', $request->date_from);
        }

        if ($request->filled('date_to')) {
            $query->whereDate('created_at', '<=', $request->date_to);
        }
        $transactions = $query
            ->orderBy('id', 'desc')
            ->paginate(default_pagination_limit())
            ->withQueryString();
        return view('seller.wallet.index', compact('transactions'));
    }



    public function initiate(Request $request)
    {
        $validated = $request->validate([
            'amount' => 'required|numeric|min:100|max:100000',
        ]);

        $companyId = session('company_id');

        if (!$companyId) {
            return response()->json([
                'success' => false,
                'message' => 'Seller session expired.',
            ], 401);
        }

        $amount = round((float) $validated['amount'], 2);

        $gateway = PaymentGateway::where('is_active', 1)
            ->where('is_default', 1)
            ->first();

        if (!$gateway) {
            return response()->json([
                'success' => false,
                'message' => 'No active default payment gateway found.',
            ], 422);
        }

        if ($gateway->code !== 'razorpay') {
            return response()->json([
                'success' => false,
                'message' => 'Unsupported payment gateway.',
            ], 422);
        }

        $credentials = $gateway->credentials;

        $keyId = $credentials['key_id'] ?? null;
        $keySecret = $credentials['key_secret'] ?? null;

        if (!$keyId || !$keySecret) {
            return response()->json([
                'success' => false,
                'message' => 'Razorpay credentials are incomplete.',
            ], 422);
        }

        try {
            $receipt = 'wallet_' . $companyId . '_'
                . Str::random(12);

            $response = Http::withBasicAuth(
                $keyId,
                $keySecret
            )->acceptJson()->post(
                'https://api.razorpay.com/v1/orders',
                [
                    'amount' => (int) round($amount * 100),
                    'currency' => 'INR',
                    'receipt' => $receipt,
                    'notes' => [
                        'company_id' => (string) $companyId,
                        'purpose' => 'Seller Wallet Recharge',
                    ],
                ]
            );

            if (!$response->successful()) {
                Log::error('Razorpay order creation failed', [
                    'company_id' => $companyId,
                    'response' => $response->json(),
                ]);

                return response()->json([
                    'success' => false,
                    'message' => 'Unable to initiate payment.',
                ], 422);
            }

            $order = $response->json();

            $payment = SellerPaymentHistory::create([
                'company_id' => $companyId,
                'payment_order_id' => $order['id'],
                'gateway' => 'razorpay',
                'amount' => $amount,
                'status' => 'pending',
                'request_payload' => json_encode([
                    'receipt' => $receipt,
                    'amount' => $amount,
                    'order_id' => $order['id'],
                ]),
                'response' => json_encode($order),
            ]);

            return response()->json([
                'success' => true,
                'key' => $keyId,
                'order_id' => $order['id'],
                'amount' => (int) round($amount * 100),
                'currency' => 'INR',
                'payment_id' => $payment->id,
                'company_id' => $companyId,
            ]);

        } catch (\Throwable $e) {

            Log::error('Wallet payment initiation error', [
                'error' => $e->getMessage(),
                'company_id' => $companyId,
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Payment initiation failed.',
            ], 500);
        }
    }

    public function verify(Request $request)
    {
        $validated = $request->validate([
            'razorpay_order_id' => 'required|string',
            'razorpay_payment_id' => 'required|string',
            'razorpay_signature' => 'required|string',
        ]);

        $companyId = session('company_id');

        if (!$companyId) {
            return response()->json([
                'success' => false,
                'message' => 'Seller session expired.',
            ], 401);
        }

        $payment = SellerPaymentHistory::where(
            'payment_order_id',
            $validated['razorpay_order_id']
        )
        ->where('company_id', $companyId)
        ->where('gateway', 'razorpay')
        ->first();

        if (!$payment) {
            return response()->json([
                'success' => false,
                'message' => 'Payment record not found.',
            ], 404);
        }

        if ($payment->status === 'success') {
            return response()->json([
                'success' => true,
                'message' => 'Wallet already credited.',
            ]);
        }

        if ($payment->status !== 'pending') {
            return response()->json([
                'success' => false,
                'message' => 'Payment is not pending.',
            ], 422);
        }

        $gateway = PaymentGateway::where('code', 'razorpay')
            ->where('is_active', 1)
            ->first();

        if (!$gateway) {
            return response()->json([
                'success' => false,
                'message' => 'Gateway configuration unavailable.',
            ], 422);
        }

        $credentials = $gateway->credentials;

        $keyId = $credentials['key_id'] ?? null;
        $keySecret = $credentials['key_secret'] ?? null;

        if (!$keyId || !$keySecret) {
            return response()->json([
                'success' => false,
                'message' => 'Gateway credentials unavailable.',
            ], 422);
        }

        // Verify Razorpay signature.
        $generatedSignature = hash_hmac(
            'sha256',
            $validated['razorpay_order_id'] . '|' .
            $validated['razorpay_payment_id'],
            $keySecret
        );

        if (!hash_equals(
            $generatedSignature,
            $validated['razorpay_signature']
        )) {
            return response()->json([
                'success' => false,
                'message' => 'Invalid payment signature.',
            ], 422);
        }

        try {

            // Verify actual payment details with Razorpay.
            $gatewayResponse = Http::withBasicAuth(
                $keyId,
                $keySecret
            )->acceptJson()->get(
                'https://api.razorpay.com/v1/payments/' .
                $validated['razorpay_payment_id']
            );

            if (!$gatewayResponse->successful()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Unable to verify payment with gateway.',
                ], 422);
            }

            $gatewayPayment = $gatewayResponse->json();

            $expectedAmount = (int) round(
                (float) $payment->amount * 100
            );

            if (
                ($gatewayPayment['order_id'] ?? null)
                    !== $payment->payment_order_id ||
                (int) ($gatewayPayment['amount'] ?? 0)
                    !== $expectedAmount ||
                ($gatewayPayment['currency'] ?? null) !== 'INR'
            ) {
                return response()->json([
                    'success' => false,
                    'message' => 'Payment details do not match.',
                ], 422);
            }

            // Credit wallet only after gateway confirms capture.
            if (($gatewayPayment['status'] ?? null) !== 'captured') {
                return response()->json([
                    'success' => false,
                    'message' => 'Payment is not captured yet.',
                ], 422);
            }

            DB::transaction(function () use (
                $payment,
                $companyId,
                $validated,
                $gatewayPayment
            ) {

                // Lock payment record to prevent duplicate credit.
                $lockedPayment = SellerPaymentHistory::where(
                    'id',
                    $payment->id
                )->lockForUpdate()->firstOrFail();
                if ($lockedPayment->status === 'success') {
                    return;
                }

                if ($lockedPayment->status !== 'pending') {
                    throw new \RuntimeException(
                        'Payment is no longer pending.'
                    );
                }

                // Lock existing wallet.
                $wallet = SellerWallet::where(
                    'company_id',
                    $companyId
                )->lockForUpdate()->first();

                if (!$wallet) {
                    $wallet = SellerWallet::create([
                        'company_id' => $companyId,
                        'balance' => 0,
                    ]);
                }

                $openingBalance = (float) $wallet->balance;
                $amount = (float) $lockedPayment->amount;
                $closingBalance = $openingBalance + $amount;

                $wallet->balance = $closingBalance;
                $wallet->save();

                WalletTransaction::create([
                    'company_id' => $companyId,
                    'type' => 'credit',
                    'module' => 'wallet_recharge',
                    'amount' => $amount,
                    'opening_balance' => $openingBalance,
                    'closing_balance' => $closingBalance,
                    'reference_id' => $lockedPayment->id,
                    'remark' => 'Wallet recharge through Razorpay',
                ]);

                $lockedPayment->update([
                    'txn_id' => $validated['razorpay_payment_id'],
                    'status' => 'success',
                    'reason' => null,
                    'response' => json_encode($gatewayPayment),
                ]);

                $ledger = SellerWalletLedger::create([
                    'company_id'       => $companyId,
                    'transaction_type' => 'wallet_topup',
                    'direction'        => 'credit',
                    'amount'           => $amount,
                    'opening_balance'  => $openingBalance,
                    'closing_balance'  => $closingBalance,
                    'description'      => 'Wallet recharge through Razorpay',
                    'source'           => 'system',
                ]);
            });
            return response()->json([
                'success' => true,
                'message' => 'Wallet recharged successfully.',
            ]);

        } catch (\Throwable $e) {

            Log::error('Wallet payment verification failed', [
                'payment_id' => $payment->id,
                'error' => $e->getMessage(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Unable to complete wallet recharge.',
            ], 500);
        }
    }
}
