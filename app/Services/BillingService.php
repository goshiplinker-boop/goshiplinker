<?php

namespace App\Services;

use App\Models\Company;
use App\Models\Plan;
use App\Models\PlanDuration;
use App\Models\PostpaidInvoice;
use App\Models\Subscription;
use App\Models\WalletTransaction;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Session;

class BillingService
{
    public const INSUFFICIENT_WALLET_MESSAGE = 'Insufficient wallet balance. Please recharge your wallet.';
    public const ACTIVATE_PLAN_MESSAGE = 'Please activate a plan to continue your service.';
    public const PENDING_INVOICE_MESSAGE = 'Your previous invoice is pending. Please make payment to avoid service interruption.';
    public const MULTIPLE_PENDING_INVOICE_MESSAGE = 'Your account has multiple unpaid invoices. Please clear pending dues to continue using Parcelmind services.';

    public function activatePlanUsingWallet(int $companyId, int $planId, int $durationMonths): array
    {
        return DB::transaction(function () use ($companyId, $planId, $durationMonths) {
            $company = Company::lockForUpdate()->findOrFail($companyId);
            $plan = Plan::where('status', 1)->findOrFail($planId);
            $duration = PlanDuration::where('plan_id', $planId)
                ->where('duration_months', $durationMonths)
                ->where('status', 1)
                ->firstOrFail();

            $amount = (float) $duration->total_amount + (float) ($plan->setup_fee ?? 0);
            $openingBalance = (float) ($company->wallet_balance ?? 0);

            if ($openingBalance < $amount) {
                return ['success' => false, 'message' => self::INSUFFICIENT_WALLET_MESSAGE];
            }
            $paymentOrderId = 'wallet_' . $companyId . '_' . time();
            $previous_subscription = Subscription::where('company_id', $companyId)->latest()->first();
            $previous_remaining_credits = $previous_subscription->remaining_credits ?? 0;
            $current_date = date('Y-m-d');
            $previous_expired_credits = $previous_remaining_credits;
            $expiry_date = now()->addMonths($durationMonths)->toDateString();
            $total_credits = $duration->shipment_credits;
            
            if($previous_subscription && $previous_subscription->expiry_date >= $current_date){
                $total_credits += $previous_remaining_credits;
                $previous_expired_credits =null;
                $expiry_date = Carbon::parse($previous_subscription->expiry_date)->addMonths($durationMonths)->toDateString();
            }
            $subscription = $this->createSubscription(
                $companyId,
                $planId,
                $amount,
                (int) $duration->shipment_credits,
                $expiry_date,
                'wallet',
                'prepaid',
                $paymentOrderId,
                $total_credits,
                $previous_expired_credits
            );

            $company->wallet_balance = $openingBalance - $amount;
            $company->subscription_plan = $plan->name;
            $company->subscription_status = 1;
            $company->billing_mode = 'prepaid';
            $company->save();

            WalletTransaction::create([
                'company_id' => $company->id,
                'reference_id' => $subscription->id,
                'module' => 'plan_activation',
                'type' => 'debit',
                'amount' => $amount,
                'opening_balance' => $openingBalance,
                'closing_balance' => $company->wallet_balance,
                'remark' => 'Plan activated using wallet: ' . $plan->name,
            ]);

            Session::put('subscription_plan', strtolower($plan->name));
            Session::put('subscription_status', 1);

            return ['success' => true, 'message' => 'Plan activated successfully using wallet.'];
        });
    }
    public function postpaidInvoicePaymentUsingWallet(int $companyId, int $invoiceId, float $amount): array
    {
        return DB::transaction(function () use ($companyId, $invoiceId, $amount) {
            $company = Company::lockForUpdate()->findOrFail($companyId);
            
            $openingBalance = (float) ($company->wallet_balance ?? 0);

            if ($openingBalance < $amount) {
                return ['success' => false, 'message' => self::INSUFFICIENT_WALLET_MESSAGE];
            }
            $paymentOrderId = 'wallet_' . $companyId . '_' . time();
           
            $current_date = date('Y-m-d H:i:s');            
            
            $company->wallet_balance = $openingBalance - $amount;            
            $company->save();
            $postpaidInvoice = PostpaidInvoice::findOrFail($invoiceId);
            $postpaidInvoice->status = 'paid';
            $postpaidInvoice->paid_at = $current_date;
            $postpaidInvoice->payment_mode = 'wallet';
            $postpaidInvoice->payment_link = null;
            $postpaidInvoice->payment_id = $paymentOrderId;
            $postpaidInvoice->save();
            
            WalletTransaction::create([
                'company_id' => $company->id,
                'reference_id' => $invoiceId,
                'module' => 'shipping',
                'type' => 'debit',
                'amount' => $amount,
                'opening_balance' => $openingBalance,
                'closing_balance' => $company->wallet_balance,
                'remark' => 'Bill paid by using wallet',
            ]);

            Session::put('subscription_status', 1);

            return ['success' => true, 'message' => 'Bill paid successfully using wallet.'];
        });
    }

    public function createSubscription(
        int $companyId,
        int $planId,
        float $amount,
        int $credits,        
        string $expiryDate,
        ?string $paymentMode,
        string $billingMode,
        ?string $paymentOrderId = null,
        ?int $total_credits=0,
        ?int $previous_expired_credits=0
    ): Subscription {
        return Subscription::create([
            'company_id' => $companyId,
            'payment_order_id' => $paymentOrderId,
            'plan_id' => $planId,
            'paid_amount' => $amount,
            'purchased_credits' => $credits,
            'total_credits' => $total_credits?:$credits,
            'used_credits' => 0,
            'remaining_credits' => $total_credits?:$credits,
            'expiry_date' => $expiryDate,
            'payment_status' => 1,
            'payment_mode' => $paymentMode,
            'billing_mode' => $billingMode,
            'previous_expired_credits'=>$previous_expired_credits??null
        ]);
    }

    public function validateShipment(int $companyId, int $shipmentCount = 1): array
    {
        $company = Company::find($companyId);

        if (!$company) {
            return ['allowed' => false, 'message' => self::ACTIVATE_PLAN_MESSAGE];
        }
        if($company['subscription_plan'] && (strtolower($company['subscription_plan']) === 'free' || strtolower($company['subscription_plan']) === 'trial')){
            return ['allowed' => true, 'message' => null, 'subscription' => []];
        }
        if ($this->hasActiveBypass($company)) {
            return ['allowed' => true, 'message' => null];
        }

        if (($company->billing_mode ?? 'prepaid') === 'postpaid') {
            return $this->validatePostpaidShipment($company);
        }

        $subscription = $this->activePrepaidSubscription($companyId);

        if (!$subscription || (int) ($subscription->remaining_credits ?? 0) < $shipmentCount) {
            return ['allowed' => false, 'message' => self::ACTIVATE_PLAN_MESSAGE];
        }

        return ['allowed' => true, 'message' => null, 'subscription' => $subscription];
    }

    public function consumeShipmentCredit(int $companyId, int $orderId): void
    {
        DB::transaction(function () use ($companyId, $orderId) {
            $company = Company::lockForUpdate()->find($companyId);

            if (!$company || $this->hasActiveBypass($company) || ($company->billing_mode ?? 'prepaid') === 'postpaid') {
                return;
            }

            $subscription = $this->activePrepaidSubscription($companyId, true);

            if (!$subscription || (int) ($subscription->remaining_credits ?? 0) <= 0) {
                return;
            }

            $subscription->used_credits = (int) ($subscription->used_credits ?? 0) + 1;
            $subscription->remaining_credits = (int) ($subscription->remaining_credits ?? 0) - 1;
            $subscription->save();
        });
    }

    public function activateTrial(int $companyId): array
    {
        return DB::transaction(function () use ($companyId) {
            $company = Company::lockForUpdate()->findOrFail($companyId);

            if (!is_null($company->subscription_plan)) {
                return ['success' => false, 'message' => 'You can take trial only once.'];
            }
            $paymentOrderId = 'trial_' . $companyId . '_' . time();
            $this->createSubscription($companyId, 1, 0, 30, Carbon::now()->addDays(7)->toDateString(), 'trial', 'prepaid', $paymentOrderId);
            
            $company->subscription_plan = 'Trial';
            $company->subscription_status = 1;
            $company->billing_mode = 'prepaid';
            $company->save();

            Session::put('subscription_plan', 'trial');
            Session::put('subscription_status', 1);

            return ['success' => true, 'message' => 'Trial has been activated successfully.'];
        });
    }

    public function activateFreePlan(int $companyId): array
    {
        return DB::transaction(function () use ($companyId) {
            $company = Company::lockForUpdate()->findOrFail($companyId);

            if (strtolower((string) $company->subscription_plan) === 'free' && (int) $company->subscription_status === 1) {
                return ['success' => false, 'message' => 'already You have free plan'];
            }

            $duration = PlanDuration::where('plan_id', 2)->where('status', 1)->first();
            $credits = (int) ($duration->shipment_credits ?? 30);

            $paymentOrderId = 'free_' . $companyId . '_' . time();
            $this->createSubscription($companyId, 2, 0, min($credits, 30), Carbon::now()->addMonth()->toDateString(), 'free', 'prepaid', $paymentOrderId);
            
            $company->subscription_plan = 'Free';
            $company->subscription_status = 1;
            $company->billing_mode = 'prepaid';
            $company->save();
            Session::put('subscription_plan', 'free');
            Session::put('subscription_status', 1);

            return ['success' => true, 'message' => 'Free plan has been activated successfully.'];
        });
    }

    public function pendingInvoiceCount(int $companyId): int
    {
        return PostpaidInvoice::where('company_id', $companyId)
            ->whereIn('status', ['pending', 'overdue'])
            ->count();
    }

    private function validatePostpaidShipment(Company $company): array
    {
        $pendingCount = $this->pendingInvoiceCount($company->id);

        if ($pendingCount >= 2) {
            return ['allowed' => false, 'message' => self::MULTIPLE_PENDING_INVOICE_MESSAGE];
        }

        return [
            'allowed' => true,
            'message' => $pendingCount === 1 ? self::PENDING_INVOICE_MESSAGE : null,
        ];
    }

    private function activePrepaidSubscription(int $companyId, bool $lock = false): ?Subscription
    {
        $query = Subscription::where('company_id', $companyId)
            ->where('billing_mode', 'prepaid')
            ->whereDate('expiry_date', '>=', Carbon::today())
            ->where(function ($query) {
                $query->where('payment_status', 1)
                    ->orWhereNull('payment_status');
            })
            ->where('remaining_credits', '>', 0)
            ->latest('id');

        if ($lock) {
            $query->lockForUpdate();
        }

        return $query->first();
    }

    private function hasActiveBypass(Company $company): bool
    {
        return $company->billing_bypass_until && Carbon::parse($company->billing_bypass_until)->isFuture();
    }
}
