<?php

declare(strict_types=1);


$base = $argv[1] ?? 'http://localhost:8000';
$filtre = $argv[2] ?? '';
$racine = dirname(__DIR__);
$J = '2026-03-02';

function reserver(string $base, array $c, string $jour): string
{
    return poster($base . '/reserver', [
        'client' => $c[0], 'menu' => $c[1], 'couverts' => $c[2],
        'date_debut' => $c[3], 'date_fin' => $c[4], 'date_jour' => $jour,
    ]);
}

function poster(string $url, array $champs): string
{
    $ctx = stream_context_create(['http' => [
        'method' => 'POST',
        'header' => 'Content-Type: application/x-www-form-urlencoded',
        'content' => http_build_query($champs),
        'ignore_errors' => true,
    ]]);

    return (string) file_get_contents($url, false, $ctx);
}

function bandeau(string $html): array
{
    if (!preg_match('#<div class="message (succes|erreur)">(.*?)</div>#s', $html, $m)) {
        return ['aucun', ''];
    }

    return [$m[1], trim(html_entity_decode($m[2], ENT_QUOTES, 'UTF-8'))];
}

$tests = [];

function res(string $n, string $nom, array $c, string $att, ?int $montant = null, string $jour = '2026-03-02'): void
{
    global $tests;
    $tests[] = [$n, $nom, 'reserver', $c, $att, $montant, $jour];
}

function ann(string $n, string $nom, int $id, string $att, ?int $remb = null, string $jour = '2026-03-02'): void
{
    global $tests;
    $tests[] = [$n, $nom, 'annuler', [$id], $att, $remb, $jour];
}

$R = 'Rakoto';
$cl = 'classique';
res('N1-01', 'nom absent', ['', $cl, '20', '2026-04-10', '2026-04-10'], 'R1');
res('N1-02', 'nom en espaces', ['   ', $cl, '20', '2026-04-10', '2026-04-10'], 'R1');
res('N1-03', 'nom de 41 lettres', [str_repeat('a', 41), $cl, '20', '2026-04-10', '2026-04-10'], 'R1');
res('N1-04', 'couverts 0', [$R, $cl, '0', '2026-04-10', '2026-04-10'], 'R1');
res('N1-05', 'couverts 51', [$R, $cl, '51', '2026-04-10', '2026-04-10'], 'R1');
res('N1-06', 'couverts abc', [$R, $cl, 'abc', '2026-04-10', '2026-04-10'], 'R1');
res('N1-07', 'couverts 12,5', [$R, $cl, '12,5', '2026-04-10', '2026-04-10'], 'R1');
res('N1-08', 'menu inconnu', [$R, 'poulet', '20', '2026-04-10', '2026-04-10'], 'R1');
res('N1-09', '50 couverts', [$R, $cl, '50', '2026-04-20', '2026-04-20'], 'OK');
res('N1-10', 'fin avant début', [$R, $cl, '20', '2026-04-12', '2026-04-11'], 'R2');
res('N1-11', 'date inexistante', [$R, $cl, '20', '2026-02-30', '2026-02-30'], 'R2');
res('N1-12', 'mauvais format', [$R, $cl, '20', '10/04/2026', '10/04/2026'], 'R2');
res('N1-13', 'six jours', [$R, $cl, '20', '2026-04-10', '2026-04-15'], 'R2');
res('N1-14', 'cinq jours', [$R, $cl, '20', '2026-04-27', '2026-05-01'], 'OK');
res('N1-15', 'début le jour même', [$R, $cl, '20', '2026-03-02', '2026-03-02'], 'R3');
res('N1-16', 'début demain', [$R, $cl, '20', '2026-03-03', '2026-03-03'], 'R3');
res('N1-17', 'début dans 2 jours', [$R, $cl, '20', '2026-03-04', '2026-03-04'], 'OK');
res('N1-18', '110 + 10 = 120', [$R, $cl, '10', '2026-03-11', '2026-03-11'], 'OK');
res('N1-19', '110 + 11 = 121', [$R, $cl, '11', '2026-03-11', '2026-03-11'], 'R4');
res('N1-20', '3 jours, juste complet', [$R, $cl, '10', '2026-03-12', '2026-03-14'], 'OK');
res('N1-21', '3 jours, un jour dépassé', [$R, $cl, '11', '2026-03-12', '2026-03-14'], 'R4');
res('N1-22', 'annulée non comptée', [$R, $cl, '40', '2026-03-10', '2026-03-10'], 'OK');
res('N1-23', 'recouvre plusieurs réservations', [$R, $cl, '11', '2026-03-08', '2026-03-12'], 'R4');
res('N1-24', 'période libre', [$R, $cl, '50', '2026-03-20', '2026-03-22'], 'OK');

res('N2-01', 'base classique', [$R, $cl, '20', '2026-04-10', '2026-04-10'], 'OK', 60000);
res('N2-02', 'zébu 2 jours', [$R, 'zebu', '10', '2026-04-13', '2026-04-14'], 'OK', 90000);
res('N2-03', 'écart 5 : pas de majoration', [$R, $cl, '10', '2026-03-07', '2026-03-07'], 'OK', 30000);
res('N2-04', 'écart 4 : majoration', [$R, $cl, '10', '2026-03-06', '2026-03-06'], 'OK', 33000);
res('N2-05', 'majoration puis arrondi', [$R, 'zebu', '1', '2026-03-05', '2026-03-05'], 'OK', 5000);
res('N2-06', '99 repas', [$R, $cl, '33', '2026-05-05', '2026-05-07'], 'OK', 297000);
res('N2-07', '100 repas', [$R, $cl, '25', '2026-05-12', '2026-05-15'], 'OK', 270000);
res('N2-08', 'remise puis arrondi', [$R, 'zebu', '21', '2026-05-18', '2026-05-22'], 'OK', 425300);
res('N2-09', 'majoration, remise, arrondi', [$R, 'zebu', '21', '2026-03-04', '2026-03-08'], 'OK', 467800);

ann('N2-10', '8 jours avant', 1, 'OK', 648000);
ann('N2-11', '7 jours avant', 6, 'OK', 120000);
ann('N2-12', '6 jours avant', 7, 'OK', 30000);
ann('N2-13', '3 jours avant', 8, 'OK', 27000);
ann('N2-14', '5 jours avant (jour 2026-03-06)', 2, 'OK', 202500, '2026-03-06');
ann('N2-15', '2 jours avant', 3, 'OK', 0);
ann('N2-16', 'le jour du début', 9, 'OK', 0);
ann('N2-17', 'déjà commencée', 5, 'R8');
ann('N2-18', 'déjà annulée', 4, 'R8');
ann('N2-19', 'numéro inconnu', 99, 'R8');

res('B1-01', 'même client, chevauchement', ['Famille Randria', $cl, '5', '2026-03-08', '2026-03-09'], 'B1');
res('B1-02', 'casse ignorée', ['atelier SOA', $cl, '5', '2026-03-08', '2026-03-08'], 'B1');
res('B1-03', 'périodes disjointes', ['Famille Randria', $cl, '1', '2026-03-15', '2026-03-16'], 'OK');
res('B1-04', 'ancienne annulée', ['Lycée Ambohijatovo', $cl, '5', '2026-03-16', '2026-03-16'], 'OK');

$tests = array_values(array_filter($tests, fn (array $t) => str_starts_with($t[0], $filtre)));

$ok = 0;
$ko = 0;
foreach ($tests as [$num, $nom, $action, $c, $att, $valeur, $jour]) {
    passthru('php ' . escapeshellarg($racine . '/bin/init-db.php') . ' > /dev/null');
    $nbAvant = (int) (new PDO('sqlite:' . $racine . '/data/cantine.db'))->query('SELECT COUNT(*) FROM reservations')->fetchColumn();

    $html = $action === 'reserver'
        ? reserver($base, $c, $jour)
        : poster($base . '/annuler/' . $c[0], ['date_jour' => $jour]);
    [$type, $texte] = bandeau($html);

    $pdo = new PDO('sqlite:' . $racine . '/data/cantine.db');
    $nbApres = (int) $pdo->query('SELECT COUNT(*) FROM reservations')->fetchColumn();

    $erreurs = [];
    if ($att === 'OK') {
        if ($type !== 'succes') {
            $erreurs[] = "attendu : accepté, obtenu : « $texte »";
        }
        if ($action === 'reserver') {
            $ligne = $pdo->query('SELECT montant, statut, date_reservation FROM reservations ORDER BY id DESC LIMIT 1')->fetch(PDO::FETCH_ASSOC);
            if ($nbApres !== $nbAvant + 1) {
                $erreurs[] = 'la réservation n\'est pas enregistrée';
            }
            if ($valeur !== null && (int) $ligne['montant'] !== $valeur) {
                $erreurs[] = "montant {$ligne['montant']} au lieu de $valeur";
            }
            if ($ligne['statut'] !== 'confirmee' || $ligne['date_reservation'] !== $jour) {
                $erreurs[] = 'statut ou date_reservation incorrects';
            }
        } else {
            $ligne = $pdo->query('SELECT statut, remboursement, date_annulation FROM reservations WHERE id = ' . (int) $c[0])->fetch(PDO::FETCH_ASSOC);
            if ($nbApres !== $nbAvant) {
                $erreurs[] = 'une ligne a disparu ou été ajoutée';
            }
            if ($ligne['statut'] !== 'annulee' || (int) $ligne['remboursement'] !== $valeur || $ligne['date_annulation'] !== $jour) {
                $erreurs[] = 'enregistrement de l\'annulation incorrect : ' . json_encode($ligne);
            }
        }
    } else {
        if ($type !== 'erreur' || !str_starts_with($texte, $att . ' :')) {
            $erreurs[] = "attendu : refus $att, obtenu : « $texte »";
        }
        if ($nbApres !== $nbAvant) {
            $erreurs[] = 'un refus a modifié la table';
        }
        if ($action === 'annuler' && (int) $pdo->query("SELECT COUNT(*) FROM reservations WHERE statut='annulee'")->fetchColumn() !== 2) {
            $erreurs[] = 'un refus a changé un statut';
        }
    }

    if ($erreurs === []) {
        $ok++;
        echo "  OK    $num  $nom\n";
    } else {
        $ko++;
        echo "  ECHEC $num  $nom : " . implode(' ; ', $erreurs) . "\n";
    }
}

passthru('php ' . escapeshellarg($racine . '/bin/init-db.php') . ' > /dev/null');
echo "\n$ok réussis, $ko échecs sur " . count($tests) . " cas.\n";
exit($ko === 0 ? 0 : 1);
