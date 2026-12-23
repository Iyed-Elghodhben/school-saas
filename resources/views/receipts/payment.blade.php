<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <style>
    * { box-sizing: border-box; margin: 0; padding: 0; }
    body {
      font-family: DejaVu Sans, Arial, sans-serif;
      font-size: 12px;
      color: #1a1a1a;
      padding: 40px;
      background: #fff;
    }

    /* Header */
    .header {
      display: flex;
      justify-content: space-between;
      align-items: flex-start;
      border-bottom: 2px solid #4f46e5;
      padding-bottom: 20px;
      margin-bottom: 24px;
    }
    .school-name {
      font-size: 18px;
      font-weight: bold;
      color: #4f46e5;
    }
    .school-meta {
      font-size: 10px;
      color: #6b7280;
      margin-top: 4px;
      line-height: 1.6;
    }
    .receipt-title {
      text-align: right;
    }
    .receipt-title h1 {
      font-size: 20px;
      font-weight: bold;
      color: #111827;
      letter-spacing: 1px;
      text-transform: uppercase;
    }
    .receipt-number {
      font-size: 11px;
      color: #6b7280;
      margin-top: 4px;
    }

    /* Status badge */
    .status-row {
      text-align: right;
      margin-top: 8px;
    }
    .badge {
      display: inline-block;
      padding: 3px 10px;
      border-radius: 20px;
      font-size: 10px;
      font-weight: bold;
      text-transform: uppercase;
      letter-spacing: 0.5px;
    }
    .badge-paid     { background: #d1fae5; color: #065f46; }
    .badge-partial  { background: #fef3c7; color: #92400e; }
    .badge-pending  { background: #e0e7ff; color: #3730a3; }
    .badge-overdue  { background: #fee2e2; color: #991b1b; }

    /* Sections */
    .section {
      margin-bottom: 20px;
    }
    .section-title {
      font-size: 10px;
      font-weight: bold;
      color: #6b7280;
      text-transform: uppercase;
      letter-spacing: 0.8px;
      border-bottom: 1px solid #e5e7eb;
      padding-bottom: 4px;
      margin-bottom: 10px;
    }

    /* Info grid */
    .info-grid {
      display: table;
      width: 100%;
    }
    .info-row {
      display: table-row;
    }
    .info-label {
      display: table-cell;
      width: 38%;
      color: #6b7280;
      padding: 3px 0;
      font-size: 11px;
    }
    .info-value {
      display: table-cell;
      font-weight: 600;
      color: #111827;
      padding: 3px 0;
      font-size: 11px;
    }

    /* Payment table */
    table.amounts {
      width: 100%;
      border-collapse: collapse;
      margin-top: 6px;
    }
    table.amounts thead tr {
      background: #f3f4f6;
    }
    table.amounts th {
      text-align: left;
      padding: 8px 12px;
      font-size: 10px;
      font-weight: bold;
      color: #6b7280;
      text-transform: uppercase;
      letter-spacing: 0.5px;
    }
    table.amounts td {
      padding: 10px 12px;
      font-size: 12px;
      border-bottom: 1px solid #f3f4f6;
    }
    table.amounts .text-right { text-align: right; }
    table.amounts .amount { font-weight: bold; color: #111827; }
    table.amounts .paid-amount { color: #059669; font-weight: bold; }
    table.amounts .balance {
      @if($payment->amount_due - $payment->amount_paid > 0) color: #dc2626; @endif
      font-weight: bold;
    }
    .separator { height: 1px; background: #e5e7eb; margin: 16px 0; }

    /* Footer */
    .footer {
      margin-top: 40px;
      border-top: 1px solid #e5e7eb;
      padding-top: 16px;
      display: flex;
      justify-content: space-between;
      align-items: center;
    }
    .footer-note {
      font-size: 9px;
      color: #9ca3af;
    }
    .generated-at {
      font-size: 9px;
      color: #9ca3af;
    }
    .signature-box {
      text-align: center;
      min-width: 140px;
    }
    .signature-line {
      border-top: 1px solid #374151;
      margin-top: 40px;
      margin-bottom: 4px;
    }
    .signature-label {
      font-size: 9px;
      color: #6b7280;
    }
  </style>
</head>
<body>

  <!-- Header -->
  <div class="header">
    <div>
      <div class="school-name">{{ $school->name }}</div>
      @if($school->name_ar)
        <div style="font-size:13px;color:#4f46e5;margin-top:2px;">{{ $school->name_ar }}</div>
      @endif
      <div class="school-meta">
        @if($school->address) {{ $school->address }}@if($school->city), {{ $school->city }}@endif<br>@endif
        @if($school->phone) Tél : {{ $school->phone }}<br>@endif
        @if($school->email) {{ $school->email }}@endif
      </div>
    </div>
    <div class="receipt-title">
      <h1>Reçu de paiement</h1>
      <div class="receipt-number">N° {{ str_pad($payment->id, 6, '0', STR_PAD_LEFT) }}</div>
      <div class="status-row">
        @php
          $badgeClass = match($payment->status) {
            'paid'    => 'badge-paid',
            'partial' => 'badge-partial',
            'overdue' => 'badge-overdue',
            default   => 'badge-pending',
          };
          $statusLabel = match($payment->status) {
            'paid'    => 'Payé',
            'partial' => 'Partiel',
            'overdue' => 'En retard',
            default   => 'En attente',
          };
        @endphp
        <span class="badge {{ $badgeClass }}">{{ $statusLabel }}</span>
      </div>
    </div>
  </div>

  <!-- Student section -->
  <div class="section">
    <div class="section-title">Élève</div>
    <div class="info-grid">
      <div class="info-row">
        <div class="info-label">Nom complet</div>
        <div class="info-value">{{ $payment->student->first_name }} {{ $payment->student->last_name }}</div>
      </div>
      @if($payment->student->first_name_ar || $payment->student->last_name_ar)
      <div class="info-row">
        <div class="info-label">الاسم</div>
        <div class="info-value" dir="rtl">{{ $payment->student->first_name_ar }} {{ $payment->student->last_name_ar }}</div>
      </div>
      @endif
      @if($payment->student->parent_name)
      <div class="info-row">
        <div class="info-label">Parent / Tuteur</div>
        <div class="info-value">{{ $payment->student->parent_name }}</div>
      </div>
      @endif
      @if($payment->student->parent_phone)
      <div class="info-row">
        <div class="info-label">Tél. parent</div>
        <div class="info-value">{{ $payment->student->parent_phone }}</div>
      </div>
      @endif
    </div>
  </div>

  <!-- Payment details -->
  <div class="section">
    <div class="section-title">Détails du paiement</div>
    <table class="amounts">
      <thead>
        <tr>
          <th>Libellé</th>
          <th>Échéance</th>
          <th class="text-right">Montant dû</th>
          <th class="text-right">Montant payé</th>
          <th class="text-right">Solde restant</th>
        </tr>
      </thead>
      <tbody>
        <tr>
          <td>{{ $payment->label }}</td>
          <td>{{ $payment->due_date->format('d/m/Y') }}</td>
          <td class="text-right amount">{{ number_format($payment->amount_due, 3, ',', ' ') }} TND</td>
          <td class="text-right paid-amount">{{ number_format($payment->amount_paid, 3, ',', ' ') }} TND</td>
          <td class="text-right balance">
            @php $balance = $payment->amount_due - $payment->amount_paid; @endphp
            {{ number_format($balance, 3, ',', ' ') }} TND
          </td>
        </tr>
      </tbody>
    </table>
  </div>

  <!-- Payment info -->
  @if($payment->paid_at || $payment->payment_method || $payment->reference)
  <div class="section">
    <div class="section-title">Informations de règlement</div>
    <div class="info-grid">
      @if($payment->paid_at)
      <div class="info-row">
        <div class="info-label">Date de paiement</div>
        <div class="info-value">{{ $payment->paid_at->format('d/m/Y à H:i') }}</div>
      </div>
      @endif
      @if($payment->payment_method)
      <div class="info-row">
        <div class="info-label">Mode de règlement</div>
        <div class="info-value">{{ match($payment->payment_method) {
          'cash'          => 'Espèces',
          'bank_transfer' => 'Virement bancaire',
          'cheque'        => 'Chèque',
          'online'        => 'Paiement en ligne',
          default         => $payment->payment_method,
        } }}</div>
      </div>
      @endif
      @if($payment->reference)
      <div class="info-row">
        <div class="info-label">Référence</div>
        <div class="info-value">{{ $payment->reference }}</div>
      </div>
      @endif
    </div>
  </div>
  @endif

  <!-- Fee structure -->
  @if($payment->feeStructure)
  <div class="section">
    <div class="section-title">Structure de frais</div>
    <div class="info-grid">
      <div class="info-row">
        <div class="info-label">Désignation</div>
        <div class="info-value">{{ $payment->feeStructure->name }}</div>
      </div>
      @if($payment->feeStructure->academicYear)
      <div class="info-row">
        <div class="info-label">Année scolaire</div>
        <div class="info-value">{{ $payment->feeStructure->academicYear->name }}</div>
      </div>
      @endif
    </div>
  </div>
  @endif

  <!-- Signature row -->
  <div class="footer">
    <div>
      <div class="footer-note">Ce reçu est généré automatiquement et fait foi de paiement.</div>
      <div class="generated-at">Édité le {{ now()->format('d/m/Y à H:i') }}</div>
    </div>
    <div class="signature-box">
      <div class="signature-line"></div>
      <div class="signature-label">Signature &amp; cachet de l'école</div>
    </div>
  </div>

</body>
</html>
