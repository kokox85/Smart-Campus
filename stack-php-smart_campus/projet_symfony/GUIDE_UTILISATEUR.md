# 📘 Guide Utilisateur - Smart Campus

> **Version** : 1.0  
> **Date** : Janvier 2026  
> **Plateforme** : Application web de gestion des systèmes d'acquisition et de supervision environnementale du campus

---

## 📑 Table des matières

1. [Introduction](#introduction)
2. [Accès à l'application](#accès-à-lapplication)
3. [Les différents profils utilisateurs](#les-différents-profils-utilisateurs)
4. [Navigation générale](#navigation-générale)
5. [Pages publiques (visiteur)](#pages-publiques-visiteur)
   - [Page de présentation](#page-de-présentation)
   - [Données en temps réel](#données-en-temps-réel)
   - [Centre d'alertes public](#centre-dalertes-public)
   - [Page de contact](#page-de-contact)
6. [Espace Chargé de Mission (CM)](#espace-chargé-de-mission-cm)
   - [Tableau de bord CM](#tableau-de-bord-cm)
   - [Gestion des salles](#gestion-des-salles)
   - [Détails d'une salle](#détails-dune-salle)
   - [Historique des données](#historique-des-données)
   - [Configuration des seuils](#configuration-des-seuils)
7. [Espace Technicien](#espace-technicien)
   - [Tableau de bord Technicien](#tableau-de-bord-technicien)
   - [Gestion des SA](#gestion-des-sa)
   - [Détails d'un SA](#détails-dun-sa)
   - [Consultation des demandes](#consultation-des-demandes)
   - [Documentation SA](#documentation-sa)
8. [Gestion du compte](#gestion-du-compte)
9. [Workflow type](#workflow-type)
10. [FAQ et dépannage](#faq-et-dépannage)

---

## Introduction

**Smart Campus** est une application web permettant de :
- Superviser en temps réel les conditions environnementales des salles (température, CO2, humidité)
- Gérer les systèmes d'acquisition (SA) déployés dans le campus
- Suivre les alertes et anomalies détectées
- Administrer les demandes d'installation et de désinstallation de capteurs

Cette documentation vous guidera à travers toutes les fonctionnalités de l'application.

---

## Accès à l'application

### URL d'accès
Ouvrez votre navigateur et accédez à l'adresse fournie par votre administrateur. Ici http://localhost:8888

### Connexion
1. Cliquez sur le bouton **« Connexion »** situé en haut à droite de la page
2. Saisissez votre **email** et votre **mot de passe**
3. Cliquez sur **« Se connecter »**

> 📸 **SCREENSHOT RECOMMANDÉ** : Page de connexion avec les champs email/mot de passe

### Mot de passe oublié
1. Sur la page de connexion, cliquez sur **« Mot de passe oublié ? »**
2. Entrez votre adresse email
3. Consultez votre boîte mail pour le lien de réinitialisation
4. Suivez les instructions pour créer un nouveau mot de passe

---

## Les différents profils utilisateurs

| Profil | Accès | Fonctionnalités principales |
|--------|-------|----------------------------|
| **Visiteur** | Sans connexion | Consultation des données publiques, alertes, contact |
| **Chargé de Mission (CM)** | Avec connexion | Gestion des salles, historique, configuration des seuils |
| **Technicien** | Avec connexion | Gestion des SA, traitement des demandes, documentation technique |

---

## Navigation générale

### Barre de navigation (header)

La barre de navigation est **fixe en haut de l'écran** et contient :

| Élément | Action |
|---------|--------|
| **Logo Smart Campus** (à gauche) | Cliquer → Retour à la page de présentation |
| **Menu de navigation** (au centre) | Liens vers les différentes sections |
| **Bouton Alertes** 🔔 (à droite, si connecté) | Accès rapide au centre d'alertes |
| **Bouton Déconnexion** (à droite, si connecté) | Se déconnecter de l'application |
| **Bouton Connexion** (à droite, si non connecté) | Accéder à la page de connexion |

> 📸 **SCREENSHOT RECOMMANDÉ** : Barre de navigation (version connecté et non connecté)

### Menu visiteur (non connecté)
- Accueil
- Données en temps réel
- Alertes
- Contact

### Menu Chargé de Mission (connecté)
- Tableau de bord
- Gestion des salles
- Historique
- Données Simulées
- Mon compte

### Menu Technicien (connecté)
- Tableau de bord
- Gestion des SA
- Demandes
- Historique
- Documentation
- Mon compte

---

## Pages publiques (visiteur)

### Page de présentation

**Accès** : Cliquer sur « Accueil » dans le menu ou sur le logo Smart Campus

**Contenu** :
- Présentation générale du projet Smart Campus
- Liste des fonctionnalités disponibles :
  - Gestion des Systèmes d'Acquisition
  - Gestion des Salles
  - Demandes d'Installation/Désinstallation
- Workflow type illustré étape par étape

> 📸 **SCREENSHOT RECOMMANDÉ** : Page de présentation avec les cartes de fonctionnalités

---

### Données en temps réel

**Accès** : Menu → « Données en temps réel »

Cette page permet de consulter les mesures environnementales actuelles d'une salle.

#### Étapes d'utilisation :

1. **Sélectionner un bâtiment**
   - Cliquez sur le menu déroulant « Bâtiment »
   - Choisissez le bâtiment souhaité
   - La liste des salles se met à jour automatiquement

2. **Sélectionner une salle**
   - Cliquez sur le menu déroulant « Salle »
   - Choisissez la salle souhaitée
   - Les données s'affichent automatiquement

> 📸 **SCREENSHOT RECOMMANDÉ** : Page Données en temps réel avec les sélecteurs bâtiment/salle

#### Informations affichées :

**Carte d'information de la salle** :
- Nom de la salle
- Statut du capteur (actif/inactif)
- Date de création du capteur
- Dernière mise à jour des données

**Cartes des indicateurs** (3 cartes) :

| Indicateur | Unité | Signification des couleurs |
|------------|-------|---------------------------|
| **Température** | °C | 🟢 Vert = optimal / 🟡 Jaune = alerte / 🔴 Rouge = danger |
| **CO2** | ppm | 🟢 Vert = optimal / 🟡 Jaune = alerte / 🔴 Rouge = danger |
| **Humidité** | % | 🟢 Vert = optimal / 🟡 Jaune = alerte / 🔴 Rouge = danger |

Chaque carte affiche :
- Le nom de l'indicateur
- Le statut (Optimal, Élevé, Bas, etc.)
- La valeur actuelle
- Une barre de progression colorée
- Les valeurs min/idéal/max

> 📸 **SCREENSHOT RECOMMANDÉ** : Cartes des indicateurs avec différents statuts (vert, jaune, rouge)

---

### Centre d'alertes public

**Accès** : Menu → « Alertes »

Cette page centralise toutes les alertes environnementales détectées.

#### En-tête de la page :

| Élément | Description |
|---------|-------------|
| **KPI Critiques** | Nombre d'alertes de niveau critique |
| **KPI Actives** | Nombre total d'alertes actives |

> 📸 **SCREENSHOT RECOMMANDÉ** : En-tête avec les KPIs

#### Filtres disponibles :

| Filtre | Options |
|--------|---------|
| **Recherche** | Saisir le nom d'une salle ou d'un problème |
| **Gravité** | Tout / Critique / Modéré |
| **Type** | Tout / Température / Humidité / CO2 |
| **Bâtiment** | Liste des bâtiments |
| **Salle** | Liste des salles |
| **Date** | Sélecteur de date |

**Boutons** :
- **« Filtrer »** : Appliquer les filtres sélectionnés
- **↻ (icône reset)** : Réinitialiser tous les filtres

#### Carte d'alerte :

Chaque alerte affiche :
- Barre latérale colorée selon la gravité (rouge = critique, orange = modéré, bleu = faible)
- Badge de gravité (CRITIQUE, MODÉRÉ)
- Badge de type (Température, Humidité, CO2)
- Titre de l'alerte (ex: « Température Élevée ! »)
- Date et heure
- Valeur mesurée
- Localisation (Bâtiment • Salle)

> 📸 **SCREENSHOT RECOMMANDÉ** : Grille d'alertes avec différentes gravités

---

### Page de contact

**Accès** : Menu → « Contact »

Cette page fournit les informations de contact de l'équipe Smart Campus.

**Cartes disponibles** :

| Carte | Contenu | Action du bouton |
|-------|---------|------------------|
| **Email** | Adresse email du support | Ouvre votre client mail |
| **Téléphone** | Numéro de téléphone | Lance un appel (sur mobile) |
| **Adresse** | Localisation physique | Ouvre Google Maps |

> 📸 **SCREENSHOT RECOMMANDÉ** : Page contact avec les 3 cartes

---

## Espace Chargé de Mission (CM)

### Tableau de bord CM

**Accès** : Connexion en tant que CM → Page d'accueil automatique

> 📸 **SCREENSHOT RECOMMANDÉ** : Tableau de bord CM complet

#### Cartes d'accès rapide :

| Carte | Action au clic |
|-------|----------------|
| **Gestion des Salles** | Accède à la liste des salles |
| **Données Simulées** | Accède aux données en temps réel |
| **Historique** | Accède aux graphiques historiques |
| **Configuration Seuils** | Accède à la configuration des seuils d'alerte |

#### Section « Surveillance des salles » :
- Iframe intégrée affichant les données en temps réel
- Permet une supervision rapide sans quitter le tableau de bord

#### Section « Alertes Critiques » :
- Affiche les dernières alertes critiques
- Bouton **« Voir toutes les alertes »** : Accède au centre d'alertes complet

#### Section « Gestion de l'installation des SA » :
- **Installations en cours** : Nombre de SA en attente d'installation
- **Désinstallations en cours** : Nombre de SA en attente de désinstallation
- **Capteurs disponibles** : Nombre de SA en stock

---

### Gestion des salles

**Accès** : Menu → « Gestion des salles » ou carte du tableau de bord

> 📸 **SCREENSHOT RECOMMANDÉ** : Page de gestion des salles avec la liste

#### En-tête et KPIs :

| KPI | Description |
|-----|-------------|
| **Salles** | Nombre total de salles |
| **Taux d'équipement** | Pourcentage de salles avec un SA installé |
| **Demandes** | Nombre de demandes en cours |

#### Bouton « Nouvelle Salle » :

1. Cliquez sur **« Nouvelle Salle »** (en haut à droite)
2. Le formulaire s'affiche :
   - **Nom de la salle** : Saisir le nom (ex: A101)
   - **Bâtiment** : Sélectionner dans la liste
   - **Étage** : Se met à jour automatiquement selon le bâtiment
   - **Nombre de fenêtres** : Saisir un nombre
   - **Exposition** : Nord / Sud / Est / Ouest
3. Cliquez sur **« Ajouter la salle »**
4. Confirmez dans la fenêtre de confirmation

> 📸 **SCREENSHOT RECOMMANDÉ** : Formulaire d'ajout de salle déplié

#### Filtres et recherche :

| Élément | Action |
|---------|--------|
| **Barre de recherche** | Filtrer par nom de salle |
| **Toutes** | Afficher toutes les salles |
| **Équipées** | Afficher uniquement les salles avec SA |
| **Non équipées** | Afficher uniquement les salles sans SA |
| **Avec demandes** | Afficher les salles ayant une demande en cours |

#### Liste des salles :

Chaque ligne affiche :
- **Nom de la salle**
- **Bâtiment**
- **Statut SA** : Badge vert « SA Installé » ou rouge « Non équipée »
- **Statut demande** : Badge orange si demande en cours ou bleu « Aucune demande »
- **Bouton « Voir détails »** : Accède à la fiche détaillée

#### Pagination :

- Sélecteur du nombre d'éléments par page (5, 10, 20, Tout)
- Boutons **« ← Précédent »** et **« Suivant → »**
- Indicateur de page actuelle

---

### Détails d'une salle

**Accès** : Gestion des salles → Cliquer sur « Voir détails »

> 📸 **SCREENSHOT RECOMMANDÉ** : Page de détails d'une salle

#### Section « Informations de la salle » :

| Information | Description |
|-------------|-------------|
| Nom de la salle | Identifiant de la salle |
| Bâtiment | Bâtiment où se situe la salle |
| Étage | Numéro d'étage |
| Nombre de fenêtres | Quantité de fenêtres |
| Exposition | Orientation (Nord/Sud/Est/Ouest) |

#### Actions disponibles selon l'état :

**Si aucun SA installé et pas de demande en cours** :
- Bouton vert **« Demander l'installation »**
- Affiche le nombre de SA disponibles en stock
- Affiche le nombre de SA bientôt disponibles (désinstallations en cours)

**Si demande d'installation en cours** :
- Badge jaune « Demande d'installation en cours »
- Affiche la date de la demande
- Affiche le SA assigné ou « En attente d'un SA disponible »
- Bouton orange **« Annuler la demande »**

**Si SA installé** :
- Badge vert « SA installé »
- Bouton rouge **« Demander la désinstallation »**

**Si demande de désinstallation en cours** :
- Badge rouge « Demande de désinstallation en cours »
- Affiche le SA concerné
- Bouton orange **« Annuler la demande »**

#### Section « Actions de gestion » :

| Bouton | Action |
|--------|--------|
| **Modifier la salle** | Accède au formulaire de modification |
| **Supprimer la salle** | Supprime définitivement la salle (confirmation requise) |
| **Retour** | Retourne à la liste des salles |

> ⚠️ **Attention** : La suppression d'une salle est irréversible !

---

### Historique des données

**Accès** : Menu → « Historique »

Cette page permet de visualiser l'évolution des mesures sur une période donnée.

> 📸 **SCREENSHOT RECOMMANDÉ** : Page historique avec les graphiques

#### Formulaire de filtrage :

| Champ | Description |
|-------|-------------|
| **Bâtiment** | Sélectionner un bâtiment (optionnel, filtre les salles) |
| **Salle** | Sélectionner la salle à analyser (obligatoire) |
| **Début** | Date et heure de début de la période |
| **Fin** | Date et heure de fin de la période |

**Bouton « Analyser les données »** : Lance la génération des graphiques

#### Graphiques affichés :

Trois graphiques interactifs sont générés (si données disponibles) :

1. **Température** (°C) - Icône thermomètre, couleur rouge
2. **Qualité d'air (CO2)** (ppm) - Icône vent, couleur turquoise
3. **Humidité** (%) - Icône goutte, couleur bleue

**Interactions avec les graphiques** :
- **Molette souris** : Zoomer/Dézoomer
- **Bouton « Reset »** : Réinitialiser le zoom
- **Survol** : Afficher les valeurs précises

> 📸 **SCREENSHOT RECOMMANDÉ** : Graphique avec zoom activé

---

### Configuration des seuils

**Accès** : Tableau de bord CM → Carte « Configuration Seuils »

Cette page permet de définir les seuils de déclenchement des alertes.

> 📸 **SCREENSHOT RECOMMANDÉ** : Page de configuration des seuils

*(Note : Cette fonctionnalité configure les valeurs limites pour la température, le CO2 et l'humidité qui déclenchent les alertes)*

---

## Espace Technicien

### Tableau de bord Technicien

**Accès** : Connexion en tant que Technicien → Page d'accueil automatique

> 📸 **SCREENSHOT RECOMMANDÉ** : Tableau de bord Technicien complet

#### Section « Accès Rapide » :

| Carte | Icône | Action au clic |
|-------|-------|----------------|
| **Gestion des SA** | Microprocesseur | Accède à la liste des SA |
| **Demandes d'intervention** | Presse-papiers | Accède aux demandes à traiter |
| **Mon compte** | Utilisateur | Accède aux paramètres du compte |

#### Section « Demandes en attente » :

- Affiche le compteur : « Vous avez X demandes à traiter »
- Liste les 3 demandes les plus anciennes avec :
  - Badge type (Installation / Désinstallation)
  - Ancienneté (« Il y a X jours »)
  - Salle concernée
  - SA assigné (si applicable)
- **Bouton « Voir plus »** : Accède à la liste complète

#### Section « Récapitulatif SA » :

| Carte | Couleur | Description |
|-------|---------|-------------|
| **Installé** | Vert | Nombre de SA actuellement installés |
| **Stock** | Bleu | Nombre de SA disponibles en stock |
| **Intervention** | Orange | Nombre de SA en attente d'intervention |

---

### Gestion des SA

**Accès** : Menu → « Gestion des SA » ou carte du tableau de bord

> 📸 **SCREENSHOT RECOMMANDÉ** : Page de gestion des SA

#### En-tête et KPIs :

| KPI | Description |
|-----|-------------|
| **Installés** | Nombre de SA installés dans des salles |
| **Stock** | Nombre de SA en stock |
| **Interventions** | Nombre de SA en attente d'intervention |

#### Bouton « Ajouter au stock » :

1. Cliquez sur **« Ajouter au stock »** (en haut à droite)
2. Le formulaire s'affiche
3. Saisissez le **nombre de SA** à créer
4. Cliquez sur **« Ajouter »**

> 📸 **SCREENSHOT RECOMMANDÉ** : Formulaire d'ajout au stock

#### Filtres par vue :

| Bouton | SA affichés |
|--------|-------------|
| **Tous** | Tous les SA |
| **Installés** | SA avec état « installé-opérationnel » ou « installé-hs » |
| **Stock** | SA avec état « stock-disponible » ou « stock-hs » |
| **Interventions** | SA avec état « à-installer » ou « à-désinstaller » |

#### Barre de recherche :
Filtrer par ID, bâtiment ou salle

#### Tableau des SA :

| Colonne | Description |
|---------|-------------|
| **ID** | Identifiant unique du SA (ex: #1) |
| **Bâtiment** | Bâtiment où le SA est installé (ou « — ») |
| **Salle** | Salle où le SA est installé (ou « — ») |
| **État** | Badge coloré indiquant l'état |
| **Actions** | Menu contextuel |

**États possibles** :

| État | Badge | Signification |
|------|-------|---------------|
| installé-opérationnel | 🟢 Vert | SA installé et fonctionnel |
| installé-hs | 🔴 Rouge | SA installé mais hors service |
| stock-disponible | 🔵 Bleu | SA en stock, prêt à être installé |
| stock-hs | 🔴 Rouge | SA en stock, hors service |
| à-installer | 🟠 Orange | SA assigné à une demande d'installation |
| à-désinstaller | 🟣 Violet | SA assigné à une demande de désinstallation |

#### Menu d'actions (clic sur une ligne) :

| Action | Description |
|--------|-------------|
| **Voir les informations** | Ouvre la fiche détaillée du SA |
| **Voir la demande** | Accède aux demandes liées |
| **Changer l'état** | Modifie l'état du SA |
| **Supprimer** | Supprime le SA (si en stock) |

> 📸 **SCREENSHOT RECOMMANDÉ** : Menu d'actions ouvert

#### Pagination :
Identique à la gestion des salles

---

### Détails d'un SA

**Accès** : Gestion des SA → Cliquer sur une ligne → « Voir les informations »

> 📸 **SCREENSHOT RECOMMANDÉ** : Page de détails d'un SA

#### Section « Informations du SA » :

| Information | Description |
|-------------|-------------|
| **ID** | Identifiant unique |
| **Nom** | Nom personnalisé du SA |
| **Date de création** | Date d'ajout au système |
| **État** | État actuel avec badge coloré |
| **Bâtiment** | Bâtiment d'installation (ou « — ») |
| **Salle** | Salle d'installation (ou « — ») |

#### Section « Modifier le nom du SA » :

1. Saisissez le nouveau nom dans le champ
2. Cliquez sur **« Enregistrer »**

#### Bouton « Retour à la gestion des SA » :
Retourne à la liste des SA

---

### Consultation des demandes

**Accès** : Menu → « Demandes »

Cette page centralise toutes les demandes d'installation et de désinstallation.

> 📸 **SCREENSHOT RECOMMANDÉ** : Page de consultation des demandes

#### KPIs cliquables :

| Carte | Action au clic |
|-------|----------------|
| **En Installation** (orange) | Filtre le tableau sur les installations |
| **En Désinstallation** (rouge) | Filtre le tableau sur les désinstallations |

> 💡 Cliquez à nouveau sur une carte pour désactiver le filtre

#### Barre de recherche :
Filtrer par nom de salle

#### Tableau des demandes :

| Colonne | Description |
|---------|-------------|
| **Salle** | Nom de la salle concernée |
| **Type** | Badge « Installation » (orange) ou « Désinstallation » (rouge) |
| **SA** | Lien vers le SA assigné ou badge « En attente » |
| **Date** | Date de création de la demande |
| **Action** | Bouton de confirmation |

#### Actions :

| Bouton | Condition | Action |
|--------|-----------|--------|
| **Bouton SA (#X)** | SA assigné | Ouvre la fiche du SA |
| **« Confirmer »** | SA assigné | Archive la demande (installation/désinstallation effectuée) |
| **« En attente »** | Pas de SA | Aucune action possible |

> ⚠️ Le bouton « Confirmer » n'est actif que lorsqu'un SA est assigné à la demande

#### Processus de confirmation :
1. Cliquez sur **« Confirmer »**
2. Une confirmation vous est demandée
3. La demande est archivée
4. Le SA change d'état :
   - Installation → SA passe en « installé-opérationnel »
   - Désinstallation → SA passe en « stock-disponible »

---

### Documentation SA

**Accès** : Menu → « Documentation »

Cette page fournit toute la documentation technique des Systèmes d'Acquisition.

> 📸 **SCREENSHOT RECOMMANDÉ** : Page de documentation

#### Documents téléchargeables :

| Document | Format | Description |
|----------|--------|-------------|
| **Guide d'Installation SA** | PDF | Procédure d'installation physique |
| **Présentation Technique SA** | PDF | Spécifications techniques |
| **Code Complet du SA** | ZIP | Code source du firmware |

**Pour télécharger** : Cliquez sur le bouton correspondant

#### Contenu Markdown :
La page affiche également une documentation intégrée avec :
- Instructions de montage
- Schémas de câblage
- Configuration logicielle
- Dépannage

---

## Gestion du compte

### Accéder à Mon compte

**Accès** : Menu → « Mon compte »

### Changer son mot de passe

1. Accédez à « Mon compte »
2. Remplissez les champs :
   - **Mot de passe actuel**
   - **Nouveau mot de passe**
   - **Confirmation du nouveau mot de passe**
3. Cliquez sur **« Modifier »**

> 📸 **SCREENSHOT RECOMMANDÉ** : Page Mon compte

---

## Workflow type

### Installer un SA dans une salle

```
┌─────────────────────────────────────────────────────────────┐
│  1. TECHNICIEN : Ajouter des SA au stock                    │
│     → Gestion des SA → Ajouter au stock → Nombre → Ajouter  │
└─────────────────────────────────────────────────────────────┘
                              ↓
┌─────────────────────────────────────────────────────────────┐
│  2. CM : Créer la salle (si elle n'existe pas)              │
│     → Gestion des salles → Nouvelle Salle → Formulaire      │
└─────────────────────────────────────────────────────────────┘
                              ↓
┌─────────────────────────────────────────────────────────────┐
│  3. CM : Demander l'installation                            │
│     → Gestion des salles → Voir détails                     │
│     → Demander l'installation → Confirmer                   │
│     ⚡ Un SA disponible est automatiquement assigné         │
└─────────────────────────────────────────────────────────────┘
                              ↓
┌─────────────────────────────────────────────────────────────┐
│  4. TECHNICIEN : Confirmer l'installation                   │
│     → Consultation des demandes → Confirmer                 │
│     ✅ Le SA est maintenant installé dans la salle          │
└─────────────────────────────────────────────────────────────┘
```

### Désinstaller un SA d'une salle

```
┌─────────────────────────────────────────────────────────────┐
│  1. CM : Demander la désinstallation                        │
│     → Gestion des salles → Voir détails                     │
│     → Demander la désinstallation → Confirmer               │
└─────────────────────────────────────────────────────────────┘
                              ↓
┌─────────────────────────────────────────────────────────────┐
│  2. TECHNICIEN : Confirmer la désinstallation               │
│     → Consultation des demandes → Confirmer                 │
│     ✅ Le SA retourne en stock                              │
└─────────────────────────────────────────────────────────────┘
```

---

## FAQ et dépannage

### Problèmes de connexion

**Q : J'ai oublié mon mot de passe**  
R : Cliquez sur « Mot de passe oublié » sur la page de connexion et suivez les instructions.

**Q : Je ne peux pas me connecter**  
R : Vérifiez que votre email est correct. Contactez l'administrateur si le problème persiste.

### Gestion des salles

**Q : Je ne peux pas demander d'installation**  
R : Vérifiez qu'il y a des SA disponibles en stock. Si le stock est vide, attendez qu'une désinstallation soit confirmée.

**Q : Le bouton « Demander l'installation » n'apparaît pas**  
R : Une demande est peut-être déjà en cours pour cette salle. Vérifiez les demandes en cours.

**Q : Je ne peux pas supprimer une salle**  
R : Vous ne pouvez pas supprimer une salle qui a un SA installé. Demandez d'abord la désinstallation.

### Gestion des SA

**Q : Je ne peux pas supprimer un SA**  
R : Seuls les SA en stock peuvent être supprimés. Désinstallez d'abord le SA.

**Q : Un SA est « en attente » depuis longtemps**  
R : Cela signifie qu'aucun SA n'était disponible lors de la demande d'installation. Dès qu'un SA sera libéré (désinstallation confirmée), il sera automatiquement assigné.

### Consultation des demandes

**Q : Le bouton « Confirmer » est grisé**  
R : Aucun SA n'est encore assigné à cette demande. Attendez qu'un SA soit disponible.

---

## Récapitulatif des boutons et actions

| Page | Bouton | Action |
|------|--------|--------|
| **Toutes** | Logo Smart Campus | Retour à la présentation |
| **Toutes** | Bouton Alertes 🔔 | Accès au centre d'alertes |
| **Alertes** | Filtrer | Appliquer les filtres |
| **Alertes** | ↻ | Réinitialiser les filtres |
| **Gestion salles** | Nouvelle Salle | Ouvrir le formulaire d'ajout |
| **Gestion salles** | Voir détails | Ouvrir la fiche salle |
| **Détail salle** | Demander l'installation | Créer une demande d'installation |
| **Détail salle** | Demander la désinstallation | Créer une demande de désinstallation |
| **Détail salle** | Annuler la demande | Annuler la demande en cours |
| **Détail salle** | Modifier la salle | Ouvrir le formulaire de modification |
| **Détail salle** | Supprimer la salle | Supprimer définitivement |
| **Gestion SA** | Ajouter au stock | Ouvrir le formulaire d'ajout |
| **Gestion SA** | Tous/Installés/Stock/Interventions | Filtrer par état |
| **Détail SA** | Enregistrer | Sauvegarder le nom |
| **Demandes** | Carte KPI | Filtrer par type |
| **Demandes** | Bouton SA | Ouvrir la fiche SA |
| **Demandes** | Confirmer | Archiver la demande |
| **Historique** | Analyser les données | Générer les graphiques |
| **Historique** | Reset (par graphique) | Réinitialiser le zoom |

---

## Liste des captures d'écran recommandées

Pour compléter ce guide, il est recommandé d'ajouter les captures suivantes :

1. ☐ Page de connexion
2. ☐ Barre de navigation (connecté et non connecté)
3. ☐ Page de présentation
4. ☐ Page Données en temps réel avec sélecteurs
5. ☐ Cartes des indicateurs (différents statuts)
6. ☐ Centre d'alertes - en-tête avec KPIs
7. ☐ Centre d'alertes - grille d'alertes
8. ☐ Page contact
9. ☐ Tableau de bord CM
10. ☐ Gestion des salles - liste
11. ☐ Gestion des salles - formulaire d'ajout
12. ☐ Détails d'une salle
13. ☐ Historique - graphiques
14. ☐ Tableau de bord Technicien
15. ☐ Gestion des SA - liste
16. ☐ Gestion des SA - formulaire d'ajout
17. ☐ Gestion des SA - menu d'actions
18. ☐ Détails d'un SA
19. ☐ Consultation des demandes
20. ☐ Documentation SA
21. ☐ Page Mon compte

**Emplacement suggéré pour les captures** : `public/docs/screenshots/`

**Format de nommage** : `XX_nom_de_la_page.png` (ex: `01_page_connexion.png`)

---

*Document généré pour Smart Campus - Janvier 2026*
