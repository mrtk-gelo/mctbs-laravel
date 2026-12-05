@php
    $tiers = $pricingTiers ?: [['min_guest_count' => 1, 'pricing_type' => 'fixed', 'price' => '']];
@endphp

<div class="form-row">
    <div class="form-group" style="flex:1">
        <label class="required" for="pricing_mode">Pricing mode</label>
        <select id="pricing_mode" name="pricing_mode" required>
            @foreach (['Per Unit', 'Per Head', 'Mixed'] as $mode)
                <option value="{{ $mode }}" @selected($pricingMode === $mode)>{{ $mode }}</option>
            @endforeach
        </select>
        @error('pricing_mode')<p class="form-hint text-danger">{{ $message }}</p>@enderror
    </div>
    <div class="form-group" id="unit-price-group" style="flex:1">
        <label class="required" for="price" data-pricing-label="Per Unit">Price per unit per night (₱)</label>
        <label class="required" for="price" data-pricing-label="Per Head" hidden>Price per paying head per night (₱)</label>
        <input id="price" type="number" name="price" value="{{ $price }}" min="0" step="0.01" required>
        @error('price')<p class="form-hint text-danger">{{ $message }}</p>@enderror
    </div>
</div>
<div class="form-group" id="extra-guest-fee-group" data-pricing-mode="Per Unit">
    <label class="required" for="extra_guest_fee">Extra guest fee per paying guest per night (₱)</label>
    <input id="extra_guest_fee" type="number" name="extra_guest_fee" value="{{ $extraGuestFee }}" min="0" step="0.01" required>
    @error('extra_guest_fee')<p class="form-hint text-danger">{{ $message }}</p>@enderror
</div>
<div class="form-group" id="mixed-pricing-group" hidden>
    <label>Mixed pricing tiers</label>
    <p class="form-hint">Each tier applies from its minimum guest count until the next tier. Use fixed for a room rate or per head for a rate charged to each paying guest.</p>
    <div data-mixed-pricing-tiers>
        @foreach ($tiers as $index => $tier)
            <div class="form-row" data-mixed-pricing-tier>
                <div class="form-group" style="flex:1">
                    <label for="pricing-tier-min-{{ $index }}">From paying guests</label>
                    <input id="pricing-tier-min-{{ $index }}" type="number" name="pricing_tiers[{{ $index }}][min_guest_count]" value="{{ $tier['min_guest_count'] ?? '' }}" min="1" required data-tier-field="min_guest_count">
                    @error("pricing_tiers.$index.min_guest_count")<p class="form-hint text-danger">{{ $message }}</p>@enderror
                </div>
                <div class="form-group" style="flex:1">
                    <label for="pricing-tier-type-{{ $index }}">Charge type</label>
                    <select id="pricing-tier-type-{{ $index }}" name="pricing_tiers[{{ $index }}][pricing_type]" required data-tier-field="pricing_type">
                        <option value="fixed" @selected(($tier['pricing_type'] ?? 'fixed') === 'fixed')>Fixed per unit</option>
                        <option value="per_head" @selected(($tier['pricing_type'] ?? 'fixed') === 'per_head')>Per paying guest</option>
                    </select>
                    @error("pricing_tiers.$index.pricing_type")<p class="form-hint text-danger">{{ $message }}</p>@enderror
                </div>
                <div class="form-group" style="flex:1">
                    <label for="pricing-tier-price-{{ $index }}">Price per night (₱)</label>
                    <input id="pricing-tier-price-{{ $index }}" type="number" name="pricing_tiers[{{ $index }}][price]" value="{{ $tier['price'] ?? '' }}" min="0.01" step="0.01" required data-tier-field="price">
                    @error("pricing_tiers.$index.price")<p class="form-hint text-danger">{{ $message }}</p>@enderror
                </div>
                <button type="button" class="btn btn-outline btn-sm" data-remove-pricing-tier aria-label="Remove pricing tier">Remove</button>
            </div>
        @endforeach
    </div>
    @error('pricing_tiers')<p class="form-hint text-danger">{{ $message }}</p>@enderror
    <button type="button" class="btn btn-outline btn-sm" data-add-pricing-tier>Add pricing tier</button>
    <template data-pricing-tier-template>
        <div class="form-row" data-mixed-pricing-tier>
            <div class="form-group" style="flex:1">
                <label>From paying guests</label>
                <input type="number" name="pricing_tiers[__INDEX__][min_guest_count]" min="1" required data-tier-field="min_guest_count">
            </div>
            <div class="form-group" style="flex:1">
                <label>Charge type</label>
                <select name="pricing_tiers[__INDEX__][pricing_type]" required data-tier-field="pricing_type">
                    <option value="fixed">Fixed per unit</option>
                    <option value="per_head">Per paying guest</option>
                </select>
            </div>
            <div class="form-group" style="flex:1">
                <label>Price per night (₱)</label>
                <input type="number" name="pricing_tiers[__INDEX__][price]" min="0.01" step="0.01" required data-tier-field="price">
            </div>
            <button type="button" class="btn btn-outline btn-sm" data-remove-pricing-tier aria-label="Remove pricing tier">Remove</button>
        </div>
    </template>
</div>
<script>
    const pricingModeSelect = document.getElementById('pricing_mode');
    const unitPriceGroup = document.getElementById('unit-price-group');
    const unitPriceInput = document.getElementById('price');
    const extraGuestFeeGroup = document.getElementById('extra-guest-fee-group');
    const extraGuestFeeInput = document.getElementById('extra_guest_fee');
    const mixedPricingGroup = document.getElementById('mixed-pricing-group');
    const mixedPricingTiers = mixedPricingGroup.querySelector('[data-mixed-pricing-tiers]');
    const pricingTierTemplate = mixedPricingGroup.querySelector('[data-pricing-tier-template]');
    const pricingLabels = document.querySelectorAll('[data-pricing-label]');

    function updatePricingFields() {
        const isPerUnit = pricingModeSelect.value === 'Per Unit';
        const isMixed = pricingModeSelect.value === 'Mixed';
        unitPriceGroup.hidden = isMixed;
        unitPriceInput.disabled = isMixed;
        unitPriceInput.required = !isMixed;
        extraGuestFeeGroup.hidden = !isPerUnit;
        extraGuestFeeInput.disabled = !isPerUnit;
        extraGuestFeeInput.required = isPerUnit;
        mixedPricingGroup.hidden = !isMixed;
        mixedPricingTiers.querySelectorAll('input, select').forEach((field) => {
            field.disabled = !isMixed;
        });
        pricingLabels.forEach((label) => {
            const isVisible = label.dataset.pricingLabel === pricingModeSelect.value;
            label.hidden = !isVisible;
        });
    }

    function reindexPricingTiers() {
        const rows = [...mixedPricingTiers.querySelectorAll('[data-mixed-pricing-tier]')];
        rows.forEach((row, index) => {
            row.querySelectorAll('[data-tier-field]').forEach((field) => {
                field.name = `pricing_tiers[${index}][${field.dataset.tierField}]`;
            });
            row.querySelector('[data-remove-pricing-tier]').disabled = rows.length === 1;
        });
    }

    mixedPricingGroup.addEventListener('click', (event) => {
        if (event.target.closest('[data-add-pricing-tier]')) {
            const row = pricingTierTemplate.content.firstElementChild.cloneNode(true);
            mixedPricingTiers.append(row);
            reindexPricingTiers();
            updatePricingFields();
        }

        if (event.target.closest('[data-remove-pricing-tier]') && mixedPricingTiers.children.length > 1) {
            event.target.closest('[data-mixed-pricing-tier]').remove();
            reindexPricingTiers();
        }
    });

    pricingModeSelect.addEventListener('change', updatePricingFields);
    reindexPricingTiers();
    updatePricingFields();
</script>
