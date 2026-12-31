# Easy!Appointments LAB — paquet YunoHost de préproduction OWAVI

Ce paquet est dérivé du paquet officiel [YunoHost-Apps/easyappointments_ynh](https://github.com/YunoHost-Apps/easyappointments_ynh) (GPL-3.0). Le code applicatif est fixé au commit CalDAV testé `8f15446edda4b3548f5fd6b859cd7eac44bf1d85` de `pandor789/easyappointments`. Le paquet ne désactive pas la protection SSRF.

## Périmètre et précautions

- ID YunoHost **easyappointments-lab** (et non easyappointments), utilisateur système distinct, répertoire `/var/www/easyappointments-lab`, base MariaDB distincte allouée par YunoHost.
- Ne jamais exécuter `yunohost app upgrade easyappointments -u ...` avec ce paquet. Ne pas utiliser le domaine de production `rdv.owavi.com`.
- Domaine racine dédié : par exemple `rdv-test.owavi.com` (à créer/valider au préalable dans YunoHost, sans changer l'URL de production).
- Accès réservé aux admins par défaut. Aucune copie de clients, rendez-vous, credentials ou base de production.
- PHP 8.5, comme le paquet YunoHost 1.6.0~ynh2 de production. Le workflow teste le fork avec PHP 8.5 et le ZIP prêt à installer sur MariaDB 10.11. Le paquet n'est pas encore certifié via YunoHost package_check/LXC.
- Les tâches systemd sont installées mais désactivées. Leur exécution requiert en plus une approbation explicite. SMTP configuré vers `mail.invalid` avant mise en place d'un serveur de test.

## Installation initiale

La release LAB a été publiée et son checksum SHA-256 est fixé dans `manifest.toml`.
Ne pas utiliser le paquet de production pour cette installation.

Cette branche candidate contient uniquement le paquet YunoHost, séparé du fork applicatif. Dans le webadmin YunoHost, choisir Applications → Installer → application personnalisée, puis saisir l'URL `https://github.com/pandor789/easyappointments-lab_ynh/tree/baikal-central-v2`. Choisir un domaine dédié et conserver l'accès admins.
Exemple équivalent en SSH après avoir créé le domaine `rdv-test.owavi.com` :

```bash
sudo yunohost app install https://github.com/pandor789/easyappointments-lab_ynh/tree/baikal-central-v2 \
  -a "domain=rdv-test.owavi.com&init_main_permission=admins&language=french"
```

Terminer l'assistant dans le navigateur à l'adresse choisie. Créer un administrateur
distinct. L'assistant applique les migrations d'Easy!Appointments (y compris les
migrations 070–072) à la base neuve. Ne pas lancer `console install` ou `console migrate fresh` sur une base existante.

Vérifier l'isolation (lecture seule) :

```bash
sudo yunohost app info easyappointments
sudo yunohost app info easyappointments-lab
sudo systemctl status easyappointments-lab-sync.timer easyappointments-lab-notifications.timer --no-pager
```

La commande systemctl status peut renvoyer un code non nul si les unités sont
inactives, ce qui est attendu à ce stade.


## Mise à niveau du LAB existant (1.6.1~ynh5)

**Correctif de packaging :** les scripts chargent désormais `_common.sh` relativement à leur propre chemin, y compris lorsque YunoHost lance backup/restore depuis le répertoire de données de l’archive. Si le LAB ancien échoue avant l’upgrade avec `./_common.sh: No such file or directory`, corriger d’abord ce chargement dans les scripts déjà installés (backup et restore au minimum), avant de créer la sauvegarde. Ne jamais contourner la sauvegarde de sécurité.

Depuis la version ~ynh4, le paquet utilise le helper officiel `ynh_exec_as_app` (helpers 2.1) pour les migrations et rétablit les permissions privées de `config.php` et `application/config/email.php` après le remplacement des sources. Le test du script upgrade simule les helpers 2.1, vérifie le compte système du LAB, la conservation de la configuration et le refus d'une base de production ; il ne remplace pas un déploiement YunoHost complet.

Cette version supprime la promotion Premium du menu et de la page À propos, et centralise la configuration dans Paramètres → Intégrations → Baïkal / CalDAV. La découverte des calendriers, le test de l'accès, l'état du dernier cycle réussi, les files d'attente et conflits, la synchronisation manuelle et la déconnexion sont regroupés au même endroit. Un calendrier par prestataire ; les événements externes sont des indisponibilités, pas des rendez-vous clients. Les protections réseau et les garde-fous du LAB restent en place.

Après vérification de l'identité de l'instance et de la sauvegarde, mettre à jour uniquement le LAB :

```bash
sudo yunohost app info easyappointments-lab
sudo yunohost backup create --apps easyappointments-lab
sudo yunohost app upgrade easyappointments-lab -u https://github.com/pandor789/easyappointments-lab_ynh/tree/baikal-central-v2
```

Ne pas ignorer la sauvegarde de sécurité de YunoHost. Le script conserve `config.php`, `storage/`, `application/config/email.php` et la base lab. Il suspend les workers et enlève leur approbation : réactiver uniquement après validation avec un calendrier Baïkal de test, des données fictives et un SMTP de test si nécessaire. Ouvrir de nouveau la page après la mise à niveau ; les URL des fichiers JavaScript/CSS contiennent désormais une empreinte de leur contenu. Aucun déploiement sur le serveur réel n'a été exécuté.

### Correctif ~ynh5

Les ressources réellement servies sont identifiées par leur empreinte SHA-256, même quand la version applicative reste 1.6.1. Les anciennes déconnexions ayant effacé des UID locaux sont réparées à la synchronisation lorsque le journal fournit une preuve suffisante. Les projections historiques vérifiées et inchangées peuvent être retirées localement puis réimportées. Les correspondances ambiguës restent à vérifier, les rendez-vous clients ne sont pas supprimés, et aucun événement externe n'est réécrit. La déconnexion conserve les liens de rendez-vous et retire uniquement les projections locales vérifiées. Les tests reproduisent le cas d'un calendrier déjà peuplé, y compris un changement de provenance simulé et la reprise après coupure.

### Validation de la version candidate

- [CI PHP 8.2/8.3/8.4 et compilation frontend](https://github.com/pandor789/easyappointments/actions/runs/53034761362) : réussies.
- [Baïkal, PHP 8.5, 0.10.1/0.13.1, Basic/Digest](https://github.com/pandor789/easyappointments/actions/runs/53034761313) : quatre scénarios réussis, notamment parcours réel HTTP administratif, synchronisation des deux côtés, blocage des conflits et reprise sur indisponibilité.
- [Compilation de la release candidate](https://github.com/pandor789/easyappointments/actions/runs/53034829735) : archive contrôlée, fichiers minifiés et dépendances incluses, SHA-256 fixé au manifeste.

Le test Chrome automatisé sur le vrai serveur Baïkal de test 0.13.1 a vérifié la page d'intégration, les fichiers minifiés avec empreinte, et le POST de synchronisation sur des données existantes. Les particularités Nginx/SSO de votre Baïkal YunoHost et l'upgrade au sein de YunoHost restent à vérifier sur l'instance de test. L'ancienne validation ci-dessous est historique et non une validation de cette release.

## Activer les tâches de test

Créer sur Baïkal un compte et un calendrier dédiés uniquement à ce LAB ; ne jamais
renseigner l'URL ou les identifiants d'un calendrier réel. Configurer le connecteur
depuis le LAB (Google désactivé). Si le serveur est résolu en IP privée, consulter
les règles de sécurité du fork ; ne pas désactiver la protection SSRF.

Configurer un récepteur SMTP de test isolé dans `/var/www/easyappointments-lab/application/config/email.php`
avant activation de la notification ; uniquement des destinataires fictifs/contrôlés.
Le réglage initial `mail.invalid` empêche l'envoi normal vers Internet. Un échec SMTP
peut laisser un travail de notification incertain, à traiter manuellement.

Puis, et seulement après ces vérifications :

```bash
sudo touch /etc/yunohost/apps/easyappointments-lab/workers-approved
sudo systemctl enable --now easyappointments-lab-sync.timer easyappointments-lab-notifications.timer
sudo systemctl list-timers 'easyappointments-lab-*' --all --no-pager
```

Sync chaque minute, notifications toutes les 15 secondes (délai minimum de 30 s
après vérification, relecture avant envoi ; les conflits/pannes prolongent ce délai).
Logs :

```bash
sudo journalctl -u easyappointments-lab-sync.service -u easyappointments-lab-notifications.service -n 50 --no-pager
```

Suspendre uniquement le LAB :

```bash
sudo systemctl disable --now easyappointments-lab-sync.timer easyappointments-lab-notifications.timer
sudo systemctl stop easyappointments-lab-sync.service easyappointments-lab-notifications.service
sudo rm -f /etc/yunohost/apps/easyappointments-lab/workers-approved
```

L'upgrade, le changement d'URL et la restauration suspendent les tâches : les
réapprouver seulement après vérification. Pour retirer le LAB (efface uniquement ses
données), utiliser explicitement `sudo yunohost app remove easyappointments-lab` ;
ne jamais utiliser cette commande avec l'ID de production.

## Validation et limites

Le paquet utilise les helpers du paquet officiel, un identifiant unique, des
garde-fous dans les scripts et des templates systemd au nom de l'instance. Les
ressources (base, utilisateur, appdir, PHP-FPM, Nginx) sont gérées par YunoHost ;
l'ajout d'une application peut recharger les services partagés Nginx/PHP-FPM.
Le workflow de ce dépôt vérifie statiquement les scripts et la configuration à chaque modification. Le workflow de compilation du fork applicatif a vérifié les tests PHP 8.5, le ZIP
assemblé avec dépendances, et une installation applicative neuve dans une MariaDB
jetable. Ce n'est pas un test de déploiement YunoHost complet. Sur le serveur réel,
vérifier le DNS, le certificat, les permissions, le parcours navigateur, le SMTP et
Baïkal. Ne pas ouvrir le LAB aux visiteurs tant que les tests internes ne sont pas
terminés. Aucune migration de données réelles n'est prévue.

### Historique : validation du ZIP initial

[Exécution GitHub Actions 50699430652](https://github.com/pandor789/easyappointments/actions/runs/50699430652) :
contrôles d'isolation réussis ; PHP 8.5.14, 130 tests / 191 assertions sans échec,
avec 7 dépréciations signalées ; frontend compilé ; installation applicative
neuve et tables de migration vérifiées sur MariaDB 10.11 ; commandes des deux
workers exécutées sur la base de test. Publication réussie.
Le checksum du manifeste correspond au SHA-256 calculé en CI et au digest
de l'asset publié sur GitHub. Les 7 dépréciations PHP 8.5 restent à analyser.
