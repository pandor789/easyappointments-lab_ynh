### Invitations et calendriers

La mention owavi.com précède « Prise de rendez-vous ». Les confirmations, renvois et modifications destinés au client joignent une invitation, par exemple `RDV_toto_2027_01_02_13h30.ics`. Le téléchargement utilise le même format de nom avec le créneau actuel, dans le fuseau du client. L’invitation et le téléchargement partagent le même identifiant de rendez-vous. La pièce jointe conserve les participants. Le téléchargement personnel ne les ajoute pas.

Les courriels clients proposent le fichier ICS, un brouillon Google Agenda et la gestion du rendez-vous. Le rappel propose les liens sans nouvelle pièce jointe. Choisissez un seul mode d’ajout pour éviter les doublons. Le lien Google Agenda contient seulement le titre et les horaires du message. Il ne contient ni adresse, ni lien de gestion, ni lien de visioconférence. Après un déplacement, utilisez le dernier courriel. L’ajout manuel dans Google Agenda ne suit pas les déplacements. La page de confirmation conserve son réglage d’affichage Google Agenda.

Le nom du fichier contient désormais le nom de famille. Évitez les téléchargements dans un répertoire partagé. Le flux ICS par organisateur et les identifiants Baïkal restent inchangés.

Les tâches conservent leur état antérieur. Les opérations déjà actives peuvent reprendre immédiatement.

Sur rdv-test.owavi.com, le profil YunoHost affiche par défaut rdv@owavi.com. L’enveloppe SMTP et le compte technique restent inchangés. Un relais externe déjà enregistré reste prioritaire.

Ouvrez **Paramètres → Messagerie et notifications**. Vérifiez le nom, l’adresse visible et les réponses dans l’aperçu. **Tester et enregistrer l’expéditeur** envoie un test à votre compte puis enregistre le profil après acceptation, sans modifier les tâches. Pour un contrôle externe, choisissez **Tester la réception sur une autre boîte**. Attendez une minute entre deux tests.

Dans **Calendrier → Liste des rendez-vous**, contrôlez séparément les envois au client et à l’organisateur. « Transmis au relais » indique une acceptation SMTP. La réception reste à vérifier dans la boîte du destinataire.

Dans **Messagerie et notifications**, vérifiez les traitements en attente avant de réactiver **File d’envoi**. Tous les envois admissibles peuvent alors reprendre. Un test SMTP peut réussir même si la file est en pause.

Pour un rendez-vous à venir, choisissez **Modifier → Renvoyer la confirmation**. Enregistrez les éventuelles corrections, vérifiez l’horaire et les adresses, puis sélectionnez le client, l’organisateur ou les deux. La confirmation part immédiatement après validation, même pendant une pause.

Les confirmations, modifications et annulations utilisent le nouveau modèle en français ou en anglais, selon la langue du destinataire. Dans **Utilisateurs → Organisateurs**, vérifiez la langue et le fuseau de chaque compte. La mise à jour conserve les réglages existants. Un changement de fuseau sur un agenda déjà rempli mérite une vérification des horaires avant toute modification.

Le courriel présente les heures locales du destinataire au format 24 h. Thunderbird convertit l’invitation dans le fuseau de son agenda. La description ne recopie plus les fiches de contact. L’organisateur et les participants restent visibles dans les champs de l’invitation. Les boutons de gestion sont privés. Ne transférez pas un courriel de réservation pour un test.

La vue Tableau est retirée. Les anciens favoris ouvrent l’agenda. La liste des rendez-vous reste disponible. Les changements de créneau affichent la nouvelle date ou le nouvel horaire et, si connu, le créneau précédent barré. Les deux sont exprimés dans le fuseau du destinataire. Les formulaires Compte et Utilisateurs regroupent les champs courts sur une ligne lorsque la largeur le permet. Sur téléphone, les champs restent sur une seule colonne.

Dans **Messagerie et notifications → Tâches automatiques**, le rappel client à 24 h est coché par défaut. Il dépend de la file d’envoi et des e-mails clients. Aucun rattrapage des anciennes réservations à la migration. Après la mise à jour, les confirmations et modifications envoyées au client plus de 24 h avant le rendez-vous permettent de programmer le rappel. Le message reprend les liens utiles sans invitation ICS supplémentaire. Le journal par destinataire indique la remise au relais.

L’heure de référence est calculée en UTC. Les rappels en retard de plus d’une heure sont ignorés. Une annulation, une adresse modifiée ou une version non vérifiable empêchent l’envoi. En cas de remise incertaine, contrôlez le journal avant tout renvoi. Les tests utilisent une horloge simulée et Mailpit.

### Console et visuels des courriels

Les commandes principales sont recentrées. Le menu de compte utilise le nom d’utilisateur. Le pied de page reprend le prénom. **À propos** réunit la version, les crédits et la licence.

Dans **Paramètres → Visuels des Courriels de RDV**, cinq exemples client et quatre exemples organisateur utilisent directement le modèle d’envoi. Les données sont fictives, les liens inactifs. Changez de format pour comparer le texte brut et la vue mobile. Aucun courriel ne part depuis cette page. La présentation de l’invitation ICS dépend du logiciel destinataire.

Dans **Messagerie et notifications → Journal par destinataire**, filtrez par numéro pour ne supprimer que les lignes du rendez-vous sélectionné. Sans filtre, **Vider le journal** couvre toutes les pages. Dépliez le bouton puis confirmez. Les statuts associés disparaissent de la liste des rendez-vous. La file, les historiques de déplacement et d’annulation, les envois en cours et les tests et renvois de moins d’une minute sont conservés. Les nouveaux envois postérieurs à l’ouverture du journal sont exclus de la suppression.

Dans **Intégrations**, les modules configurés apparaissent en premier. Dépliez **Autres intégrations** pour les autres. « Configuré » indique un réglage enregistré, sans test de connexion. Ouvrez **MiroTalk** pour régler le serveur HTTPS et le format par service. Un raccourci reste disponible dans les paramètres de réservation. Les liens automatiques MiroTalk sont prioritaires sur Jitsi si les deux sont activés. Les réglages existants sont conservés.
