# Préparation aux données commerciales réelles

## Portée et méthode

Audit effectué en lecture seule sur le dépôt et la base locale configurée. Les agrégats ont été lus dans une transaction PostgreSQL en lecture seule; aucune coordonnée, identité de compte ou donnée de contact n'est reproduite ici. Aucune ligne de la base locale de l'application n'a été créée, modifiée ou supprimée pendant l'audit; les tests utilisent leur base de test isolée.

Les seeders, factories, modèles, validateurs, contrôleurs publics et de modération, vues, traductions, règles d'import et tests concernés ont été examinés. Une ligne en base, un statut actif ou `is_demo=false` ne prouvent pas à eux seuls qu'une annonce est commercialement réelle et vérifiée.

## Inventaire de la base observée

| Type | Démo identifiée | Réelle vérifiée | À confirmer |
|---|---:|---:|---:|
| Vendeurs | 4 | 0 | 0 autre vendeur en base |
| Boutiques | 5 | 0 | 1 boutique démo supplémentaire, absente des quatre boutiques créées par les seeders actuels |
| Produits | 16 | 0 | 0 produit non-démo observé |
| Services | 2, rattachés à des boutiques démo | 0 | 0 service non-démo observé |
| Comptes utilisateurs | 7 comptes correspondant aux comptes des seeders locaux (sur 9) | 0 compte commercial vérifié | 2 comptes clients hors liste des seeders |

Un compte de test créé par `DatabaseSeeder` n'a pas de rôle attribué. Les deux autres comptes hors seeders ont le rôle client; leur origine ne peut pas être déterminée par les fichiers du projet. Les identifiants et coordonnées ne sont pas inclus dans ce rapport.

La boutique démo supplémentaire est marquée `is_demo=true`, rattachée à un vendeur démo, et ne possède ni produit ni service associé. Aucun motif ne permet de la supprimer ni d'en changer le statut automatiquement; elle est conservée.

Les produits démo examinés ont un prix et un stock positifs, mais ces valeurs sont fictives et ne constituent pas une preuve de prix ou de stock commercial. Aucun compte, vendeur, magasin, produit ou service réel vérifié n'a été confirmé dans cette base locale.

## Références et risque de suppression

- Commandes, éléments de commande, paiements, snapshots financiers, remboursements, règlements vendeur/livreur et écritures d'audit financier : **0**.
- Importations catalogue : **0**.
- Réservations de service : **0**.
- Les produits démo ont **2 éléments de panier persistants**, **1 favori produit** et **1 boutique démo favorite**. Les données démo ne doivent donc pas être supprimées sans décision et traitement des références.
- La boutique supplémentaire n'a pas de produit, service, commande, import ou favori associé.

Aucune donnée n'a été supprimée ou désactivée.

## Origine et usage des données

- `VendorDemoSeeder` et `MarketplaceDemoSeeder` s'exécutent seulement en `local` et `testing`. Ils créent des vendeurs, boutiques, produits et services fictifs, avec des prix, stocks, contacts et adresses d'exemple.
- `DatabaseSeeder` crée aussi un compte utilisateur de test en environnement local/de test.
- Les factories Faker sont des outils de test et ne constituent pas des sources de données commerciales.
- Aucun fichier JSON source de catalogue commercial n'a été trouvé dans les chemins examinés; les fichiers JSON pertinents sont des traductions.
- Les quatre boutiques décrites par les seeders correspondent au test `MarketplaceDemoSeederTest`; la base locale contient une cinquième boutique marquée démo, d'origine non établie.

## Présence des avertissements de démonstration

- L'avertissement « Environnement de test local : les boutiques, contacts, prix et stocks sont des exemples. » est rendu par `resources/views/components/public-navigation.blade.php` seulement en environnements `local` et `testing`. Ses traductions anglaise et française se trouvent dans `resources/lang/en.json` et `resources/lang/fr.json`.
- Le test `MarketplaceDemoSeederTest` vérifie la présence de l'avertissement en français.
- L'accueil peut également afficher « Demo catalog. » et des cartes signalées « Demo »/« Sample » lorsque le catalogue de démonstration est utilisé. Les boutons d'achat des produits démo sont désactivés.
- L'avertissement n'a pas été retiré : il reste nécessaire tant que des données fictives peuvent être affichées dans un environnement local/de test. Les seeders sont gardés hors production.

## Inscription, collecte et modération des vendeurs

- Le formulaire d'inscription collecte le nom et les coordonnées du commerçant, ainsi que les informations de la première boutique : nom, catégorie commerciale active, description, coordonnées, ville, province, commune et quartier. Avenue, numéro de parcelle, repère et paire latitude/longitude sont facultatifs.
- Les pièces justificatives sont facultatives : photo de façade et logo publics; documents d'identité et commerciaux stockés sur un disque privé. Les types acceptés sont limités et la taille maximale est de 5 Mo; les remplacements sont conservés avec un lien vers la version précédente.
- La soumission crée le vendeur et sa première boutique en `pending` dans une transaction. Le demandeur reste client et n'obtient pas le rôle vendeur avant l'approbation.
- Le workflow vendeur comprend `pending`, `under_review`, `needs_information`, `rejected`, `active` et `suspended`. Un candidat peut modifier et renvoyer une demande en attente d'informations ou refusée; la transition, son motif et l'auteur sont conservés dans le journal d'examen. La colonne de statut vendeur est devenue une chaîne afin de représenter ces états; les valeurs historiques sont conservées.
- Le candidat peut préparer et modifier ses produits en brouillon, uniquement pour sa propre boutique. Ils restent non publiés jusqu'aux validations de la boutique et des produits.
- L'écran de détail vendeur affiche les coordonnées, la boutique, sa localisation, l'historique et les fichiers. Le téléchargement des justificatifs privés est limité aux rôles administrateur autorisés possédant `vendors.view`.
- Les coordonnées et justificatifs fournis ne sont pas vérifiés automatiquement : la vérification humaine de l'identité, de l'adresse, des contacts et des documents reste nécessaire. La boutique doit encore être approuvée séparément.

## Produits et publication publique

- Les produits comportent nom, description, catégorie, prix, devise, image, stock, boutique et statut. Les images sont facultatives; l'unité de vente n'est pas un champ structuré.
- Les prix et stocks sont des valeurs obligatoires, mais le système n'enregistre pas de preuve distincte de leur vérification. La valeur positive n'est donc qu'une validation de cohérence, pas une validation commerciale.
- Les créations et modifications vendeur restent en brouillon. Les imports CSV, XLSX et JSON sont prévisualisés/validés et les produits importés restent en brouillon jusqu'à la modération.
- Les parcours publics excluent les vendeurs, boutiques, produits et services démo ou non actifs. Les éléments importés ne deviennent pas visibles parce qu'ils ont été importés.
- Le panier refusait déjà les quantités dépassant le stock; le formulaire public n'affiche pas de bouton d'achat pour un stock nul.
- **Corrections appliquées après restitution de l'audit :** un produit à prix nul ne passe plus le filtre d'achat; la validation vendeur exige un prix d'au moins `0.01`; l'administrateur ne peut pas publier un produit à prix nul. Les produits à stock nul restent identifiables comme épuisés, mais ne peuvent pas être ajoutés au panier.
- Une boutique démo ne peut plus être ajoutée aux favoris; les favoris démo déjà existants ne sont pas montrés dans la liste publique des favoris.

## Fichiers modifiés pour les corrections

- `app/Models/Product.php`
- `app/Http/Controllers/Vendor/ProductController.php`
- `app/Http/Controllers/Admin/ProductController.php`
- `app/Http/Controllers/Customer/FavoriteController.php`
- `app/Http/Controllers/Customer/VendorApplicationController.php`
- `app/Http/Controllers/Customer/VendorApplicationProductController.php`
- `app/Http/Controllers/Admin/VendorApplicationAttachmentController.php`
- `app/Http/Controllers/Vendor/VendorController.php`
- `database/migrations/2026_12_19_000010_create_vendor_application_review_events_table.php`
- `database/migrations/2026_12_19_000011_create_vendor_application_attachments_table.php`
- `routes/web.php`
- `resources/views/customer/vendor-application.blade.php`
- `resources/views/vendors/show.blade.php`
- `resources/lang/fr.json`
- `resources/lang/en.json`
- `tests/Feature/VendorApplicationTest.php`
- `tests/Feature/AdminCatalogModerationTest.php`
- `tests/Feature/VendorCatalogManagementTest.php`
- `tests/Feature/CatalogTest.php`
- `docs/REAL_COMMERCIAL_DATA_READINESS.md`

Le rapport ne constitue pas une attestation d'identité ou une preuve de contrôle des données. Les avertissements de démonstration, les seeders et les données locales incertaines ont été préservés.

## Tests exécutés

| Commande | Résultat |
|---|---|
| `php artisan test tests/Feature/CatalogTest.php tests/Feature/AdminCatalogModerationTest.php tests/Feature/VendorCatalogManagementTest.php` | 43 tests réussis, 276 assertions |
| `php artisan test tests/Feature/MarketplaceDemoSeederTest.php tests/Feature/CatalogImportTest.php` | 5 tests réussis, 28 assertions |
| `php artisan test tests/Feature/VendorApplicationTest.php` | 3 tests réussis, 10 assertions |

Total ciblé lors de l'audit initial : **51 tests réussis, 314 assertions**.

Vérification complémentaire après implémentation du parcours de candidature :

| Commande | Résultat |
|---|---|
| `php artisan test tests/Feature/VendorApplicationTest.php tests/Feature/VendorCatalogManagementTest.php tests/Feature/AdminCatalogModerationTest.php tests/Feature/AdminCategoryManagementTest.php tests/Feature/VendorManagementTest.php` | 46 tests réussis, 221 assertions |
| `vendor/bin/pint --test` sur les fichiers PHP concernés | Réussi |
| Décodage JSON des traductions anglaise et française | Réussi |

Les tests utilisent la base de test isolée. Pour corriger l'absence de `categories.is_store_category` sur PostgreSQL local, les migrations `000009` à `000011` en attente ont été appliquées : elles ajoutent les champs et tables d'inscription, sans modifier les lignes métier existantes.

La suite complète `php artisan test` a depuis été exécutée et s'est terminée avec un code de sortie nul, sans échec. Les tests qui dépendent de fonctionnalités API ou de vérification d'adresse électronique désactivées sont signalés comme ignorés.

## Actions humaines nécessaires avant lancement

1. Confirmer l'origine des deux comptes non créés par les seeders et de la boutique démo supplémentaire; ne pas les convertir en données réelles par défaut.
2. Recueillir des informations commerciales fournies par les vendeurs et vérifier les coordonnées, l'identité, l'adresse, les catégories et l'autorisation de publier.
3. Vérifier humainement chaque prix, devise, unité de vente, quantité disponible et image avant approbation. Le système n'enregistre pas encore de preuve dédiée de validation de prix ou de stock.
4. Faire approuver les boutiques et annonces par les rôles habilités; laisser en brouillon/attente toute information incomplète.
5. Ne supprimer ou désactiver aucune donnée démo liée à des paniers ou favoris sans traiter explicitement ces références.

**État de préparation :** prêt à recevoir des demandes de commerçants en attente de vérification, mais **pas prêt pour un lancement public avec un catalogue présenté comme commercialement vérifié**. Aucune donnée commerciale réelle vérifiée n'a été établie par cet audit.
