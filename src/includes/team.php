<?php
/**
 * Équipe NexSIM : source unique pour les cartes de la section « Équipe »
 * (index.php), les données structurées (fondateurs) et les cartes de visite
 * (vcard.php).
 *
 * Les noms sont invariables. Le poste occupé chez NexSIM, la profession et le
 * domaine pour lequel contacter chacun sont traduits, sous les clés
 * team.<slug>.position, team.<slug>.role et team.<slug>.contact.
 *
 * email et phone sont facultatifs : en leur absence, la carte de visite reprend
 * les coordonnées générales de NexSIM.
 */

require_once __DIR__ . '/images.php';

const NEXSIM_SITE_URL = 'https://www.nexsim.fr/';
const NEXSIM_CONTACT_EMAIL = 'contact@nexsim.fr';
const NEXSIM_CONTACT_PHONE = '+33 7 81 13 62 62';

/** Membres dans l'ordre d'affichage ; tous sont fondateurs de NexSIM. */
function nexsim_team(): array
{
    return [
        ['slug' => 'jules', 'prefix' => '', 'given' => 'Jules', 'family' => 'Ferlin', 'photo' => 'jules.png', 'email' => 'jules.ferlin@nexsim.fr'],
        ['slug' => 'lucas', 'prefix' => '', 'given' => 'Lucas', 'family' => 'Romary', 'photo' => 'lucas.png', 'email' => 'lucas.romary@nexsim.fr'],
        ['slug' => 'laurent', 'prefix' => '', 'given' => 'Laurent', 'family' => 'Faivre', 'photo' => 'laurent.png', 'email' => 'laurent.faivre@nexsim.fr'],
        ['slug' => 'fabrice', 'prefix' => '', 'given' => 'Fabrice', 'family' => 'Lauri', 'photo' => 'fabrice.png', 'email' => 'fabrice.lauri@nexsim.fr'],
        ['slug' => 'jean-sebastien', 'prefix' => 'Dr', 'given' => 'Jean-Sébastien', 'family' => 'Buvat', 'photo' => 'jean-sebastien.png', 'email' => 'jean-sebastien.buvat@nexsim.fr'],
    ];
}

function nexsim_team_member(string $slug): ?array
{
    foreach (nexsim_team() as $member) {
        if ($member['slug'] === $slug) {
            return $member;
        }
    }
    return null;
}

/** « Dr Jean-Sébastien BUVAT » : nom affiché sur la carte. */
function nexsim_team_display_name(array $member): string
{
    return ltrim($member['prefix'] . ' ' . $member['given'] . ' ' . mb_strtoupper($member['family'], 'UTF-8'));
}

/** « Dr Jean-Sébastien Buvat » : texte alternatif, données structurées, vCard. */
function nexsim_team_full_name(array $member): string
{
    return ltrim($member['prefix'] . ' ' . $member['given'] . ' ' . $member['family']);
}

/** Identifiant JSON-LD de la personne. */
function nexsim_team_id(array $member): string
{
    return NEXSIM_SITE_URL . '#' . $member['slug'];
}

/**
 * Chemin relatif (depuis src/) du portrait JPEG produit par build-images.mjs,
 * ou null si les déclinaisons n'ont pas été générées.
 */
function nexsim_team_photo_jpeg(array $member): ?string
{
    $src = 'image/person/' . $member['photo'];
    $file = nexsim_image_manifest()[$src]['variants']['jpeg'][0]['file'] ?? null;
    return $file ? nexsim_image_variant($src, $file) : null;
}
