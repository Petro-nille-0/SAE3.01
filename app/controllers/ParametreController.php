<?php
declare(strict_types=1);

/** Paramètres de l'application : général, règles d'inscription, rétribution, libellés. */
final class ParametreController extends Controller
{
    public function index(): void
    {
        $this->admin();
        if ($this->estPost()) {
            $this->traiter();
        }

        $libelles = [];
        try {
            $libelles = Parametre::libelles();
        } catch (PDOException $e) {
            error_log('ParametreController : ' . $e->getMessage());
        }
        $langues = explode(',', Parametre::get('app.langues'));
        $typesRetrib = array_filter(explode(',', Parametre::get('retrib.types')));

        $this->vue('ViewParametres', compact('libelles', 'langues', 'typesRetrib'), [
            'titre' => 'Paramètres',
            'css' => ['style.css', 'pages.css', 'admin-ajouts.css'],
        ]);
    }

    /** Entier saisi, entre $min et $max. */
    private function borne(string $nom, int $min, int $max, string $libelle): string
    {
        $v = trim($this->post($nom));
        if ($v === '' || !ctype_digit($v) || (int) $v < $min || (int) $v > $max) {
            throw new RuntimeException("$libelle : entrez un nombre entier entre $min et $max.");
        }
        return (string) (int) $v;
    }

    private function traiter(): never
    {
        csrf_verifier();
        $action = $this->post('action');
        try {
            if ($action === 'general') {
                $nom = trim($this->post('nom'));
                if ($nom === '' || mb_strlen($nom) > 40) {
                    throw new RuntimeException('Le nom de l’application est obligatoire (40 caractères max).');
                }
                $langues = array_values(array_intersect(array_keys(LANGUES_APP), (array) ($_POST['langues'] ?? [])));
                $langue = $this->post('langue', 'fr');
                if (!$langues) {
                    throw new RuntimeException('Au moins une langue doit être disponible.');
                }
                if (!in_array($langue, $langues, true)) {
                    throw new RuntimeException('La langue par défaut doit faire partie des langues disponibles.');
                }
                $theme = $this->post('theme');
                if (!in_array($theme, ['mode-clair', 'mode-sombre'], true)) {
                    throw new RuntimeException('Thème invalide.');
                }
                Parametre::definir('app.nom', $nom);
                Parametre::definir('app.langue_defaut', $langue);
                Parametre::definir('app.theme_defaut', $theme);
                Parametre::definir('app.langues', implode(',', $langues));
                Journal::ecrire('parametre', 'Paramètres généraux modifiés');
                flash('ok', 'Paramètres généraux enregistrés.');

            } elseif ($action === 'inscription') {
                $max = $this->borne('max_actives', 1, 50, 'Inscriptions simultanées');
                $delai = $this->borne('delai_annulation', 0, 720, 'Délai d’annulation');
                $age = $this->borne('age_min', 0, 99, 'Âge minimum');
                Parametre::definir('inscr.max_actives', $max);
                Parametre::definir('inscr.delai_annulation_h', $delai);
                Parametre::definir('inscr.age_min', $age);
                Parametre::definir('inscr.validation_defaut', isset($_POST['validation']) ? '1' : '0');
                Parametre::definir('inscr.consentement_obligatoire', isset($_POST['consentement']) ? '1' : '0');
                Journal::ecrire('parametre', 'Règles d’inscription modifiées');
                flash('ok', 'Règles d’inscription enregistrées.');

            } elseif ($action === 'retribution') {
                $types = array_values(array_intersect(array_keys(TYPES_RETRIBUTION), (array) ($_POST['types'] ?? [])));
                $delai = $this->borne('delai_envoi', 0, 365, 'Délai d’envoi');
                Parametre::definir('retrib.types', implode(',', $types));
                Parametre::definir('retrib.delai_envoi_j', $delai);
                Parametre::definir('retrib.validation_manuelle', isset($_POST['validation_manuelle']) ? '1' : '0');
                Journal::ecrire('parametre', 'Modalités de rétribution modifiées');
                flash('ok', 'Modalités de rétribution enregistrées.');

            } elseif ($action === 'libelle') {
                $cle = $this->post('cle');
                $val = trim($this->post('personnalise'));
                if (mb_strlen($val) > 255) {
                    throw new RuntimeException('Libellé trop long (255 caractères max).');
                }
                Parametre::personnaliserLibelle($cle, $val === '' ? null : $val);
                Journal::ecrire('parametre', 'Libellé modifié : ' . $cle);
                flash('ok', 'Libellé enregistré.');

            } elseif ($action === 'libelle_reset') {
                $cle = $this->post('cle');
                Parametre::personnaliserLibelle($cle, null);
                Journal::ecrire('parametre', 'Libellé réinitialisé : ' . $cle);
                flash('ok', 'Libellé réinitialisé.');

            } elseif ($action === 'libelle_ajout') {
                $cle = trim($this->post('cle'));
                $def = trim($this->post('defaut'));
                if (!preg_match('/^[a-z0-9_.-]{3,100}$/', $cle) || $def === '' || mb_strlen($def) > 255) {
                    throw new RuntimeException('Clé invalide (a-z, 0-9, point, tiret, 3 à 100 car.) ou libellé vide.');
                }
                try {
                    Parametre::ajouterLibelle($cle, $def);
                } catch (PDOException $e) {
                    if ($e->getCode() === '23000') {
                        throw new RuntimeException('Cette clé existe déjà.');
                    }
                    throw $e;
                }
                Journal::ecrire('parametre', 'Libellé ajouté : ' . $cle);
                flash('ok', 'Libellé ajouté.');
            } else {
                throw new RuntimeException('Action inconnue.');
            }
        } catch (RuntimeException $e) {
            flash('erreur', $e->getMessage());
        } catch (PDOException $e) {
            error_log('ParametreController : ' . $e->getMessage());
            flash('erreur', 'Erreur de base de données : l’opération a été annulée (tables créées ? voir sql/admin.sql).');
        }
        rediriger('parametres');
    }
}
