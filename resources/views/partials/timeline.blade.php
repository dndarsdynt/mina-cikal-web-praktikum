@foreach ($stages as $idx => $stage)
  @php
    $stateClasses = trim(implode(' ', array_filter([
      $stage['isPast'] ? 'is-done' : '',
      $stage['isCurrent'] ? 'is-current' : '',
      $stage['isPending'] ? 'is-pending' : '',
    ])));
  @endphp

  <div class="timeline-step-row {{ $stateClasses }}">
    <div class="timeline-node-col">
      <div class="timeline-bullet">
        @if ($stage['isPast'])
          {!! svg_icon('check') !!}
        @elseif ($stage['isCurrent'])
          {!! svg_icon($stage['icon']) !!}
        @else
          <span class="bullet-dot"></span>
        @endif
      </div>
      @if ($idx < count($stages) - 1)
        <div class="timeline-line"></div>
      @endif
    </div>

    <div>
      <div class="flex-row">
        <strong class="timeline-stage-title">{{ $stage['label'] }}</strong>
        @if ($stage['isCurrent'])
          <span class="badge badge--pill-brand timeline-badge">Tahap Saat Ini</span>
        @elseif ($stage['isPast'])
          <span class="badge badge--ok timeline-badge">Selesai</span>
        @endif
      </div>
      <span class="muted small timeline-stage-sub">{{ $stage['sub'] }}</span>
    </div>

    <div class="text-right">
      <span class="muted small timeline-time">{{ $stage['time'] }}</span>
    </div>
  </div>
@endforeach
