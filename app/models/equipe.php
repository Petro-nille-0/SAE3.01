<?php
declare(strict_types=1);

function equipes_utilisateur(string $idUti): array
{
    $st = db()->prepare(
        'SELECT eq.id_equipe, eq.nom_equipe, eq.id_labo
         FROM composer_ c JOIN equipe eq ON eq.id_equipe = c.id_equipe
         WHERE c.id_utilisateur = ? ORDER BY eq.id_equipe'
    );
    $st->execute([$idUti]);
    return $st->fetchAll();
}
