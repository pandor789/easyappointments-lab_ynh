# Easy!Appointments LAB — OWAVI audit des correspondances 1.6.1~ynh7

Ce paquet de préproduction est dérivé du paquet officiel [YunoHost-Apps/easyappointments_ynh](https://github.com/YunoHost-Apps/easyappointments_ynh) (GPL-3.0). Le code source est épinglé à `62befe7c8c72ef4e4371e8688fea0a0d89efe47f` du fork [pandor789/easyappointments](https://github.com/pandor789/easyappointments/tree/62befe7c8c72ef4e4371e8688fea0a0d89efe47f). Les branches `baikal-central-v2` et `baikal-ics-lab-v3`, ainsi que le paquet de production, restent inchangés.

## Nouveauté ~ynh7 : audit en lecture seule

Dans **Paramètres → Intégrations → Baïkal / CalDAV → Audit et régularisation des correspondances**, choisir le prestataire et cliquer sur Auditer les correspondances. Le module affiche la situation locale, l'origine connue et la proposition de traitement. La liste comprend aussi les sources historiques, séparées des correspondances du calendrier actuel. Une vérification distante explicite par ligne compare le créneau et la révision actuelle à la dernière révision connue. Les anciennes sources ne sont jamais contactées. Aucun événement distant ni local n'est modifié ou supprimé, aucune ligne du journal n'est modifiée et aucun travail de synchronisation n'est déclenché par le module. La régularisation est une prévisualisation : aucune action corrective n'est disponible dans cette version.

Exporter le rapport JSON, page par page, après les éventuelles vérifications. Il exclut dates, URL, UID, ETag, noms, titres et notes ; seuls les identifiants numériques internes et les catégories de constat sont inclus. Un rapprochement par révision identique ne garantit pas la propriété d'un événement et n'autorise jamais sa suppression. La revue des 24 éléments réels nécessite ce rapport (ou les résultats d'une requête SQL locale en lecture seule).

## Garanties et limites

- Identité unique `easyappointments-lab`, utilisateur système et base propres, répertoire `/var/www/easyappointments-lab`, domaine de production `rdv.owavi.com` refusé.
- Nouveau connecteur Outlook / ICS : uniquement lecture, un abonnement par prestataire, URL chiffrée, uniquement intervalles occupés conservés. Microsoft peut publier des données avec retard. En cas d'échec, la dernière projection valide reste disponible ; après 20 minutes sans succès, les nouvelles réservations non vérifiables sont bloquées. Fenêtre de 91 jours.
- Baïkal bidirectionnel pour les rendez-vous clients dont le miroir est vérifié. Les indisponibilités internes ne sont plus exportées, et Outlook n'écrit pas dans Baïkal.
- Les anciens miroirs des indisponibilités restent dans Baïkal ; migration locale additive, aucune suppression distante automatique. Correspondances ambiguës mises en attente.
- Les tâches planifiées sont installées mais désactivées. L'abonnement Outlook bénéficie d'une approbation indépendante des tâches Baïkal/notification.
- Pour toute restauration sur un autre hôte, préserver la configuration de chiffrement ; la clé de secours de l'application dépend de l'hôte et de son chemin d'installation. Il peut être nécessaire de reconnecter l'abonnement. Ne jamais communiquer une URL ICS privée.

## Contrôles effectués

- [CI générale](https://github.com/pandor789/easyappointments/actions/runs/53077035799) : PHP 8.2/8.3/8.4 et compilation frontend.
- [Baïkal](https://github.com/pandor789/easyappointments/actions/runs/53077035781) : quatre combinaisons 0.10.1/0.13.1, Basic/Digest, PHP 8.5 ; parcours HTTP/Chrome, audit des correspondances, vérification de révision, export expurgé, intégrité DB/DAV et reprise après coupure.
- [ICS](https://github.com/pandor789/easyappointments/actions/runs/53077035865) : PHP 8.2/8.5, données fictives.
- [Compilation de l'archive et upgrade/restore jetable](https://github.com/pandor789/easyappointments/actions/runs/53077125762) : archive du ~ynh6 épinglée, base MariaDB 10.11 isolée, upgrade et restauration SQL vers une seconde base, correspondance historique préservée.
- Ce dépôt vérifie l'identité, les helpers, la configuration, les scripts backup/restore/upgrade et le téléchargement et SHA-256 de l'archive. Les helpers YunoHost sont simulés pour ces tests, pas un package_check LXC complet.
- Un test réel Outlook publié et la validation YunoHost sur votre LAB restent indispensables. Aucune opération sur le serveur réel n'a été exécutée.

## Upgrade du LAB existant (1.6.1~ynh6)

Vérifier l'ID et le domaine de test ; respecter le succès de la sauvegarde. Ne jamais substituer l'ID de production.

```bash
sudo yunohost app info easyappointments-lab
sudo yunohost backup create --apps easyappointments-lab && \
sudo yunohost app upgrade easyappointments-lab -u https://github.com/pandor789/easyappointments-lab_ynh/tree/baikal-audit-lab-v4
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
sudo yunohost app install https://github.com/pandor789/easyappointments-lab_ynh/tree/baikal-audit-lab-v4 \
  -a "domain=rdv-test.owavi.com&init_main_permission=admins&language=french"
```

Terminer l'assistant dans le navigateur, créer un administrateur distinct, ne pas réutiliser les données de production. La permission initiale est réservée aux admins. Les tâches restent désactivées et séparées.
