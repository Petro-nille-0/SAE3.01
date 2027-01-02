<?php
declare(strict_types=1);

/** Notifications de l'administrateur : messages reçus et envoi de messages aux utilisateurs. */
final class NotificationController extends Controller
{
    public function index(): void
    {
        $admin = $this->admin();
        $idAdmin = (string) $admin['id_utilisateur'];
        if ($this->estPost()) {
            $this->traiter($idAdmin);
        }

        $erreurBdd = false;
        $recues = $envoyees = $utilisateurs = [];
        try {
            $recues = Notification::recues($idAdmin);
            $envoyees = Notification::envoyees($idAdmin);
            $utilisateurs = Notification::utilisateursActifs();
        } catch (PDOException $e) {
            error_log('NotificationController : ' . $e->getMessage());
            $erreurBdd = true;
        }
        $nonLues = count(array_filter($recues, static fn(array $n): bool => !$n['lue']));

        $this->vue('ViewNotifications', compact('erreurBdd', 'recues', 'envoyees', 'utilisateurs', 'nonLues', 'idAdmin'), [
            'titre' => 'Notifications',
            'css' => ['style.css', 'admin-ajouts.css', 'notifications.css'],
            'mainClass' => 'contenu notifications',
            'actif' => 'notifications',
        ]);
    }

    private function traiter(string $idAdmin): never
    {
        csrf_verifier();
        $action = $this->post('action');
        try {
            if ($action === 'envoyer') {
                $titre = trim($this->post('titre'));
                $message = trim($this->post('message'));
                if ($titre === '' || $message === '') {
                    throw new RuntimeException('Le titre et le message sont obligatoires.');
                }
                if (mb_strlen($titre) > 150 || mb_strlen($message) > 500) {
                    throw new RuntimeException('Titre : 150 caractères maximum. Message : 500 caractères maximum.');
                }
                $ids = Notification::destinataires($this->post('portee'), $idAdmin);
                if (!$ids) {
                    throw new RuntimeException('Aucun destinataire pour ce choix.');
                }
                $n = Notification::envoyer($ids, $titre, $message, $idAdmin);
                Journal::ecrire('notification', "Message envoyé à $n utilisateur(s) : $titre");
                flash('ok', 'Message envoyé à ' . $n . ' utilisateur' . ($n > 1 ? 's' : '') . '.');

            } elseif ($action === 'lire') {
                Notification::marquerLue((int) $this->post('id'), $idAdmin);

            } elseif ($action === 'tout_lire') {
                Notification::marquerToutesLues($idAdmin);

            } else {
                throw new RuntimeException('Action inconnue.');
            }
        } catch (RuntimeException $e) {
            flash('erreur', $e->getMessage());
        } catch (PDOException $e) {
            error_log('NotificationController : ' . $e->getMessage());
            flash('erreur', 'Erreur de base de données : l’opération a été annulée.');
        }
        rediriger('notifications');
    }
}
