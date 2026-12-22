<?php
declare(strict_types=1);

// Modèle « Statistiques » : chiffres clés d'une expérimentation.

/** Chiffres clés d'une expérimentation : inscriptions, participation, rétributions, profils. */
function statistiques_experimentation(string $idExp): array
{
    $inscriptions = inscriptions_charges($idExp);
    $creneaux = creneaux_charges($idExp);

    $s = [
        'inscriptions' => count($inscriptions),
        'validees' => 0, 'en_attente' => 0, 'refusees' => 0, 'annulees' => 0,
        'creneaux' => count($creneaux), 'creneaux_annules' => 0, 'places' => 0,
        'presents' => 0, 'absents' => 0, 'a_renseigner' => 0, 'incidents' => 0,
        'attribuees' => 0, 'envoyees' => 0, 'montant_total' => 0.0,
        'age_moyen' => null, 'ages' => ['18-24 ans' => 0, '25-34 ans' => 0, '35-49 ans' => 0, '50 ans et plus' => 0, 'Âge inconnu' => 0],
        'genres' => ['Femmes' => 0, 'Hommes' => 0, 'Autre / non renseigné' => 0],
        'langues' => [],
        'participants' => 0,
    ];
    foreach ($creneaux as $c) {
        if ($c['est_annule'] === 'OUI') {
            $s['creneaux_annules']++;
        } else {
            $s['places'] += (int) $c['nb_places'];
        }
    }

    $participants = [];
    $sommeAges = 0;
    $nbAges = 0;
    foreach ($inscriptions as $i) {
        match ($i['statut_inscription']) {
            'validee' => $s['validees']++,
            'en_attente' => $s['en_attente']++,
            'refusee' => $s['refusees']++,
            'annulee' => $s['annulees']++,
            default => null,
        };
        if (($i['commentaire_incident'] ?? '') !== '' && $i['commentaire_incident'] !== null) {
            $s['incidents']++;
        }
        if ($i['statut_inscription'] !== 'validee') {
            continue;
        }
        if ($i['est_present'] === 'OUI') {
            $s['presents']++;
        } elseif ($i['est_present'] === 'NON') {
            $s['absents']++;
        } else {
            $s['a_renseigner']++;
        }
        if (($i['date_attribution'] ?? '') !== '' && $i['date_attribution'] !== null) {
            $s['attribuees']++;
            $s['montant_total'] += (float) str_replace(',', '.', (string) $i['montant_verse']);
        }
        if (($i['date_envoi'] ?? '') !== '' && $i['date_envoi'] !== null) {
            $s['envoyees']++;
        }
        $participants[$i['id_utilisateur']] = $i; // un participant n'est compté qu'une fois dans les profils
    }

    foreach ($participants as $p) {
        $age = age_depuis($p['date_naissance']);
        if ($age === null) {
            $s['ages']['Âge inconnu']++;
        } else {
            $sommeAges += $age;
            $nbAges++;
            $tranche = $age < 25 ? '18-24 ans' : ($age < 35 ? '25-34 ans' : ($age < 50 ? '35-49 ans' : '50 ans et plus'));
            $s['ages'][$tranche]++;
        }
        $s['genres'][$p['genre'] === 'F' ? 'Femmes' : ($p['genre'] === 'M' ? 'Hommes' : 'Autre / non renseigné')]++;
    }
    $s['participants'] = count($participants);
    $s['age_moyen'] = $nbAges > 0 ? round($sommeAges / $nbAges, 1) : null;

    if ($participants) {
        $marques = implode(', ', array_fill(0, count($participants), '?'));
        $st = db()->prepare(
            "SELECT l.libelle_langue, COUNT(DISTINCT p.id_utilisateur) AS n
             FROM parler p JOIN langue l ON l.id_langue = p.id_langue
             WHERE p.id_utilisateur IN ($marques)
             GROUP BY l.id_langue, l.libelle_langue ORDER BY n DESC, l.libelle_langue"
        );
        $st->execute(array_keys($participants));
        foreach ($st->fetchAll() as $ligne) {
            $s['langues'][$ligne['libelle_langue']] = (int) $ligne['n'];
        }
    }

    $s['taux_remplissage'] = $s['places'] > 0 ? round($s['validees'] * 100 / $s['places']) : null;
    $s['taux_participation'] = ($s['presents'] + $s['absents']) > 0 ? round($s['presents'] * 100 / ($s['presents'] + $s['absents'])) : null;
    return $s;
}
