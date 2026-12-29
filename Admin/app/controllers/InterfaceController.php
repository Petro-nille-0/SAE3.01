<?php
declare(strict_types=1);

/** Interfaces externes : LimeSurvey, SSO, SMTP, restitutions. */
final class InterfaceController extends Controller
{
    public function index(): void
    {
        $this->admin();
        if ($this->estPost()) {
            $this->traiter();
        }

        $code = $this->get('service', 'limesurvey');
        if (!ServiceExterne::codeValide($code)) {
            $code = 'limesurvey';
        }
        $services = []; $erreurBdd = false;
        try {
            $services = ServiceExterne::tous();
        } catch (PDOException $e) {
            error_log('InterfaceController : ' . $e->getMessage());
            $erreurBdd = true;
        }
        $cur = $services[$code] ?? null;

        $this->vue('ViewInterfaces', compact('code', 'services', 'erreurBdd', 'cur'), [
            'titre' => 'Interfaces externes',
            'css' => ['style.css', 'pages.css', 'admin-ajouts.css'],
        ]);
    }

    private function traiter(): never
    {
        csrf_verifier();
        $action = $this->post('action');
        $code = $this->post('service');
        try {
            if (!ServiceExterne::codeValide($code)) {
                throw new RuntimeException('Service inconnu.');
            }
            if ($action === 'enregistrer') {
                ServiceExterne::enregistrer($code, $_POST);
                Journal::ecrire('parametre', 'Interface externe configurée : ' . $code);
                flash('ok', 'Configuration enregistrée.');

            } elseif ($action === 'tester') {
                [$ok, $msg] = ServiceExterne::tester($code);
                Journal::ecrire('parametre', 'Test de connexion ' . $code . ' : ' . ($ok ? 'OK' : 'échec'), $ok);
                flash($ok ? 'ok' : 'erreur', 'Test de connexion : ' . $msg);
            } else {
                throw new RuntimeException('Action inconnue.');
            }
        } catch (RuntimeException $e) {
            flash('erreur', $e->getMessage());
        } catch (PDOException $e) {
            error_log('InterfaceController : ' . $e->getMessage());
            flash('erreur', 'Erreur de base de données : l’opération a été annulée.');
        }
        rediriger('interfaces', ['service' => $code]);
    }
}
