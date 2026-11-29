<?php
/**
 * Offres d'emploi ouvertes, lues sur le site de recrutement (NexJobs-web) pour
 * le bandeau « Nous recrutons » affiché en haut des pages.
 *
 * Le flux est lu côté serveur et mis en cache quelques minutes dans le dossier
 * temporaire : la page ne dépend ni de JavaScript ni de la disponibilité de
 * jobs.nexsim.fr. Si le flux est injoignable, le bandeau ne s'affiche pas, et
 * l'échec lui-même est mis en cache pour ne pas ralentir les pages suivantes.
 */

const NEXSIM_JOBS_URL = 'https://jobs.nexsim.fr/';
const NEXSIM_JOBS_FEED = 'https://jobs.nexsim.fr/api/offres.json';
const NEXSIM_JOBS_TTL = 600;       // 10 min
const NEXSIM_JOBS_TTL_ERROR = 300; // 5 min après un échec
const NEXSIM_JOBS_TIMEOUT = 1.5;   // secondes

/**
 * Adresse du flux : variable d'environnement NEXSIM_JOBS_FEED, sinon le
 * serveur de développement de NexJobs-web quand le site tourne en local, sinon
 * la production.
 */
function nexsim_jobs_feed_url(): string
{
    $env = getenv('NEXSIM_JOBS_FEED');
    if (is_string($env) && $env !== '') {
        return $env;
    }
    $host = strtolower((string) ($_SERVER['HTTP_HOST'] ?? ''));
    if (preg_match('/^(localhost|127\.0\.0\.1)(:\d+)?$/', $host)) {
        return 'http://localhost:8092/api/offres.json';
    }
    return NEXSIM_JOBS_FEED;
}

/** Télécharge le flux ; null en cas d'échec. */
function nexsim_jobs_fetch(string $url): ?array
{
    $body = false;
    if (function_exists('curl_init')) {
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT_MS => (int) (NEXSIM_JOBS_TIMEOUT * 1000),
            CURLOPT_CONNECTTIMEOUT_MS => (int) (NEXSIM_JOBS_TIMEOUT * 1000),
            CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_HTTPHEADER => ['Accept: application/json'],
            CURLOPT_USERAGENT => 'NexSite-web',
        ]);
        $body = curl_exec($ch);
        if (curl_getinfo($ch, CURLINFO_RESPONSE_CODE) !== 200) {
            $body = false;
        }
    } elseif (filter_var(ini_get('allow_url_fopen'), FILTER_VALIDATE_BOOLEAN)) {
        $context = stream_context_create(['http' => ['timeout' => NEXSIM_JOBS_TIMEOUT, 'ignore_errors' => false]]);
        $body = @file_get_contents($url, false, $context);
    }
    if (!is_string($body)) {
        return null;
    }
    $data = json_decode($body, true);
    return is_array($data) && isset($data['count'], $data['offers']) && is_array($data['offers']) ? $data : null;
}

/**
 * Offres ouvertes : ['count' => int, 'url' => string, 'offers' => [...]].
 * Renvoie un compte nul si le flux n'a pas pu être lu.
 */
function nexsim_jobs(): array
{
    static $jobs = null;
    if ($jobs !== null) {
        return $jobs;
    }
    $empty = ['count' => 0, 'url' => NEXSIM_JOBS_URL, 'offers' => []];
    $url = nexsim_jobs_feed_url();
    $cache = sys_get_temp_dir() . '/nexsim-jobs-' . md5($url) . '.json';

    $cached = is_file($cache) ? json_decode((string) @file_get_contents($cache), true) : null;
    if (is_array($cached) && isset($cached['expires'], $cached['data']) && $cached['expires'] > time()) {
        return $jobs = $cached['data'];
    }

    $data = nexsim_jobs_fetch($url);
    $ttl = NEXSIM_JOBS_TTL;
    if ($data === null) {
        // Échec : on garde la dernière version connue, faute de mieux.
        $data = is_array($cached['data'] ?? null) ? $cached['data'] : $empty;
        $ttl = NEXSIM_JOBS_TTL_ERROR;
    }
    @file_put_contents($cache, json_encode(['expires' => time() + $ttl, 'data' => $data]), LOCK_EX);
    return $jobs = $data;
}

/**
 * Contenu du bandeau dans la langue active, ou null s'il n'y a pas d'offre.
 * Une seule offre : le bandeau la nomme et y mène directement.
 */
function nexsim_jobs_banner(): ?array
{
    $jobs = nexsim_jobs();
    $count = (int) $jobs['count'];
    if ($count < 1) {
        return null;
    }
    $lang = nexsim_lang();
    $single = $count === 1 ? ($jobs['offers'][0] ?? null) : null;
    $target = $single['url'] ?? ($jobs['url'] ?? NEXSIM_JOBS_URL);
    if (!is_string($target) || !preg_match('#^https?://[^\s"<>]+$#', $target)) {
        $target = NEXSIM_JOBS_URL;
    }
    $title = $single ? (string) ($single['title'][$lang] ?? $single['title']['fr'] ?? '') : '';

    return [
        'url' => $target . (str_contains($target, '?') ? '&' : '?') . 'lang=' . rawurlencode($lang),
        'text' => $title !== '' ? $title : t('jobs.banner.count.' . ($count === 1 ? 'one' : 'other'), ['n' => $count]),
        'cta' => t('jobs.banner.cta.' . ($count === 1 ? 'one' : 'other')),
    ];
}
