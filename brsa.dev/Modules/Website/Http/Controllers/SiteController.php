<?php

namespace Modules\Website\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Modules\Website\Support\SiteContent;

class SiteController extends Controller
{
    public function home()
    {
        return view('website::pages.home', [
            'poles' => SiteContent::priorityPoles(),
            'offers' => SiteContent::saasOffers(),
            'features' => SiteContent::features(),
            'stats' => SiteContent::stats(),
            'testimonials' => SiteContent::testimonials(),
            'posts' => array_slice(SiteContent::posts(), 0, 3),
        ]);
    }

    public function about()
    {
        return view('website::pages.about', [
            'values' => SiteContent::values(),
            'timeline' => SiteContent::timeline(),
            'teams' => SiteContent::teams(),
            'stats' => SiteContent::stats(),
        ]);
    }

    public function poles()
    {
        return view('website::pages.poles', [
            'poles' => SiteContent::priorityPoles(),
        ]);
    }

    public function saas()
    {
        return view('website::pages.saas', [
            'offers' => SiteContent::saasOffers(),
        ]);
    }

    public function features()
    {
        return view('website::pages.features', [
            'features' => SiteContent::features(),
            'poles' => SiteContent::priorityPoles(),
        ]);
    }

    public function industries()
    {
        return view('website::pages.industries', [
            'industries' => SiteContent::industries(),
        ]);
    }

    public function references()
    {
        return view('website::pages.references', [
            'testimonials' => SiteContent::testimonials(),
            'stats' => SiteContent::stats(),
        ]);
    }

    public function blog()
    {
        return view('website::pages.blog', [
            'posts' => SiteContent::posts(),
        ]);
    }

    public function blogPost(string $slug)
    {
        $post = SiteContent::post($slug);

        abort_if($post === null, 404);

        $others = array_values(array_filter(
            SiteContent::posts(),
            fn (array $item) => $item['slug'] !== $slug
        ));

        return view('website::pages.blog-post', [
            'post' => $post,
            'related' => array_slice($others, 0, 2),
        ]);
    }

    public function faq()
    {
        return view('website::pages.faq', [
            'groups' => SiteContent::faqs(),
        ]);
    }

    public function contact()
    {
        return view('website::pages.contact', [
            'contact' => config('website.contact', []),
        ]);
    }

    public function sendContact(Request $request)
    {
        // Champ piège invisible : un robot le remplit, un humain ne le voit pas.
        if ($request->filled('honeypot')) {
            return redirect()->route('website.contact')
                ->with('contact_success', 'Merci, votre message a bien été pris en compte.');
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'string', 'email', 'max:180'],
            'phone' => ['nullable', 'string', 'max:40'],
            'company' => ['nullable', 'string', 'max:160'],
            'message' => ['required', 'string', 'min:20', 'max:5000'],
            'consent' => ['accepted'],
        ], [
            'name.required' => 'Merci d’indiquer votre nom.',
            'name.max' => 'Le nom ne peut pas dépasser 120 caractères.',
            'email.required' => 'Merci d’indiquer votre adresse e-mail.',
            'email.email' => 'Cette adresse e-mail semble invalide.',
            'message.required' => 'Merci d’écrire votre message.',
            'message.min' => 'Merci de détailler un peu votre demande (20 caractères minimum).',
            'message.max' => 'Le message ne peut pas dépasser 5 000 caractères.',
            'phone.max' => 'Le numéro de téléphone est trop long.',
            'company.max' => 'Le nom de la société est trop long.',
            'consent.accepted' => 'Merci de cocher la case pour que nous puissions vous répondre.',
        ], [
            'name' => 'nom',
            'email' => 'e-mail',
            'phone' => 'téléphone',
            'company' => 'société',
            'message' => 'message',
            'consent' => 'consentement',
        ]);

        $lines = [
            'Nom : ' . $validated['name'],
            'E-mail : ' . $validated['email'],
            'Téléphone : ' . ($validated['phone'] ?? '—'),
            'Société : ' . ($validated['company'] ?? '—'),
            '',
            $validated['message'],
        ];

        $settings = config('website.contact', []);

        // Envoi e-mail optionnel : si la configuration n'est pas active,
        // on se contente du message de confirmation (flash).
        if (! empty($settings['send_mail']) && ! empty($settings['recipient'])) {
            try {
                Mail::raw(implode("\n", $lines), function ($mail) use ($settings, $validated) {
                    $mail->to($settings['recipient'])
                        ->subject('Nouveau message du site · ' . $validated['name']);

                    if (! empty($validated['email'])) {
                        $mail->replyTo($validated['email'], $validated['name']);
                    }
                });
            } catch (\Throwable $e) {
                Log::warning('Website contact mail could not be sent.', [
                    'error' => $e->getMessage(),
                ]);
            }
        }

        return redirect()->route('website.contact')
            ->with('contact_success', 'Merci ' . $validated['name'] . ' ! Votre message a bien été enregistré. Notre équipe vous répond sous 48 heures ouvrées.');
    }

    /**
     * Demande d'essai / souscription depuis la vitrine.
     * Le tenant est créé en base centrale avec le statut « pending ».
     */
    public function trial(Request $request)
    {
        $planCodes = $this->publicPlanCodes();
        $requested = (string) $request->query('offre', '');

        return view('website::pages.trial', [
            'offers' => SiteContent::saasOffers(),
            'planCodes' => $planCodes,
            'selected' => $planCodes[$requested] ?? $requested,
        ]);
    }

    public function requestTrial(Request $request)
    {
        // Honeypot : un robot remplit le champ caché ; on répond comme si tout allait bien.
        if ($request->filled('honeypot')) {
            return redirect()->route('website.trial')
                ->with('trial_success', 'Merci ! Votre demande a bien été enregistrée.');
        }

        $validated = $request->validate([
            'company' => 'required|string|max:191',
            'contact_name' => 'nullable|string|max:120',
            'email' => 'required|email|max:191',
            'phone' => 'nullable|string|max:40',
            'plan_code' => 'required|string|max:50',
            'message' => 'nullable|string|max:2000',
            'consent' => 'accepted',
        ], [
            'company.required' => 'Merci d\'indiquer le nom de votre entreprise.',
            'email.required' => 'Merci d\'indiquer votre e-mail professionnel.',
            'email.email' => 'Cet e-mail ne semble pas valide.',
            'plan_code.required' => 'Merci de choisir une offre.',
            'consent.accepted' => 'Merci de cocher la case pour que nous puissions vous recontacter.',
        ]);

        try {
            $tenant = app(\App\Tenancy\TenantRegistrationService::class)->request($validated);
        } catch (\Throwable $e) {
            Log::warning('Website trial request failed.', ['error' => $e->getMessage()]);

            return back()->withInput()->withErrors([
                'company' => 'Impossible d\'enregistrer la demande pour le moment. Réessayez ou écrivez-nous via le formulaire de contact.',
            ]);
        }

        return redirect()->route('website.trial')
            ->with('trial_success', 'Merci ! Votre demande pour « ' . $tenant->name . ' » est enregistrée. Notre équipe vous contacte sous 48 heures ouvrées.');
    }

    /**
     * Correspondance entre les offres de la vitrine et les codes des plans centraux.
     *
     * @return array<string, string>
     */
    private function publicPlanCodes(): array
    {
        $map = ['start' => 'brsa_start', 'real-estate' => 'real_estate'];
        $codes = [];
        foreach (SiteContent::saasOffers() as $offer) {
            $codes[$offer['slug']] = $map[$offer['slug']] ?? $offer['slug'];
        }

        return $codes;
    }

    public function careers()
    {
        return view('website::pages.careers', [
            'jobs' => SiteContent::jobs(),
        ]);
    }

    public function legal()
    {
        return view('website::pages.legal', [
            'contact' => config('website.contact', []),
        ]);
    }

    public function privacy()
    {
        return view('website::pages.privacy', [
            'contact' => config('website.contact', []),
        ]);
    }
}
