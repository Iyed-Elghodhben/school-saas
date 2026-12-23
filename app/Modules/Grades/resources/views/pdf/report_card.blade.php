<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<style>
  body      { font-family: DejaVu Sans, sans-serif; font-size: 11px; color: #1a1a1a; margin: 0; padding: 20px; }
  .header   { display: table; width: 100%; border-bottom: 3px solid #1a56db; padding-bottom: 10px; margin-bottom: 16px; }
  .logo-col { display: table-cell; width: 80px; vertical-align: middle; }
  .title-col{ display: table-cell; vertical-align: middle; padding-left: 14px; }
  h1        { font-size: 16px; margin: 0 0 2px; color: #1a56db; }
  h2        { font-size: 13px; margin: 0; color: #333; }
  .info-box { border: 1px solid #ddd; padding: 8px 12px; margin-bottom: 14px; background: #f9fafb; border-radius: 4px; }
  .info-box table { width: 100%; }
  .info-box td    { padding: 2px 8px; font-size: 10px; }
  .info-box td:first-child { font-weight: bold; width: 140px; }
  table.grades { width: 100%; border-collapse: collapse; margin-bottom: 14px; }
  table.grades th { background: #1a56db; color: #fff; padding: 6px 8px; text-align: left; font-size: 10px; }
  table.grades td { border: 1px solid #ddd; padding: 5px 8px; font-size: 10px; }
  table.grades tr:nth-child(even) td { background: #f3f4f6; }
  .subject-header td { background: #e8f0fe; font-weight: bold; font-size: 10px; }
  .avg-row td { font-weight: bold; background: #fef3c7; }
  .footer-box { border: 2px solid #1a56db; padding: 10px 16px; text-align: center; margin-top: 10px; border-radius: 4px; }
  .mention    { font-size: 16px; font-weight: bold; color: #1a56db; }
  .general    { font-size: 13px; margin-bottom: 4px; }
  .signature  { margin-top: 40px; text-align: right; font-size: 10px; color: #888; }
</style>
</head>
<body>

{{-- Header --}}
<div class="header">
  <div class="title-col">
    <h1>{{ $school->name ?? 'École' }}</h1>
    <h2>Bulletin de Notes — {{ $card->trimester === 0 ? 'Annuel' : ($card->trimester . 'er Trimestre') }}</h2>
  </div>
</div>

{{-- Student info --}}
<div class="info-box">
  <table>
    <tr>
      <td>Élève :</td>
      <td>{{ $card->student->first_name }} {{ $card->student->last_name }}</td>
      <td>Année scolaire :</td>
      <td>{{ $card->academicYear->name ?? '—' }}</td>
    </tr>
    <tr>
      <td>Période :</td>
      <td>{{ $card->trimester === 0 ? 'Annuel' : $card->trimester . 'er Trimestre' }}</td>
      <td>Généré le :</td>
      <td>{{ now()->format('d/m/Y') }}</td>
    </tr>
  </table>
</div>

{{-- Grades table --}}
@php $trimData = $card->grade_data; @endphp

@if(empty($trimData['subjects']))
  <p style="color:#999;text-align:center;">Aucune note disponible pour cette période.</p>
@else
<table class="grades">
  <thead>
    <tr>
      <th style="width:30%">Matière / Examen</th>
      <th>Type</th>
      <th>Note</th>
      <th>/</th>
      <th>Coeff.</th>
      <th>Note/20</th>
      <th>Commentaire</th>
    </tr>
  </thead>
  <tbody>
    @foreach($trimData['subjects'] as $sub)
      <tr class="subject-header">
        <td colspan="5"><strong>{{ $sub['subject'] }}</strong></td>
        <td colspan="2" style="text-align:right">Moy. : <strong>{{ number_format($sub['average'], 2) }}/20</strong></td>
      </tr>
      @foreach($sub['grades'] as $g)
      <tr>
        <td style="padding-left:16px">{{ $g['exam_name'] }}</td>
        <td>{{ $g['exam_type'] }}</td>
        <td style="text-align:center">{{ number_format($g['score'], 2) }}</td>
        <td style="text-align:center">{{ $g['max_score'] }}</td>
        <td style="text-align:center">× {{ $g['coefficient'] }}</td>
        <td style="text-align:center">{{ number_format($g['normalized'], 2) }}</td>
        <td style="color:#666;font-size:9px">{{ $g['comment'] ?? '' }}</td>
      </tr>
      @endforeach
    @endforeach
  </tbody>
</table>
@endif

{{-- Footer: general average + mention --}}
<div class="footer-box">
  <div class="general">Moyenne générale :
    <strong>{{ isset($trimData['general_average']) ? number_format($trimData['general_average'], 2) . ' / 20' : '—' }}</strong>
  </div>
  @if(isset($trimData['mention']))
    <div class="mention">{{ $trimData['mention'] }}</div>
  @endif
</div>

<div class="signature">
  Directeur(trice) : ___________________________
  &nbsp;&nbsp;&nbsp;
  Cachet de l'école
</div>

</body>
</html>
