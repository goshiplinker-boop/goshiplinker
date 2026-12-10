<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use App\Models\WhatsappNotification;
use App\Services\WhatsappWalletService;
use Illuminate\Support\Str;
use App\Models\CompanyWhatsappAccount;
use App\Models\Order;
class WhatsappService
{
    public function send(WhatsappNotification $notification, $variables = [])
    {
        try {

            $payload = [
                'messaging_product' => 'whatsapp',
                'to' => $notification->mobile,
                'type' => 'template',
                'template' => [
                    'name' => $notification->template->template_code ?? '',
                    'language' => [
                        'code' => 'en'
                    ],
                    'components' => $variables
                ]
            ];
            $url =config('services.whatsapp.url').'/messages';
            $whatappallbalance = WhatsappWalletService::checkWalletBalance($notification->company_id);
            $balance = $whatappallbalance->wallet_balance??0;
            $utility_charge = $whatappallbalance->utility_price??config('services.whatsapp.utility_price');
            $utility_confirmation_charge = $whatappallbalance->utility_confirmation_price??config('services.whatsapp.utility_confirmation_price');

            if($balance <= 1000) {
                $responseData = [
                    'error' => 'Insufficient WhatsApp wallet balance, minimum balance required is Rs.1000'
                ];
                $notification->update([
                    'status' => 'failed',
                    'failure_reason' => json_encode($responseData),
                ]);
                \Log::warning("WhatsApp Notification: Insufficient wallet balance for company ID: " . $notification->company_id);
                return;
            }
            $token = $whatappallbalance->token??config('services.whatsapp.token');
            $response = Http::withToken($token)
                ->post(
                    $url,
                    $payload
                );
            $responseData = $response->json();

            if ($response->successful()) {
                if ($notification->template->template_name === 'WAC') {
                    Order::where('id', $notification->order_id)
                        ->whereNull('address_confirm')
                        ->update([
                            'address_confirm' => 0
                        ]);
                }

                if ($notification->template->template_name == 'COC') {
                   Order::where('id', $notification->order_id)
                    ->whereNull('cod_confirm')
                    ->update([
                        'cod_confirm' => 0
                    ]);
                }
                if($notification->template->template_name == 'COC' || $notification->template->template_name == 'WAC'  || $notification->template->template_name == 'WACT') {
                    $amount = $utility_confirmation_charge;
                } else {
                    $amount = $utility_charge;
                }
                
                $notification->update([
                    'status' => 'sent',
                    'payload' => $payload,
                    'price'=> $amount,
                    'provider_message_id' => $responseData['messages'][0]['id'] ?? null,
                    'sent_at' => now(),
                ]);
                
                WhatsappWalletService::deductBalance(
                    companyId: $notification->company_id,
                    amount: $amount,
                    remark: 'WhatsApp notification charge',
                    notificationId: $notification->id
                );

            } else {

                $notification->update([
                    'status' => 'failed',
                    'payload' => $payload,
                    'failure_reason' => json_encode($responseData),
                ]);
            }

            return $responseData;

        } catch (\Exception $e) {

            $notification->update([
                'status' => 'failed',
                'failure_reason' => $e->getMessage(),
            ]);

            throw $e;
        }
    }
    public function sendText($company_id,$mobile,$message){
        $company_wahtsapp_detail = CompanyWhatsappAccount::where('company_id', $company_id)->first();
        $token = $company_wahtsapp_detail->token??config('services.whatsapp.token');
        $payload = [
            'to' => $mobile,
            'type' => 'text',
            'recipient_type'=>'individual',
            'text' => [
                'body' =>$message,
            ],
        ];
        $url =config('services.whatsapp.url').'/messages';
        $response = Http::withToken($token)
            ->post(
                $url,
                $payload
            );
            //\Log::error($response);
        $responseData = $response->json();

    }
    public function send_whatsapp_test($company_id,$mobile,$template_code,$order_id, $variables = [])
    {
        try {
            $payload = [
                'messaging_product' => 'whatsapp',
                'to' => $mobile,
                'type' => 'template',
                'template' => [
                    'name' => $template_code,
                    'language' => [
                        'code' => 'en'
                    ],
                    'components' => $variables
                ]
            ];
            $url =config('services.whatsapp.url').'/messages';
            $whatappallbalance = WhatsappWalletService::checkWalletBalance($company_id);
            $balance = $whatappallbalance->wallet_balance??0;
            
            $utility_charge = $whatappallbalance->utility_price??config('services.whatsapp.utility_price');
            $utility_confirmation_charge = $whatappallbalance->utility_confirmation_price??config('services.whatsapp.utility_confirmation_price');

            if($balance <= 0 && $company_id > 0) {
                $responseData = [
                    'error' => 'Insufficient WhatsApp wallet balance, minimum balance required is Rs.1000'
                ];
                
                return $responseData;
            }
            $token = $whatappallbalance->token??config('services.whatsapp.token');
            $response = Http::withToken($token)
                ->post(
                    $url,
                    $payload
                );
                \Log::error(json_encode($payload));
                \Log::error($response);
                $responseData = $response->json();
            $template_name = $template_code;

            $template_name = Str::beforeLast($template_name, '_t');
            if ($response->successful()) {
                if($template_name == 'cod_order_confirmation' || $template_name == 'address_confirmation' || $template_name == 'thank_you_address_confirmation') {
                    $amount = $utility_confirmation_charge;
                } else {
                    $amount = $utility_charge;
                }
               
                if($company_id){
                    WhatsappWalletService::deductBalance(
                        companyId: $company_id,
                        amount: $amount,
                        remark: 'WhatsApp notification charge',
                        notificationId: $order_id
                    );

                }
                

            }

            return $responseData;

        } catch (\Exception $e) {
             $responseData = [
                    'error' => $e->getMessage()
                ];
            return $responseData;

        }
    }
}