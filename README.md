# 🏫 Système de Gestion d'École Primaire

Un système complet de gestion scolaire pour écoles primaires congolaises, offrant une interface moderne et sécurisée pour administrer élèves, enseignants, paiements et affectations.

## 📋 Table des Matières

- [Fonctionnalités](#fonctionnalités)
- [Technologies Utilisées](#technologies-utilisées)
- [Prérequis](#prérequis)
- [Installation](#installation)
- [Configuration](#configuration)
- [Utilisation](#utilisation)
- [Structure de la Base de Données](#structure-de-la-base-de-données)
- [Fonctionnalités Détaillées](#fonctionnalités-détaillées)
- [Sécurité](#sécurité)
- [Thèmes](#thèmes)
- [Dépannage](#dépannage)
- [Contribuer](#contribuer)
- [Licence](#licence)

## ✨ Fonctionnalités

### 👨‍🎓 Gestion des Élèves
- ✅ Inscription d'élèves par classe
- ✅ Suivi des statuts de paiement
- ✅ Historique des paiements
- ✅ Modification et suppression d'élèves

### 👨‍🏫 Gestion des Enseignants
- ✅ Ajout et gestion des enseignants
- ✅ Affectation exclusive (1 enseignant = 1 classe)
- ✅ Modification des salaires
- ✅ Système de rémunérations mensuelles (12 mois)
- ✅ Gestion des blâmes et sanctions

### 💰 Gestion Financière
- ✅ Enregistrement des paiements élèves
- ✅ Suivi des rémunérations mensuelles enseignants
- ✅ Historiques détaillés
- ✅ Calculs automatiques des montants

### 🔐 Sécurité et Accessibilité
- ✅ Authentification administrateur sécurisée
- ✅ Interface responsive et moderne
- ✅ Mode sombre/clair
- ✅ Protection CSRF et injections SQL

## 🛠 Technologies Utilisées

- **Backend**: PHP 7+ avec PDO
- **Base de Données**: MySQL/MariaDB
- **Frontend**: HTML5, CSS3, JavaScript
- **Framework CSS**: Bootstrap 5
- **Icônes**: Font Awesome 6
- **Serveur**: Apache/XAMPP

## 📋 Prérequis

- XAMPP (Apache + MySQL + PHP)
- Navigateur web moderne
- Connexion internet (pour les CDN Bootstrap/FontAwesome)

## 🚀 Installation

### 1. Cloner/Déplacer le Projet
```bash
# Placez le dossier ecoleGestion dans
C:\xampp\htdocs\
```

### 2. Démarrer XAMPP
- Lancez XAMPP Control Panel
- Démarrez Apache et MySQL

### 3. Créer la Base de Données
```bash
# Via phpMyAdmin (http://localhost/phpmyadmin)
# Ou via ligne de commande MySQL
mysql -u root < database.sql
```

### 4. Configurer la Connexion
- Vérifiez `db.php` pour la configuration de la base de données
- Par défaut : host=localhost, user=root, password='', db=ecole_gestion

### 5. Accéder au Système
```
http://localhost/ecoleGestion/
```

## ⚙️ Configuration

### Base de Données
Le fichier `database.sql` contient :
- Tables pour classes, élèves, enseignants
- Tables de relation (affectations, paiements, salaires)
- Données d'exemple et contraintes d'intégrité

### Compte Administrateur par Défaut
- **Utilisateur**: admin
- **Mot de passe**: password

⚠️ **Important**: Changez le mot de passe après la première connexion !

## 📖 Utilisation

### 1. Connexion Administrateur
- Accédez à `admin.php`
- Utilisez les identifiants par défaut

### 2. Panneau d'Administration
Le tableau de bord offre 9 actions principales :

#### 👨‍🎓 Gestion Élèves
- **Ajouter Élève**: Inscription avec classe et informations personnelles
- **Enregistrer Paiement**: Suivi financier des élèves
- **Voir Élèves**: Liste par classe avec statuts et montants totaux

#### 👨‍🏫 Gestion Enseignants
- **Ajouter Enseignant**: Création de profil avec salaire
- **Affecter Enseignant**: Attribution exclusive à une classe
- **Modifier Salaire**: Mise à jour des rémunérations
- **Ajouter Blâme**: Système de sanctions
- **Voir Enseignants**: Liste complète avec affectations et blâmes

#### 💰 Rémunérations Mensuelles
- **Gestion sur 12 mois**: Suivi annuel des paiements enseignants
- **Historique détaillé**: Visualisation des paiements par mois/année
- **Calcul automatique**: Utilise le salaire enregistré

### 3. Thèmes
- Bouton toggle en haut à droite pour basculer sombre/clair
- Préférence sauvegardée automatiquement

## 🗄️ Structure de la Base de Données

```sql
ecole_gestion/
├── classes/           # Classes (CP1, CP2, CE1, etc.)
├── students/          # Élèves avec classe et statut paiement
├── teachers/          # Enseignants avec salaire
├── teacher_assignments/ # Affectations (1-1 exclusive)
├── payments/          # Paiements des élèves
├── teacher_salaries/  # Rémunérations mensuelles enseignants
├── blames/            # Système de sanctions
└── admin/             # Authentification administrateur
```

### Contraintes Importantes
- **Affectations**: UNIQUE(teacher_id, class_id) - relation exclusive
- **Salaires**: UNIQUE(teacher_id, month, year) - un paiement par mois
- **Clés étrangères**: CASCADE DELETE pour maintenir l'intégrité

## 🔍 Fonctionnalités Détaillées

### Gestion des Élèves
- **Inscription**: Formulaire avec validation des données
- **Paiements**: Historique complet avec montants et dates
- **Statuts**: Paid/Pending/Overdue avec badges colorés
- **Suppression**: Avec confirmation pour éviter les erreurs

### Gestion des Enseignants
- **Affectation Exclusive**: Un enseignant = une classe maximum
- **Rémunérations**: Système mensuel sur 12 mois
- **Blâmes**: Historique des sanctions avec sévérité
- **Salaires**: Modification avec historique

### Sécurité
- **Sessions PHP**: Protection contre les accès non autorisés
- **Prepared Statements**: Prévention des injections SQL
- **Validation**: Côté client et serveur
- **CSRF Protection**: Tokens de sécurité

## 🎨 Thèmes

### Mode Clair (par défaut)
- Fond blanc-bleu dégradé
- Cartes avec transparence
- Texte sombre pour contraste optimal

### Mode Sombre
- Fond gris foncé
- Cartes sombres avec bordures
- Texte clair pour lisibilité
- Accents rouges pour les actions importantes

## 🔧 Dépannage

### Erreur de Connexion Base de Données
```php
// Vérifiez db.php
$host = 'localhost';
$user = 'root';
$pass = '';
$dbname = 'ecole_gestion';
```

### Problème de Syntaxe PHP
```bash
php -l admin_dashboard.php
```

### Erreur d'Affectation
- Vérifiez que l'enseignant n'est pas déjà affecté
- Vérifiez que la classe n'est pas déjà occupée

### Problème de Thème
- Vérifiez localStorage : `localStorage.getItem('theme')`
- Bouton toggle en haut à droite de chaque page

## 🤝 Contribuer

1. Fork le projet
2. Créer une branche feature (`git checkout -b feature/AmazingFeature`)
3. Commit vos changements (`git commit -m 'Add some AmazingFeature'`)
4. Push vers la branche (`git push origin feature/AmazingFeature`)
5. Ouvrir une Pull Request

## 📄 Licence

Ce projet est sous licence MIT - voir le fichier [LICENSE](LICENSE) pour plus de détails.

## 👥 Auteur

Développé par Precieux Muhindo Batsibuhe] - passionné de développement web et d'éducation.

## 📞 Support

Pour toute question ou problème :
1. Vérifiez la section [Dépannage](#dépannage)
2. Consultez les logs d'erreur PHP
3. Vérifiez la configuration XAMPP

---

**🎓 Système conçu pour faciliter la gestion administrative des écoles primaires tout en maintenant les standards de sécurité et de qualité.**</content>
<parameter name="filePath">c:\xampp\htdocs\ecoleGestion\README.md