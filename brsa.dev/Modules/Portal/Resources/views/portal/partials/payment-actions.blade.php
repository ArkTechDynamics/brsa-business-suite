@php
    $canPay = ((float) $amount) > 0;
    $waveConfigured = $waveConfigured ?? false;
    $orangeConfigured = $orangeConfigured ?? false;
    $saleId = $saleId ?? null;
@endphp

@if (! $canPay)
    <span class="text-muted small">{{ __('Aucun montant à régler.') }}</span>
@elseif ($waveConfigured || $orangeConfigured)
    <div class="d-flex flex-wrap gap-2">
        @if ($waveConfigured)
            <form method="POST" action="{{ route('portal.pay.wave') }}" class="d-inline">
                @csrf
                @if ($saleId)
                    <input type="hidden" name="sale_id" value="{{ $saleId }}">
                @endif
                <input type="hidden" name="amount" value="{{ number_format((float) $amount, 2, '.', '') }}">
                <input type="hidden" name="idempotency_key" value="{{ (string) \Illuminate\Support\Str::uuid() }}">
                <button type="submit" class="btn btn-sm btn-outline-primary">
                    <i class="ti ti-device-mobile"></i> {{ __('Payer avec Wave') }}
                </button>
            </form>
        @endif

        @if ($orangeConfigured)
            <form method="POST" action="{{ route('portal.pay.orange') }}" class="d-inline">
                @csrf
                @if ($saleId)
                    <input type="hidden" name="sale_id" value="{{ $saleId }}">
                @endif
                <input type="hidden" name="amount" value="{{ number_format((float) $amount, 2, '.', '') }}">
                <input type="hidden" name="idempotency_key" value="{{ (string) \Illuminate\Support\Str::uuid() }}">
                <button type="submit" class="btn btn-sm btn-outline-warning">
                    <i class="ti ti-device-mobile"></i> {{ __('Payer avec Orange Money') }}
                </button>
            </form>
        @endif
    </div>
@else
    <span class="text-muted small">
        <i class="ti ti-lock"></i> {{ __('Paiement en ligne non configuré.') }}
    </span>
@endif
