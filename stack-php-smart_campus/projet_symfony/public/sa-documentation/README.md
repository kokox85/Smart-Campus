
# Guide d'Installation et de Déploiement - Système ESP32 (Eduroam/NTP)

Ce document technique détaille la procédure complète pour configurer l'environnement de développement, assembler le matériel (capteurs et antenne) et déployer le firmware sur le microcontrôleur ESP32 connecté au réseau universitaire Eduroam.

---

## Table des Matières
1. [Prérequis Matériels](#1-prérequis-matériels)
2. [Installation des Pilotes & Logiciels](#2-installation-des-pilotes--logiciels)
3. [Configuration du Projet](#3-configuration-du-projet)
4. [Câblage du Système](#4-câblage-du-système)
    - [Écran OLED (Affichage)](#41-écran-oled-i2c)
    - [Capteur DHT22 (Température/Humidité)](#42-capteur-dht22)
    - [Capteur SGP30 (Qualité de l'Air)](#43-capteur-sgp30)
5. [Connectivité Wi-Fi (Eduroam)](#5-connectivité-wi-fi-eduroam)
    - [Installation Antenne](#51-installation-de-lantenne-externe)
    - [Configuration Code](#52-configuration-des-identifiants-et-ntp)
6. [Compilation et Téléversement](#6-compilation-et-téléversement)
7. [Dépannage (FAQ)](#7-dépannage)

---

## 1. Prérequis Matériels

Avant de commencer, assurez-vous de disposer des éléments suivants :
* **Microcontrôleur :** ESP32 (Modèle avec connecteur u.FL pour antenne recommandé).
* **Antenne Wi-Fi :** Antenne externe avec connecteur IPEX/u.FL.
* **Câble :** USB-C ou Micro-USB (doit supporter le transfert de données).
* **Capteurs :** DHT22 (Température/Humidité), SGP30 (Qualité d'air).
* **Affichage :** Écran OLED SSD1306 (I2C).
* **Divers :** Breadboard, câbles Dupont, Résistances (10kΩ requise si DHT22 nu).

---

## 2. Installation des Pilotes & Logiciels

### Étape A : Driver USB (CP210x)
Le pont UART permet à l'ordinateur de dialoguer avec l'ESP32.
**IMPORTANT :** Si cette étape est ignorée, l'ESP32 ne sera pas détecté.

1.  Téléchargez le pilote **CP210x Universal Windows Driver** : [Lien Officiel Silicon Labs](https://www.silabs.com/software-and-tools/usb-to-uart-bridge-vcp-drivers?tab=downloads).
2.  Décompressez l'archive `.zip`.
3.  Exécutez l'installateur `x64` (pour Windows 64-bits).
4.  **Redémarrez impérativement votre ordinateur.**

### Étape B : Visual Studio Code (IDE)
L'éditeur de code utilisé pour le projet.
1.  Téléchargez et installez VS Code : [code.visualstudio.com](https://code.visualstudio.com/).

### Étape C : Extension PlatformIO
L'environnement de gestion IoT intégré à VS Code.
1.  Ouvrez VS Code.
2.  Allez dans l'onglet **Extensions** (raccourci `Ctrl+Shift+X`).
3.  Cherchez `PlatformIO IDE` et cliquez sur **Install**.
4.  Attendez la fin de l'installation (message "PlatformIO Core Installed") et relancez VS Code.

---

## 3. Configuration du Projet

1.  Récupérez le dossier du projet (décompressez le `.zip` si nécessaire).
2.  Dans VS Code, allez dans le menu **File** > **Open Folder...**
3.  Sélectionnez le dossier contenant le fichier `platformio.ini`.
4.  Laissez PlatformIO télécharger les bibliothèques (`WiFi`, `esp_wpa2`, `Adafruit SSD1306`, etc.) automatiquement.

---

## 4. Câblage du Système

**ATTENTION :** Tous les composants doivent être alimentés en **3.3V** (Pin 3V3). L'utilisation du 5V peut endommager définitivement le SGP30 et l'ESP32.

### 4.1 Écran OLED (I2C)
L'interface visuelle du système.

| Pin OLED | ESP32 | Fonction |
| :--- | :--- | :--- |
| **GND** | GND | Masse |
| **VCC** | 3V3 | Alimentation |
| **SDA** | GPIO 8 | Données I2C |
| **SCL** | GPIO 9 | Horloge I2C |

![Schéma de branchement OLED](./images/ecran.png)

---

### 4.2 Capteur DHT22
Mesure de la température et de l'humidité relative.

| Pin DHT22 | ESP32 | Fonction |
| :--- | :--- | :--- |
| **Pin 1 (+)** | 3V3 | Alimentation |
| **Pin 2 (Out)**| GPIO 4 | Données |
| **Pin 4 (-)** | GND | Masse |

> *Note : Si vous utilisez un DHT22 nu (4 broches), ajoutez une résistance de 10kΩ entre le Pin 1 et le Pin 2.*

![Schéma de branchement DHT](./images/dht.png)

---

### 4.3 Capteur SGP30
Analyse de la qualité de l'air (CO2 et COV). Ce capteur partage le bus I2C avec l'écran.

| Pin SGP30 | ESP32 | Fonction |
| :--- | :--- | :--- |
| **GND** | GND | Masse |
| **VCC** | 3V3 | Alimentation |
| **SDA** | GPIO 8 | Données (Commun avec OLED) |
| **SCL** | GPIO 9 | Horloge (Commun avec OLED) |

> **Configuration Bus I2C :** Le SGP30 et l'OLED sont branchés **en parallèle** sur les mêmes broches (8 et 9).

![Schéma de branchement SGP30](./images/sgp30.png)

---

## 5. Connectivité Wi-Fi (Eduroam)

Ce projet est configuré pour se connecter au réseau sécurisé **Eduroam** (WPA2 Enterprise) et synchroniser l'heure via NTP.

### 5.1 Installation de l'Antenne Externe
Pour assurer une connexion stable, l'antenne externe est indispensable.

1.  Repérez le petit connecteur rond doré (**u.FL/IPEX**) sur la carte ESP32.
2.  Alignez la tête du câble de l'antenne bien à plat au-dessus du connecteur.
3.  Pressez fermement à la verticale jusqu'à entendre un "clic". Le connecteur doit pouvoir pivoter mais ne pas se détacher.

> **ATTENTION :** Ne mettez jamais l'ESP32 sous tension avec le code Wi-Fi activé si l'antenne n'est pas branchée. Cela risque d'endommager le circuit radio de la puce.

### 5.2 Configuration des Identifiants et NTP
Vous devez renseigner vos identifiants universitaires dans le code.

1.  Ouvrez le fichier principal du projet (ex: `src/main.cpp`).
2.  Mettez à jour les variables suivantes avec vos informations :

```cpp
// --- Configuration WiFi eduroam ---
const char* ssid = "eduroam";
const char* username = "votre_login";   // Ex: splault
const char* password = "votre_mdp";     // Ex: Ficelle.#36180.#

// --- Configuration NTP (Heure) ---
const char* ntpServer = "pool.ntp.org";
// Fuseau horaire en secondes (3600 = GMT+1 pour la France en hiver)
const long gmtOffset_sec = 3600;
// Décalage heure d'été (mettre 3600 en été, 0 en hiver)
const int daylightOffset_sec = 0;
````

3.  Sauvegardez le fichier (`Ctrl+S`).

-----

## 6\. Compilation et Téléversement

Les contrôles se situent dans la barre d'état bleue en bas de la fenêtre VS Code :

1.  Branchez l'ESP32 en USB.
2.  Cliquez sur **Build** (✓) pour vérifier le code.
3.  Cliquez sur **Upload** (→) pour envoyer le programme.
4.  Cliquez sur **Serial Monitor** (🔌) pour voir les mesures et les logs de connexion en direct.

**Séquence de démarrage attendue dans le terminal :**

````bash
--- Connexion WiFi eduroam ---
SSID: eduroam
...
WiFi connecte!
IP: 192.168.x.x
--- Synchronisation NTP ---
Recuperation de l'heure...
Heure NTP: JJ/MM/AAAA HH:MM:SS
````
-----

## 7\. Dépannage

| Problème | Solution probable |
| :--- | :--- |
| **Bloqué sur "Connexion en cours..."** | 1. Vérifiez vos identifiants (Attention aux majuscules).<br>2. Vérifiez que l'antenne est bien clipsée.<br>3. Vérifiez que le SSID est bien "eduroam". |
| **Erreur "NTP" / Heure non reçue** | Le Wi-Fi est connecté mais l'accès internet est bloqué par le pare-feu de l'université pour cet appareil. |
| **Upload Failed / Port introuvable** | Fermez le moniteur série (poubelle du terminal) avant de téléverser. Vérifiez le câble USB. Réinstallez le driver CP210x. |
| **Écran noir / SGP30 invisible** | Vérifiez les branchements SDA/SCL sur les pins 8 et 9. Vérifiez que VCC est bien sur 3V3. |
| **Valeurs DHT à "NaN"** | Capteur mal branché. Vérifiez la résistance de pull-up de 10kΩ entre le Pin 1 et 2. |

