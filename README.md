# Pre-requisites

- Docker
- Docker Compose
- PHP 8+
- Composer

# Starter Kit

## Install dependencies
    
```bash
composer install
```

## Run the application

```bash
./vendor/bin/sail up -d
```

## Run the migrations
```bash
./vendor/bin/sail artisan migrate
```

Now you can access the application at [http://localhost](http://localhost)


# Implémentation du test technique

## Enrichissement du backend

- **Authentification** : l'API utilise Sanctum (`/api/sanctum/register`, `/api/sanctum/login`, `/api/sanctum/me`, `/api/sanctum/logout`) pour générer des tokens Bearer.
- **Gestion des produits** : un administrateur peut lister, créer, modifier et supprimer les produits via `/api/products`. Les validations (`StoreProductRequest`, `UpdateProductRequest`) assurent que les champs sont complets et que la structure des prix reste cohérente.
- **Gestion des commandes** : les utilisateurs authentifiés peuvent passer des commandes via `/api/orders`. Chaque commande conserve son total HT/TTC, les lignes (`order_items`) sont persistées et la quantité du produit est décrémentée automatiquement.
- **Notification de statut** : lorsqu’un statut change (`/api/orders/{order}/status`), le `NotificationService` relaie le changement vers l’utilisateur en fonction de son canal préféré (email par défaut, placeholder SMS). Les mails sont construits avec `OrderStatusChanged` et affichent le récapitulatif.
- **Rapport quotidien** : le command `php artisan orders:daily-report` regroupe les commandes du jour, calcule les totaux (HT/TTC) puis envoie un mail `DailyOrdersSummary` aux administrateurs avec un CSV joint. La commande est également schedulée à `09:00` dans `App\Console\Kernel`.
- **Seeding initial** : `CreateProductsSeeder` importe la liste disponible dans `storage/app/private/products.json` pour peupler les produits de base. `CreateAdminSeeder` crée un administrateur par défaut (`admin@heygame.local`, `password`).

## Configuration des emails

- Préférez un outil comme Mailpit en configurant `MAIL_MAILER=smtp` et les ports `MAIL_HOST=127.0.0.1` / `MAIL_PORT=1025` (ou adaptez suivant votre stack). Les mails générés par `DailyOrdersSummary` et `OrderStatusChanged` peuvent être visualisés dans Mailpit.
- Les templates Blade se trouvent dans `resources/views/emails` et peuvent être adaptés pour enrichir les contenus envoyés.

## Exécution des tests

- Installez les dépendances PHP (si le cache system ne peut pas écrire, redirigez-le vers `/tmp` pour contourner l’erreur `Could not resolve host` ou `Could not create cache directory`) :

  ```bash
  cd /Users/vevy/Documents/BIG DEV COMPANY/heygame
  COMPOSER_CACHE_DIR=/tmp/composer-cache composer install
  ```

- Une fois les dépendances en place, lancez le jeu de tests en ciblant `ProductOrderTest` :

  ```bash
  ./vendor/bin/phpunit tests/Feature/ProductOrderTest.php
  ```

  Ce test vérifie la gestion des produits, la création de commandes (avec notification) et l’envoi du rapport quotidien. Il utilise `RefreshDatabase` pour repartir d’une base propre.

## Points d’attention

- Pour jouer avec l’API, importez `heygame.postman_collection.json` dans Postman et définissez les variables `base_url` et `bearer_token`.
- Les commandes H/T se basent sur les prix statiques (pas de calcul en temps réel, la logique reste simple) et chaque produit conserve une `quantity` du stock disponible.
- La commande `orders:daily-report` peut également être déclenchée via un cron si vous ne souhaitez pas activer le scheduler Laravel.

# Files

Product list is available in `storage/app/private/products.json` file.
