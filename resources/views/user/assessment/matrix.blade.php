<section class="assessment-criteria">
    @if($environmental)
        @unless($compactMatrix ?? false)
        <h2 class="h5">Significance scoring matrix</h2>
        <p>Multiply probability, consequence, regulatory requirement, quantity, and control measure. Assessment details show the recorded weights and total.</p>
        @endunless
        @php($significanceBands = ['Below 100' => 'NS', '100–199' => 'MS', '200 and above' => 'HS'])
        <div class="assessment-matrix-grid">
            <table class="assessment-matrix-table assessment-significance-bands" aria-label="Significance scoring bands">
                <tbody>
                    <tr>
                        @foreach($significanceBands as $score => $band)
                            <td data-matrix-band="{{ $band }}">
                                <span class="assessment-significance-band">
                                    <span>{{ $score }}</span>
                                    @include('user.assessment.rating', ['rating' => $band])
                                </span>
                            </td>
                        @endforeach
                    </tr>
                </tbody>
            </table>
        </div>
    @else
        @unless($compactMatrix ?? false)
        <h2 class="h5">4 × 4 risk matrix</h2>
        <p>Multiply likelihood by severity. Assessment details show each hazard’s original and residual scores.</p>
        @endunless
        <div class="assessment-matrix-grid">
            <table class="assessment-matrix-table">
                <caption>Likelihood ↓ · Severity →</caption>
                <thead><tr><th scope="col">{{ ($compactMatrix ?? false) ? "L × S" : "Likelihood / severity" }}</th>@foreach(range(1, 4) as $severity)<th scope="col">{{ $severity }}</th>@endforeach</tr></thead>
                <tbody>
                    @foreach(range(1, 4) as $likelihood)
                        <tr>
                            <th scope="row">{{ $likelihood }}</th>
                            @foreach(range(1, 4) as $severity)
                                @php($score = $likelihood * $severity)
                                @php($band = $score < 4 ? 'low' : ($score < 8 ? 'medium' : 'high'))
                                <td data-matrix-likelihood="{{ $likelihood }}" data-matrix-severity="{{ $severity }}"><span class="assessment-rating assessment-rating-{{ $band }}">{{ $score }} · {{ ucfirst($band) }}</span></td>
                            @endforeach
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</section>
