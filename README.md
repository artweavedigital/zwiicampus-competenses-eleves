# Module Compétences pour ZwiiCampus

Module installable permettant de :
- créer des référentiels, blocs, compétences et items ;
- associer un ou plusieurs référentiels à un espace de formation ;
- sélectionner les items réellement travaillés ;
- lier des ressources/pages à des items avec seuil et mode de validation ;
- suivre la progression apprenant ;
- enregistrer des validations manuelles côté enseignant.

## Installation

1. Déposez l’archive ZIP dans **Modules > Ajouter**.
2. Ajoutez ensuite une page utilisant le module **Compétences**.
3. Ouvrez la page puis cliquez sur **Configurer le module**.

## Stockage

Les données globales sont enregistrées dans :
`site/data/competences/`

Fichiers créés :
- `referentiels.json`
- `assignments.json`
- `validations.json`
- `settings.json`

## Parcours conseillé

1. Créer un référentiel.
2. Ajouter les blocs.
3. Ajouter les compétences.
4. Ajouter les items.
5. Associer le référentiel à l’espace courant.
6. Sélectionner les items utiles dans cet espace.
7. Lier les ressources/pages aux items.
8. Utiliser la validation manuelle pour compléter le suivi.

## Limites de cette version

Cette version ne s’accroche pas encore automatiquement aux modules Quiz/Devoir natifs de ZwiiCampus. Le mode « automatique » sert aujourd’hui de paramètre de liaison pour préparer cette évolution, mais la validation effective reste manuelle dans l’interface du module.
