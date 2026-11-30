# Deefy — Mini-projet Développement Web S3

**Auteur :** Ilyass Roussi — BUT Informatique S3, IUT Nancy-Charlemagne

Deefy est une application web PHP de gestion de playlists audio (pistes d'album et podcasts),
réalisée à partir des classes développées en TD (pistes, listes audio, renderers, repository, dispatcher).

## Liens

- **Dépôt git :** https://github.com/IlyassRS3/deefy
- **Application installée sur webetu :** https://webetu.iutnc.univ-lorraine.fr/www/e95334u/deefy/

## Tableau de bord des fonctionnalités

| N° | Fonctionnalité | État | Action (`index.php?action=...`) |
|----|----------------|------|---------------------------------|
| 1 | Mes playlists : liste des playlists enregistrées en base | Réalisée | `playlists` |
| 2 | Clic sur une playlist : affichage + elle devient la playlist courante (session) | Réalisée | `playlist&id=N` |
| 3 | Ajouter une piste à la playlist courante (formulaire, depuis l'affichage d'une playlist) | Réalisée | `add-track` |
| 4 | Créer une playlist vide, enregistrée en BD, qui devient la playlist courante | Réalisée | `add-playlist` |
| 5 | Afficher la playlist courante stockée en session | Réalisée | `current` |
| 6 | S'inscrire | Retirée du sujet (version adaptée 2026) | — |
| 7 | S'authentifier | Retirée du sujet (version adaptée 2026) | — |

### Compléments réalisés

- **Ajout de piste** : piste d'album (titre, genre, durée, artiste, album, année, numéro) ou podcast
  (titre, genre, durée, auteur, date), avec envoi facultatif d'un fichier audio.
- **Upload sécurisé** : extensions autorisées `.mp3`, `.ogg`, `.wav`, vérification du type MIME réel
  (`finfo`), taille limitée à 20 Mo, fichier renommé avec un nom aléatoire.
- **Sécurité** :
  - injections SQL : toutes les requêtes paramétrées utilisent des requêtes préparées PDO
    (émulation désactivée) ;
  - XSS : toutes les données affichées sont échappées avec `htmlspecialchars` ;
  - CSRF : jeton aléatoire vérifié sur chaque formulaire POST ;
  - cookie de session `HttpOnly` / `SameSite=Lax`, en-têtes `X-Content-Type-Options` et `X-Frame-Options` ;
  - validation côté serveur de toutes les saisies ;
  - les répertoires `config/`, `src/` et `sql/` sont protégés par `.htaccess` ;
  - les erreurs techniques sont journalisées et ne sont pas affichées à l'utilisateur.
- **Validation HTML** : pages HTML5 valides (`<!DOCTYPE html>`, `lang`, labels associés aux champs).
- Mise en page avec une feuille de style personnelle (`css/style.css`), sans framework externe.

## Organisation du code

```
deefy/
├── index.php                     point d'entrée : autoload, session, dispatcher
├── composer.json                 autoload PSR-4 (iutnc\deefy\ -> src/classes/)
├── config/deefy.db.ini           paramètres de connexion à la base
├── sql/deefy.sql                 script de création + remplissage de la base
├── css/style.css
├── audio/                        fichiers audio (extraits de démonstration + uploads)
└── src/classes/
    ├── action/                   Action, DefaultAction, DisplayPlaylistsAction, DisplayPlaylistAction,
    │                             DisplayCurrentPlaylistAction, AddPlaylistAction, AddTrackAction
    ├── audio/lists/              AudioList, Playlist, Album
    ├── audio/tracks/             AudioTrack, AlbumTrack, PodcastTrack
    ├── dispatch/Dispatcher.php   routage des actions et génération de la page
    ├── exception/                exceptions de l'application
    ├── loader/Psr4ClassLoader.php autoloader PSR-4 (utilisé si vendor/ est absent)
    ├── render/                   Renderer, AudioTrackRenderer (méthode template),
    │                             AlbumTrackRenderer, PodcastTrackRenderer, AudioListRenderer
    ├── repository/DeefyRepository.php  accès à la base (singleton PDO)
    └── session/                  PlaylistSession (playlist courante), CsrfToken
```

Le code respecte PSR-1 / PSR-4 ; les types des arguments et des retours sont déclarés.

## Base de données

Le script `sql/deefy.sql` crée les tables et insère des données de test :

- `playlist (id, nom)`
- `track (id, titre, genre, duree, filename, type, artiste_album, titre_album, annee_album, numero_album, auteur_podcast, date_podcast)` — `type` vaut `A` (piste d'album) ou `P` (podcast)
- `playlist2track (id_pl, id_track, no_piste_dans_liste)`

Données de test : 4 playlists (« Best of pop », « Soirée rock », « Podcasts du matin »,
« Ma playlist vide ») et 9 pistes (6 pistes d'album, 3 podcasts). Les pistes de test sont associées
à de courts extraits sonores de démonstration présents dans `audio/`.

## Installation

1. Créer la base et l'initialiser :
   ```bash
   mysql -h <hote> -u <utilisateur> -p <base> < sql/deefy.sql
   ```
   (ou importer `sql/deefy.sql` depuis phpMyAdmin).
2. Renseigner les paramètres de connexion dans `config/deefy.db.ini` :
   ```ini
   driver=mysql
   host=localhost
   database=deefy
   username=...
   password=...
   ```
3. Donner au serveur web le droit d'écriture sur le répertoire `audio/` (upload des fichiers) :
   ```bash
   chmod 777 audio
   ```
4. Ouvrir `index.php` dans le navigateur.

En local, on peut aussi lancer : `php -S localhost:8000` puis ouvrir http://localhost:8000.

L'autoload fonctionne sans installation : si `vendor/autoload.php` existe (après `composer install`),
il est utilisé, sinon l'autoloader PSR-4 du projet est chargé.

## Tests de l'application

Aucun compte utilisateur n'est nécessaire : l'inscription et l'authentification ne font pas partie
de la version adaptée 2026 du sujet.

Scénario de test :

1. **Mes playlists** : les 4 playlists de test s'affichent avec leur nombre de pistes et leur durée.
2. Cliquer sur « Soirée rock » : la playlist s'affiche et son nom apparaît en haut à droite
   (playlist courante).
3. **Playlist courante** : la même playlist s'affiche depuis la session.
4. **Ajouter une piste** (bouton sous la playlist) : remplir le formulaire (piste d'album ou podcast,
   fichier audio facultatif) ; la piste est enregistrée et apparaît dans la playlist.
5. **Créer une playlist** : saisir un nom ; la playlist vide est créée en base et devient la playlist
   courante, on peut ensuite lui ajouter des pistes.
