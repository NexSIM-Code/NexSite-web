<?php
/**
 * Carte de visite (vCard 3.0) d'un membre de l'équipe : vcard.php?m=<slug>.
 *
 * Générée à la volée depuis includes/team.php pour rester alignée sur la
 * section « Équipe » : poste et domaine de contact dans la langue du visiteur.
 * La version 3.0 est celle que lisent sans détour les carnets d'adresses
 * d'iOS, d'Android, de macOS et d'Outlook.
 */
require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/includes/team.php';

$member = nexsim_team_member((string) ($_GET['m'] ?? ''));
if ($member === null) {
    http_response_code(404);
    require __DIR__ . '/404.php';
    exit;
}

/** Échappement des valeurs texte (RFC 2426 § 4). */
$esc = fn(string $v): string => strtr($v, ['\\' => '\\\\', ',' => '\,', ';' => '\;', "\r\n" => '\n', "\n" => '\n']);

/** Pliage à 75 octets sans couper un caractère UTF-8 (RFC 2425 § 5.8.1). */
$fold = function (string $line): string {
    $out = [];
    $current = '';
    foreach (mb_str_split($line, 1, 'UTF-8') as $char) {
        $limit = $out ? 74 : 75; // les lignes de suite commencent par une espace
        if (strlen($current) + strlen($char) > $limit) {
            $out[] = $current;
            $current = '';
        }
        $current .= $char;
    }
    $out[] = $current;
    return implode("\r\n ", $out);
};

/* Texte brut : les traductions peuvent contenir des entités HTML. */
$plain = fn(string $key): string => html_entity_decode(strip_tags(t($key)), ENT_QUOTES | ENT_HTML5, 'UTF-8');

$slug = $member['slug'];
$lines = [
    'BEGIN:VCARD',
    'VERSION:3.0',
    'N:' . implode(';', array_map($esc, [$member['family'], $member['given'], '', $member['prefix'], ''])),
    'FN:' . $esc(nexsim_team_full_name($member)),
    'ORG:Nexsim',
    'TITLE:' . $esc($plain("team.$slug.position")),
    'ROLE:' . $esc($plain("team.$slug.role")),
    'EMAIL;TYPE=INTERNET,WORK,PREF:' . $esc($member['email'] ?? NEXSIM_CONTACT_EMAIL),
    /*'TEL;TYPE=WORK,VOICE:' . $esc($member['phone'] ?? NEXSIM_CONTACT_PHONE),*/
    'ADR;TYPE=WORK:;Crunch Lab;13 Rue Ernest Thierry-Mieg;Belfort;;90000;France',
    'URL:' . NEXSIM_SITE_URL,
    'NOTE:' . $esc(html_entity_decode(strip_tags(t('team.vcard.note', ['topic' => $plain("team.$slug.contact")])), ENT_QUOTES | ENT_HTML5, 'UTF-8')),
];

$photo = nexsim_team_photo_jpeg($member);
$photoPath = $photo ? __DIR__ . '/' . $photo : null;
if ($photoPath && is_file($photoPath)) {
    $lines[] = 'PHOTO;ENCODING=b;TYPE=JPEG:' . base64_encode((string) file_get_contents($photoPath));
}

$lines[] = 'REV:' . gmdate('Y-m-d\TH:i:s\Z', filemtime(__FILE__));
$lines[] = 'END:VCARD';

$filename = $slug . '-nexsim.vcf';
header('Content-Type: text/vcard; charset=utf-8');
header('Content-Disposition: attachment; filename="' . $filename . '"');
header('X-Robots-Tag: noindex');

echo implode("\r\n", array_map($fold, $lines)), "\r\n";
