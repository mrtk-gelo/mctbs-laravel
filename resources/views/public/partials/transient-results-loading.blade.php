<div>
    <!-- It always seems impossible until it is done. - Nelson Mandela -->
</div>
<div
    class="transient-results-loading"
    id="transient-results-loading"
    data-search-loading
    aria-hidden="true"
    hidden
>
    <p class="transient-results-loading-label">
        <span class="transient-results-loading-indicator"></span>
        <span>Updating transient homes…</span>
    </p>

    @foreach (range(1, 3) as $card)
        <div class="transient-skeleton-card">
            <span class="transient-skeleton-block transient-skeleton-image"></span>
            <div class="transient-skeleton-body">
                <span class="transient-skeleton-block transient-skeleton-title"></span>
                <span class="transient-skeleton-block transient-skeleton-location"></span>
                <span class="transient-skeleton-block transient-skeleton-description"></span>
                <span class="transient-skeleton-block transient-skeleton-description is-short"></span>
                <span class="transient-skeleton-block transient-skeleton-meta"></span>
            </div>
        </div>
    @endforeach
</div>
