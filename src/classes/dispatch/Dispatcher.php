<?php

declare(strict_types=1);

namespace iutnc\deefy\dispatch;

use iutnc\deefy\action\Action;
use iutnc\deefy\action\AddPlaylistAction;
use iutnc\deefy\action\AddTrackAction;
use iutnc\deefy\action\DefaultAction;
use iutnc\deefy\action\DisplayCurrentPlaylistAction;
use iutnc\deefy\action\DisplayPlaylistAction;
use iutnc\deefy\action\DisplayPlaylistsAction;
use iutnc\deefy\exception\AuthzException;
use iutnc\deefy\session\PlaylistSession;

class Dispatcher
{
    private const ACTIONS = [
        'default' => DefaultAction::class,
        'playlists' => DisplayPlaylistsAction::class,
        'playlist' => DisplayPlaylistAction::class,
        'add-playlist' => AddPlaylistAction::class,
        'add-track' => AddTrackAction::class,
        'current' => DisplayCurrentPlaylistAction::class,
    ];

    private string $action;

    public function __construct(string $action)
    {
        $this->action = isset(self::ACTIONS[$action]) ? $action : 'default';
    }

    public function run(): void
    {
        $classe = self::ACTIONS[$this->action];
        try {
            /** @var Action $action */
            $action = new $classe();
            $contenu = $action->execute();
        } catch (AuthzException $e) {
            $contenu = '<p class="message error">' . htmlspecialchars($e->getMessage()) . '</p>';
        } catch (\PDOException $e) {
            error_log($e->getMessage());
            $contenu = '<p class="message error">La base de données est momentanément indisponible.</p>';
        } catch (\Throwable $e) {
            error_log((string) $e);
            $contenu = '<p class="message error">Une erreur inattendue est survenue.</p>';
        }
        $this->renderPage($contenu);
    }

    private function lien(string $action, string $libelle): string
    {
        $actif = $this->action === $action
            || ($action === 'current' && in_array($this->action, ['playlist', 'add-track'], true));
        return '<li><a href="?action=' . $action . '"' . ($actif ? ' class="active" aria-current="page"' : '') . '>'
            . $libelle . '</a></li>';
    }

    private function renderPage(string $contenu): void
    {
        $courante = PlaylistSession::get();
        $badge = $courante === null
            ? ''
            : '<span class="badge" title="Playlist courante">♪ '
                . htmlspecialchars($courante->nom, ENT_QUOTES | ENT_HTML5, 'UTF-8') . '</span>';

        $menu = $this->lien('default', 'Accueil')
            . $this->lien('playlists', 'Mes playlists')
            . $this->lien('add-playlist', 'Créer une playlist')
            . $this->lien('current', 'Playlist courante');

        echo <<<HTML
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Deefy</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
<header>
    <div class="container header-inner">
        <h1><a href="?action=default">Deefy</a></h1>
        $badge
    </div>
    <nav>
        <ul class="container">$menu</ul>
    </nav>
</header>
<main class="container">
$contenu
</main>
<footer>
    <div class="container">Deefy — mini-projet Développement Web S3 — Ilyass Roussi</div>
</footer>
</body>
</html>
HTML;
    }
}
