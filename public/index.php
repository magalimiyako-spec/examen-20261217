<?php
// public/index.php : point d'entrée unique (routes)
require __DIR__ . '/../vendor/autoload.php';
require __DIR__ . '/../app/helpers.php';
require __DIR__ . '/../app/models/categorie.php';
require __DIR__ . '/../app/models/produit.php';

Flight::set('flight.views.path', __DIR__ . '/../app/views');

Flight::register('db', 'PDO', ['sqlite:' . __DIR__ . '/../data/shop.db'], function ($pdo) {
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
});

// Accueil : bande des catégories, vignettes, nouveautés par catégorie
Flight::route('/', function () {
    $nouveautes = [];
    foreach (liste_categories() as $cat) {
        $nouveautes[] = [
            'categorie' => $cat,
            'produits'  => derniers_produits($cat['id'], 3),
        ];
    }
    page('home', ['titre' => 'Accueil', 'nouveautes' => $nouveautes]);
});

// Tous les produits
Flight::route('/produits', function () {
    page('produits', [
        'titre'     => 'Produits',
        'produits'  => tous_les_produits(),
        'active'    => null,
        'categorie' => null,
    ]);
});

// Produits d'une catégorie
Flight::route('/categorie/@id:[0-9]+', function ($id) {
    $categorie = categorie_par_id((int) $id);
    if (!$categorie) {
        Flight::notFound();
        return;
    }
    page('produits', [
        'titre'     => $categorie['nom'],
        'produits'  => produits_par_categorie((int) $id),
        'active'    => (int) $id,
        'categorie' => $categorie,
    ]);
});

// Fiche produit
Flight::route('/produit/@id:[0-9]+', function ($id) {
    $produit = fiche_produit((int) $id);
    if (!$produit) {
        Flight::notFound();
        return;
    }
    $autres = produits_similaires((int) $id, (int) $produit['categorie_id'], 3);
    page('fiche', ['titre' => $produit['nom'], 'produit' => $produit, 'autres' => $autres]);
});

// Page 404
Flight::map('notFound', function () {
    http_response_code(404);
    page('404', ['titre' => 'Page introuvable']);
});

Flight::start();
