<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Receipt - {{ $sale->sale_number }}</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        body {
            font-family: 'Courier New', monospace;
            font-size: 11px;
            line-height: 1.35;
            color: #000;
            background: #fff;
            padding: 10px;
        }
        .receipt {
            max-width: 300px; /* ~80mm */
            margin: 0 auto;
            background: #fff;
        }
        .header {
            text-align: center;
            border-bottom: 2px dashed #000;
            padding-bottom: 15px;
            margin-bottom: 15px;
        }
        .header h1 {
            font-size: 18px;
            font-weight: bold;
            margin-bottom: 5px;
            text-transform: uppercase;
            letter-spacing: 1px;
        }
        .header p {
            font-size: 10px;
            margin: 2px 0;
        }
        .divider {
            text-align: center;
            margin: 10px 0;
            font-size: 10px;
            color: #666;
        }
        .info {
            margin-bottom: 15px;
            padding-bottom: 10px;
            border-bottom: 1px dashed #ccc;
        }
        .info-row {
            display: flex;
            justify-content: space-between;
            margin: 4px 0;
            font-size: 11px;
        }
        .info-row strong {
            font-weight: bold;
        }
        .items {
            margin-bottom: 10px;
        }
        .item-row {
            display: flex;
            justify-content: space-between;
            margin: 4px 0;
            padding: 2px 0;
            border-bottom: 1px dotted #ddd;
        }
        .item-name {
            flex: 1;
            font-weight: bold;
            font-size: 13px; /* bigger item name */
        }
        .item-details {
            font-size: 9px;
            color: #666;
            margin-left: 10px;
            margin-top: 2px;
        }
        .item-price {
            text-align: right;
            font-weight: bold;
            font-size: 11px;
        }
        .summary {
            border-top: 2px dashed #000;
            padding-top: 8px;
            margin-top: 10px;
        }
        .summary-row {
            display: flex;
            justify-content: space-between;
            margin: 4px 0;
            font-size: 11px;
        }
        .summary-row.total {
            font-size: 15px;
            font-weight: bold;
            border-top: 2px solid #000;
            padding-top: 8px;
            margin-top: 8px;
            text-transform: uppercase;
        }
        .payments {
            margin-top: 15px;
            padding-top: 10px;
            border-top: 1px dashed #ccc;
        }
        .payments-title {
            font-weight: bold;
            margin-bottom: 8px;
            font-size: 11px;
            text-transform: uppercase;
        }
        .payment-row {
            display: flex;
            justify-content: space-between;
            margin: 4px 0;
            font-size: 11px;
        }
        .payment-row.change {
            color: #1e40af;
            font-weight: bold;
            margin-top: 8px;
            padding-top: 8px;
            border-top: 1px dashed #ccc;
        }
        .footer {
            text-align: center;
            margin-top: 20px;
            padding-top: 15px;
            border-top: 2px dashed #000;
            font-size: 10px;
        }
        .footer p {
            margin: 5px 0;
        }
        .footer .thank-you {
            font-weight: bold;
            font-size: 11px;
            margin-bottom: 8px;
        }
        @media print {
            .receipt {
                max-width: 100%;
            }
            @page {
                size: 80mm auto;
                margin: 5mm;
            }
            /* Hide browser UI elements */
            @page {
                margin: 0;
            }
            /* Ensure proper printing */
            * {
                -webkit-print-color-adjust: exact;
                print-color-adjust: exact;
            }
        }
        /* Hide when printing - only show receipt */
        @media print {
            body * {
                visibility: hidden;
            }
            .receipt, .receipt * {
                visibility: visible;
            }
            .receipt {
                position: absolute;
                left: 0;
                top: 0;
                width: 100%;
            }
        }
    </style>
</head>
<body>
    <div class="receipt">
        <div class="header">
            <h1>{{ ($location && $location->name) ? $location->name : 'Restaurant' }}</h1>
            @if($location && $location->address)
            <p>{{ $location->address }}</p>
            @endif
            @if($location && $location->phone)
            <p>Tel: {{ $location->phone }}</p>
            @endif
            @if($location && $location->email)
            <p>Email: {{ $location->email }}</p>
            @endif
            @if($location && isset($location->settings['gst_number']) && $location->settings['gst_number'])
            <p>GST: {{ $location->settings['gst_number'] }}</p>
            @endif
            <div class="divider">━━━━━━━━━━━━━━━━━━━━</div>
        </div>

        <div class="info">
            <div class="info-row">
                <span>Bill No:</span>
                <span><strong>{{ $sale->sale_number }}</strong></span>
            </div>
            <div class="info-row">
                <span>Date:</span>
                <span>{{ $sale->sale_date->format('d/m/Y H:i') }}</span>
            </div>
            @if($sale->table_number)
            <div class="info-row">
                <span>Table:</span>
                <span><strong>{{ $sale->table_number }}</strong></span>
            </div>
            @endif
            @if($sale->employee && $sale->employee->person)
            <div class="info-row">
                <span>Cashier:</span>
                <span>{{ trim(($sale->employee->person->first_name ?? '') . ' ' . ($sale->employee->person->last_name ?? '')) }}</span>
            </div>
            @endif
        </div>

        <div class="divider">━━━━━━━━━━━━━━━━━━━━</div>

        <div class="items">
            @foreach($sale->items as $item)
            <div class="item-row">
                <div style="flex: 1;">
                    <div class="item-name">{{ $item->menuItem->name ?? 'Item' }}</div>
                    <div class="item-details">
                        Qty: {{ number_format($item->quantity, 2) }} × ₹{{ number_format($item->unit_price, 2) }}
                        @if($item->discount_amount > 0)
                        | Disc: ₹{{ number_format($item->discount_amount, 2) }}
                        @endif
                        @if($item->tax_rate > 0)
                        | Tax: {{ number_format($item->tax_rate, 2) }}%
                        @endif
                    </div>
                </div>
                <div class="item-price">₹{{ number_format($item->total, 2) }}</div>
            </div>
            @endforeach
        </div>

        <div class="divider">━━━━━━━━━━━━━━━━━━━━</div>

        <div class="summary">
            <div class="summary-row">
                <span>Subtotal:</span>
                <span>₹{{ number_format($sale->subtotal, 2) }}</span>
            </div>
            @if($sale->tax_amount > 0)
            <div class="summary-row">
                <span>Tax:</span>
                <span>₹{{ number_format($sale->tax_amount, 2) }}</span>
            </div>
            @endif
            @if($sale->discount_amount > 0)
            <div class="summary-row">
                <span>Discount:</span>
                <span>-₹{{ number_format($sale->discount_amount, 2) }}</span>
            </div>
            @endif
            <div class="summary-row total">
                <span>TOTAL:</span>
                <span>₹{{ number_format($sale->total, 2) }}</span>
            </div>
        </div>

        @if($sale->payments && $sale->payments->count() > 0)
        <div class="payments">
            <div class="payments-title">Payment Details</div>
            @foreach($sale->payments as $payment)
            @if($payment->payment_method !== 'refund' && $payment->status === 'completed')
            <div class="payment-row">
                <span>{{ ucfirst(str_replace('_', ' ', $payment->payment_method)) }}:</span>
                <span>₹{{ number_format($payment->amount, 2) }}</span>
            </div>
            @endif
            @endforeach
            @if($sale->payments->where('payment_method', 'refund')->sum('amount') < 0)
            <div class="payment-row" style="color: red;">
                <span>Refund:</span>
                <span>₹{{ number_format(abs($sale->payments->where('payment_method', 'refund')->sum('amount')), 2) }}</span>
            </div>
            @endif
            @php
                $totalPaid = $sale->payments->where('payment_method', '!=', 'refund')->where('status', 'completed')->sum('amount');
                $change = $totalPaid - $sale->total;
            @endphp
            @if($change > 0)
            <div class="payment-row" style="margin-top: 8px; padding-top: 8px; border-top: 1px dashed #ccc;">
                <span style="font-weight: bold;">Total Paid:</span>
                <span style="font-weight: bold;">₹{{ number_format($totalPaid, 2) }}</span>
            </div>
            <div class="payment-row change">
                <span>Change:</span>
                <span>₹{{ number_format($change, 2) }}</span>
            </div>
            @endif
        </div>
        @endif

        <div class="divider">━━━━━━━━━━━━━━━━━━━━</div>

        <div class="footer">
            <p class="thank-you">Thank you for your visit!</p>
            <p>Visit us again soon</p>
            <p style="margin-top: 10px; font-size: 9px;">Printed: {{ now()->format('d/m/Y H:i:s') }}</p>
        </div>
    </div>

    <script>
        // Auto-print when page loads
        window.onload = function() {
            // Small delay to ensure content is fully rendered
            setTimeout(function() {
                window.print();
            }, 250);
        };

        // Also handle print dialog close
        window.onafterprint = function() {
            // Optionally close the window after printing
            // window.close();
        };
    </script>
</body>
</html>

