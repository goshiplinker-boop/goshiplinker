<?php

namespace App\Services;

use App\Models\Order;
use App\Models\CourierRtoStat;
use App\Models\CustomerRtoStat;
use App\Models\PincodeRtoStat;

use App\Models\RtoRecommendation;

class RtoRecommendationService
{
    public function generate(Order $order): RtoRecommendation
    {
        $score = 0;

        $factors = [];
        $addressScore = $this->calculateAddressScore(
                $order
            );
        if ($addressScore['grade'] =='C') {
            $score += 10;
        } elseif ($addressScore['grade'] =='D') {
            $score += 20;
        }

        /*
        |--------------------------------------------------------------------------
        | Customer History
        |--------------------------------------------------------------------------
        */

        $customerStat = CustomerRtoStat::query()
            ->where('phone_number', $order->phone_number)
            ->first();

        if ($customerStat) {

            if ($customerStat->rto_rate >= 50) {
                $score += 25;
            } elseif ($customerStat->rto_rate >= 30) {
                $score += 15;
            } elseif ($customerStat->rto_rate >= 15) {
                $score += 8;
            }

            $factors['customer_rto_rate'] = $customerStat->rto_rate;

            if ($customerStat->ndr_rate >= 40) {
                $score += 15;
            } elseif ($customerStat->ndr_rate >= 20) {
                $score += 8;
            }

            $factors['customer_ndr_rate'] = $customerStat->ndr_rate;
        }

        /*
        |--------------------------------------------------------------------------
        | Pincode Risk
        |--------------------------------------------------------------------------
        */

        $pincodeStat = PincodeRtoStat::query()
            ->where('pincode', $order->s_zipcode)
            ->first();

        if ($pincodeStat) {

            if ($pincodeStat->rto_rate >= 40) {
                $score += 15;
            } elseif ($pincodeStat->rto_rate >= 25) {
                $score += 8;
            }

            $factors['pincode_rto_rate'] = $pincodeStat->rto_rate;
        }

        /*
        |--------------------------------------------------------------------------
        | COD Risk
        |--------------------------------------------------------------------------
        */

        if (strtoupper($order->payment_mode ?? '') === 'COD'
        ) {

            if ($order->order_total >= 10000) {

                $score += 5;

            } elseif ($order->order_total >= 5000) {

                $score += 3;
            }

            $factors['cod_amount'] = $order->order_total;
        }

        /*
        |--------------------------------------------------------------------------
        | Address Verification
        |--------------------------------------------------------------------------
        */

        if ($order->address_confirm == 0) {

            $score += 3;

            $factors['address_confirm'] ='not_confirmed';
        }

        if ($order->address_confirm == 3) {

            $score += 8;

            $factors['address_confirm'] = 'failed';
        }

        /*
        |--------------------------------------------------------------------------
        | COD Verification
        |--------------------------------------------------------------------------
        */

        if ($order->cod_confirm == 0) {

            $score += 2;

            $factors['cod_confirm'] = 'pending';
        }

        if ($order->cod_confirm == 2) {

            $score += 10;

            $factors['cod_confirm'] = 'cancelled';
        }

        /*
        |--------------------------------------------------------------------------
        | Courier Recommendation
        |--------------------------------------------------------------------------
        */

        $recommendedCourier =
            CourierRtoStat::query()
                ->where(
                    'pincode',
                    $order->s_zipcode
                )
                ->orderByDesc(
                    'delivery_rate'
                )
                ->first();

        $recommendedCourierId = $recommendedCourier?->courier_id;

        if ($recommendedCourier) {

            if (
                $recommendedCourier->rto_rate >= 35
            ) {

                $score += 15;

            } elseif (
                $recommendedCourier->rto_rate >= 20
            ) {

                $score += 8;
            }

            $factors['recommended_courier'] =
                $recommendedCourier->courier_id;

            $factors['courier_delivery_rate'] =
                $recommendedCourier->delivery_rate;

            $factors['courier_rto_rate'] = $recommendedCourier->rto_rate;
        }

        /*
        |--------------------------------------------------------------------------
        | Normalize Score
        |--------------------------------------------------------------------------
        */

        $score = min(100, $score);

        /*
        |--------------------------------------------------------------------------
        | Risk Level
        |--------------------------------------------------------------------------
        */

        if ($score <= 30) {

            $riskLevel = 'LOW';

            $action =
                'Safe To Ship';

        } elseif ($score <= 60) {

            $riskLevel = 'MEDIUM';

            $action =
                'Verify Customer Before Dispatch';

        } elseif ($score <= 80) {

            $riskLevel = 'HIGH';

            $action =
                'Call Customer Before Shipping';

        } else {

            $riskLevel = 'CRITICAL';

            $action =
                'Manual Review Required';
        }

        return RtoRecommendation::updateOrCreate(
            [
                'order_id' => $order->id
            ],
            [
                'company_id' => $order->company_id,

                'risk_score' => $score,
                'address_score' => $addressScore['score'],

                'address_quality' => $addressScore['quality'],

                'delivery_probability' => $addressScore['delivery_probability'],

                'grade' => $addressScore['grade'],

                'risk_level' => $riskLevel,

                'recommended_action' => $action,

                'recommended_courier_id' => $recommendedCourierId,

                'factors' => $factors,

                'generated_at' => now(),
            ]
        );
    }
    private function calculateAddressScore(Order $order): array
    {
        $score = 100;
        $payment_code = strtolower($order->payment_mode ?? '');

        /*
        |--------------------------------------------------------------------------
        | Address Length
        |--------------------------------------------------------------------------
        */

        $addressLength = strlen(
            trim($order->s_complete_address ?? '')
        );

        if ($addressLength < 15) {

            $score -= 25;

        } elseif ($addressLength < 30) {

            $score -= 10;
        }

        $address = $order->s_complete_address ?? $order->b_complete_address;
        if (!preg_match('/\d/', $address)) {
            $score -= 20;
        }


        /*
        |--------------------------------------------------------------------------
        | Landmark
        |--------------------------------------------------------------------------
        */

        if (empty($order->s_landmark)) {

            $score -= 5;
        }

        /*
        |--------------------------------------------------------------------------
        | Phone
        |--------------------------------------------------------------------------
        */

        $phone = preg_replace('/[^0-9]/', '', $order->phone_number ?? '');

        if (strlen($phone) !== 10) {

            $score -= 20;
        }

        /*
        |--------------------------------------------------------------------------
        | Pincode
        |--------------------------------------------------------------------------
        */

        if (empty($order->s_zipcode) || strlen($order->s_zipcode) != 6) {

            $score -= 15;
        }

        /*
        |--------------------------------------------------------------------------
        | City
        |--------------------------------------------------------------------------
        */

        if (empty($order->s_city)) {
            $score -= 10;
        }

        /*
        |--------------------------------------------------------------------------
        | State
        |--------------------------------------------------------------------------
        */

        if (empty($order->s_state_code)) {

            $score -= 10;
        }

        /*
        |--------------------------------------------------------------------------
        | Address Verification
        |--------------------------------------------------------------------------
        */

        if ($order->address_confirm == 3) {

            $score -= 30;

        } elseif ($order->address_confirm == 0) {

            $score -= 10;
        }

        /*
        |--------------------------------------------------------------------------
        | COD Verification
        |--------------------------------------------------------------------------
        */

        if($payment_code == 'cod') {
            $score -= 10;//if COD order, reduce score by 10
            if ($order->cod_confirm == 2) {
                $score -= 30;
            } elseif ($order->cod_confirm == 0) {
                $score -= 10;
            }
        }


        $score = max(0, min(100, $score));

        $grade = match (true) {

            $score >= 90 => 'A',

            $score >= 75 => 'B',

            $score >= 60 => 'C',

            default => 'D',
        };

        $quality = match (true) {

            $score >= 90 => 'Excellent',

            $score >= 75 => 'Good',

            $score >= 60 => 'Average',

            default => 'Poor',
        };

        return [
            'score' => $score,
            'grade' => $grade,
            'quality' => $quality,
            'delivery_probability' => $score
        ];
    }
}