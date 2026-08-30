<?php

/**
 * Seed initial : reprend le contenu qui était en dur dans l'ancien index.php
 * (services, réalisations, témoignages, coordonnées) pour ne rien perdre lors
 * de la migration, et crée le premier compte admin.
 *
 * Usage :
 *   php database/seed.php [admin_username] [admin_password]
 *
 * Si aucun mot de passe n'est fourni, un mot de passe aléatoire est généré et
 * affiché une seule fois — notez-le immédiatement.
 */

declare(strict_types=1);

require __DIR__ . '/../vendor/autoload.php';

use App\Database;
use App\Repositories\AdminUserRepository;
use App\Repositories\PortfolioRepository;
use App\Repositories\ServiceRepository;
use App\Repositories\SettingRepository;
use App\Repositories\TestimonialRepository;
use Dotenv\Dotenv;

$basePath = dirname(__DIR__);
Dotenv::createImmutable($basePath)->safeLoad();

$db = Database::connection();

$force = in_array('--force', $argv, true);
$serviceCount = (int) $db->query('SELECT COUNT(*) AS c FROM services')->fetch()['c'];

if ($serviceCount > 0 && !$force) {
    fwrite(STDERR, "La base contient déjà des services. Relancez avec --force pour re-seeder quand même.\n");
    exit(1);
}

if ($force) {
    // Repartir d'une base propre plutôt que d'empiler des doublons à chaque relance.
    $db->exec('DELETE FROM portfolio_items');
    $db->exec('DELETE FROM services');
    $db->exec('DELETE FROM testimonials');
    echo "Contenu existant (services/réalisations/témoignages) vidé avant re-seed (--force).\n";
}

// --- Copie des images existantes (assets/images) vers public/uploads/portfolio ---
$sourceDir = $basePath . '/public/assets/images';
$targetDir = $basePath . '/public/uploads/portfolio';
if (!is_dir($targetDir)) {
    mkdir($targetDir, 0755, true);
}

function seedImage(string $file, string $sourceDir, string $targetDir): string
{
    $source = $sourceDir . '/' . $file;
    $target = $targetDir . '/' . $file;
    if (is_file($source) && !is_file($target)) {
        copy($source, $target);
    }

    return $file;
}

// --- Services ---
$serviceRepo = new ServiceRepository($db);
$services = [
    ['title' => 'Cuisines Sur Mesure', 'icon' => '🍴', 'image' => '14.jpeg',
        'description' => 'Création de cuisines élégantes et fonctionnelles adaptées à votre espace.'],
    ['title' => 'Portes & Fenêtres', 'icon' => '🚪', 'image' => '69.jpg',
        'description' => 'Portes intérieures ou portes extérieures, fenêtres sur mesure pour une aération parfaite.'],
    ['title' => 'Escaliers Design', 'icon' => '🪜', 'image' => 'hero2.webp',
        'description' => 'Escaliers sur mesure alliant modernité, robustesse et esthétique.'],
    ['title' => 'Meubles TV', 'icon' => '🖥', 'image' => '06.jpeg',
        'description' => 'Conception et fabrication de meubles personnalisés et sculptés adaptés à votre espace, votre style et vos besoins.'],
    ['title' => 'Chambres & Lits', 'icon' => '🛏', 'image' => '55.jpeg',
        'description' => 'Fabrication de lits, chevets, armoires et autres meubles pour chambres.'],
    ['title' => 'Aménagement de bureaux', 'icon' => '💼', 'image' => '63.jpeg',
        'description' => 'Conception de bureaux, bibliothèques et espaces professionnels fonctionnels.'],
];
foreach ($services as $i => $s) {
    $serviceRepo->create([
        'title' => $s['title'],
        'description' => $s['description'],
        'icon' => $s['icon'],
        'image' => seedImage($s['image'], $sourceDir, $targetDir),
        'sort_order' => $i,
        'active' => 1,
    ]);
}
echo count($services) . " services créés.\n";

// --- Portfolio ---
$portfolioRepo = new PortfolioRepository($db);
$portfolioItems = [
    ['cuisine', '33.jpeg', 'Cuisine Chêne Massif', 'Une cuisine élégante en chêne massif avec finitions premium et rangements optimisés.'],
    ['porte', 'hero6.webp', "Porte d'Entrée Noyer", "Porte d'entrée haut de gamme en bois de noyer, alliant sécurité et raffinement."],
    ['escalier', 'hero7.jpeg', 'Escalier hélicoïdal', 'Escalier sur mesure au design moderne avec structure solide et finitions artisanales.'],
    ['mobilier', '67.jpg', 'Bibliothèque', "Bibliothèque sur mesure conçue pour optimiser l'espace avec élégance."],
    ['mobilier', '03.jpeg', 'Table Basse', "Conception d'une table basse élégante avec finition soignée."],
    ['mobilier', '04.jpg', 'Meuble TV', "Fabrication d'un meuble TV moderne."],
    ['mobilier', '28.jpeg', 'Armoire de rangements', 'Armoire pratique offrant un grand espace de rangement.'],
    ['cuisine', '23.jpeg', 'Meuble pour cuisine', "Placard intégré pour optimiser l'espace intérieur de la cuisine."],
    ['mobilier', '65.jpeg', 'Bureau sur mesure', "Conception d'un espace de travail pratique et élégant."],
    ['mobilier', '55.jpeg', 'Lit', 'Fabrication d\'un lit robuste avec une finition durable.'],
    ['mobilier', '68.jpeg', 'Etagère Murale', 'Étagères décoratives pour rangement et organisation.'],
    ['mobilier', '31.jpeg', 'Dressing moderne', 'Dressing sur mesure pour une organisation optimale.'],
    ['mobilier', '60.png', 'Chaise', 'Chaises artisanales alliant confort et solidité.'],
    ['exterieur', '49.jpeg', 'Table à manger', 'Grande table idéale pour les repas en famille.'],
    ['porte', '69.jpg', 'Porte & Fenêtre', 'Réalisation des porte et fenêtre perfectionnées et sur mesure pour une meilleure aération.'],
    ['exterieur', '51.jpeg', 'Cuisine extérieure', 'Une cuisine extérieure avec une vue surprenante.'],
    ['mobilier', '50.jpg', 'Table sculptée', 'Une table à manger sculptée.'],
    ['mobilier', '52.png', 'Table à manger', 'Des tables à manger sculptées.'],
    ['mobilier', '56.jpg', 'Lit sculpté', 'Lit sculpté sur mesure.'],
    ['mobilier', '57.jpg', 'Lit sculpté', 'Lit sculpté en travaux.'],
    ['mobilier', '61.jpg', 'Chaise sculptée', 'Une chaise sculptée bien faite.'],
    ['mobilier', '62.jpg', 'Chaise', 'Une chaise en bois sculptée.'],
    ['escalier', '07.jpeg', 'Escalier en bois hélicoïdal', 'Un escalier bien fait.'],
    ['escalier', '08.jpeg', 'Escalier en bois', 'Un escalier en bois.'],
    ['exterieur', '10.jpg', 'Installation table & banc', 'Une terrasse extérieure avec des minis tables et bancs.'],
    ['mobilier', '11.jpg', 'Sofa sculpté', 'Un sofa bien fait.'],
    ['mobilier', '12.jpg', 'Sofa sculpté', 'Un sofa sculpté pour salon.'],
    ['mobilier', '05.png', 'Etagère de rangement', 'Une étagère de rangement sous escalier.'],
    ['mobilier', '13.jpg', 'Commode', 'Une commode de rangement.'],
    ['porte', '32.jpg', 'Porte sculptée', 'Une porte bien faite avec une sculpture idéale.'],
    ['mobilier', '64.jpg', 'Fauteuil sculpté', 'Un fauteuil bien fait.'],
    ['cuisine', '34.jpg', 'Plateau en bois', 'Plateau de service en bois.'],
    ["objet d'art", '30.jpg', 'Jeu en bois', 'Jeu de dame fait en bois.'],
    ["objet d'art", '15.jpg', "Objet d'art en bois", 'Un magnifique objet d\'art pour sublimer vos espaces.'],
    ["objet d'art", '16.jpg', "Objet d'art en bois", 'Un magnifique objet d\'art pour sublimer vos espaces.'],
    ["objet d'art", '17.jpg', "Objet d'art en bois", 'Un magnifique objet d\'art pour sublimer vos espaces.'],
    ["objet d'art", '18.jpg', "Objet d'art en bois", 'Un magnifique objet d\'art pour sublimer vos espaces.'],
    ["objet d'art", '19.jpg', "Objet d'art en bois", 'Un magnifique objet d\'art pour sublimer vos espaces.'],
    ["objet d'art", '20.jpg', "Objet d'art en bois", 'Un magnifique objet d\'art pour sublimer vos espaces.'],
    ["objet d'art", '21.jpg', "Objet d'art en bois", 'Un magnifique objet d\'art pour sublimer vos espaces.'],
    ["objet d'art", '22.jpg', "Objet d'art en bois", 'Un magnifique objet d\'art pour sublimer vos espaces.'],
    ["objet d'art", '24.jpg', "Objet d'art en bois", 'Un magnifique objet d\'art pour sublimer vos espaces.'],
    ['mobilier', '25.jpg', 'Dressing en bois', 'Un dressing bien fait et joli.'],
    ['mobilier', '26.jpg', 'Dressing', 'Un magnifique dressing.'],
];
foreach ($portfolioItems as $i => [$category, $image, $title, $description]) {
    $portfolioRepo->create([
        'category' => $category,
        'title' => $title,
        'description' => $description,
        'image' => seedImage($image, $sourceDir, $targetDir),
        'sort_order' => $i,
        'active' => 1,
    ]);
}
echo count($portfolioItems) . " réalisations créées.\n";

// --- Témoignages ---
$testimonialRepo = new TestimonialRepository($db);
$testimonials = [
    ['Farnolux', 'Client particulier', 5, '01.jpg',
        'Travail exceptionnel ! La cuisine sur mesure dépasse toutes nos attentes. Finitions impeccables.'],
    ['Freddy Junior', 'Electricien Bâtiment', 5, '02.jpg',
        'Une équipe sérieuse et professionnelle. Livraison dans les délais et résultat parfait.'],
];
foreach ($testimonials as $i => [$name, $role, $rating, $image, $content]) {
    $testimonialRepo->create([
        'client_name' => $name,
        'client_role' => $role,
        'content' => $content,
        'rating' => $rating,
        'image' => seedImage($image, $sourceDir, $targetDir),
        'sort_order' => $i,
        'active' => 1,
    ]);
}
echo count($testimonials) . " témoignages créés.\n";

// --- Paramètres du site ---
$settingRepo = new SettingRepository($db);
$settingRepo->setMany([
    'company_name' => 'RobMenuiserie',
    'brand_prefix' => 'Rob',
    'brand_suffix' => 'Menuiserie',
    'tagline' => "MENUISERIE D'EXCELLENCE",
    'since_year' => '1995',
    'phone_1' => '+229 01 61 42 84 67',
    'phone_2' => '+1 (506) 740-4642',
    'phone_3' => '+229 01 62 22 83 83',
    'whatsapp_number' => '2290161428467',
    'email' => 'robmenuiserie@gmail.com',
    'address' => 'Quartier Hêvié, Cotonou, Bénin',
    'hours_weekdays' => 'Lun - Ven : 8h00 - 18h00',
    'hours_saturday' => 'Sam : 9h00 - 13h00',
    // Le lien Twitter d'origine était un placeholder générique (twitter.com/) : laissé
    // vide volontairement, l'icône ne s'affichera pas tant qu'une vraie URL n'est pas renseignée.
    'social_facebook' => 'https://www.facebook.com/profile.php?id=61591591320375',
    'social_instagram' => 'https://www.instagram.com/robmenuiserie1?igsh=MXJjajVwZDNudHVrMA==',
    'social_twitter' => '',
    'stat_years' => '30+',
    'stat_clients' => '2000+',
    'stat_custom_percent' => '100%',
]);
echo "Paramètres du site enregistrés.\n";

// --- Compte admin ---
$userRepo = new AdminUserRepository($db);
$username = $argv[1] ?? 'admin';
$password = $argv[2] ?? bin2hex(random_bytes(6));

$existing = $userRepo->findByUsername($username);

if ($existing === null) {
    $userRepo->create($username, $password);
    echo "Compte admin créé : {$username} / {$password}\n";
    echo "-> Notez ce mot de passe, il ne sera plus jamais affiché.\n";
} elseif ($force) {
    $userRepo->resetPassword((int) $existing['id'], $password);
    echo "Mot de passe du compte '{$username}' réinitialisé : {$password}\n";
    echo "-> Un changement de mot de passe sera à nouveau exigé à la prochaine connexion.\n";
} else {
    echo "Le compte admin '{$username}' existe déjà, non modifié (relancez avec --force pour réinitialiser son mot de passe).\n";
}

echo "Seed terminé.\n";
