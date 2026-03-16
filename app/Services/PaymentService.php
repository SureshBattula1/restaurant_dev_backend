<?php

namespace App\Services;

use Razorpay\Api\Api as RazorpayApi;
use Stripe\Stripe;
use Stripe\PaymentIntent;

class PaymentService
{
    private $razorpay;
    private $stripeEnabled;

    public function __construct()
    {
        if (config('payments.razorpay.enabled')) {
            $this->razorpay = new RazorpayApi(
                config('payments.razorpay.key_id'),
                config('payments.razorpay.key_secret')
            );
        }

        if (config('payments.stripe.enabled')) {
            Stripe::setApiKey(config('payments.stripe.secret_key'));
            $this->stripeEnabled = true;
        }
    }

    public function processRazorpayPayment($amount, $currency = 'INR', $orderId = null)
    {
        if (!$this->razorpay) {
            throw new \Exception('Razorpay is not configured');
        }

        $order = $this->razorpay->order->create([
            'amount' => $amount * 100, // Convert to paise
            'currency' => $currency,
            'receipt' => $orderId ?? 'order_' . time(),
        ]);

        return [
            'order_id' => $order['id'],
            'amount' => $order['amount'],
            'currency' => $order['currency'],
        ];
    }

    public function verifyRazorpayPayment($paymentId, $orderId, $signature)
    {
        if (!$this->razorpay) {
            throw new \Exception('Razorpay is not configured');
        }

        $attributes = [
            'razorpay_order_id' => $orderId,
            'razorpay_payment_id' => $paymentId,
            'razorpay_signature' => $signature,
        ];

        try {
            $this->razorpay->utility->verifyPaymentSignature($attributes);
            return true;
        } catch (\Exception $e) {
            return false;
        }
    }

    public function processStripePayment($amount, $currency = 'usd', $paymentMethodId)
    {
        if (!$this->stripeEnabled) {
            throw new \Exception('Stripe is not configured');
        }

        $paymentIntent = PaymentIntent::create([
            'amount' => $amount * 100, // Convert to cents
            'currency' => $currency,
            'payment_method' => $paymentMethodId,
            'confirm' => true,
            'return_url' => config('app.url') . '/payment/return',
        ]);

        return [
            'payment_intent_id' => $paymentIntent->id,
            'status' => $paymentIntent->status,
            'amount' => $paymentIntent->amount,
        ];
    }
}




