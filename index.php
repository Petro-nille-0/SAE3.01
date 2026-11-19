<!DOCTYPE html>
<?php

include "controller.php";



?>
<html>

<head>
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <meta charset="utf-8" />
    <link rel="stylesheet" href="globals.css">
    <link rel="stylesheet" href="styleguide.css">
    <link rel="stylesheet" href="style.css">
</head>

<body data-collection-1-mode=$Theme>

    <div class="tableau-de-bord">
        <?php

        if ((include "controller.php") == TRUE) {
            echo "OK";
        }

        ?>
        <div class="rectangle"></div>
        <div class="text-wrapper">Bienvenue [User] !</div>
        <div class="group">
            <div class="div"></div>
            <div class="text-wrapper-2">Projets récents :</div>
        </div>
        <div class="group-2">
            <div class="rectangle-2"></div>
            <div class="text-wrapper-3">Expérience 1</div>
            <p class="porteur-de-projet">Porteur de Projet : [User 2]&nbsp;&nbsp;Date de création : xx/xx/xxxx</p>
        </div>
        <div class="group-3">
            <div class="group-4">
                <div class="rectangle-3"></div>
                <div class="text-wrapper-4">Notifications non-lues récentes</div>
                <div class="texte-wrapper">
                    <div class="texte">Accéder aux notifications</div>
                </div>
            </div>
            <div class="group-5">
                <div class="rectangle-4"></div>
                <div class="text-wrapper-5">Validation du livrable, “Livrable.txt”</div>
                <p class="p">Le responsable du laboratoire, [User2] a validé votre livrable pour le projets :
                    “Expérience 1”</p>
            </div>
            <div class="group-6">
                <div class="rectangle-4"></div>
                <p class="text-wrapper-5">Retard pour le projet, “Expérience 2”</p>
                <p class="text-wrapper-6">Vous avez du retard sur la tâche “Tache 1”, liée au projet “Expérience 2”</p>
            </div>
        </div>
        <div class="group-wrapper">
            <div class="group-7">
                <div class="rectangle-5"></div>
                <p class="text-wrapper-7">Livrables en attente de validation</p>
            </div>
        </div>
        <div class="div-wrapper">
            <p class="texte-2">Accéder à l’historique des livrables</p>
        </div>
        <div class="group-8">
            <div class="rectangle-2"></div>
            <div class="text-wrapper-8">Expérience 2</div>
            <p class="porteur-de-projet">Porteur de Projet : [User 2]&nbsp;&nbsp;Date de création : xx/xx/xxxx</p>
        </div>
        <div class="group-9">
            <div class="texte">Toutes les expériences</div>
        </div>
        <button class = "Theme">
        <svg xmlns="http://www.w3.org/2000/svg" width="5em" height="5em" viewBox="0 0 24 24">
            <g fill="none" stroke="#000" stroke-linecap="round" stroke-linejoin="round" stroke-width="2">
                <path d="M9.173 14.83a4 4 0 1 1 5.657-5.657" />
                <path d="m11.294 12.707l.174.247a7.5 7.5 0 0 0 8.845 2.492A9 9 0 0 1 5.642 18.36M3 12h1m8-9v1M5.6 5.6l.7.7M3 21L21 3" />
            </g>
        </svg>
    </button>
        <div class="ellipse"></div>
        <div class="group-10">
            <div class="group-11">
                <div class="rectangle-4"></div>
                <p class="text-wrapper-9">Statut du livrable “Livrable1.pdf” :</p>
                <p class="text-wrapper-10">Le responsable du laboratoire, [User 2], a ouvert votre livrable pour le
                    projet “Expérience 1”</p>
            </div>
            <div class="text-wrapper-11">En cours de consultation</div>
        </div>
        <div class="ellipse"></div>
        <div class="fil-dariane"><a href="index.php">
                <div class="section">Tableau de bord</div>
            </a></div>
        <div class="group-variant">
            <div class="text-wrapper-12">UMLAB</div>
            <img class="justelelogonoir" src="img/justelelogonoir-1.png" />
        </div>
        <div class="group-12">
            <div class="group-13">
                <div class="group-14">
                    <div class="texte-3">Tableau de bord</div>
                    <img class="line" src="img/line-2.svg" />
                </div>
                <img class="img" src="img/heroicons-rectangle-group.svg" />
            </div>
            <div class="group-13">
                <div class="group-14">
                    <div class="texte-3">Mon profil</div>
                    <img class="line" src="img/image.svg" />
                </div>
                <img class="img" src="img/icon-park-outline-avatar.svg" />
            </div>
            <div class="group-15">
                <div class="line-wrapper"><img class="line-2" src="img/line-2-2.svg" /></div>
                <div class="texte-4">Notifications</div>
                <img class="img" src="img/f7-doc.svg" />
            </div>
        </div>
    </div>
</body>

</html>