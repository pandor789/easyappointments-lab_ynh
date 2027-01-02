## Version 45 · Disponibilités dans le calendrier

Aucune nouvelle migration depuis la version 44. La recherche est fermée par défaut. Elle ne modifie ni les règles de réservation ni les calendriers.

1. Dans **Calendrier**, sélectionnez un organisateur, puis **Disponibilités** et un service public. Sa durée est indiquée. Les heures sont celles de l’organisateur.
2. Choisissez la vue actuelle ou les quatorze jours à partir d’aujourd’hui. Pour limiter la recherche aux matinées hors mercredi, choisissez **Avant 12 h**, ouvrez **Jours retenus** et décochez **Mer**. Les trois premiers départs répondent aux filtres, même si la période de quatorze jours dépasse le mois affiché.
3. En vue mensuelle ou sur deux mois, le nombre indique les départs possibles. Deux départs peuvent se chevaucher. Un zéro signale qu’aucun départ ne correspond. Un point d’interrogation indique une disponibilité incertaine. Cliquez sur le nombre ou le point d’interrogation pour afficher le détail. En semaine et en journée, le vert couvre la durée cumulée des créneaux proposés. Consultez le détail pour les heures de départ exactes.
4. Cliquez sur **Diagnostic**, choisissez la date et l’heure, puis **Analyser**. Les autres départs du diagnostic se basent sur les sept jours à partir de la date examinée, indépendamment des filtres. **Analyser le créneau** fonctionne aussi dans le formulaire. Le calcul simule une nouvelle réservation publique de la durée du service. En modification, le rendez-vous existant compte encore. Pour un déplacement ou une durée personnalisée, utilisez **Créneaux libres** dans le formulaire.
5. Cliquez sur une proposition pour préremplir le formulaire si vous avez le droit de créer un rendez-vous. La vue est conservée. L’enregistrement reste manuel et soumis aux contrôles habituels.

La lecture consulte Baïkal principal et les relevés des abonnements selon leur politique de validité. Masquer un calendrier ne libère aucune plage. Le relevé affiché expire après cinq minutes. **Actualiser** relance la vérification. Les noms des sources et les motifs de blocage sont affichés sans les titres externes. Le diagnostic reste indicatif et ne réserve aucune place.

## Version 44 · Planning avancé

La migration 085 crée une table vide. Les réglages de réservation actuels, les exceptions du planning de travail, les rendez-vous et les connexions restent en place. Tant que vous ne confirmez aucune règle, aucune limite supplémentaire ne s’applique.

Depuis **Paramètres → Planning avancé** ou le **Tableau de bord**, choisissez l’organisateur, le service de référence et la portée, puis **Afficher**. Saisissez les contraintes souhaitées. **Simuler sur 7 jours** compare les heures de départ pour le service sélectionné aux mêmes dates avec et sans vos changements. Chaque jour est évalué avec les réservations réelles existantes, sans créer de réservations hypothétiques. Un calendrier invérifiable est signalé. La simulation ne garantit pas la disponibilité ultérieure. Vérifiez le récapitulatif puis confirmez **Appliquer les règles**. L’aperçu expire après 15 minutes ou une autre simulation dans la même session.

Les plafonds du service et ceux de l’organisateur doivent tous deux être respectés. Le quota et la durée cumulée portent sur les réservations internes actives, comptées le jour de leur début dans le fuseau de l’organisateur. La semaine va du lundi au dimanche. Les marges encadrent les rendez-vous internes. La marge de fin et la préparation suivante s’additionnent. Le plus grand intervalle minimum applicable reste garanti. Les engagements externes gardent leur fonctionnement habituel. Le préavis et l’horizon peuvent resserrer les limites générales. Les heures exceptionnelles concernent tous les services et remplacent les horaires habituels du premier jour sélectionné. Les pauses et fermetures restent prioritaires.

Pour revenir aux règles habituelles, mettez les limites de chaque portée concernée à zéro et retirez chaque exception voulue à sa date. Simulez puis confirmez. Depuis la fiche de rendez-vous, un administrateur autorisé peut confirmer une dérogation ponctuelle aux nouvelles règles. Les contrôles externes restent actifs. Un déplacement reçu via Baïkal suit toujours les règles de synchronisation existantes.

## Version 43 · Règles de disponibilité et mots-clés

Dans **Paramètres → Intégrations**, suivez **Disponibilités et mots-clés** sur la carte Outlook ou Baïkal. Choisissez le calendrier et vérifiez le nom de l’organisateur. Pour Outlook et Baïkal secondaire, validez un changement d’organisateur avec **Afficher**. Le formulaire est déplié pour chaque calendrier connecté. Le lien **Santé des calendriers** rejoint la carte correspondante et ouvre ses règles. Le tableau de bord conserve les indicateurs de supervision.

Entrez une expression par ligne, puis choisissez la correspondance par mot entier ou titre exact. **Prévisualiser** relit la source sans appliquer le changement. **Enregistrer les règles** enregistre uniquement pour la connexion affichée. Les mots-clés enregistrés sont visibles dans les deux écrans. Une autre occupation sur la même plage reste prioritaire. L’option d’affichage dans l’agenda interne concerne le mot-clé et la plage, sans révéler le titre de l’événement.

Le mode de lecture des trois abonnements en lecture seule se règle séparément avec **Enregistrer le mode**. Enregistrez une modification avant de changer de formulaire. Le calendrier Baïkal principal conserve sa vérification stricte. La mise à jour depuis la version 42 ne nécessite aucune nouvelle migration et conserve les règles enregistrées et les minuteurs.

## Version 42 · Tableau de bord

Dans l’administration, ouvrez **Tableau de bord**, choisissez un organisateur, puis un service, une date et une heure. **Analyser** étudie une nouvelle réservation publique et les sept jours à partir de cette date. La fiche de rendez-vous propose aussi **Diagnostic du créneau** dans un onglet séparé. Le contrôle utilise la durée du service et inclut le rendez-vous en cours d’édition. Il ne valide aucune réservation. Le contrôle définitif reste celui de l’enregistrement.

**Simuler des marges et un quota journalier** compare les départs disponibles avec une hypothèse. Les marges avant et après le créneau sont comparées aux rendez-vous internes existants, tous services confondus. Le quota porte sur les rendez-vous qui commencent le même jour dans le fuseau de l’organisateur. Les départs sont des alternatives possibles, parfois chevauchantes. Aucune hypothèse n’est appliquée à l’agenda. Zéro désactive une contrainte.

**Supervision** affiche les relevés locaux et le dernier passage des tâches. Une tâche active ne garantit ni la réception des messages ni la fraîcheur d’un calendrier. L’actualisation chaque minute concerne uniquement ce panneau lorsque la page est visible. Le diagnostic reste daté de la dernière analyse et seul le bouton d’analyse ou la sélection d’un départ relit Baïkal. Le bandeau peut être masqué pour 24 h ou désactivé sur ce navigateur pour ce compte. Aucune alerte externe. Aucune migration supplémentaire depuis la version 41.

## Version 41 · Réservations et rappels

La migration 084 ajoute la date et le résultat d’une éventuelle relance à chaque entrée du journal SMS. Les identifiants, les délais et l’état des rappels sont conservés. Une ligne enregistrée apparaît « Configuré » même si ses rappels sont désactivés. Les champs d’accès restent vides à l’écran. Un test accepté par Free ne déclenche pas l’activation automatique.

Le gestionnaire recontrôle la version Baïkal des rendez-vous synchronisés avant les rappels. La tolérance de retard représente un quart du délai, avec un minimum de 5 et un maximum de 30 minutes. Le rappel suivant remplace un premier rappel devenu obsolète. Aucun envoi automatique après le début du rendez-vous. Les échéances manquées dans les 24 dernières heures peuvent apparaître dans les 15 dernières entrées du journal. Un rappel manqué ou non confirmé peut être relancé une fois après confirmation, sur la ligne enregistrée et pour un rendez-vous à venir encore valide. Vérifiez la réception avant toute relance.

La réservation publique enregistre ensemble les coordonnées, le consentement éventuel et le rendez-vous. Le contrôle par client compare les horaires réels des organisateurs. Les tâches automatiques de courriel libèrent le verrou de l’agenda pendant les lectures réseau de contrôle et la transmission SMTP. Un envoi interrompu reste à vérifier et ne sera pas rejoué sans décision explicite.

## Version 40 · Contacts et rappels Free Mobile

**Fiche Client.vcf** — Les courriels de création, de modification et de renvoi destinés à l’organisateur incluent une vCard 4.0, même si l’invitation ICS est omise pour éviter une seconde copie Baïkal. La fiche comporte le nom, les coordonnées disponibles, l’organisation renseignée à la réservation et la catégorie Client. Elle ne contient ni notes ni lien de gestion. Enregistrez la pièce jointe dans votre carnet CardDAV Baïkal depuis votre logiciel de contacts. Le rapprochement des doublons et l’affichage des catégories dépendent du logiciel. Aucun accès en écriture à votre carnet n’est demandé.

**SMS** — Après la migration 083, aucun profil n’est activé. Dans l’espace abonné Free Mobile, activez « Notifications par SMS » dans Mes options. Dans Paramètres → Intégrations → API SMS Free Mobile, choisissez l’organisateur, indiquez l’identifiant à huit chiffres et la clé de notification de sa ligne. Gardez cette clé privée. Enregistrez, puis utilisez « Envoyer un SMS de test » et vérifiez sa réception sur la bonne ligne avant d’activer les rappels. Le test utilise les derniers accès enregistrés. Pour changer de ligne, remplacez les deux valeurs.

Choisissez un ou deux délais de 1 à 10 080 minutes. Par exemple, pour une alerte la veille et une seconde 15 minutes avant, saisissez 1440 et 15. Le second délai doit être inférieur au premier. Le nom, le service et la date dans le fuseau de l’organisateur figurent dans le SMS. Les coordonnées sont facultatives. Enregistrez avec « Activer les rappels automatiques » et vérifiez que la tâche Notifications est active dans Messagerie et notifications.

Les échéances sont recalculées depuis les rendez-vous locaux. Une échéance antérieure à l’activation ou dépassée de plus de cinq minutes est ignorée. En cas de retour réseau incertain, il n’y a pas de renvoi automatique. Le journal des 30 derniers jours conserve les références techniques et les résultats sans le texte des SMS. « Accepté par Free Mobile » ne prouve pas la réception. Aucun SMS n’est adressé aux clients. Le module correspondant figure en attente dans « Autres intégrations ».

## Version 39 · Liste des rendez-vous

Dans Agenda → Liste des rendez-vous, choisissez un organisateur. Sous la pagination, ouvrez « Zone de danger » pour accéder à la sauvegarde et aux options de suppression. Le volet se referme au changement d’organisateur. Les droits, l’aperçu et les confirmations restent identiques. Les filtres de la liste ne limitent pas la suppression.

## Version 38 · Invitations et affichage Thunderbird

Le réglage standard « Service seul » utilise le même titre dans la pièce jointe, le téléchargement ICS et Baïkal. Le nom de l’agenda reste visible dans le Gestionnaire. Le descriptif ne répète plus le titre. Pour les visioconférences, le lien HTTPS est conservé. Les nouvelles copies Baïkal ne contiennent plus de fiche de contact ni de notes dans la description. Les coordonnées restent consultables dans le Gestionnaire.

Dans Paramètres → Intégrations → CalDAV, sélectionnez l’organisateur. La rubrique « Identité des calendriers et libellé des rendez-vous » permet de choisir « Service seul » ou de rétablir « Nom du calendrier · Service ». Les variantes comportant le nom du client restent réservées au calendrier interne et à Baïkal. Ces titres différents peuvent entraîner une comparaison dans Thunderbird. Les titres en mode privé sont neutralisés dans les fichiers ICS.

Aucune modification en masse des anciens rendez-vous. Faites une nouvelle réservation avec une adresse de test. Vérifiez le titre dans Thunderbird et la présence d’un seul événement dans Baïkal. Lors d’un vrai déplacement, vérifiez l’ancien et le nouveau créneau dans le corps du courriel. Une différence réelle avec une copie antérieure peut rester signalée par le logiciel de messagerie.

## Version 37 · Exceptions par titre

Dans Paramètres → Santé des calendriers, ouvrez la fiche de la connexion de l’organisateur. Dépliez « Événements non bloquants ». Les listes sont vides après la mise à jour. La tolérance de lecture et les tâches automatiques restent inchangées.

1. Saisissez une expression par ligne, par exemple « Congé », « Congés » et « Vacances ». Choisissez la comparaison par mot ou expression entière, ou par titre exact. Les accents français et la casse sont ignorés. Singulier et pluriel restent distincts.
2. Prévisualisez le résultat. Cette lecture affiche un compteur et jusqu’à cinq occurrences sur la période interrogée. Le titre ICS doit être publié. Un flux limité à « Occupé » ne permet pas de reconnaître un congé. Les descriptions, lieux et catégories ne sont jamais utilisés pour cette décision.
3. Vérifiez les résultats puis cliquez sur « Enregistrer les règles ». La sauvegarde refait une lecture et conserve les règles précédentes si la lecture échoue. Pour supprimer les exceptions, videz la liste puis enregistrez. Une nouvelle connexion doit être configurée séparément.
4. Dans Calendrier, vérifiez le fond pointillé et dépliez « Événements non bloquants » pour lire les horaires. La case d’affichage de la fiche contrôle uniquement ces indications. Les personnes autorisées à voir cet agenda interne peuvent lire le mot-clé saisi. Choisissez des libellés sobres sans information sensible.
5. Contrôlez un créneau sur le portail public avec le même organisateur et la même prestation. Les horaires de travail, les autres événements occupés, les rendez-vous locaux et les contrôles de fraîcheur restent applicables. L’exception ne change rien au calendrier d’origine. Un événement renommé est reclassé après lecture réussie. Le contrôle final du Baïkal principal utilise le titre courant.

## Agenda et synchronisation

1. Ouvrez Calendrier et sélectionnez un organisateur. Vérifiez la grille mensuelle et les sources visibles. Le paquet rétablit la lecture des scripts modifiés pour le groupe www-data.
2. Dans Paramètres → Intégrations → CalDAV, vérifiez l’organisateur et utilisez « Tester la connexion ». Le test consulte le calendrier principal. Les deux abonnements Outlook restent disponibles. L’onglet Secondaire accepte une autre collection CalDAV en lecture seule. La tâche Baïkal lit les deux calendriers. Toute ancienne connexion secondaire restée en base depuis la version 33 doit être vérifiée. Le paquet conserve les réglages existants.
3. Si la tâche est en pause, ouvrez Messagerie et notifications → Tâches automatiques. Cochez Baïkal et, si nécessaire, Outlook. Laissez la file d’envoi dans son état actuel. Cliquez sur « Enregistrer les tâches ». La reprise concerne tous les organisateurs connectés et peut écrire dans Baïkal.
4. Retournez dans CalDAV, puis cliquez sur « Actualiser l’état » après deux minutes. Vérifiez que la dernière synchronisation réussie avance. Le réveil du minuteur seul ne suffit pas.

5. Dans les vues mois et deux mois, cliquez sur une date. En semaine et journée, cliquez sur une heure, vérifiez les propositions puis fermez le formulaire. La grille doit rester sur les deux mêmes mois.
6. Si un abonnement dépasse sa durée maximale sans lecture valide, utilisez « Actualiser et rechercher ». En cas d’échec, vérifiez la tâche dans Messagerie et notifications et la dernière lecture dans la fiche de la source. Une recherche interrompue ne permet pas de conclure à l’absence de créneaux.

## Santé des calendriers

Dans Paramètres → Santé des calendriers, vérifiez le dernier succès par organisateur et par source. Le bandeau d’administration indique une tâche en pause, un réveil manquant, un relevé périmé ou des échecs répétés. Aucune alerte n’est envoyée par e-mail.

Le calendrier Baïkal principal garde une vérification directe obligatoire. Chacun des trois calendriers de lecture seule démarre en mode strict (20 minutes). Pour l’un d’eux, choisissez « Tolérant · 2 h » puis Enregistrer sur sa fiche. Les options 1 h et 6 h sont également disponibles. La durée totale part de la dernière lecture réussie. Pendant cette période, une nouvelle indisponibilité ajoutée hors de l’application peut être ignorée. Les occupations connues restent bloquantes. La première lecture, le fuseau et la couverture de la date doivent être valides. Une reconnexion réinitialise le choix au mode strict.

Le minuteur Outlook se réveille chaque minute. Les lectures normales restent espacées de cinq minutes. En cas d’échec, les nouvelles tentatives sont espacées de 1, 2, 4 puis 8 minutes environ. Un succès rétablit le rythme normal. Les opérations CalDAV en file conservent leurs propres règles de reprise.

Pour un rappel qui ne doit pas bloquer les réservations, marquez l’événement « Libre » dans votre agenda. Un événement occupé toute la journée bloque la journée. L’affichage ou le masquage d’un calendrier ne modifie pas les réservations.

## Origine des indisponibilités

1. Dans Calendrier, sélectionnez un organisateur et la période souhaitée. Laissez passer une synchronisation réussie du calendrier principal si celui-ci est connecté. Les occurrences récurrentes réimportées portent désormais le nom de ce calendrier.
2. Ouvrez « Origine à vérifier ». Le compte administrateur peut cliquer sur « Libérer » pour lever un blocage local obsolète. La plage reste enregistrée et le bouton devient « Rétablir ». Aucun courriel, aucune suppression distante et aucun effacement de rendez-vous. La mise à jour ne libère aucune plage automatiquement.
3. Vérifiez le créneau dans le portail de réservation, avec le même service, le même organisateur et le même fuseau. Le planning, les vrais rendez-vous, les autres indisponibilités et les règles de réservation restent prioritaires.
4. Si le calendrier CalDAV principal est connecté, une consultation en lecture seule vérifie la plage. En cas de chevauchement distant, elle reste occupée. Une erreur de lecture ne modifie rien. La synchronisation normale peut remplacer une ancienne ligne par les disponibilités réelles.

