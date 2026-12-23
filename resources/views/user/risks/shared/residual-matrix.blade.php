<table class="rf-risk-matrix" data-residual-matrix>
<caption>3 × 3 risk matrix <span>Residual likelihood ↓ · Impact →</span></caption>
<thead><tr><th scope="col">Level</th>@foreach(['Low','Moderate','High'] as $label)<th scope="col">{{ $label }}<br>{{ $loop->iteration }}</th>@endforeach</tr></thead>
<tbody>@foreach(['Low','Moderate','High'] as $likelihoodLabel)@php($likelihoodFactor=$loop->iteration)<tr><th scope="row">{{ $likelihoodLabel }} · {{ $likelihoodFactor }}</th>@for($impactFactor=1;$impactFactor<=3;$impactFactor++)@php($score=$impactFactor*$likelihoodFactor)@php($rating=$score>=6?'High':($score>=3?'Moderate':'Low'))<td data-impact="{{ $impactFactor }}" data-likelihood="{{ $likelihoodFactor }}" data-rating="{{ $rating }}"><b>{{ $score }}</b><span>{{ $rating }}</span></td>@endfor</tr>@endforeach</tbody>
</table>
