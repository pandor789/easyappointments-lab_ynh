# Gestionnaire de RDV · OWAVI · 1.6.1~ynh32

Paquet YunoHost pour **rdv.owavi.com** uniquement. Cette branche de production reprend l’[application validée](https://github.com/pandor789/easyappointments/tree/f0421981d1528a110fee5c33e5b74960cec27c0d) et l’archive contrôlée par SHA-256 du LAB. Le correctif dans `conf/production.patch` sépare l’identité de messagerie, le calendrier d’abonnement et les libellés. La version de production ajoute la migration 079 pour les deux abonnements supplémentaires, la présentation compacte et la recherche de créneaux.

| Ressource | Production | LAB |
|---|---|---|
| Application | owavirdv | easyappointments-lab |
| Domaine | rdv.owavi.com | rdv-test.owavi.com |
| Base | owavirdv | easyappointments_lab |
| Compte SMTP | owavirdv | easyappointments-lab |
| Dépôt de configuration SMTP | /etc/owavirdv | /etc/easyappointments-lab |

Les calendriers et les boîtes de réception restent des ressources extérieures. Deux applications isolées peuvent agir sur les mêmes données si elles reçoivent les mêmes accès.

## Mise à jour depuis la production 31

Vérifiez que l’application installée est bien **owavirdv** sur **rdv.owavi.com**. La commande suivante crée une sauvegarde avant de lancer la mise à jour.

```bash
sudo yunohost backup create --apps owavirdv &&
sudo yunohost app upgrade owavirdv -u https://github.com/pandor789/easyappointments-lab_ynh/tree/production-owavirdv-ynh32 &&
sudo yunohost app info owavirdv
```

Le français et l’affichage 24 h deviennent les valeurs par défaut. Les nouveaux abonnements sont facultatifs. Conservez les réglages existants et suivez le [contrôle après mise à jour](doc/POST_UPGRADE_fr.md). Les instructions de première installation ne concernent pas les mises à jour.

## Première installation privée

Vérifiez que le domaine est présent dans YunoHost, dispose d’un certificat valide et ne sert plus d’application. Conservez la sauvegarde de la précédente installation. Aucune reprise de fiches, réservations, liens privés ou identifiants du LAB. Aucun changement de domaine du LAB.

```bash
sudo yunohost app install https://github.com/pandor789/easyappointments-lab_ynh/tree/production-owavirdv-ynh32 -a 'domain=rdv.owavi.com&init_main_permission=admins&language=french' &&
sudo yunohost app info owavirdv
```

Connectez-vous au portail YunoHost avec un compte administrateur puis ouvrez https://rdv.owavi.com/ et terminez l’assistant avec un compte d’administration propre au site. Vérifiez en fenêtre privée que l’assistant ne s’affiche pas aux visiteurs. N’utilisez pas la commande « console install » sur le serveur. Elle recrée la base.

## Réglages à reproduire

1. Reprenez le nom de l’organisation, les services, les durées, disponibilités, exceptions, délais, mentions légales et options de visioconférence. Corrigez les données de démonstration. Configurez la langue, le fuseau et l’adresse de chaque organisateur. Utilisez Europe/Paris pour des horaires locaux français. Ne copiez pas des heures UTC telles quelles.
2. Dans Messagerie et notifications, choisissez YunoHost, vérifiez l’adresse visible et de réponse rdv@owavi.com, puis testez et enregistrez l’expéditeur. Vérifiez la réception externe avant d’activer la file et le rappel. Les minuteurs système sont démarrés, chaque tâche dépend de sa case dans l’application.
3. Avant de connecter Baïkal, vérifiez la file et les opérations en cours du LAB. Mettez sa synchronisation en pause, attendez la fin du traitement, retirez au LAB son accès en écriture au calendrier réel et réservez-lui un agenda de test. Vérifiez aussi l’envoi de courriels du LAB. Un renvoi manuel reste possible même file en pause.
4. Si l’agenda réel a déjà servi, examinez les anciennes copies avant tout nettoyage. La nouvelle base ne connaît pas les anciens liens. Ne les supprimez pas en bloc. Reconnectez Baïkal et Outlook en lecture seule pour ce dernier. Contrôlez les indisponibilités et les horaires.
5. Avec vos propres adresses, effectuez une réservation privée, vérifiez les deux messages, le fichier ICS, le déplacement et l’annulation depuis Thunderbird. Vérifiez que les liens utilisent le bon domaine. Les liens privés des messages de test exigent encore la connexion au portail.
6. Sauvegardez avec `sudo yunohost backup create --apps owavirdv`. Dans YunoHost accordez ensuite le groupe Visiteurs à la permission principale owavirdv.main. Testez la réservation en navigation privée. Gardez owavirdv.calendar_feed restreint sauf besoin d’un abonnement personnel externe. Les liens privés doivent rester confidentiels.

## Suspension et retour arrière

Retirez Visiteurs de la permission principale pour fermer les réservations publiques. Mettez en pause les tâches dans l’application et attendez la fin des traitements. Sauvegardez avant toute restauration. Une restauration remet les minuteurs en pause. Examinez les opérations en attente avant de les réactiver. Elle n’annule ni les e-mails remis ni les modifications distantes. Conservez le LAB sur son domaine distinct.

Les mises à jour devront cibler **owavirdv** avec un paquet de production testé. Les branches LAB ne conviennent pas. Le paquet conserve les protections Postfix et utilise le secret SMTP généré par YunoHost. Les tests GitHub utilisent des données jetables et des simulations des outils YunoHost. Aucune publication automatique sur le serveur.
Les calendriers déjà connectés restent en place. Dans Intégrations, choisissez un organisateur puis un abonnement Outlook 1 ou 2, ou ajoutez le calendrier Caldav_Baïkal secondaire avec son URL complète. Seul l’agenda CalDAV principal reçoit les rendez-vous. La lecture secondaire dépend de la tâche Baïkal. Les abonnements ICS dépendent de la tâche Outlook. Vérifiez le dernier relevé de chaque source. Une source activée dont le relevé ne peut être confirmé protège les disponibilités.

La vue Mois est prioritaire. La vue 2 mois avance d’un mois à la fois. Dans la vue Jour, le défilement donne accès aux 24 heures. Les cases de l’agenda ne changent que l’affichage. La rubrique Origine à vérifier indique des plages enregistrées, sans dévoiler leur contenu. Aucune suppression automatique. Les propositions de créneaux dans l’éditeur ne réservent rien avant validation.
