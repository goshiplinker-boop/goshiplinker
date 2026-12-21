<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PaymentGateway extends Model
{
    protected $fillable = [
        'name',
        'code',
        'credentials',
        'environment',
        'is_active',
        'is_default',
    ];

    protected $hidden = [
        'credentials',
    ];

    protected function casts(): array
    {
        return [
            'credentials' => 'encrypted:array',
            'is_active' => 'boolean',
            'is_default' => 'boolean',
        ];
    }

    public static function supportedGateways(): array
    {
        return [
            'razorpay' => [
                'name' => 'Razorpay',
                'fields' => [
                    'key_id' => 'Key ID',
                    'key_secret' => 'Key Secret',
                    'webhook_secret' => 'Webhook Secret',
                ],
            ],

            'phonepe' => [
                'name' => 'PhonePe',
                'fields' => [
                    'client_id' => 'Client ID',
                    'client_secret' => 'Client Secret',
                    'client_version' => 'Client Version',
                    'merchant_id' => 'Merchant ID',
                    'webhook_username' => 'Webhook Username',
                    'webhook_password' => 'Webhook Password',
                ],
            ],

            'cashfree' => [
                'name' => 'Cashfree',
                'fields' => [
                    'app_id' => 'App ID',
                    'secret_key' => 'Secret Key',
                    'webhook_secret' => 'Webhook Secret',
                ],
            ],

            'payu' => [
                'name' => 'PayU',
                'fields' => [
                    'merchant_key' => 'Merchant Key',
                    'merchant_salt' => 'Merchant Salt',
                    'webhook_secret' => 'Webhook Secret',
                ],
            ],

            'paytm' => [
                'name' => 'Paytm',
                'fields' => [
                    'mid' => 'Merchant ID',
                    'merchant_key' => 'Merchant Key',
                    'website_name' => 'Website Name',
                    'industry_type' => 'Industry Type',
                ],
            ],

            'stripe' => [
                'name' => 'Stripe',
                'fields' => [
                    'publishable_key' => 'Publishable Key',
                    'secret_key' => 'Secret Key',
                    'webhook_secret' => 'Webhook Signing Secret',
                ],
            ],

            'ccavenue' => [
                'name' => 'CCAvenue',
                'fields' => [
                    'merchant_id' => 'Merchant ID',
                    'access_code' => 'Access Code',
                    'working_key' => 'Working Key',
                ],
            ],
        ];
    }

    public function getCredential(string $key, $default = null)
    {
        return data_get($this->credentials, $key, $default);
    }
}
