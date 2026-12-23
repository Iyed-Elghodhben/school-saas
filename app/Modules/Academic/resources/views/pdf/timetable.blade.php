<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<style>
  body { font-family: DejaVu Sans, sans-serif; font-size: 10px; color: #333; }
  h2   { text-align: center; margin-bottom: 4px; font-size: 14px; }
  p.subtitle { text-align: center; margin: 0 0 12px; color: #666; font-size: 10px; }
  table { width: 100%; border-collapse: collapse; table-layout: fixed; }
  th    { background: #1a56db; color: #fff; padding: 6px 4px; text-align: center; font-size: 9px; }
  td    { border: 1px solid #ccc; padding: 4px; vertical-align: top; min-height: 30px; }
  td.day-label { background: #f3f4f6; font-weight: bold; text-align: center; width: 80px; }
  .slot { background: #eff6ff; border-left: 3px solid #1a56db; border-radius: 2px;
          padding: 3px 4px; margin-bottom: 3px; }
  .slot .time    { font-size: 8px; color: #555; }
  .slot .subject { font-weight: bold; font-size: 9px; }
  .slot .class   { font-size: 8px; color: #444; }
  .slot .teacher { font-size: 8px; color: #666; }
  .slot .room    { font-size: 8px; color: #888; font-style: italic; }
  .empty         { color: #ccc; text-align: center; font-size: 8px; padding-top: 8px; }
  .footer        { margin-top: 10px; text-align: right; font-size: 8px; color: #aaa; }
</style>
</head>
<body>

<h2>Emploi du Temps</h2>
<p class="subtitle">Généré le {{ now()->format('d/m/Y H:i') }}</p>

@if($slots->isEmpty())
  <p style="text-align:center;color:#999;">Aucun créneau trouvé pour les filtres sélectionnés.</p>
@else
  @php
    // Collect all unique time columns (start–end pairs)
    $times = $slots->map(fn($s) => substr($s->start_time,0,5).'–'.substr($s->end_time,0,5))
                   ->unique()->sort()->values();
  @endphp

  <table>
    <thead>
      <tr>
        <th style="width:80px;">Jour</th>
        @foreach($times as $t)
          <th>{{ $t }}</th>
        @endforeach
      </tr>
    </thead>
    <tbody>
      @foreach($dayLabels as $dayNum => $dayName)
        @php $daySlots = $grid[$dayNum] ?? []; @endphp
        <tr>
          <td class="day-label">{{ $dayName }}</td>
          @foreach($times as $t)
            @php
              [$ts, $te] = explode('–', $t);
              $matching = collect($daySlots)->filter(fn($s) =>
                substr($s->start_time,0,5) === $ts && substr($s->end_time,0,5) === $te
              );
            @endphp
            <td>
              @forelse($matching as $slot)
                <div class="slot">
                  <div class="subject">{{ $slot->subject->name ?? '—' }}</div>
                  <div class="class">{{ $slot->schoolClass->name ?? '—' }}</div>
                  <div class="teacher">{{ $slot->teacher->name ?? '—' }}</div>
                  @if($slot->room)
                    <div class="room">{{ $slot->room->name }}</div>
                  @endif
                </div>
              @empty
                <div class="empty">—</div>
              @endforelse
            </td>
          @endforeach
        </tr>
      @endforeach
    </tbody>
  </table>
@endif

<div class="footer">Total : {{ $slots->count() }} créneau(x)</div>
</body>
</html>
