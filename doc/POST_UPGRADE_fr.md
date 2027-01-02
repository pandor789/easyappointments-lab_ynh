## Version 35 · Agenda et synchronisation

1. Ouvrez Calendrier et sélectionnez un organisateur. Vérifiez la grille mensuelle et les sources visibles. Le paquet rétablit la lecture des scripts modifiés pour le groupe www-data.
2. Dans Paramètres → Intégrations → CalDAV, vérifiez l’organisateur et utilisez « Tester la connexion ». Le test consulte le calendrier principal. Les deux abonnements Outlook restent disponibles. L’onglet Secondaire accepte une autre collection CalDAV en lecture seule. La tâche Baïkal lit les deux calendriers. Toute ancienne connexion secondaire restée en base depuis la version 33 doit être vérifiée. Le paquet conserve les réglages existants.
3. Si la tâche est en pause, ouvrez Messagerie et notifications → Tâches automatiques. Cochez Baïkal et, si nécessaire, Outlook. Laissez la file d’envoi dans son état actuel. Cliquez sur « Enregistrer les tâches ». La reprise concerne tous les organisateurs connectés et peut écrire dans Baïkal.
4. Retournez dans CalDAV, puis cliquez sur « Actualiser l’état » après deux minutes. Vérifiez que la dernière synchronisation réussie avance. Le réveil du minuteur seul ne suffit pas.

5. Dans la vue deux mois, cliquez sur une date, vérifiez les propositions puis fermez le formulaire. La grille doit rester sur les deux mêmes mois.
6. Si un abonnement en lecture seule dépasse 20 minutes sans lecture valide, utilisez « Actualiser et rechercher ». En cas d’échec, vérifiez la tâche dans Messagerie et notifications et la dernière lecture dans la fiche de la source. Une recherche interrompue ne permet pas de conclure à l’absence de créneaux.

## Origine des indisponibilités

1. Dans Calendrier, sélectionnez un organisateur et la période souhaitée. Laissez passer une synchronisation réussie du calendrier principal si celui-ci est connecté. Les occurrences récurrentes réimportées portent désormais le nom de ce calendrier.
2. Ouvrez « Origine à vérifier ». Le compte administrateur peut cliquer sur « Libérer » pour lever un blocage local obsolète. La plage reste enregistrée et le bouton devient « Rétablir ». Aucun courriel, aucune suppression distante et aucun effacement de rendez-vous. La mise à jour ne libère aucune plage automatiquement.
3. Vérifiez le créneau dans le portail de réservation, avec le même service, le même organisateur et le même fuseau. Le planning, les vrais rendez-vous, les autres indisponibilités et les règles de réservation restent prioritaires.
4. Si le calendrier CalDAV principal est connecté, une consultation en lecture seule vérifie la plage. En cas de chevauchement distant, elle reste occupée. Une erreur de lecture ne modifie rien. La synchronisation normale peut remplacer une ancienne ligne par les disponibilités réelles.

