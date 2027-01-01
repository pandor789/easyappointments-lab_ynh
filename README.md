# Easy!Appointments LAB — OWAVI centre de supervision 1.6.1~ynh9

Ce paquet de préproduction est dérivé du paquet officiel [YunoHost-Apps/easyappointments_ynh](https://github.com/YunoHost-Apps/easyappointments_ynh) (GPL-3.0). Le code source est épinglé à `dedb215676e84b54b1a39c132c284714426bdb0a` du fork [pandor789/easyappointments](https://github.com/pandor789/easyappointments/tree/dedb215676e84b54b1a39c132c284714426bdb0a). Les branches `baikal-central-v2`, `baikal-ics-lab-v3` et `baikal-audit-lab-v4`, `baikal-audit-batch-lab-v5`, ainsi que le paquet de production, restent inchangés.

## Nouveauté ~ynh9 : centre de supervision des calendriers

Dans **Paramètres → Intégrations → Baïkal / CalDAV → Centre de supervision**, sélectionner le prestataire et l'horizon 7, 30 ou 90 jours. Le diagnostic examine en lecture seule les événements du calendrier Baïkal actuel, les rendez-vous et restrictions locaux, le journal et l'instantané Outlook disponible. Il n'effectue ni synchronisation, ni correction, ni suppression. Les miroirs attendus, coïncidences horaires, UID distants répétés et conflits de réservation sont distingués ; les compteurs représentent des paires d'éléments. Outlook conserve uniquement des plages occupées fusionnées, sans UID ni titres. Les sources indisponibles rendent l'audit partiel. Les limites de sécurité sont 3000 lignes/occurrences par ensemble, 100000 comparaisons et 100 constats affichés. Les 24 correspondances historiques se vérifient toujours dans le module dédié, même hors de la fenêtre temporelle. Le rapport de synthèse JSON ne contient aucun détail d'agenda.

Les zones d'indisponibilité, pauses et restrictions locales ne sont jamais exportées dans Baïkal, y compris au niveau de la méthode d'écriture. Les rendez-vous clients dont le miroir est vérifié continuent à se synchroniser dans les deux sens. Les confirmations de réservation attendent aussi une disponibilité Outlook vérifiée. Le client conserve son invitation ICS ; le prestataire et les autres destinataires internes d'un rendez-vous synchronisé par Baïkal reçoivent un email sans invitation supplémentaire, pour réduire les doublons. Les notifications ne sont pas déclenchées par l'audit. Les compteurs de notification sont des états de dossiers dans l'outbox, et non une preuve de réception SMTP individuelle.

Le formulaire public montre trois horaires pour la date sélectionnée et permet d'afficher les autres ; une sélection explicite est requise lors d'une nouvelle réservation. La modale de gestion d'un rendez-vous défile sur petit écran. Il s'agit d'une amélioration ergonomique ciblée, pas d'une refonte complète.

## Nouveauté ~ynh8 : audit groupé, doublons et propositions en lecture seule

Dans **Paramètres → Intégrations → Baïkal / CalDAV → Audit et régularisation des correspondances**, choisir le prestataire et cliquer sur Auditer les correspondances. Le module affiche la situation locale, l'origine connue et la proposition de traitement. La liste comprend aussi les sources historiques, séparées des correspondances du calendrier actuel. Une vérification distante explicite par ligne compare le créneau et la révision actuelle à la dernière révision connue. Les anciennes sources ne sont jamais contactées. Aucun événement distant ni local n'est modifié ou supprimé, aucune ligne du journal n'est modifiée et aucun travail de synchronisation n'est déclenché par le module. La régularisation est une prévisualisation : aucune action corrective n'est disponible dans cette version.

Après l'inventaire, cliquer sur **Vérifier toute la page en lecture seule** (100 lignes au maximum par page, dont uniquement les lignes éligibles de la source actuelle). La file effectue les lectures une à une, affiche la progression, peut être arrêtée après la lecture en cours et se suspend après trois lectures non concluantes consécutives. Un inventaire local final invalide les résultats dont les preuves ont changé. Le module distingue la projection locale attestée par le même UID, le même prestataire, la source actuelle et un journal propre/hash inchangé, des liens non prouvés et des autres créneaux identiques ou chevauchants. Une simple coïncidence horaire n'est pas un doublon prouvé. Les compteurs sont par correspondance, pas par événement à supprimer. Le plan différencie notamment les événements non retrouvés, modifiés, et les anciennes copies à examiner. Il ne compare pas le contenu de tous les événements distants d'UID différents. L'export JSON version 2 inclut les compteurs, la relation temporelle et la proposition de traitement sans dates ni données sensibles.

Exporter le rapport JSON, page par page, après les éventuelles vérifications. Il exclut dates, URL, UID, ETag, noms, titres et notes ; seuls les identifiants numériques internes et les catégories de constat sont inclus. Un rapprochement par révision identique ne garantit pas la propriété d'un événement et n'autorise jamais sa suppression. La revue des 24 éléments réels nécessite ce rapport (ou les résultats d'une requête SQL locale en lecture seule).

## Garanties et limites

- Identité unique `easyappointments-lab`, utilisateur système et base propres, répertoire `/var/www/easyappointments-lab`, domaine de production `rdv.owavi.com` refusé.
- Nouveau connecteur Outlook / ICS : uniquement lecture, un abonnement par prestataire, URL chiffrée, uniquement intervalles occupés conservés. Microsoft peut publier des données avec retard. En cas d'échec, la dernière projection valide reste disponible ; après 20 minutes sans succès, les nouvelles réservations non vérifiables sont bloquées. Fenêtre de 91 jours.
- Baïkal bidirectionnel pour les rendez-vous clients dont le miroir est vérifié. Les indisponibilités internes ne sont plus exportées, et Outlook n'écrit pas dans Baïkal.
- Les anciens miroirs des indisponibilités restent dans Baïkal ; migration locale additive, aucune suppression distante automatique. Correspondances ambiguës mises en attente.
- Les tâches planifiées sont installées mais désactivées. L'abonnement Outlook bénéficie d'une approbation indépendante des tâches Baïkal/notification.
- Pour toute restauration sur un autre hôte, préserver la configuration de chiffrement ; la clé de secours de l'application dépend de l'hôte et de son chemin d'installation. Il peut être nécessaire de reconnecter l'abonnement. Ne jamais communiquer une URL ICS privée.

## Contrôles effectués

- [CI générale](https://github.com/pandor789/easyappointments/actions/runs/53117108247) : PHP 8.2/8.3/8.4 et compilation frontend.
- [Baïkal](https://github.com/pandor789/easyappointments/actions/runs/53117108227) : quatre combinaisons 0.10.1/0.13.1, Basic/Digest, PHP 8.5 ; parcours HTTP/Chrome : supervision globale et mobile, courriels Mailpit, vérification groupée de 24 lignes éligibles, source historique exclue, détection de doublon/projection et coïncidence, export expurgé, intégrité DB/DAV et reprise après coupure.
- [ICS](https://github.com/pandor789/easyappointments/actions/runs/53117108267) : PHP 8.2/8.5, données fictives.
- [Compilation de l'archive et upgrade/restore jetable](https://github.com/pandor789/easyappointments/actions/runs/53117348236) : archive du ~ynh8 épinglée, base MariaDB 10.11 isolée, upgrade et restauration SQL vers une seconde base, 24 correspondances historiques préservées à l'identique.
- Ce dépôt vérifie l'identité, les helpers, la configuration, les scripts backup/restore/upgrade et le téléchargement et SHA-256 de l'archive. Les helpers YunoHost sont simulés pour ces tests, pas un package_check LXC complet.
- Un test réel Outlook publié et la validation YunoHost sur votre LAB restent indispensables. Aucune opération sur le serveur réel n'a été exécutée.

## Upgrade du LAB existant (1.6.1~ynh8)

Vérifier l'ID et le domaine de test ; respecter le succès de la sauvegarde. Ne jamais substituer l'ID de production.

```bash
sudo yunohost app info easyappointments-lab
sudo yunohost backup create --apps easyappointments-lab && \
sudo yunohost app upgrade easyappointments-lab -u https://github.com/pandor789/easyappointments-lab_ynh/tree/baikal-supervision-lab-v6
sudo yunohost app info easyappointments-lab
```

Le script conserve `config.php`, `storage/`, `application/config/email.php` et la base LAB. Il stoppe les travailleurs et efface les approbations pendant upgrade/restauration/changement d'URL. Ne jamais lancer `console install` ou `console migrate fresh` sur une base existante. Pour revenir en arrière, restaurer une sauvegarde YunoHost LAB vérifiée ; ne pas rétrograder le schéma par une commande SQL.

## Recette fonctionnelle avant toute réactivation

1. Vérifier l'accès administrateur de `rdv-test.owavi.com`. Réserver les tests à des données fictives, un compte Baïkal/calendrier de test et un calendrier Outlook dédié.
2. Dans Paramètres → Intégrations → Baïkal / CalDAV, créer un rendez-vous test, vérifier son miroir, le déplacer dans les deux sens et vérifier l’absence de doublon.
3. Créer, modifier, puis supprimer une indisponibilité locale : aucune écriture distante. Pour les anciennes copies, consulter le nombre de correspondances en attente ; ne rien effacer automatiquement.
4. Dans Paramètres → Intégrations → Outlook / ICS, coller l'URL de publication du calendrier de test (HTTPS). Choisir le prestataire, connecter, vérifier le statut. Créer, modifier, supprimer un événement test et actualiser la publication quand Microsoft la met à jour. Vérifier la disponibilité sur le formulaire public et l'absence de copie dans Baïkal.
5. Le test doit rester purement local au LAB ; ne pas renseigner un agenda de production et ne pas activer les notifications tant que le SMTP de test n'a pas été vérifié.

Une fois la lecture validée, activer uniquement le travailleur Outlook (toutes les cinq minutes) :

```bash
sudo touch /etc/yunohost/apps/easyappointments-lab/outlook-approved
sudo systemctl enable --now easyappointments-lab-outlook.timer
sudo systemctl list-timers 'easyappointments-lab-*' --all --no-pager
```

Suspendre uniquement Outlook :

```bash
sudo systemctl disable --now easyappointments-lab-outlook.timer
sudo systemctl stop easyappointments-lab-outlook.service
sudo rm -f /etc/yunohost/apps/easyappointments-lab/outlook-approved
```

Le worker CalDAV est distinct, et le worker notifications nécessite aussi un serveur SMTP de test et des destinataires fictifs. L'ancien paquet reste documenté sur [baikal-central-v2](https://github.com/pandor789/easyappointments-lab_ynh/tree/baikal-central-v2). La refonte graphique complète est une étape ultérieure.

## Installation initiale (LAB seulement)

```bash
sudo yunohost app install https://github.com/pandor789/easyappointments-lab_ynh/tree/baikal-supervision-lab-v6 \
  -a "domain=rdv-test.owavi.com&init_main_permission=admins&language=french"
```

Terminer l'assistant dans le navigateur, créer un administrateur distinct, ne pas réutiliser les données de production. La permission initiale est réservée aux admins. Les tâches restent désactivées et séparées.
