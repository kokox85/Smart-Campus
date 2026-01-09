# Configuration des Seuils Environnementaux - User Story

## 📋 Objectif

Permettre au Chargé de Mission (CM) de personnaliser les seuils idéaux (min/max) affichés sur le graphique (barre de progression) des indicateurs environnementaux (Température, Humidité, CO₂) pour toutes les salles de manière globale.

## ✅ Fonctionnalités Implémentées

### 1. **Entity SeuilsSalle** (`src/Entity/SeuilsSalle.php`)
- Stockage des seuils personnalisés globaux (appliqués à toutes les salles)
- Contraintes de validation :
  - Valeurs obligatoires pour tous les champs
  - Min doit être inférieur à Max
  - Plafonds techniques respectés (Température 0-40°C, Humidité 0-100%, CO₂ 0-5000 ppm)
- Méthodes de calcul automatique des seuils critiques :
  - Température : ±2°C
  - Humidité : ±5%
  - CO₂ : +500 ppm

### 2. **Controller ConfigurationSeuilsController** (`src/Controller/ConfigurationSeuilsController.php`)
- `index()` : Affiche le formulaire de configuration avec valeurs par défaut
- `save()` : Enregistre les seuils globaux avec validation côté serveur
- `previsualiser()` : Calcule en temps réel les zones (Optimal, Alerte, Critique)
- **Sécurité** : Accès réservé au rôle `ROLE_CM`

### 3. **Template de Configuration** (`templates/configuration_seuils/index.html.twig`)
- **Formulaire** (gauche) :
  - Saisie des valeurs Min/Max pour Température, Humidité, CO₂
  - Validation en temps réel
  - Affichage des erreurs
- **Prévisualisation** (droite) :
  - Affichage dynamique des zones calculées
  - Codage couleur (Vert/Orange/Rouge)
  - Mise à jour automatique lors de la saisie
- **Design moderne** :
  - Interface responsive
  - Animations fluides
  - Messages flash pour les confirmations/erreurs

### 4. **Modification du DonneesSalleController**
- Intégration du `SeuilsSalleRepository`
- Méthode `calculerPourcentageEtStatut()` modifiée pour :
  - Utiliser les seuils personnalisés globaux s'ils existent
  - Sinon, utiliser les valeurs par défaut (logique saisonnière pour la température)
- Appliqué aux routes :
  - `/donnees` (page principale)
  - `/donnees-embed` (widget embarqué)

### 5. **Bouton d'accès dans Données Salle**
- Bouton "Configurer les Seuils" visible uniquement pour les CM
- Lien direct vers la page de configuration globale

### 6. **Migration Base de Données**
- Table `seuils_salle` créée sans relation avec la table `salle`
- Configuration globale unique pour toutes les salles
- 6 colonnes pour les seuils optimaux (température min/max, humidité min/max, CO₂ min/max)

---

## 🎯 Règles de Gestion Respectées

### ✅ Droits d'Accès
- Seul le rôle `ROLE_CM` peut accéder et modifier les seuils
- Contrôle via `$this->denyAccessUnlessGranted('ROLE_CM')`

### ✅ Saisie Obligatoire
- Attribut `required` sur tous les champs
- Validation Symfony avec `@Assert\NotNull`

### ✅ Cohérence des Seuils
- Validation JavaScript en temps réel
- Validation Symfony avec `@Assert\GreaterThan(propertyPath: "...Min")`
- Messages d'erreur explicites

### ✅ Plafonds Techniques
- Température : 0-40°C (`@Assert\Range(min: 0, max: 40)`)
- Humidité : 0-100% (`@Assert\Range(min: 0, max: 100)`)
- CO₂ : 0-5000 ppm (`@Assert\Range(min: 0, max: 5000)`)

### ✅ Application Immédiate
- Enregistrement en base de données
- Calcul automatique des seuils critiques
- Affichage instantané sur toutes les pages "Données de la salle"
- Configuration unique appliquée à toutes les salles

---

## 📐 Calcul Automatique des Zones

### Température
- **Zone Optimale** : Valeurs saisies (ex: 17-22°C)
- **Zone Alerte** : ±2°C autour de l'optimal (ex: 15-17°C et 22-24°C)
- **Zone Critique** : < Min-2°C ou > Max+2°C (ex: <15°C ou >24°C)

### Humidité
- **Zone Optimale** : Valeurs saisies (ex: 40-60%)
- **Zone Alerte** : ±5% autour de l'optimal (ex: 35-40% et 60-65%)
- **Zone Critique** : < Min-5% ou > Max+5% (ex: <35% ou >65%)

### CO₂
- **Zone Optimale** : Valeurs saisies (ex: 400-1000 ppm)
- **Zone Alerte** : Entre Max et Max+500 (ex: 1000-1500 ppm)
- **Zone Critique** : > Max+500 (ex: >1500 ppm)

---

## 🚀 Utilisation

### Pour le Chargé de Mission :

1. **Accéder à la configuration** :
   - Aller sur "Données de la salle"
   - Sélectionner une salle
   - Cliquer sur "⚙️ Configurer les Seuils"

2. **Modifier les seuils** :
   - Saisir les valeurs Min/Max souhaitées
   - Observer la prévisualisation en temps réel
   - Cliquer sur "💾 Enregistrer les Seuils"

3. **Vérification** :
   - Retour automatique à la page "Données de la salle"
   - Les nouvelles barres de progression utilisent les seuils personnalisés

### Routes disponibles :
- `/configuration-seuils/{salleId}` : Formulaire de configuration
- `/configuration-seuils/{salleId}/enregistrer` : Enregistrement (POST)
- `/configuration-seuils/{salleId}/previsualiser` : Prévisualisation en temps réel (POST)

---

## 🧪 Cas de Test

### ✅ Cas Valides

**Test 1 : Modification standard**
- Saisir Température Min=19.0, Max=22.5
- Résultat : Enregistré ✅, Zones calculées (Critique: <17°C et >24.5°C)

**Test 2 : Valeurs par défaut**
- Première ouverture sans seuils personnalisés
- Résultat : Formulaire pré-rempli avec valeurs par défaut ✅

### ❌ Cas Invalides

**Test 3 : Incohérence Min/Max**
- Saisir CO₂ Min=1200, Max=800
- Résultat : Erreur "Le CO₂ maximal doit être supérieur au minimal" ❌

**Test 4 : Champ vide**
- Laisser Humidité Max vide
- Résultat : Erreur "L'humidité maximale optimale est obligatoire" ❌

**Test 5 : Hors limites**
- Saisir Température Max=50°C
- Résultat : Erreur "La température doit être entre 0°C et 40°C" ❌

**Test 6 : Accès non autorisé**
- Se connecter avec ROLE_TECHNICIEN
- Résultat : Accès refusé (403 Forbidden) ❌

---

## 📁 Fichiers Créés/Modifiés

### Nouveaux fichiers :
- `src/Entity/SeuilsSalle.php`
- `src/Repository/SeuilsSalleRepository.php`
- `src/Controller/ConfigurationSeuilsController.php`
- `templates/configuration_seuils/index.html.twig`
- `migrations/Version20260107175423.php`

### Fichiers modifiés :
- `src/Controller/DonneesSalleController.php`
- `templates/donnees_salle/index.html.twig`

---

## 🔒 Sécurité

- Contrôle d'accès par rôle (`ROLE_CM` uniquement)
- Validation côté client (JavaScript)
- Validation côté serveur (Symfony Validator)
- Protection CSRF (formulaires Symfony)
- Sanitisation des entrées utilisateur

---

## 📊 Base de Données

### Table `seuils_salle`
```sql
CREATE TABLE seuils_salle (
    id INT AUTO_INCREMENT PRIMARY KEY,
    salle_id INT NOT NULL UNIQUE,
    temperature_optimale_min DOUBLE NOT NULL,
    temperature_optimale_max DOUBLE NOT NULL,
    humidite_optimale_min DOUBLE NOT NULL,
    humidite_optimale_max DOUBLE NOT NULL,
    co2_optimal_min INT NOT NULL,
    co2_optimal_max INT NOT NULL,
    FOREIGN KEY (salle_id) REFERENCES salle(id)
);
```

---

## ✨ Points Forts

1. **Calcul automatique** : Les zones Alerte et Critique sont calculées automatiquement
2. **Prévisualisation en temps réel** : Le CM voit immédiatement l'impact de ses modifications
3. **Validation complète** : Côté client ET serveur pour garantir l'intégrité des données
4. **Rétrocompatibilité** : Les salles sans seuils personnalisés utilisent les valeurs par défaut
5. **Design moderne** : Interface intuitive et professionnelle
6. **Sécurité robuste** : Contrôle d'accès strict par rôle

---

## 🎨 Captures d'Écran (Référence Maquette)

La maquette fournie a été fidèlement respectée :
- **Gauche** : Formulaire "Seuils Optimaux (Zone Verte)"
- **Droite** : "Prévisualisation des Zones" avec codage couleur
- **Bas du formulaire** : Bouton "Enregistrer les Seuils"
- **Légende** : Zone Verte (Optimal) / Zone Orange (Alerte) / Zone Rouge (Critique)

---

**User Story complétée avec succès ! ✅**
