<?php

namespace App\Services\External;

use Illuminate\Contracts\Cache\LockTimeoutException;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Psr\Log\LoggerInterface;
use RuntimeException;
use Symfony\Component\HttpClient\HttpClient;
use Symfony\Contracts\HttpClient\HttpClientInterface;

abstract class ApiSource
{
    /**
     * Si $user puede buscar e importar obras para adultos: con la función encendida (ADULT_CONTENT_ENABLED)
     * y edad para verlas. Si no, AniList y VNDB las excluyen en la propia consulta.
     */
    public static function allowsAdult(?\App\Models\User $user): bool
    {
        return config('content.adult_enabled') && \App\Models\User::canSeeAdult($user);
    }

    /** Nombre del Servicio */
    protected string $name;
    protected string $url;
    protected HttpClientInterface $client;
    protected readonly LoggerInterface $logger;

    public function __construct(string $name, string $url)
    {
        $this->name = $name;
        $this->url = $url;
        $this->client =  HttpClient::create([
            'timeout'      => 5,
            'max_duration' => 10,
            'headers'      => [
                'Accept'     => 'application/json',
                'User-Agent' => self::userAgent(),
            ],
        ]);
        $this->logger = app('log');
    }

    /**
     * Quién llama y cómo contactarnos, como recomiendan las API: «MizumeBlog (+https://mizumeblog.es; contacto@…)».
     * Nombre y web salen de APP_NAME y APP_URL; el correo, de EXTERNAL_API_CONTACT (uno del dominio, nunca el personal).
     */
    protected static function userAgent(): string
    {
        $details = array_filter([
            '+' . config('app.url'),
            config('services.external_api.contact'),
        ]);

        return config('app.name') . ' (' . implode('; ', $details) . ')';
    }

    // --- Llamadas: límite global para toda la web, compartido por todos los procesos (caché común) ---

    /** Segundos mínimos entre dos llamadas de toda la web a esta API */
    protected float $minInterval = 1.0;
    /** Llamadas máximas al día de toda la web */
    protected int $dailyMax = 1000;
    /** Pausa si responde 429 sin Retry-After, y máximo que aceptamos */
    private const int DEFAULT_RETRY = 60;
    private const int MAX_RETRY = 3600;
    /** Lo que se espera el turno antes de rendirse */
    private const int TURN_WAIT = 5;

    /** Cliente con nuestras cabeceras y tiempos. Http de Laravel: los tests lo simulan con Http::fake() */
    protected function http(): PendingRequest
    {
        return Http::acceptJson()
            ->withUserAgent(self::userAgent())
            ->timeout(5)
            ->connectTimeout(3);
    }

    /**
     * Llamar SIEMPRE antes de cada petición. Falla (sin llamar) si la API nos ha pedido esperar o si se ha
     * alcanzado el tope diario; si no, espera su turno para no pasar de una llamada cada $minInterval segundos.
     */
    protected function waitTurn(): void
    {
        $key = $this->cacheKey();

        if (($until = Cache::get("{$key}.blocked_until")) && $until > time()) {
            throw new ApiRateLimitedException("{$this->name} nos ha pedido esperar.", $until - time());
        }

        $today = "{$key}.calls." . now()->format('Ymd');
        Cache::add($today, 0, now()->endOfDay());

        if (Cache::increment($today) > $this->dailyMax) {
            throw new ApiRateLimitedException("Tope diario de llamadas a {$this->name} alcanzado.", (int) now()->diffInSeconds(now()->endOfDay()));
        }

        try {
            Cache::lock("{$key}.turn", self::TURN_WAIT + 1)->block(self::TURN_WAIT, function () use ($key) {
                $wait = (float) Cache::get("{$key}.last", 0) + $this->minInterval - microtime(true);

                if ($wait > 0) {
                    usleep((int) ($wait * 1_000_000));
                }

                Cache::put("{$key}.last", microtime(true), 60);
            });
        } catch (LockTimeoutException) {
            throw new ApiRateLimitedException("Demasiadas llamadas a {$this->name} a la vez.", self::TURN_WAIT);
        }
    }

    /** 429: nadie en la web vuelve a llamar hasta que pase Retry-After (segundos; si falta, DEFAULT_RETRY) */
    protected function pause(?string $retryAfter): ApiRateLimitedException
    {
        $seconds = is_numeric($retryAfter) ? (int) $retryAfter : self::DEFAULT_RETRY;
        $seconds = max(1, min($seconds, self::MAX_RETRY));

        Cache::put("{$this->cacheKey()}.blocked_until", time() + $seconds, $seconds);

        return new ApiRateLimitedException("{$this->name} nos ha pedido esperar {$seconds} s.", $seconds);
    }

    /**
     * Consulta GraphQL (Hardcover, AniList): siempre POST, y puede responder 200 con errores dentro.
     * Devuelve el contenido de `data`.
     */
    protected function graphql(string $query, array $variables): array
    {
        $data = $this->send($this->url, ['query' => $query, 'variables' => $variables]);

        if (isset($data['errors'])) {
            throw new RuntimeException("{$this->name}: " . json_encode($data['errors']));
        }

        return $data['data'] ?? [];
    }

    /** Petición POST con JSON (VNDB, y las GraphQL por dentro). Espera su turno; un 429 frena a toda la web */
    protected function send(string $url, array $payload): array
    {
        $this->waitTurn();

        try {
            $response = $this->http()->post($url, $payload);
        } catch (ConnectionException $e) {
            throw new RuntimeException("No se pudo conectar con {$this->name}.", previous: $e);
        }

        $status = $response->status();

        if (in_array($status, [401, 403], true)) {
            throw new ApiAuthException("{$this->name} rechaza la petición (HTTP {$status}): revisa su clave en .env, si la usa, o si nos ha bloqueado.");
        }

        if ($status === 429) {
            throw $this->pause($response->header('Retry-After'));
        }

        if ($response->failed()) {
            throw new RuntimeException("No se pudo consultar {$this->name} (HTTP {$status}).");
        }

        $data = $response->json();

        if (! is_array($data)) {
            throw new RuntimeException("{$this->name} ha respondido algo que no es JSON.");
        }

        return $data;
    }

    private function cacheKey(): string
    {
        return 'external-api.' . strtolower($this->name);
    }

    /**
     * Funciones de cada Hija
     */

    /** Busqueda de resultados */
    abstract public function search(string $search): array;
}
