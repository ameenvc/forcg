@if(!empty($champion) && (!empty($championWelcome) || $showChampionCard))
    <section class="card mb-3" aria-label="CG Champion">
        <div class="card-body d-flex align-items-center">
            <img src="{{ $champion['avatar_url'] }}"
                width="44" height="44" class="rounded-circle mr-3" alt="">
            <div>
                <strong>{{ $championWelcome ? 'Congratulations, '.$champion['name'].'!' : $champion['name'] }}</strong>
                <p class="mb-1">CG Champion · {{ $champion['total'] }} verified records in the last 90 days</p>
                <a href="{{ route('user.profile') }}">View your profile badges</a>
            </div>
        </div>
    </section>
@endif
