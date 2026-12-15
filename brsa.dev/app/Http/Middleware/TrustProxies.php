<?php

namespace App\Http\Middleware;

use Illuminate\Http\Middleware\TrustProxies as Middleware;
use Illuminate\Http\Request;

class TrustProxies extends Middleware
{
    /**
     * The trusted proxies for this application.
     *
     * Le tunnel de démonstration (cloudflared) se connecte depuis la machine
     * locale : faire confiance à 127.0.0.1 permet de lire X-Forwarded-Proto
     * (HTTPS) sans accepter d'en-tête forgé depuis l'extérieur. En production
     * derrière un répartiteur, remplacer par ses plages d'adresses.
     *
     * @var array|string
     */
    protected $proxies = ['127.0.0.1', '::1'];

    /**
     * The headers that should be used to detect proxies.
     *
     * @var int
     */
    protected $headers =
        Request::HEADER_X_FORWARDED_FOR |
        Request::HEADER_X_FORWARDED_HOST |
        Request::HEADER_X_FORWARDED_PORT |
        Request::HEADER_X_FORWARDED_PROTO |
        Request::HEADER_X_FORWARDED_AWS_ELB;
}
