# Modèle Logique des Données

## Entité Employe
**Table : employes**
- **Matricule_Employe** (Clé primaire) - String
- Nom_Employe - String
- Prenom_Employe - String  
- Numero_Employe - String
- Sigle_Employe - String

## Entité Absence
**Table : absences**
- **ID_Absence_Absence** (Clé primaire) - String
- Matricule_Absence - String
- Type_Absence_Absence - String
- Date_Debut_Absence - Date
- Date_Fin_Absence - Date
- **#Matricule_Employe** (Clé étrangère vers employes.Matricule_Employe) - String

## Entité Mission  
**Table : missions**
- **Ordre_Mission_Mission** (Clé primaire) - String
- Matricule_Mission - String
- Code_Analytique_Mission - String
- Date_Debut_Mission - Date
- Date_Fin_Mission - Date
- Code_Geographique_Mission - String
- **#Matricule_Employe** (Clé étrangère vers employes.Matricule_Employe) - String

## Relations
- Un **Employe** peut avoir plusieurs **Absences** (1,N)
- Un **Employe** peut avoir plusieurs **Missions** (1,N)
- Une **Absence** appartient à un seul **Employe** (N,1)
- Une **Mission** appartient à un seul **Employe** (N,1)

## Contraintes d'intégrité
- CASCADE DELETE : Si un employé est supprimé, ses absences et missions associées sont aussi supprimées
- Les clés étrangères assurent la cohérence des données entre les tables
