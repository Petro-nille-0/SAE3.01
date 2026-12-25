<html>
<!DOCTYPE html>
<html lang="fr">

<head>
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <meta charset="utf-8" />
    <title>Tableau de bord – UMLAB</title>
    <link rel="stylesheet" href="global.css">
    <link rel="stylesheet" href="styleguide.css">
    <link rel="stylesheet" href="css/accueil.css">
</head>

<body>
    <div class="tableau-de-bord">

        <?php include __DIR__ . '/partials/sidebar.php'; ?>

        <main class="contenu">
            <div class="fil-dariane">
                <a href="index.php?page=accueil"><span class="section">Tableau de bord</span></a>
            </div>

            <header class="entete">
                <h1 class="text-wrapper">Bienvenue <?= htmlspecialchars($prenom) ?> !</h1>
                <button class="Theme" type="button" aria-label="Changer de thème">
                    <img class="tabler-sun-moon" src="image/tabler-sun-moon.svg" alt="">
                </button>
            </header>
            <div class="colonnes">
                <section class="carte">
                    <h2>Projets récents :</h2>
                    <div class="item">
                        <h3>Expérience 1</h3>
                        <p>Porteur de Projet : [User 2] – Date de création : xx/xx/xxxx</p>
                    </div>
                    <div class="item">
                        <h3>Expérience 2</h3>
                        <p>Porteur de Projet : [User 2] – Date de création : xx/xx/xxxx</p>
                    </div>
                    <a class="bouton" href="index.php?page=experiences">Toutes les expériences</a>
                    ...
                </section>

                <div class="colonne-droite">
                    <section class="carte">
                        <h2>Notifications non-lues récentes</h2>
                        <?php if (empty($notifsRecentes)): ?>
                            <p class="vide">Aucune nouvelle notification.</p>
                        <?php endif; ?>
                        <?php foreach ($notifsRecentes as $n): ?>
                            <div class="item">
                                <h3><?= htmlspecialchars($n['titre']) ?></h3>
                                <p><?= htmlspecialchars($n['message']) ?></p>
                            </div>
                        <?php endforeach; ?>
                        <a class="bouton" href="index.php?page=notifications">Accéder aux notifications</a>
                    </section>

                    <section class="carte">
                        <h2>Livrables en attente de validation</h2>
                        <div class="item">
                            <h3>Statut du livrable “Livrable1.pdf” : <span class="statut">En cours de consultation</span></h3>
                            <p>Le responsable du laboratoire, [User 2], a ouvert votre livrable pour le projet “Expérience 1”</p>
                        </div>
                        <a class="bouton" href="#">Accéder à l’historique des livrables</a>
                    </section>
                </div>
            </div>
        </main>

    </div>
</body>

</html>