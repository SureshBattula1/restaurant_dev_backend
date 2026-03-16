<?php

namespace App\Http\Controllers\POS;

use App\Http\Controllers\Controller;
use App\Services\PaymentService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PaymentController extends Controller
{
    public function __construct(private PaymentService $paymentService)
    {
        //
    }

    public function processRazorpay(Request $request)
    {
        $validated = $request->validate([
            'amount' => 'required|numeric|min:0.01',
            'sale_id' => 'required|exists:sales,id',
        ]);

        try {
            $sale = \App\Models\Sale::findOrFail($validated['sale_id']);
            
            // Check if sale is already completed or refunded
            if ($sale->status === 'completed') {
                return response()->json(['message' => 'Sale is already completed'], 400);
            }
            
            if ($sale->status === 'refunded') {
                return response()->json(['message' => 'Cannot process payment for a refunded sale'], 400);
            }
            
            $order = $this->paymentService->processRazorpayPayment(
                $validated['amount'],
                'INR',
                'sale_' . $validated['sale_id']
            );

            return response()->json([
                'order_id' => $order['order_id'],
                'amount' => $order['amount'],
                'currency' => $order['currency'],
            ]);
        } catch (\Exception $e) {
            return response()->json(['message' => $e->getMessage()], 400);
        }
    }

    public function verifyRazorpay(Request $request)
    {
        $validated = $request->validate([
            'payment_id' => 'required|string',
            'order_id' => 'required|string',
            'signature' => 'required|string',
            'sale_id' => 'required|exists:sales,id',
        ]);

        $verified = $this->paymentService->verifyRazorpayPayment(
            $validated['payment_id'],
            $validated['order_id'],
            $validated['signature']
        );

        if ($verified) {
            $sale = \App\Models\Sale::findOrFail($validated['sale_id']);
            
            // Check if sale is already completed or refunded
            if ($sale->status === 'completed') {
                return response()->json(['message' => 'Sale is already completed'], 400);
            }
            
            if ($sale->status === 'refunded') {
                return response()->json(['message' => 'Cannot process payment for a refunded sale'], 400);
            }
            
            // Check if payment already exists for this sale
            $existingPayment = $sale->payments()
                ->where('reference_number', $validated['payment_id'])
                ->first();
                
            if ($existingPayment) {
                return response()->json(['message' => 'Payment already processed'], 400);
            }
            
            $sale->payments()->create([
                'payment_method' => 'razorpay',
                'amount' => $sale->total,
                'reference_number' => $validated['payment_id'],
                'status' => 'completed',
                'processed_at' => now(),
            ]);

            return response()->json(['message' => 'Payment verified successfully']);
        }

        return response()->json(['message' => 'Payment verification failed'], 400);
    }

    public function processStripe(Request $request)
    {
        $validated = $request->validate([
            'amount' => 'required|numeric|min:0.01',
            'payment_method_id' => 'required|string',
            'sale_id' => 'required|exists:sales,id',
        ]);

        try {
            $sale = \App\Models\Sale::findOrFail($validated['sale_id']);
            
            // Check if sale is already completed or refunded
            if ($sale->status === 'completed') {
                return response()->json(['message' => 'Sale is already completed'], 400);
            }
            
            if ($sale->status === 'refunded') {
                return response()->json(['message' => 'Cannot process payment for a refunded sale'], 400);
            }
            
            $payment = $this->paymentService->processStripePayment(
                $validated['amount'],
                'usd',
                $validated['payment_method_id']
            );

            // Check if payment already exists
            $existingPayment = $sale->payments()
                ->where('reference_number', $payment['payment_intent_id'])
                ->first();
                
            if ($existingPayment) {
                return response()->json(['message' => 'Payment already processed'], 400);
            }
            
            $sale->payments()->create([
                'payment_method' => 'stripe',
                'amount' => $validated['amount'],
                'reference_number' => $payment['payment_intent_id'],
                'status' => $payment['status'] === 'succeeded' ? 'completed' : 'pending',
                'processed_at' => now(),
            ]);

            return response()->json([
                'message' => 'Payment processed successfully',
                'payment' => $payment,
            ]);
        } catch (\Exception $e) {
            return response()->json(['message' => $e->getMessage()], 400);
        }
    }
}


