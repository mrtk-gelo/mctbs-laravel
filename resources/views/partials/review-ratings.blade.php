@php
    $ratings = [
        ['label' => 'Service', 'value' => $review->service_rating],
        ['label' => 'Room / Accommodation', 'value' => $review->accommodation_rating],
        ['label' => 'Environment', 'value' => $review->environment_rating],
        ['label' => 'Overall Experience', 'value' => $review->rating],
    ];
@endphp

<div role="group" aria-label="Ratings by category" style="display:flex;flex-direction:column;gap:6px;margin-top:8px">
    @foreach ($ratings as $category)
        @if ($category['value'] !== null)
            <div style="display:flex;align-items:center;gap:8px;flex-wrap:wrap">
                <span>{{ $category['label'] }}</span>
                <span role="img" aria-label="{{ $category['label'] }}: {{ $category['value'] }} out of 5 stars" style="color:#d88230">
                    @for ($star = 1; $star <= 5; $star++)
                        <i class="fa fa-star{{ $star <= $category['value'] ? '' : '-o' }}" aria-hidden="true"></i>
                    @endfor
                </span>
                <span>{{ $category['value'] }} / 5</span>
            </div>
        @endif
    @endforeach
</div>
