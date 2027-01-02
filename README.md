# Gestionnaire de RDV · Easy!Appointments LAB 1.6.1~ynh31

Ce paquet de préproduction est dérivé du paquet officiel [YunoHost-Apps/easyappointments_ynh](https://github.com/YunoHost-Apps/easyappointments_ynh) (GPL-3.0). Le code source est épinglé à `f0421981d1528a110fee5c33e5b74960cec27c0d` du fork [pandor789/easyappointments](https://github.com/pandor789/easyappointments/tree/f0421981d1528a110fee5c33e5b74960cec27c0d). Les branches `baikal-central-v2`, `baikal-ics-lab-v3` et `baikal-audit-lab-v4`, `baikal-audit-batch-lab-v5`, `baikal-supervision-lab-v6`, `baikal-layers-lab-v7`, ainsi que le paquet de production, restent inchangés.

## Version ~ynh31

### Invitations et calendriers

La mention owavi.com précède « Prise de rendez-vous ». Les confirmations, renvois et modifications destinés au client joignent une invitation, par exemple `RDV_toto_2027_01_02_13h30.ics`. Le téléchargement utilise le même format de nom avec le créneau actuel, dans le fuseau du client. L’invitation et le téléchargement partagent le même identifiant de rendez-vous. La pièce jointe conserve les participants. Le téléchargement personnel ne les ajoute pas.

Les courriels clients proposent le fichier ICS, un brouillon Google Agenda et la gestion du rendez-vous. Le rappel propose les liens sans nouvelle pièce jointe. Choisissez un seul mode d’ajout pour éviter les doublons. Le lien Google Agenda contient seulement le titre et les horaires du message. Il ne contient ni adresse, ni lien de gestion, ni lien de visioconférence. Après un déplacement, utilisez le dernier courriel. L’ajout manuel dans Google Agenda ne suit pas les déplacements. La page de confirmation conserve son réglage d’affichage Google Agenda.

Le nom du fichier contient désormais le nom de famille. Évitez les téléchargements dans un répertoire partagé. Le flux ICS par organisateur et les identifiants Baïkal restent inchangés.

### Console et visuels des courriels

Les commandes principales sont recentrées. Le menu de compte utilise le nom d’utilisateur. Le pied de page reprend le prénom. **À propos** réunit la version, les crédits et la licence.

Dans **Paramètres → Visuels des Courriels de RDV**, cinq exemples client et quatre exemples organisateur utilisent directement le modèle d’envoi. Les données sont fictives, les liens inactifs. Changez de format pour comparer le texte brut et la vue mobile. Aucun courriel ne part depuis cette page. La présentation de l’invitation ICS dépend du logiciel destinataire.

Dans **Messagerie et notifications → Journal par destinataire**, filtrez par numéro pour ne supprimer que les lignes du rendez-vous sélectionné. Sans filtre, **Vider le journal** couvre toutes les pages. Dépliez le bouton puis confirmez. Les statuts associés disparaissent de la liste des rendez-vous. La file, les historiques de déplacement et d’annulation, les envois en cours et les tests et renvois de moins d’une minute sont conservés. Les nouveaux envois postérieurs à l’ouverture du journal sont exclus de la suppression.

Dans **Intégrations**, les modules configurés apparaissent en premier. Dépliez **Autres intégrations** pour les autres. « Configuré » indique un réglage enregistré, sans test de connexion. Ouvrez **MiroTalk** pour régler le serveur HTTPS et le format par service. Un raccourci reste disponible dans les paramètres de réservation. Les liens automatiques MiroTalk sont prioritaires sur Jitsi si les deux sont activés. Les réglages existants sont conservés.

### Changements de créneau et rappels

La vue Tableau est retirée. Les anciens favoris ouvrent l’agenda. La liste des rendez-vous reste disponible. Les changements de créneau affichent la nouvelle date ou le nouvel horaire et, si connu, le créneau précédent barré. Les deux sont exprimés dans le fuseau du destinataire. Les formulaires Compte et Utilisateurs regroupent les champs courts sur une ligne lorsque la largeur le permet. Sur téléphone, les champs restent sur une seule colonne.

Dans **Messagerie et notifications → Tâches automatiques**, le rappel client à 24 h est coché par défaut. Il dépend de la file d’envoi et des e-mails clients. Aucun rattrapage des anciennes réservations à la migration. Après la mise à jour, les confirmations et modifications envoyées au client plus de 24 h avant le rendez-vous permettent de programmer le rappel. Le message reprend les liens utiles sans invitation ICS supplémentaire. Le journal par destinataire indique la remise au relais.

L’heure de référence est calculée en UTC. Les rappels en retard de plus d’une heure sont ignorés. Une annulation, une adresse modifiée ou une version non vérifiable empêchent l’envoi. En cas de remise incertaine, contrôlez le journal avant tout renvoi. Les tests utilisent une horloge simulée et Mailpit.

### Courriels de rendez-vous

Les confirmations, modifications et annulations utilisent le nouveau modèle en français ou en anglais, selon la langue du destinataire. Dans **Utilisateurs → Organisateurs**, vérifiez la langue et le fuseau de chaque compte. La mise à jour conserve les réglages existants. Un changement de fuseau sur un agenda déjà rempli mérite une vérification des horaires avant toute modification.

Le courriel présente les heures locales du destinataire au format 24 h. Thunderbird convertit l’invitation dans le fuseau de son agenda. La description ne recopie plus les fiches de contact. L’organisateur et les participants restent visibles dans les champs de l’invitation. Les boutons de gestion sont privés. Ne transférez pas un courriel de réservation pour un test.

### Suivre et renvoyer les confirmations

Dans **Calendrier → Liste des rendez-vous**, contrôlez séparément les envois au client et à l’organisateur. « Transmis au relais » indique une acceptation SMTP. La réception reste à vérifier dans la boîte du destinataire.

Dans **Messagerie et notifications**, vérifiez les traitements en attente avant de réactiver **File d’envoi**. Tous les envois admissibles peuvent alors reprendre. Un test SMTP peut réussir même si la file est en pause.

Pour un rendez-vous à venir, choisissez **Modifier → Renvoyer la confirmation**. Enregistrez les éventuelles corrections, vérifiez l’horaire et les adresses, puis sélectionnez le client, l’organisateur ou les deux. La confirmation part immédiatement après validation, même pendant une pause.

La reprise de la file tient compte des destinataires déjà traités manuellement pour la même version du rendez-vous et la même adresse. Un changement de créneau ou d’adresse nécessite une nouvelle vérification. Si l’état est « À vérifier », consultez le journal et le relais avant tout nouvel envoi. Le renvoi seul ne modifie ni le rendez-vous ni les synchronisations.

### Identité d’envoi de l’application

YunoHost crée l’identité technique du LAB avec la [ressource system_user](https://doc.yunohost.org/dev/packaging/resources/) et gère le secret. L’application se connecte à 127.0.0.1 sur le port 587 avec authentification et STARTTLS obligatoire. Le nom vérifié dans le certificat provient de la valeur Postfix de myhostname. Le paquet consulte la table des expéditeurs YunoHost en lecture seule. Les règles Postfix restent inchangées.

Sur rdv-test.owavi.com, les profils YunoHost existants afficheront automatiquement **rdv@owavi.com** dans le champ « De ». Le nom et l’adresse de réponse déjà enregistrés sont conservés. Par défaut, le nom est **Gestionnaire de RDV** et les réponses arrivent à **rdv@owavi.com**. La connexion SMTP reste celle de l’application. L’enveloppe conserve **easyappointments-lab@rdv-test.owavi.com**, qui peut apparaître dans les en-têtes détaillés du message. L’alias existant reste rattaché à son propriétaire.

### Personnaliser l’expéditeur

1. Vérifiez le domaine et sauvegardez le LAB. La mise à jour conserve les réglages des tâches et redémarre uniquement les minuteurs qui fonctionnaient auparavant. Les tâches actives peuvent reprendre les opérations en attente sur un agenda partagé et les envois réels. Aucun e-mail de test automatique.
2. Ouvrez [Paramètres → Messagerie et notifications](https://rdv-test.owavi.com/index.php/mail_center), puis **Modifier le relais et l’expéditeur**. Si un relais externe était enregistré, il reste actif avec son expéditeur. Pour utiliser le compte géré, choisissez **YunoHost · Identité de l’application**.
3. Vérifiez le nom, l’adresse visible, l’adresse de réponse et l’aperçu. Sur ce LAB, le mode YunoHost accepte les adresses du domaine owavi.com ou l’adresse technique exacte. Utilisez uniquement des adresses que vous êtes autorisé à employer. Sur les autres installations, la personnalisation reste limitée au domaine de l’application. Aucune boîte ni aucun alias ne sont créés. Une adresse de réponse vide reprend l’adresse visible lors de l’enregistrement.
4. Cochez l’envoi à l’administrateur puis choisissez **Tester et enregistrer l’expéditeur**. Cette action conserve les tâches et le réglage des notifications clients. **Tester et activer les tâches choisies** applique également les cases cochées. Le profil est enregistré uniquement si le relais accepte le test. En cas de refus, les réglages enregistrés restent inchangés.
5. Pour vérifier le profil actif sans le modifier, utilisez **Tester l’envoi SMTP** ou **Tester la réception sur une autre boîte**. L’envoi externe utilise un texte fixe sans information de rendez-vous. Choisissez une adresse que vous contrôlez. La limite est d’un essai par minute et par administrateur, tous tests confondus.
6. Contrôlez le champ « De », la destination proposée en cliquant sur Répondre, la boîte de réception et les indésirables. Vérifiez les résultats SPF, DKIM et DMARC du serveur destinataire. Une acceptation locale ne garantit pas la réception externe. Pour revenir au comportement initial, sélectionnez **Revenir à l’adresse technique**, puis testez et enregistrez l’expéditeur.

| Tâche | Intervalle après la fin du cycle |
|---|---|
| Baïkal / CalDAV et Google si connecté | 60 secondes |
| Outlook ICS, lecture seule | 5 minutes |
| File de notifications | 15 secondes, avec deux vérifications espacées d’au moins 30 secondes |

Le secret YunoHost est fourni dans /etc/easyappointments-lab/smtp, propriété de root, lisible par le groupe de l’application en mode 0640. Il est régénéré depuis les paramètres YunoHost après restauration ou mise à niveau. Le profil de l’application ne contient pas ce mot de passe. Les profils SMTP externes restent chiffrés dans la base. Protégez les sauvegardes. Une personnalisation de email.php est conservée sur disque.

### Vérifier un déplacement

Créez un rendez-vous EA pour une adresse que vous contrôlez. Attendez la copie dans le calendrier Baïkal, puis déplacez-la depuis Thunderbird vers un créneau libre. Ouvrez [Calendrier → Historique des rendez-vous → Déplacements](https://rdv-test.owavi.com/index.php/deleted_appointments?tab=moves). Vérifiez les deux horaires dans le fuseau de l’organisateur, puis la transmission de l’e-mail au client. Les modifications rapprochées conservent leurs lignes distinctes. Seule la dernière mise à jour encore pertinente est envoyée si les précédentes attendaient le traitement.

Une adresse absente ou invalide n’empêche pas le déplacement. Le rappel indique de prévenir le client par un autre moyen. Un envoi incertain nécessite une vérification du relais avant toute relance. Les événements personnels et abonnements ICS n’alimentent pas cet historique. La collecte commence avec cette version.


### Supprimer un client ou tous les clients

Dans [Clients](https://rdv-test.owavi.com/index.php/customers), en tant qu’administrateur, sélectionnez une fiche et cliquez sur **Supprimer la fiche**, ou utilisez **Supprimer tous les clients**. La seconde commande couvre toutes les pages, même après une recherche. Le bilan s’affiche avant une confirmation unique, sans saisie. Si les données ont changé, ouvrez à nouveau le bilan.

Les rendez-vous EA passés et futurs de ces clients disparaissent chez tous les organisateurs, avec leurs entrées de récupération et envois en attente associés. Les comptes du personnel, les réglages, les indisponibilités et les événements externes sont conservés. Seules les copies EA reconnues peuvent être retirées de Baïkal à la synchronisation, après contrôle de version. Les sauvegardes et les messages déjà transmis restent indépendants.

La case de notification est cochée pour une seule fiche et décochée pour l’ensemble des clients. Elle concerne les rendez-vous futurs avec adresse valide et notifications activées. Après validation de la transaction locale, le serveur tente ces envois aux clients dans la requête en cours, sans conserver leurs coordonnées pour une relance. Un échec ou une interruption de la requête peut laisser des messages non transmis, sans annuler l’effacement. Pour un grand nombre d’envois, utilisez la file habituelle de suppression des rendez-vous avant de supprimer les fiches.

### Supprimer un rendez-vous EA depuis Thunderbird

1. Sauvegardez le LAB et le calendrier Baïkal séparément. Les tâches conservent leur état. Vérifiez la collection et les opérations en attente avant de synchroniser.
2. Supprimez le rendez-vous EA dans le calendrier CalDAV de Baïkal. Le lien ICS reste en lecture seule.
3. À la prochaine synchronisation, une disparition confirmée par UID ou un statut CANCELLED vérifié annule la réservation, même si une ancienne option empêchait ce traitement. Les anciennes demandes de vérification sont réexaminées. Une identité EA2 vérifiée donne priorité à la suppression sur une modification locale en attente. Un identifiant historique exige également la concordance de la version locale. Une indisponibilité réseau, une simple absence dans une plage de dates ou une identité ambiguë ne suffit pas.
4. Si le rendez-vous est à venir, les notifications activées et l’adresse valide, le traitement habituel vérifie le destinataire avant l’envoi. Une adresse absente, invalide ou un résultat incertain ne recrée pas le rendez-vous. Après correction d’une adresse ou réactivation des notifications, **Prévenir le client** permet un envoi unique pour une annulation future sans tentative préalable.
5. Ouvrez **Calendrier → Historique des rendez-vous → Suppressions** avec un compte administrateur. Le tableau indique le créneau local, la date de traitement en UTC et le résultat pour le client. Une transmission au serveur SMTP ne prouve ni la réception ni la lecture. Un résultat incertain ne provoque aucune relance automatique.
6. **Modifier et restaurer** permet de choisir une date future et de modifier les notes. Le service, sa durée actuelle, l’organisateur, la disponibilité EA, Outlook et Baïkal sont contrôlés. Le nouveau rendez-vous possède une nouvelle identité et un nouveau lien de gestion. Une annulation encore en attente est abandonnée. La réservation et ses notifications suivent le circuit normal. Une ligne antérieure à cette version sans données de récupération ou une fiche client déjà effacée ne peut pas être restaurée.
7. **Effacer la trace** supprime après confirmation la copie de récupération, le journal de cette annulation, sa file et le détail des tentatives locales pour ce numéro. Même une remise incertaine peut être abandonnée. Cette commande laisse intacts le client, le rendez-vous éventuellement restauré, les sauvegardes, les messages déjà transmis et les données de Baïkal. La remise à zéro globale inclut aussi cet historique.


[Ouvrir la gestion des données](https://rdv-test.owavi.com/index.php/data_maintenance#ea-reset) · [Mettre à jour le LAB](#mise-à-jour-du-lab) · [Gérer un seul organisateur](#vider-un-agenda)

### Autre accès par les outils de maintenance

La mise à jour conserve les données et les notifications. Si vous voulez abandonner des envois en attente, laissez les tâches automatiques arrêtées jusqu’à la fin du contrôle. Un e-mail déjà transmis ne peut pas être rappelé.

1. Sauvegardez le LAB et, séparément, tout calendrier partagé. Ouvrez [Gestion des données → Effacer les clients et les rendez-vous](https://rdv-test.owavi.com/index.php/data_maintenance#reset-data) avec le compte administrateur.
2. Choisissez **Prévisualiser l’effacement complet**. Vérifiez le nombre de fiches, de rendez-vous, de notifications et de copies candidates au retrait. Si vous souhaitez prévenir les clients, utilisez d’abord la commande normale décrite ci-dessous et laissez les envois se terminer.
3. Pour effacer sans envoi, saisissez la phrase affichée (`TOUT EFFACER` en français), puis cliquez sur **Tout effacer sans envoi**. La confirmation vaut dix minutes pour les données affichées. Si elles changent, refaites l’aperçu.
4. Vérifiez le bilan puis relancez l’aperçu. La suppression des copies vérifiées est différée. Contrôlez les opérations CalDAV déjà en attente avant de réactiver une synchronisation qui peut écrire dans votre agenda réel.

Cette remise à zéro inclut les rendez-vous passés, futurs et protégés de tous les organisateurs, toutes les fiches clients et la file de notifications de rendez-vous, historique compris. Elle fonctionne même avec un agenda vide, des adresses absentes, des notifications désactivées ou des remises SMTP incertaines. Aucun nouvel envoi. Les consentements associés sont anonymisés. Les comptes du personnel, les réglages, les blocages, les abonnements, les journaux techniques et les sauvegardes sont conservés. Une sauvegarde antérieure peut réintroduire des envois en attente si elle est restaurée.

### Vider les rendez-vous Easy!Appointments

Une seule opération d’administration concerne tous les organisateurs et toutes les dates. Elle conserve les fiches clients, les comptes, les paramètres, les blocages, les événements personnels et les abonnements Outlook. La mise à jour ne lance aucune suppression.

1. Sauvegardez le LAB et le calendrier Baïkal séparément. Ouvrez **Paramètres → Gestion des données → Vider les rendez-vous Easy!Appointments**. Le lien figure aussi dans chaque liste de rendez-vous.
2. Cliquez sur **Voir ce qui sera supprimé**. Si la liste est vide, aucune confirmation n’est proposée. Dépliez chaque organisateur pour vérifier les numéros, les dates, les notifications et les retraits de copies.
3. Vérifiez le relais, les clients et les synchronisations. La case de dérogation ne concerne que les réservations futures sans adresse valide. Les autres réservations futures entraînent une mise en file. Aucun courriel pour les rendez-vous déjà commencés.
4. Si vous souhaitez réellement tout annuler, saisissez `VIDER LES RDV` et confirmez. L’aperçu expire après dix minutes et doit rester identique. Une transaction locale regroupe les organisateurs. Les envois SMTP et les retraits distants sont traités ensuite. Un compte rendu non reçu impose de vérifier les listes avant toute nouvelle tentative.
5. Contrôlez séparément la file de notification et le dernier passage Baïkal. Si la version distante a changé, vérifiez le conflit. Une liste locale vide ne prouve pas que le serveur distant a traité tous les retraits.

### Identité des copies Baïkal

Les nouveaux UID commencent par `ea2-`, suivi d’un identifiant aléatoire d’installation et d’une partie spécifique au rendez-vous. Les copies comprennent les propriétés `X-EA-INSTANCE` et `X-EA-ORIGIN`. L’identifiant d’installation est public et persiste dans les réglages de la base. Une copie intégrale de la base reprend cette identité. Ne connectez pas deux clones à la même collection.

Le titre, la date ou le préfixe seuls n’autorisent aucun effacement. L’application exige une réservation et une correspondance locale unique dont le journal confirme l’organisateur, la source, le type, l’origine et la révision. La suppression distante utilise la version vérifiée. Une ancienne copie au format `ea-` dont la provenance est confirmée reste éligible sans réécriture préalable. Un événement isolé dans Baïkal sans réservation locale ne fait pas l’objet d’un balayage. S’il occupe une plage, il peut être lu comme indisponibilité. Les opérations déjà en file restent à vérifier séparément.

### Messagerie et notifications

Depuis **Paramètres → Messagerie et notifications**, un administrateur autorisé à modifier les paramètres peut consulter le transport configuré, le dernier passage du traitement des courriels, les traitements en attente et les tentatives individuelles. [Ouvrir le centre du LAB](https://rdv-test.owavi.com/index.php/mail_center).

La mise à niveau suspend les minuteurs et attend la fin des traitements en cours avant de remplacer les fichiers. Seuls les minuteurs auparavant actifs redémarrent. Le profil actif et les autorisations sont conservés dans la base. La commande de test simple envoie uniquement un e-mail à l’administrateur. La commande **Tester et activer les tâches choisies** applique aussi les choix cochés en cas de réussite.

4. Filtrez le journal par numéro de rendez-vous. Les tentatives sont distinguées par rôle et par numéro du compte interne. Les clients sont identifiés par la réservation uniquement. Le journal ne stocke ni adresse ni contenu. Il couvre les nouvelles tentatives, affiche au plus 100 lignes sur 30 jours et est purgé par la tâche de notification. Une tâche arrêtée suspend la purge.
5. Le statut « Transmis » signale la remise au transport. Il ne prouve pas l’arrivée en boîte. Si le service s’interrompt ou si la remise est incertaine, vérifiez d’abord les destinataires, le relais et le journal. Aucune relance automatique d’une remise incertaine. Les compteurs de la file portent sur les rendez-vous, le journal détaille les destinataires.

### Fonctions conservées depuis ~ynh16

[Mettre à jour le LAB](#mise-à-jour-du-lab) · [Contrôler le résultat](#vérifications-après-mise-à-jour) · [Réactiver les tâches du LAB](#tâches-planifiées-du-lab)

La page **Prise de rendez-vous** conserve les disponibilités réelles, les modalités par service et les liens ICS. Le bandeau OWAVI et le trait décoratif ont été retirés du parcours public. Le pied de page de la console indique la version du LAB et propose [À propos](https://rdv-test.owavi.com/index.php/about). Cette page présente le projet Easy!Appointments, son auteur Alex Tselegidis, les contributions de la communauté, la licence GPL v3 et les adaptations assistées par IA.

### Accéder aux rendez-vous d’un organisateur

[Ouvrir la liste dans le LAB](https://rdv-test.owavi.com/index.php/calendar?view=list) après mise à jour. Une connexion avec les droits de consultation de l’agenda est nécessaire. Le lien peut être ajouté aux favoris. Il ne valide aucune action.

- Dans **Calendrier**, utilisez le bouton bleu **Liste des rendez-vous**, à côté du sélecteur sur ordinateur et en dessous sur petit écran.
- Dans **Clients**, utilisez **Liste des rendez-vous** pour rejoindre le même écran.
- Dans **Paramètres → Gestion des données**, la section **Rendez-vous par organisateur** affiche le nombre de rendez-vous de chaque agenda. **Voir la liste** ouvre le bon organisateur, y compris si aucun service public ne lui est actuellement associé.

Les onglets **Tous**, **À venir** et **Historique** permettent de parcourir les données par pages de 25, dans le fuseau de l’organisateur. La recherche porte sur le client, la prestation, l’organisation et le numéro. **Consulter** ouvre les détails et **Modifier** reprend le formulaire de l’agenda.

### Vider un agenda

**Vider l’agenda** ouvre un aperçu sans supprimer de données. Le bouton est réservé aux administrateurs autorisés. Une confirmation engage toutes les pages de l’organisateur, y compris les rendez-vous masqués. Les filtres de la liste et du dialogue ne modifient jamais la sélection.

Choisissez la portée dans **Rendez-vous à supprimer** avant de vérifier le détail.

| Choix | Réservations du LAB | Calendriers externes |
| --- | --- | --- |
| Rendez-vous non protégés | Les dossiers protégés restent dans la liste | Retrait des copies Baïkal vérifiées uniquement |
| Protégés uniquement | Seulement les réservations protégées de cet organisateur | Aucune suppression externe |
| Tous les rendez-vous | Toutes les réservations de l’organisateur, y compris les protégées | Retrait des copies Baïkal vérifiées uniquement |

Pour les deux derniers modes, la case de confirmation supplémentaire est obligatoire. Une adresse manquante ou invalide exige aussi la dérogation si le rendez-vous est à venir. Recopiez la formule affichée après chaque changement. Changer de mode, de filtre ou de sélection invalide la saisie.

Si le motif est **Origine ou version non vérifiée**, utilisez **Protégés uniquement** pour annuler localement ces réservations. Contrôlez que le nombre de copies à retirer est nul. Le lien cesse de produire des demandes d’écriture. Si une copie subsiste dans un agenda externe, elle pourra revenir comme indisponibilité, sans recréer la réservation. Une suppression locale ne libère donc pas nécessairement le créneau.

1. Contrôlez l’organisateur, le fuseau, le nombre de suppressions, de notifications et de copies Baïkal à retirer. Chaque ligne affiche le numéro, la date, le client et l’action prévue. Les indisponibilités et les événements externes sont exclus.
2. En mode normal, les rendez-vous déjà commencés sont supprimés sans message. Les annulations futures destinées à une adresse valide sont mises en file. Si les notifications client sont désactivées et qu’une adresse valide doit être prévenue, le traitement reste bloqué. Les adresses absentes ou invalides restent à corriger dans **Clients**.
3. Pour inclure les rendez-vous futurs sans adresse utilisable, cochez l’option dédiée. L’aperçu est recalculé. La formule change, par exemple de `VIDER 2` à `VIDER 2 SANS EMAIL` pour l’organisateur 2. La dérogation ne coupe aucun envoi valide. Elle exclut tout envoi pour les seuls rendez-vous concernés et laisse une trace dans le journal. Ce choix est réinitialisé à la fermeture.
4. **Protégés** affiche le motif par dossier. Si **Régulariser** est proposé, saisissez `RELIER` suivi du numéro de rendez-vous indiqué. Le serveur lit la copie Baïkal et contrôle l’origine, l’organisateur, la version distante, les horaires, l’absence de récurrence et de doublon. Seul le lien local est rétabli. Aucun courriel ni écriture Baïkal. Ouvrez ensuite un nouvel aperçu. Une ancienne source, un lien incertain, un conflit, une opération en attente ou un compte Google actif peuvent interdire la régularisation. N’effacez jamais un lien manuellement pour forcer le traitement.
5. Pour contrôler le résultat sans rien modifier, utilisez **Revenir à la liste**. Pour une annulation réelle, vérifiez tous les destinataires et les calendriers, puis saisissez la formule de l’aperçu et validez. L’autorisation est liée au compte, aux données et à l’option choisie pendant dix minutes. Le traitement avance par transactions de 100 rendez-vous maximum. Si un lot échoue, ceux déjà terminés restent appliqués. Actualisez la liste avant de recommencer.

**Action irréversible.** La synchronisation peut supprimer les copies Baïkal vérifiées, même anciennes. Une copie distante modifiée est soumise à contrôle. Une sauvegarde SQL ne restaure pas automatiquement les données du serveur distant et ne rappelle pas les courriels envoyés. Les fiches clients restent intactes. L’effacement des clients est distinct et reste bloqué si des rendez-vous existent.

### Sauvegarde des données

Dans **Clients**, un administrateur peut ouvrir **Exporter / restaurer** pour obtenir une sauvegarde indépendante avant toute suppression. Le test de récupération ne nécessite aucun effacement.

#### Export et récupération

1. Exporter sur HTTPS avec une phrase secrète de 16 caractères minimum, saisie deux fois. La conserver hors du fichier. Le navigateur convertit l’export signé en fichier chiffré `.owavi`. Le serveur ne reçoit pas la phrase.
2. Choisir le fichier, saisir la phrase et prévisualiser. Tester d’abord sur les mêmes données. Si rien n’a changé, aucune ligne ne doit être à ajouter.
3. Avant une vraie récupération, sauvegarder le LAB. La restauration exige la même URL, le même mot de passe de base de données du LAB, des organisateurs et services compatibles, la réservation publique temporairement fermée et les notifications soldées. Une fiche modifiée ou un chevauchement avec un événement local empêche l’import. Aucun écrasement. Seule la confirmation **RESTAURER** avec aperçu à jour autorise une transaction d’insertion.
4. Les rendez-vous restaurés ont de nouveaux liens de gestion. Ils occupent l’agenda EA et ne recréent pas de miroirs Baïkal ou Google. Aucune invitation, notification, synchronisation d’écriture ni webhook n’est lancé par l’import. Contrôler les créneaux par rapport aux calendriers distants avant de rouvrir les réservations. Les anciens liens de réunion éventuellement présents dans les fiches ne provisionnent pas de nouvelle salle.

Le fichier inclut toutes les fiches clients et les rendez-vous EA passés et futurs encore présents, avec les notes et les liens de réunion. Les événements externes, indisponibilités, consentements, historiques, identifiants de synchronisation, comptes et paramètres n’y figurent pas. Limite de 12 Mio pour le contenu signé, sous réserve de la taille POST PHP et serveur. Pour un retour intégral, un changement d’instance ou une base volumineuse, conserver la sauvegarde YunoHost complète. La migration 074 ajoute deux colonnes. Ne pas rétrograder le schéma manuellement.

## Historique des versions

Les changements indiqués ci-dessous décrivent les versions antérieures. Les consignes pour ~ynh31 figurent [en haut de cette page](#version-ynh31).

### ~ynh13 · Cycle des rendez-vous, réservation et maintenance

- Suppression/annulation explicite dans le formulaire d'édition et la revue des conflits, réservée aux rendez-vous EA contrôlés ; notification selon le flux existant, jamais de suppression des événements externes.
- Maintenance administrateur avec aperçu, empreinte et confirmation : lots de 100 rendez-vous EA d'un organisateur, notifications aux rendez-vous futurs seulement, correspondances incertaines protégées. Effacement client après clôture des rendez-vous, traitement des notifications et désactivation de la réservation publique. Une erreur peut interrompre un lot partiellement terminé ; refaire un aperçu. Les sauvegardes et journaux ne sont pas effacés.
- Confirmation de réservation avec téléchargement ICS individuel privé, stable et sans informations personnelles superflues. Les abonnements ICS restent en lecture seule. La route NGINX dédiée résout explicitement index.php ; ouvrir seulement la permission secondaire calendar_feed aux visiteurs si nécessaire, sans changer l'accès principal.
- MiroTalk dans Intégrations, modes présentiel / choix / visio par service, URL de salle aléatoire stable en cas de report. Aucun serveur MiroTalk contacté dans les tests ; l'annulation ne révoque pas automatiquement cette URL.
- Liens de gestion dans les emails selon les permissions existantes (services privés sans lien public client), menus centrés, améliorations mobiles et de confirmation, suppression des mentions visuelles Powered by (licence conservée).
- Google Calendar natif disponible, exclusivité Baïkal/Google pour un organisateur ; OAuth réel non testé. Les tests utilisent des comptes fictifs, Baïkal et Mailpit jetables. SSO, SMTP, Google et MiroTalk de l'installation réelle restent à vérifier.

### ~ynh12 : confidentialité et vérification des heures

Les événements externes sont des créneaux occupés en lecture seule. Baïkal ne conserve plus le titre, la description ni le lieu des nouvelles projections. Les anciennes projections sont expurgées côté serveur dans la vue agenda, la recherche, les listes et l'encodage API ; les projections vérifiées sont assainies lors d'une synchronisation normale. Aucune régularisation massive des correspondances historiques. Les rendez-vous d'Easy!Appointments et ses notes internes restent lisibles. Outlook garde uniquement les intervalles UTC, reconvertis dans le fuseau de l’organisateur. L'agenda affiche ce fuseau et les heures de dernière synchronisation dans un format cohérent. Les dates UTC, TZID Europe/Paris, Romance Standard Time (Outlook) et heures flottantes ont été testées en hiver et en été. Ne pas appliquer un décalage d'une heure arbitraire : vérifier le fuseau de l’organisateur et de la publication Outlook réelle. La cause du décalage utilisateur reste à vérifier sur le LAB.

### ~ynh11 : noms des sources et annulations vérifiées depuis Baïkal

Dans **Paramètres → Intégrations → Baïkal / CalDAV → Identité des calendriers et libellé des rendez-vous**, choisir un organisateur, nommer Easy!Appointments et le calendrier Baïkal, puis choisir un format de titre parmi service, service + client, client + service ou titre générique. Dans Outlook / ICS, renommer l'abonnement connecté. Les noms sont des préférences locales, associées à l’organisateur et à la source ou génération courante. L'agenda affiche le nom et la provenance ; le titre des prochains miroirs Baïkal suit le format choisi. Les éléments existants ne sont pas réécrits en masse. Les nouveaux miroirs n'incluent ni participant, ni organisateur, ni alarme de calendrier, afin que le module de notifications EA reste responsable du courriel. Les anciennes copies ne sont modifiées que lors d'une opération normale. Le lien ICS EA reste en lecture seule et anonymisé ; son nom d'agenda suit le nom personnalisé. Aucun serveur CalDAV Easy!Appointments n'est introduit.

La gestion des annulations a évolué. Voir les [consignes actuelles](#version-ynh31).

### ~ynh10 : trois couches de calendrier et abonnement ICS privé

Dans la vue agenda standard, les cases Easy!Appointments, Baïkal et Outlook peuvent être activées indépendamment. Les rendez-vous locaux et restrictions restent distincts des projections Baïkal, et un miroir vérifié par le journal est affiché une seule fois si les deux sources sont activées. Les liens non vérifiés ont une couche séparée. Outlook affiche uniquement les plages occupées de son instantané récent, sans titre ni détails personnels. Les états de fraîcheur et de couverture sont affichés ; un instantané périmé ne signifie pas que les créneaux sont libres. Ce filtre n'affecte ni la disponibilité publique ni la synchronisation. Baïkal est lu depuis le dernier état local synchronisé, sans requête DAV supplémentaire. Pour une superposition complète, utiliser le filtre de l’organisateur ou « Tous » ; le filtre par service conserve la règle historique de la vue pour les restrictions propres à l’organisateur.

Dans **Paramètres → Intégrations → Baïkal / CalDAV → Abonnement ICS Easy!Appointments**, choisir l’organisateur et créer le lien. Ce flux en lecture seule contient seulement les rendez-vous de cet organisateur (titre générique, horaires, UID stable ; 90 jours passés et 365 jours futurs). Il ne publie ni les plages privées, ni les copies de Baïkal/Outlook, ni les noms, notes, liens ou adresses des clients. Le secret apparaît uniquement à sa création ; il peut être régénéré ou révoqué. Ne pas communiquer ce lien. Il peut être ajouté à Thunderbird via un agenda sur le réseau. Les rendez-vous déjà synchronisés avec Baïkal pourraient être affichés deux fois si les deux abonnements indépendants sont affichés dans Thunderbird.

Le paquet crée une permission YunoHost dédiée `easyappointments-lab.calendar_feed`, administrateurs uniquement au départ. Pour un client externe sans session SSO, autoriser le groupe visiteurs **uniquement** sur cette permission (interface YunoHost > Utilisateurs > Groupes et permissions). Ne jamais ouvrir `easyappointments-lab.main` pour activer le flux. Seul le chemin de lecture exact est concerné ; sans jeton valide, l'application ne retourne pas de calendrier. Les journaux d'accès NGINX de ce chemin sont désactivés ; les journaux d'autres intermédiaires et des clients restent hors contrôle du paquet. Ne pas activer d'accès extérieur si ce flux n'est pas utilisé. Tester l'accès YunoHost réel après installation : les tests CI utilisent une infrastructure jetable et ne valident pas SSOwat en service.

### ~ynh9 : centre de supervision des calendriers

Dans **Paramètres → Intégrations → Baïkal / CalDAV → Centre de supervision**, sélectionner l’organisateur et l'horizon 7, 30 ou 90 jours. Le diagnostic examine en lecture seule les événements du calendrier Baïkal actuel, les rendez-vous et restrictions locaux, le journal et l'instantané Outlook disponible. Il n'effectue ni synchronisation, ni correction, ni suppression. Les miroirs attendus, coïncidences horaires, UID distants répétés et conflits de réservation sont distingués ; les compteurs représentent des paires d'éléments. Outlook conserve uniquement des plages occupées fusionnées, sans UID ni titres. Les sources indisponibles rendent l'audit partiel. Les limites de sécurité sont 3000 lignes/occurrences par ensemble, 100000 comparaisons et 100 constats affichés. Les 24 correspondances historiques se vérifient toujours dans le module dédié, même hors de la fenêtre temporelle. Le rapport de synthèse JSON ne contient aucun détail d'agenda.

Les zones d'indisponibilité, pauses et restrictions locales ne sont jamais exportées dans Baïkal, y compris au niveau de la méthode d'écriture. Les rendez-vous clients dont le miroir est vérifié continuent à se synchroniser dans les deux sens. Les confirmations de réservation attendent aussi une disponibilité Outlook vérifiée. Le client conserve son invitation ICS ; l’organisateur et les autres destinataires internes d'un rendez-vous synchronisé par Baïkal reçoivent un email sans invitation supplémentaire, pour réduire les doublons. Les notifications ne sont pas déclenchées par l'audit. Les compteurs de notification sont des états de dossiers dans l'outbox, et non une preuve de réception SMTP individuelle.

Le formulaire public montre trois horaires pour la date sélectionnée et permet d'afficher les autres ; une sélection explicite est requise lors d'une nouvelle réservation. La modale de gestion d'un rendez-vous défile sur petit écran. Il s'agit d'une amélioration ergonomique ciblée, pas d'une refonte complète.

### ~ynh8 : audit groupé, doublons et propositions en lecture seule

Dans **Paramètres → Intégrations → Baïkal / CalDAV → Audit et régularisation des correspondances**, choisir l’organisateur et cliquer sur Auditer les correspondances. Le module affiche la situation locale, l'origine connue et la proposition de traitement. La liste comprend aussi les sources historiques, séparées des correspondances du calendrier actuel. Une vérification distante explicite par ligne compare le créneau et la révision actuelle à la dernière révision connue. Les anciennes sources ne sont jamais contactées. Aucun événement distant ni local n'est modifié ou supprimé, aucune ligne du journal n'est modifiée et aucun travail de synchronisation n'est déclenché par le module. La régularisation est une prévisualisation : aucune action corrective n'est disponible dans cette version.

Après l'inventaire, cliquer sur **Vérifier toute la page en lecture seule** (100 lignes au maximum par page, dont uniquement les lignes éligibles de la source actuelle). La file effectue les lectures une à une, affiche la progression, peut être arrêtée après la lecture en cours et se suspend après trois lectures non concluantes consécutives. Un inventaire local final invalide les résultats dont les preuves ont changé. Le module distingue la projection locale attestée par le même UID, le même organisateur, la source actuelle et un journal propre/hash inchangé, des liens non prouvés et des autres créneaux identiques ou chevauchants. Une simple coïncidence horaire n'est pas un doublon prouvé. Les compteurs sont par correspondance, pas par événement à supprimer. Le plan différencie notamment les événements non retrouvés, modifiés, et les anciennes copies à examiner. Il ne compare pas le contenu de tous les événements distants d'UID différents. L'export JSON version 2 inclut les compteurs, la relation temporelle et la proposition de traitement sans dates ni données sensibles.

Exporter le rapport JSON, page par page, après les éventuelles vérifications. Il exclut dates, URL, UID, ETag, noms, titres et notes ; seuls les identifiants numériques internes et les catégories de constat sont inclus. Un rapprochement par révision identique ne garantit pas la propriété d'un événement et n'autorise jamais sa suppression. La revue des 24 éléments réels nécessite ce rapport (ou les résultats d'une requête SQL locale en lecture seule).

## Garanties et limites

- Identité unique `easyappointments-lab`, utilisateur système et base propres, répertoire `/var/www/easyappointments-lab`, domaine de production `rdv.owavi.com` refusé.
- Nouveau connecteur Outlook / ICS : uniquement lecture, un abonnement par organisateur, URL chiffrée, uniquement intervalles occupés conservés. Microsoft peut publier des données avec retard. En cas d'échec, la dernière projection valide reste disponible ; après 20 minutes sans succès, les nouvelles réservations non vérifiables sont bloquées. Fenêtre de 91 jours.
- Baïkal bidirectionnel pour les rendez-vous clients dont le miroir est vérifié. Les indisponibilités internes ne sont plus exportées, et Outlook n'écrit pas dans Baïkal.
- Les anciens miroirs des indisponibilités restent dans Baïkal ; migration locale additive, aucune suppression distante automatique. Correspondances ambiguës mises en attente.
- Les trois tâches sont pilotées séparément dans Messagerie et notifications.
- Pour toute restauration sur un autre hôte, préserver la configuration de chiffrement ; la clé de secours de l'application dépend de l'hôte et de son chemin d'installation. Il peut être nécessaire de reconnecter l'abonnement. Ne jamais communiquer une URL ICS privée.

## Contrôles effectués

Les tests de la page Clients couvrent la suppression sur deux organisateurs, le maintien d’un autre client, l’envoi au seul client pour le rendez-vous futur, les données modifiées après aperçu, la suppression globale sans envoi et la conservation des indisponibilités.

Les scénarios de suppression distante couvrent une disparition, un statut CANCELLED, une série de quatre disparitions, une ancienne demande de vérification, un client sans adresse, une remise incertaine, le journal SMTP, la restauration à un autre horaire, un créneau occupé et la purge locale. Les tests emploient des serveurs Baïkal et Mailpit isolés. Thunderbird n’est pas piloté.

Le scénario de remise à zéro vérifie 17 fiches et 8 notifications restantes sans rendez-vous, le refus après modification ou réutilisation d’un aperçu, puis deux organisateurs avec un rendez-vous protégé et une copie vérifiée. Le serveur de test Mailpit ne doit recevoir aucun nouvel e-mail. La migration et la restauration doivent conserver les huit notifications fictives tant que l’administrateur ne confirme aucun effacement.

Le scénario global couvre 104 réservations de deux organisateurs, le refus après modification du second agenda, une dérogation explicite, le retrait de deux copies vérifiées de générations différentes, les notifications, la conservation des utilisateurs et paramètres, une indisponibilité interne et un événement dont l’UID imite celui du LAB.

Les tests HTTP et Baïkal vérifient le refus des changements de portée, la conservation de la copie incertaine avec son ETag, sa réimportation comme indisponibilité, la neutralisation d’une ancienne suppression en attente et l’annulation par courriel. Un autre scénario vide la liste des réservations et retire la seule copie vérifiée.

Un lot de quatre cas fictifs vérifie deux exceptions, une seule notification client et un dossier protégé conservé. Le contrôle Chrome vérifie aussi la remise à zéro du consentement sur mobile. Les scénarios de régularisation vérifient le refus des liens ambigus ou historiques et des versions distantes différentes, puis le rétablissement local sans écriture distante.

Le test du centre de messagerie couvre l’accès administrateur, la confirmation, la limite d’un essai par minute et le destinataire imposé. Le journal distingue les remises confirmées des tentatives incertaines. Le parcours Chromium vérifie la connexion avec retour sur la liste, le rechargement, les liens de gestion des données, la page des crédits, le masquage de la confirmation bloquée et la liste de 320 à 1 440 px, l’accès aux détails et au formulaire, la recherche, la pagination et le retour à l’agenda. Sur 105 rendez-vous fictifs traités en deux lots, Mailpit reçoit un e-mail par client pour les deux réservations futures et aucun pour les 103 rendez-vous passés. La vérification inclut un changement au-delà de la première centaine, une répétition de la commande et la conservation d’un rendez-vous du même client chez un second organisateur. Le test du portail couvre aussi les anciennes URL, la gestion d’un rendez-vous et les téléchargements ICS.

- [CI générale](https://github.com/pandor789/easyappointments/actions/runs/53228250002) : PHP 8.2/8.3/8.4 et compilation frontend.
- [Baïkal](https://github.com/pandor789/easyappointments/actions/runs/53228250008) : quatre combinaisons 0.10.1/0.13.1, Basic/Digest, PHP 8.5 ; parcours HTTP/Chrome : supervision globale et mobile, courriels Mailpit, vérification groupée de 24 lignes éligibles, source historique exclue, détection de doublon/projection et coïncidence, export expurgé, intégrité DB/DAV, reprise après coupure, superposition des trois couches sous Chromium, accès HTTP privé ICS (GET/HEAD, anonymisation, régénération, révocation), titres personnalisables et annulation distante opt-in confirmée après délai, emails réels sur Mailpit, protection des annulations groupées.
- [ICS](https://github.com/pandor789/easyappointments/actions/runs/53228250005) : PHP 8.2/8.5, données fictives ; fuseaux hiver/été, UID stable, classification des miroirs vérifiés, noms et formats de titre.
- [Compilation de l'archive et upgrade/restore jetable](https://github.com/pandor789/easyappointments/actions/runs/53228509982) vérifie l’archive du ~ynh30 épinglée, base MariaDB 10.11 isolée, upgrade et restauration SQL vers une seconde base, 24 correspondances historiques préservées à l'identique.
- Ce dépôt vérifie l'identité, les helpers, la configuration, les scripts backup/restore/upgrade et le téléchargement et SHA-256 de l'archive. Les helpers YunoHost sont simulés pour ces tests. Un déploiement complet dans un conteneur YunoHost reste à vérifier.
- Un test réel Outlook publié et la validation YunoHost sur votre LAB restent indispensables. Aucune opération sur le serveur réel n'a été exécutée.

## Mise à jour du LAB

Mise à niveau testée depuis 1.6.1~ynh30.

Vérifier l’identifiant et le domaine de test. Continuer uniquement si la sauvegarde réussit. Ne jamais substituer l'ID de production.

```bash
sudo yunohost app info easyappointments-lab
```

Continuer uniquement si le domaine est `rdv-test.owavi.com` et que la version est bien `1.6.1~ynh30`.

```bash
sudo yunohost backup create --apps easyappointments-lab && \
sudo yunohost app upgrade easyappointments-lab -u https://github.com/pandor789/easyappointments-lab_ynh/tree/rdv-calendar-links-lab-v28
sudo yunohost app info easyappointments-lab
```

Avant de remplacer les fichiers puis avant la migration, le script vérifie l’adresse du LAB, le serveur SQL local, la base et l’utilisateur SQL réellement définis dans `config.php`. Une différence bloque la mise à jour. Ne communiquez aucun mot de passe pour diagnostiquer un refus. Le script conserve `config.php`, `storage/`, la base et tout fichier de messagerie personnalisé. La restauration et le changement d’URL laissent les minuteurs arrêtés. La mise à jour respecte leur état antérieur. Ne jamais lancer `console install` ou `console migrate fresh` sur une base existante. Pour revenir en arrière, restaurer une sauvegarde YunoHost LAB vérifiée ; ne pas rétrograder le schéma par une commande SQL.

## Vérifications après mise à jour

1. Vérifier la version `1.6.1~ynh31` et le domaine `rdv-test.owavi.com`. Ouvrir `/index.php/booking`. Les liens historiques doivent afficher la même interface. Pour une vérification non destructive, consulter uniquement des créneaux et l’aperçu d’annulation. Les actions métier peuvent écrire immédiatement même avec les tâches planifiées arrêtées.
2. Dans **Calendrier → Liste des rendez-vous**, choisir un organisateur, ouvrir un détail et parcourir les filtres. En tant qu’administrateur, essayer **Vider l’agenda** et quitter l’aperçu avec **Revenir à la liste**, sans saisir la formule. Vérifier les compteurs avant tout autre essai. Revenir à la grille, passer de la vue 24 heures à la vue détaillée et revenir. Vérifier le fuseau de l’organisateur et le positionnement des rendez-vous. La désactivation d’une couche ne libère aucun créneau.
3. Dans **Clients**, exporter puis prévisualiser le même fichier. À données inchangées, le nombre de fiches et de rendez-vous à récupérer doit être nul. Ce contrôle ne nécessite aucune suppression ni validation de restauration.
4. Avant toute réservation de test, vérifier que les organisateurs du LAB ne sont reliés qu’à des calendriers dédiés aux essais. Vérifier aussi les courriels en attente, les adresses de test et la configuration SMTP conservée. L’activation d’une tâche traite aussi son historique en attente. Laisser les tâches arrêtées en cas de doute.
5. Avec des données fictives, créer une indisponibilité locale. Vérifier qu’elle bloque le portail et n’apparaît pas dans Baïkal. Contrôler un événement Outlook en hiver puis en été en comparant la même heure locale et le même fuseau. Seules les plages occupées doivent apparaître. Après 20 minutes sans actualisation d’un abonnement, les réservations concernées peuvent être bloquées.
6. Sur les comptes de test, réserver, vérifier le lien ICS et le miroir Baïkal, déplacer le rendez-vous dans Thunderbird sur le calendrier Baïkal, puis synchroniser. Vérifier qu’un seul rendez-vous subsiste avec le nouvel horaire et qu’un seul message de mise à jour arrive par destinataire. Pour l’annulation depuis Thunderbird, utiliser exclusivement un rendez-vous fictif et contrôler la collection choisie pour cet organisateur. Le flux ICS Easy!Appointments reste en lecture seule.

## Passage en service

Suivez la [configuration de la version actuelle](#version-ynh31). Contrôlez les opérations en attente avant activation. Les changements manuels peuvent toujours écrire à distance.

## Tâches planifiées du LAB

Les trois minuteurs sont activés à la première installation. La console d’administration permet de suspendre et reprendre chaque traitement indépendamment. Après une restauration ou un changement d’URL, vérifiez les destinations et les réglages sauvegardés, puis réactivez les horloges si nécessaire.

```bash
sudo systemctl enable --now easyappointments-lab-{sync,outlook,notifications}.timer
```

### Contrôles de fonctionnement

Après chaque démarrage, contrôlez les heures de dernière exécution et le résultat de chaque service du LAB.

```bash
sudo systemctl list-timers 'easyappointments-lab-*' --all --no-pager
sudo systemctl show easyappointments-lab-{outlook,sync,notifications}.service --no-pager -p Id -p ActiveState -p Result -p ExecMainStatus -p ExecMainStartTimestamp
```

- Outlook est consulté toutes les cinq minutes. Contrôlez la date du dernier import et un créneau occupé connu dans le fuseau de l’organisateur.
- La synchronisation tourne environ chaque minute. Vérifiez le dernier succès dans [Baïkal](https://rdv-test.owavi.com/index.php/caldav_settings). Contrôlez chaque agenda actif, ses demandes en attente et ses conflits. Les liens conservés dans le journal après suppression locale peuvent toujours apparaître comme suspendus.
- Le traitement des courriels passe environ toutes les quinze secondes. Il vérifie les annulations deux fois à au moins trente secondes d’intervalle. Filtrez le journal par numéro et vérifiez la ligne Client, distincte de l’action administrative. Les consultations des boîtes et les tests de bout en bout utilisent uniquement des comptes que vous contrôlez.
- Les services ponctuels peuvent afficher `inactive` entre deux exécutions. Une date récente et un résultat système satisfaisant ne remplacent pas les contrôles métiers ci-dessus.

## Installation initiale (LAB seulement)

```bash
sudo yunohost app install https://github.com/pandor789/easyappointments-lab_ynh/tree/rdv-calendar-links-lab-v28 \
  -a "domain=rdv-test.owavi.com&init_main_permission=admins&language=french"
```

Terminer l'assistant dans le navigateur, créer un administrateur distinct, ne pas réutiliser les données de production. La permission initiale est réservée aux admins. Pour démarrer les tâches, ouvrez Messagerie et notifications et choisissez les services souhaités.
