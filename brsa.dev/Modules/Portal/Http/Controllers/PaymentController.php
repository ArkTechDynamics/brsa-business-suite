<?php

namespace Modules\Portal\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Modules\Portal\Entities\PortalPaymentTransaction;
use Modules\Portal\Enums\PaymentStatus;
use Modules\Portal\Exceptions\IdempotencyConflictException;
use Modules\Portal\Exceptions\PaymentProviderException;
use Modules\Portal\Exceptions\PaymentProviderNotConfiguredException;
use Modules\Portal\Http\Requests\InitiatePaymentRequest;
use Modules\Portal\Services\CustomerAccountService;
use Modules\Portal\Services\OrangeMoneyService;
use Modules\Portal\Services\PaymentTransactionService;
use Modules\Portal\Services\PortalContext;
use Modules\Portal\Services\WavePaymentService;

class PaymentController extends Controller
{
    public function index(
        PortalContext $context,
        CustomerAccountService $accounts,
        WavePaymentService $wave,
        OrangeMoneyService $orange
    ) {
        $customer = $context->customerOrFail();

        return view('portal::portal.payments.index', [
            'customer' => $customer,
            'summary' => $accounts->summary($customer),
            'transactions' => PortalPaymentTransaction::query()
                ->ownedBy((int) $customer->id)
                ->orderByDesc('id')
                ->paginate((int) config('portal.per_page', 15)),
            'waveConfigured' => $wave->isConfigured(),
            'orangeConfigured' => $orange->isConfigured(),
        ]);
    }

    public function initiateWave(
        InitiatePaymentRequest $request,
        PortalContext $context,
        CustomerAccountService $accounts,
        WavePaymentService $wave
    ) {
        return $this->initiate('wave', $request, $context, $accounts, $wave);
    }

    public function initiateOrange(
        InitiatePaymentRequest $request,
        PortalContext $context,
        CustomerAccountService $accounts,
        OrangeMoneyService $orange
    ) {
        return $this->initiate('orange_money', $request, $context, $accounts, $orange);
    }

    public function returnPage(
        string $reference,
        PortalContext $context,
        WavePaymentService $wave,
        OrangeMoneyService $orange
    ) {
        $transaction = $this->ownedTransaction($context, $reference);
        $this->refreshStatus($transaction, $wave, $orange);

        return view('portal::portal.payments.status', [
            'transaction' => $transaction,
            'cancelled' => false,
        ]);
    }

    public function cancelPage(
        string $reference,
        PortalContext $context,
        WavePaymentService $wave,
        OrangeMoneyService $orange
    ) {
        $transaction = $this->ownedTransaction($context, $reference);
        $this->refreshStatus($transaction, $wave, $orange);

        return view('portal::portal.payments.status', [
            'transaction' => $transaction,
            'cancelled' => true,
        ]);
    }

    private function initiate(
        string $provider,
        InitiatePaymentRequest $request,
        PortalContext $context,
        CustomerAccountService $accounts,
        WavePaymentService|OrangeMoneyService $gateway
    ) {
        abort_unless((bool) config('portal.payments.enabled', true), 404);
        $customer = $context->customerOrFail();

        if (! $gateway->isConfigured()) {
            return back()->with('error', __('Le paiement en ligne n’est pas disponible pour le moment.'));
        }

        $data = $request->validated();
        $amount = round((float) $data['amount'], 2);
        $sale = null;

        if (! empty($data['sale_id'])) {
            $sale = $context->sale((int) $data['sale_id']);
            $due = $accounts->saleDue($sale);
            if ($due <= 0) {
                return back()->with('error', __('Cette facture est déjà réglée.'));
            }
            if ($amount - $due > 0.01) {
                return back()->withErrors(['amount' => __('Le montant dépasse le solde dû de cette facture.')]);
            }
        } else {
            $payable = $accounts->payableBalance($customer);
            if ($payable <= 0) {
                return back()->with('error', __('Aucun solde à régler.'));
            }
            if ($amount - $payable > 0.01) {
                return back()->withErrors(['amount' => __('Le montant dépasse votre solde dû.')]);
            }
        }

        try {
            $transaction = app(PaymentTransactionService::class)->open(
                $provider,
                $customer,
                $request->user(),
                $amount,
                $sale?->id,
                (string) $data['idempotency_key'],
                ['sale_id' => $sale?->id]
            );

            if ($transaction->statusEnum()->isSuccessful()) {
                return back()->with('message', __('Ce paiement a déjà été réglé.'));
            }

            if ($transaction->provider_payment_url
                && in_array($transaction->statusEnum(), [PaymentStatus::Processing, PaymentStatus::Pending], true)) {
                return redirect()->away($transaction->provider_payment_url);
            }

            $gateway->checkout($transaction);
        } catch (IdempotencyConflictException $e) {
            return back()->withErrors(['idempotency_key' => $e->getMessage()]);
        } catch (PaymentProviderNotConfiguredException|PaymentProviderException $e) {
            return back()->with('error', $e->getMessage());
        }

        if (! $transaction->provider_payment_url) {
            return back()->with('error', __('Le lien de paiement n’a pas pu être obtenu.'));
        }

        return redirect()->away($transaction->provider_payment_url);
    }

    private function ownedTransaction(PortalContext $context, string $reference): PortalPaymentTransaction
    {
        $customer = $context->customerOrFail();

        return PortalPaymentTransaction::query()
            ->ownedBy((int) $customer->id)
            ->where('reference', $reference)
            ->firstOrFail();
    }

    private function refreshStatus(
        PortalPaymentTransaction $transaction,
        WavePaymentService $wave,
        OrangeMoneyService $orange
    ): void {
        if ($transaction->statusEnum()->isFinal()) {
            return;
        }

        try {
            $transaction->provider === PortalPaymentTransaction::PROVIDER_WAVE
                ? $wave->checkStatus($transaction)
                : $orange->checkStatus($transaction);
        } catch (\Throwable $e) {
            report($e);
        }

        $transaction->refresh();
    }
}
