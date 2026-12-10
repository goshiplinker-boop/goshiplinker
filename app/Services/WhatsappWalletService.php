<?php

namespace App\Services;

use App\Models\Company;
use App\Models\WalletTransaction;
use Illuminate\Support\Facades\DB;
use Exception;

class WhatsappWalletService
{
    /**
     * Deduct WhatsApp balance
     */
    public static function deductBalance(
        int $companyId,
        float $amount,
        string $remark = '',
        ?string $notificationId = null
    ) {

        DB::beginTransaction();

        try {

            $company = Company::lockForUpdate()
                ->findOrFail($companyId);

            /*
            |--------------------------------------------------------------------------
            | CHECK BALANCE
            |--------------------------------------------------------------------------
            */

            if ($company->wallet_balance < $amount) {

                throw new Exception(
                    'Insufficient wallet balance'
                );
            }

            /*
            |--------------------------------------------------------------------------
            | DEDUCT BALANCE
            |--------------------------------------------------------------------------
            */

            $openingBalance =
                $company->wallet_balance;

            $closingBalance =
                $openingBalance - $amount;

            $company->update([
                'wallet_balance' => $closingBalance
            ]);

            /*
            |--------------------------------------------------------------------------
            | WALLET TRANSACTION ENTRY
            |--------------------------------------------------------------------------
            */

            WalletTransaction::create([

                'company_id'         => $companyId,

                'type'               => 'debit',

                'module'             => 'whatsapp',

                'amount'             => $amount,

                'opening_balance'    => $openingBalance,

                'closing_balance'    => $closingBalance,

                'reference_id'       => $notificationId,

                'remark'             => $remark,

                'created_at'         => now(),
            ]);

            DB::commit();

            return [

                'success' => true,

                'message' => 'Wallet deducted successfully',

                'balance' => $closingBalance
            ];

        } catch (Exception $e) {

            DB::rollBack();

            return [

                'success' => false,

                'message' => $e->getMessage()
            ];
        }
    }
    public static function checkWalletBalance(int $companyId)
    {
       
        $company = Company::leftJoin(
                'whatsapp_pricings',
                'whatsapp_pricings.company_id',
                '=',
                'companies.id'
            )
            ->leftJoin(
                'company_whatsapp_accounts',
                'company_whatsapp_accounts.company_id',
                '=',
                'companies.id'
            )
            ->where('companies.id', $companyId)
            ->select(
                'companies.wallet_balance',
                'whatsapp_pricings.marketing_price',
                'whatsapp_pricings.utility_price',
                'whatsapp_pricings.authentication_price',
                'whatsapp_pricings.utility_confirmation_price',
                'company_whatsapp_accounts.token'
            )
            ->first();
        return $company;

    }
    /**
     * Refund WhatsApp wallet balance
     */
    public static function refundBalance(
        int $companyId,
        float $amount,
        string $remark = '',
        ?string $notificationId = null
    ) {

        DB::beginTransaction();

        try {

            $company = Company::lockForUpdate()
                ->findOrFail($companyId);

            /*
            |--------------------------------------------------------------------------
            | CREDIT BALANCE
            |--------------------------------------------------------------------------
            */

            $openingBalance =
                $company->wallet_balance;

            $closingBalance =
                $openingBalance + $amount;

            $company->update([

                'wallet_balance' =>
                    $closingBalance
            ]);

            /*
            |--------------------------------------------------------------------------
            | WALLET TRANSACTION
            |--------------------------------------------------------------------------
            */

            WalletTransaction::create([

                'company_id'      => $companyId,

                'type'            => 'credit',

                'module'          => 'whatsapp',

                'amount'          => $amount,

                'opening_balance' => $openingBalance,

                'closing_balance' => $closingBalance,

                'reference_id'    => $notificationId,

                'remark'          => $remark,
            ]);

            DB::commit();

            return [

                'success' => true,

                'message' => 'Wallet refunded successfully'
            ];

        } catch (\Exception $e) {

            DB::rollBack();

            return [

                'success' => false,

                'message' => $e->getMessage()
            ];
        }
    }
}