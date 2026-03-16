<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Purchase Order - {{ $order->po_number }}</title>
    <style>
        body { font-family: Arial, sans-serif; font-size: 12px; }
        table { width: 100%; border-collapse: collapse; }
        th, td { border: 1px solid #333; padding: 6px 8px; text-align: left; }
        th { background: #f0f0f0; }
        .header { margin-bottom: 20px; }
        .total-row { font-weight: bold; }
    </style>
</head>
<body>
    <div class="header">
        <h2>Purchase Order: {{ $order->po_number }}</h2>
        <p>Date: {{ $order->order_date?->format('Y-m-d') }}</p>
        <p>Supplier: {{ $order->supplier?->person ? trim($order->supplier->person->first_name . ' ' . $order->supplier->person->last_name) : '-' }}</p>
    </div>
    <table>
        <thead>
            <tr>
                <th>Item Name</th>
                <th>Item Code</th>
                <th>Required Qty</th>
                <th>Supplier Qty</th>
                <th>Received Qty</th>
                <th>Price</th>
                <th>Total</th>
            </tr>
        </thead>
        <tbody>
            @foreach($items as $row)
            <tr>
                <td>{{ $row['item_name'] }}</td>
                <td>{{ $row['item_code'] }}</td>
                <td>{{ number_format($row['required_qty'], 2) }}</td>
                <td>{{ number_format($row['supplier_qty'], 2) }}</td>
                <td>{{ number_format($row['received_qty'], 2) }}</td>
                <td>{{ number_format($row['price'], 2) }}</td>
                <td>{{ number_format($row['total'], 2) }}</td>
            </tr>
            @endforeach
        </tbody>
    </table>
    <p style="margin-top: 15px;"><strong>Grand Total: {{ number_format($order->total ?? 0, 2) }}</strong></p>
</body>
</html>
