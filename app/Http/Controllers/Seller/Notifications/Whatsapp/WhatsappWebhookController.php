<?php

namespace App\Http\Controllers\Seller\Notifications\Whatsapp;

use App\Helpers\WhatsappHelper;
use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\WhatsappNotification;
use App\Models\WhatsappTemplate;
use App\Models\WhatsappWebhook;
use App\Services\WhatsappService;
use App\Services\WhatsappWalletService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use App\Services\ShopifyGraphQLService;

class WhatsappWebhookController extends Controller
{
    public function handle(Request $request)
    {
        $data = $request->all();

        $messageId = data_get(
            $data,
            'entry.0.changes.0.value.statuses.0.id'
        );

        $status = data_get(
            $data,
            'entry.0.changes.0.value.statuses.0.status'
        );

        $buttonAction = data_get(
            $data,
            'entry.0.changes.0.value.messages.0.button.text'
        );

        if (!$messageId) {
            $messageId = data_get(
                $data,
                'entry.0.changes.0.value.messages.0.context.id'
            );
        }

        WhatsappWebhook::create([
            'provider'   => 'AiSensy',
            'payload'    => $data,
            'event_type' => $status ?: $buttonAction,
        ]);

        if (!$messageId) {
            return response()->json(['success' => true]);
        }

        $notification = WhatsappNotification::with('template')
            ->where('provider_message_id', $messageId)
            ->first();

        if (!$notification) {
            return response()->json(['success' => true]);
        }

        if (in_array($buttonAction, [
            'Confirm Order',
            'Cancel Order',
            'Confirm Address'
        ])) {
            $this->handleButtonAction(
                $notification,
                $buttonAction
            );
        }

        if ($status) {
            $this->handleMessageStatus(
                $notification,
                $status
            );
        }
        if($status == 'failed') {
            $notification->update([
                'failure_reason' => json_encode($data)
            ]);          

        }

        return response()->json([
            'success' => true
        ]);
    }

    private function handleButtonAction(
        WhatsappNotification $notification,
        string $action
    ): void {

        $order = Order::find($notification->order_id);

        if (!$order) {
            return;
        }

        $message = null;

        switch ($action) {

            case 'Confirm Order':

                $order->update([
                    'cod_confirm' => 1
                ]);

                $message = 'Thank you, your order has been successfully verified. We will process the shipment, and you will receive further updates on the next steps.';
                break;

            case 'Cancel Order':          
                $template = WhatsappTemplate::where([
                    'id' =>$notification->template_id,
                ])->first();
                $orderupdate=[];
                if($template->template_name == 'COC'){
                    $orderupdate['cod_confirm'] = 2;

                }                
                if ($order->status_code == 'N') {
                    $orderupdate['status_code'] = 'C';
                    $order->update($orderupdate);
                    $channel = $order->channelSetting;
                     // Cancel order on Shopify first
                    if($channel->channel_code=='shopify'){
                        $shopifyCancelled = app(ShopifyGraphQLService::class);
                        $shopifyCancelled->cancelOrder(
                            $channel->channel_url,
                            $channel->secret_key,
                            $order->vendor_order_id
                        );
                    }                   
                    $message = 'Your order has been successfully cancelled as requested. We will not be sending any further updates for this order.';
                   
                }else{
                    if($template->template_name == 'COC'){
                        $order->update([
                            'cod_confirm' => 3
                        ]);
                    }
                    $message = 'Your order could not be cancelled because it has already been processed.';
                }
               
                break;

            case 'Confirm Address':

                $order->update([
                    'address_confirm' => 1
                ]);

                $template = $this->getApprovedTemplate(
                    $notification->company_id,
                    'WACT'
                );

                if ($template) {

                    $notificationData = [
                        'company_id' => $notification->company_id,
                        'current_status_code' => 'N',
                        'old_current_status_code' => '',
                        'order_id' => $notification->order_id,
                        'shipment_id' => '',
                        'tracking_id' => '',
                        'expected_delivery_date' => '',
                    ];

                    WhatsappHelper::shipmentDispatched(
                        $order,
                        $notificationData,
                        $template
                    );

                    return;
                }

                $message = 'Thank you, your order address has been successfully updated. We will process the shipment, and you will receive further updates on the next steps.';
                break;
        }

        if ($message && !empty($notification->mobile)) {
            app(WhatsappService::class)
                ->sendText(
                    $notification->company_id,
                    $notification->mobile,
                    $message
                );
        }
    }

    private function handleMessageStatus(
        WhatsappNotification $notification,
        string $status
    ): void {

        $templateName = $notification->template?->template_name;

        $updateData = [
            'status' => $status
        ];

        switch ($status) {

            case 'delivered':

                $updateData['delivered_at'] = now();

                break;

            case 'read':

                $updateData['read_at'] = now();
                break;

            case 'failed':

                $this->handleFailedMessage(
                    $notification,
                    $templateName
                );

                break;
        }

        $notification->update($updateData);
    }

    private function handleFailedMessage(
        WhatsappNotification $notification,
        ?string $templateName
    ): void {

        if ($templateName === 'WAC') {
            Order::where('id', $notification->order_id)
                ->update([
                    'address_confirm' => 3
                ]);
        }

        if ($templateName === 'COC') {
            Order::where('id', $notification->order_id)
                ->update([
                    'cod_confirm' => 3
                ]);
        }

        Log::info(
            "WhatsApp Notification failed. Message ID: {$notification->provider_message_id}"
        );

        WhatsappWalletService::refundBalance(
            companyId: $notification->company_id,
            amount: $notification->price,
            remark: 'WhatsApp failed refund',
            notificationId: $notification->id
        );
    }

    private function getApprovedTemplate(
        int $companyId,
        string $templateName
    ): ?WhatsappTemplate {

        return WhatsappTemplate::where([
            'company_id'      => $companyId,
            'template_name'   => $templateName,
            'provider_status' => 'approved',
        ])->first();
    }
}