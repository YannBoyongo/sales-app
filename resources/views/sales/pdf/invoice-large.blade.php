<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Facture {{ $sale->reference }}</title>
    <style>
        @page { margin: 28px 32px; }
        * { box-sizing: border-box; }
        body {
            font-family: DejaVu Sans, sans-serif;
            font-size: 8pt;
            color: #000;
            line-height: 1.2;
            margin: 0;
        }
        table { border-collapse: collapse; width: 100%; }
        .header td { vertical-align: top; padding: 0 0 6px 0; }
        .shop { font-size: 11pt; font-weight: bold; margin: 0 0 2px 0; }
        .meta { font-size: 7.5pt; color: #333; margin: 0; }
        .logo img { max-width: 64px; max-height: 40px; display: block; }
        .doc { margin: 6px 0 8px 0; font-size: 7.5pt; }
        .doc strong { font-size: 9pt; }
        .bill { margin-bottom: 8px; font-size: 7.5pt; }
        .bill td { padding: 1px 8px 1px 0; vertical-align: top; width: 50%; }
        .bill .lbl { color: #444; }
        table.items { border: 1px solid #000; }
        table.items th {
            font-size: 7pt;
            font-weight: bold;
            text-align: left;
            padding: 3px 4px;
            border: 1px solid #000;
            background: #f5f5f5;
        }
        table.items th.r { text-align: right; }
        table.items td {
            font-size: 7.5pt;
            padding: 2px 4px;
            border: 1px solid #ccc;
            vertical-align: top;
        }
        table.items td.r { text-align: right; white-space: nowrap; }
        table.items tr { page-break-inside: avoid; }
        .totals {
            margin-top: 6px;
            width: 42%;
            margin-left: auto;
            font-size: 7.5pt;
        }
        .totals td { padding: 2px 0; }
        .totals .r { text-align: right; }
        .totals .grand { font-weight: bold; font-size: 8.5pt; border-top: 1px solid #000; }
    </style>
</head>
<body>
    @php
        $baseAmount = (string) ($sale->subtotal_amount ?? $sale->total_amount ?? '0');
        $discountValue = $sale->isPendingDiscount()
            ? (string) ($sale->discount_requested_amount ?? '0')
            : (string) ($sale->discount_amount ?? '0');
        $finalAmount = $sale->expectedPayableAmount();
    @endphp

    <table class="header">
        <tr>
            @if (!empty($logoDataUrl))
                <td style="width: 70px;" class="logo">
                    <img src="{{ $logoDataUrl }}" alt="">
                </td>
            @endif
            <td>
                <p class="shop">{{ $setting?->shopname ?? config('app.name', 'Commerce') }}</p>
                <p class="meta">
                    @if ($setting?->address){{ $setting->address }}@endif
                    @if ($setting?->phone) · {{ $setting->phone }}@endif
                    @if ($setting?->email) · {{ $setting->email }}@endif
                </p>
                @if ($setting && ($setting->rccm || $setting->idnat || $setting->nif))
                    <p class="meta">
                        @if ($setting->rccm)RCCM {{ $setting->rccm }}@endif
                        @if ($setting->idnat) · ID NAT {{ $setting->idnat }}@endif
                        @if ($setting->nif) · NIF {{ $setting->nif }}@endif
                    </p>
                @endif
            </td>
        </tr>
    </table>

    <div class="doc">
        <strong>Facture {{ $sale->reference }}</strong>
        — {{ $sale->sold_at->translatedFormat('d/m/Y H:i') }}
        — {{ $sale->branch->name }}
    </div>

    <table class="bill">
        <tr>
            <td>
                <span class="lbl">Client :</span>
                <strong>{{ $sale->displayClientName() ?: ($sale->payment_type === 'cash' ? 'Comptant' : '—') }}</strong>
                @if ($sale->displayClientPhone())
                    · {{ $sale->displayClientPhone() }}
                @endif
            </td>
            <td>
                <span class="lbl">Vendeur :</span> {{ $sale->user->name }}
                ·
                <span class="lbl">Paiement :</span>
                @if ($sale->payment_status === \App\Models\Sale::PAYMENT_STATUS_NOT_PAID)
                    Non payé
                @elseif ($sale->payment_status === \App\Models\Sale::PAYMENT_STATUS_PARTIALLY_PAID)
                    Partiel
                @else
                    Payé
                @endif
            </td>
        </tr>
    </table>

    <table class="items">
        <thead>
            <tr>
                <th style="width: 14%;">Code</th>
                <th style="width: 38%;">Article</th>
                <th class="r" style="width: 10%;">Qté</th>
                <th class="r" style="width: 16%;">P.U.</th>
                <th class="r" style="width: 16%;">Montant</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($sale->items as $item)
                <tr>
                    <td>{{ $item->product->sku ?: '—' }}</td>
                    <td>
                        {{ $item->product->name }}
                        @if ($item->is_addon)
                            <span style="font-size: 6.5pt;"> (complément)</span>
                        @endif
                    </td>
                    <td class="r">{{ \App\Support\StockQuantity::format($item->quantity) }}</td>
                    <td class="r">{{ \App\Support\Money::usd($item->unit_price) }}</td>
                    <td class="r">{{ \App\Support\Money::usd($item->line_total) }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <table class="totals">
        <tr>
            <td>Sous-total</td>
            <td class="r">{{ \App\Support\Money::usd($baseAmount) }}</td>
        </tr>
        @if (bccomp($discountValue, '0.00', 2) === 1)
            <tr>
                <td>Remise{{ $sale->isPendingDiscount() ? ' (attente)' : '' }}</td>
                <td class="r">− {{ \App\Support\Money::usd($discountValue) }}</td>
            </tr>
        @endif
        <tr class="grand">
            <td>Total</td>
            <td class="r">{{ \App\Support\Money::usd($finalAmount) }}</td>
        </tr>
        @if ($sale->payment_type === 'credit' && bccomp((string) ($sale->balance_amount ?? '0'), '0', 2) === 1)
            <tr>
                <td>Solde dû</td>
                <td class="r">{{ \App\Support\Money::usd($sale->balance_amount) }}</td>
            </tr>
        @endif
    </table>
</body>
</html>