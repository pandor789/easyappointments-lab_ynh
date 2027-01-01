# Easy!Appointments LAB — OWAVI calendrier multi-sources 1.6.1~ynh6

Ce paquet de préproduction est dérivé du paquet officiel [YunoHost-Apps/easyappointments_ynh](https://github.com/YunoHost-Apps/easyappointments_ynh) (GPL-3.0). Le code source est épinglé à `0ede3c3d8dae65742442d7cf8be8328abc85bfe9` du fork [pandor789/easyappointments](https://github.com/pandor789/easyappointments/tree/0ede3c3d8dae65742442d7cf8be8328abc85bfe9). La branche stable `baikal-central-v2` et le paquet de production ne changent pas.

## Garanties et limites

- Identité unique `easyappointments-lab`, utilisateur système et base propres, répertoire `/var/www/easyappointments-lab`, domaine de production `rdv.owavi.com` refusé.
- Nouveau connecteur Outlook / ICS : uniquement lecture, un abonnement par prestataire, URL chiffrée, uniquement intervalles occupés conservés. Microsoft peut publier des données avec retard. En cas d'échec, la dernière projection valide reste disponible ; après 20 minutes sans succès, les nouvelles réservations non vérifiables sont bloquées. Fenêtre de 91 jours.
- Baïkal bidirectionnel pour les rendez-vous clients dont le miroir est vérifié. Les indisponibilités internes ne sont plus exportées, et Outlook n'écrit pas dans Baïkal.
- Les anciens miroirs des indisponibilités restent dans Baïkal ; migration locale additive, aucune suppression distante automatique. Correspondances ambiguës mises en attente.
- Les tâches planifiées sont installées mais désactivées. L'abonnement Outlook bénéficie d'une approbation indépendante des tâches Baïkal/notification.
- Pour toute restauration sur un autre hôte, préserver la configuration de chiffrement ; la clé de secours de l'application dépend de l'hôte et de son chemin d'installation. Il peut être nécessaire de reconnecter l'abonnement. Ne jamais communiquer une URL ICS privée.

## Contrôles effectués

- [CI générale](https://github.com/pandor789/easyappointments/actions/runs/53075429685) : PHP 8.2/8.3/8.4 et compilation frontend.
- [Baïkal](https://github.com/pandor789/easyappointments/actions/runs/53075429737) : quatre combinaisons 0.10.1/0.13.1, Basic/Digest, PHP 8.5 ; parcours HTTP/Chrome et reprise après coupure.
- [ICS](https://github.com/pandor789/easyappointments/actions/runs/53075429702) : PHP 8.2/8.5, données fictives.
- [Compilation de l'archive et upgrade/restore jetable](https://github.com/pandor789/easyappointments/actions/runs/53075587889) : archive du ~ynh5 épinglée, base MariaDB 10.11 isolée, migration 073 et restauration SQL vers une seconde base.
- Ce dépôt vérifie l'identité, les helpers, la configuration, les scripts backup/restore/upgrade et le téléchargement et SHA-256 de l'archive. Les helpers YunoHost sont simulés pour ces tests, pas un package_check LXC complet.
- Un test réel Outlook publié et la validation YunoHost sur votre LAB restent indispensables. Aucune opération sur le serveur réel n'a été exécutée.

## Upgrade du LAB existant (1.6.1~ynh5)

Vérifier l'ID et le domaine de test ; respecter le succès de la sauvegarde. Ne jamais substituer l'ID de production.

```bash
sudo yunohost app info easyappointments-lab
sudo yunohost backup create --apps easyappointments-lab && \
sudo yunohost app upgrade easyappointments-lab -u https://github.com/pandor789/easyappointments-lab_ynh/tree/baikal-ics-lab-v3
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
sudo yunohost app install https://github.com/pandor789/easyappointments-lab_ynh/tree/baikal-ics-lab-v3 \
  -a "domain=rdv-test.owavi.com&init_main_permission=admins&language=french"
```

Terminer l'assistant dans le navigateur, créer un administrateur distinct, ne pas réutiliser les données de production. La permission initiale est réservée aux admins. Les tâches restent désactivées et séparées.
