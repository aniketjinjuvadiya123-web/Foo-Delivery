<?php
/**
 * Restaurants API & Display
 * Handle restaurant listing and management
 */

// Detect API request early
$isApiRequest = ($_SERVER['REQUEST_METHOD'] === 'GET' && stripos($_SERVER['HTTP_ACCEPT'] ?? '', 'application/json') !== false) ||
                ($_SERVER['REQUEST_METHOD'] === 'POST' && stripos($_SERVER['CONTENT_TYPE'] ?? '', 'application/json') !== false);

// Suppress error display for API requests
if ($isApiRequest) {
    ini_set('display_errors', 0);
    ini_set('display_startup_errors', 0);
}

if (session_status() === PHP_SESSION_NONE) session_start();

// Database connection
require_once __DIR__ . '/db.php';

// Set JSON header immediately for API requests
if ($isApiRequest) {
    header('Content-Type: application/json; charset=utf-8');
}

// API handling for JSON requests
if ($_SERVER['REQUEST_METHOD'] === 'GET' && (stripos($_SERVER['HTTP_ACCEPT'] ?? '', 'application/json') !== false)) {
    try {
        $stmt = $pdo->query('SELECT id, name, location, image, rating FROM restaurants ORDER BY rating DESC, name ASC');
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
        echo json_encode(['restaurants' => $rows]);
    } catch (Exception $e) {
        http_response_code(500);
        echo json_encode(['error' => 'Failed to fetch restaurants']);
    }
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && (stripos($_SERVER['CONTENT_TYPE'] ?? '', 'application/json') !== false)) {
    $input = json_decode(file_get_contents('php://input'), true) ?? [];
    $name = trim($input['name'] ?? '');
    $location = trim($input['location'] ?? '');
    $rating = isset($input['rating']) ? floatval($input['rating']) : 4.5;
    
    if (!$name || !$location) {
        header('Content-Type: application/json');
        echo json_encode(['error' => 'missing fields']);
        exit;
    }
    
    $stmt = $pdo->prepare('INSERT INTO restaurants (name, location, rating) VALUES (?, ?, ?)');
    if ($stmt->execute([$name, $location, $rating])) {
        header('Content-Type: application/json');
        echo json_encode(['id' => $pdo->lastInsertId()]);
        exit;
    } else {
        header('Content-Type: application/json');
        echo json_encode(['error' => 'failed to create restaurant']);
        exit;
    }
}

// Fetch restaurants for HTML display
$stmt = $pdo->query('SELECT id, name, location, description, image FROM restaurants ORDER BY name ASC');
$restaurants = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Sample restaurant data if none exist
$sample_restaurants = [
    ['id' => 1, 'name' => 'Spicy Hub', 'location' => 'Downtown', 'description' => 'Best Indian cuisine in town'],
    ['id' => 2, 'name' => 'Pizza Palace', 'location' => 'City Center', 'description' => 'Authentic Italian pizzas'],
    ['id' => 3, 'name' => 'Burger Town', 'location' => 'Mall', 'description' => 'Juicy burgers and fries'],
    ['id' => 4, 'name' => 'Jay Dwarkadhish', 'location' => 'Uptown', 'description' => 'Traditional vegetarian cuisine'],
    ['id' => 5, 'name' => 'Baap No Bagicho', 'location' => 'City Center', 'description' => 'Garden restaurant with views'],
];

if (empty($restaurants)) {
    $restaurants = $sample_restaurants;
}

?>
<!DOCTYPE html>
<html>
<head>
  <title>Restaurants - Food Delivery</title>
  <script src="https://cdn.tailwindcss.com"></script>
  <link rel="stylesheet" href="style.css">
  <link rel="stylesheet" href="animations.css">
  <link rel="stylesheet" href="components.css">
  <style>

/* =========================
   GOOGLE FONT
========================= */

@import url('https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700;800&display=swap');


/* =========================
   GLOBAL
========================= */

*{
    margin:0;
    padding:0;
    box-sizing:border-box;
}

body{
    font-family:'Poppins',sans-serif;
    background:#f5f5f5;
}



/* =========================
   HERO SECTION
========================= */

.hero-section{
    position:relative;

    width:100%;
    height:500px;

    overflow:hidden;

    display:flex;
    align-items:center;
    justify-content:center;
}

.hero-bg{
    position:absolute;

    width:100%;
    height:100%;

    object-fit:cover;
}

.hero-overlay{
    position:absolute;

    width:100%;
    height:100%;

    background:linear-gradient(
        to right,
        rgba(255,94,98,0.75),
        rgba(106,17,203,0.75)
    );
}

.hero-content{
    position:relative;
    z-index:10;

    text-align:center;
    color:white;

    padding:20px;
}

.hero-content h1{
    font-size:65px;
    font-weight:800;

    margin-bottom:15px;

    text-shadow:0 5px 20px rgba(0,0,0,0.4);
}

.hero-content p{
    font-size:22px;

    margin-bottom:35px;

    color:#f1f1f1;
}



/* =========================
   HERO BUTTONS
========================= */

.hero-buttons{
    display:flex;
    justify-content:center;
    gap:20px;

    flex-wrap:wrap;
}

.hero-btn{
    text-decoration:none;

    padding:14px 35px;

    border-radius:50px;

    font-size:18px;
    font-weight:600;

    transition:0.4s ease;
}

.primary-btn{
    background:#ff6b00;
    color:white;
}

.secondary-btn{
    background:white;
    color:#333;
}

.hero-btn:hover{
    transform:translateY(-5px);
}

.primary-btn:hover{
    box-shadow:0 10px 25px rgba(255,107,0,0.5);
}



/* =========================
   SECTION TITLE
========================= */

.section-title{
    text-align:center;

    margin-bottom:60px;
}

.section-title h2{
    font-size:45px;
    font-weight:800;

    color:#222;

    margin-bottom:10px;
}

.section-title p{
    color:#777;
    font-size:18px;
}



/* =========================
   RESTAURANT WRAPPER
========================= */

.restaurant-wrapper{
    width:90%;
    max-width:1300px;

    margin:80px auto;
}



/* =========================
   GRID
========================= */

.restaurant-grid{
    display:grid;

    grid-template-columns:repeat(auto-fit,minmax(320px,1fr));

    gap:35px;
}



/* =========================
   CARD
========================= */

.restaurant-card{
    background:white;

    border-radius:25px;

    overflow:hidden;

    text-decoration:none;

    box-shadow:0 10px 30px rgba(0,0,0,0.08);

    transition:0.4s ease;
}

.restaurant-card:hover{
    transform:translateY(-10px);

    box-shadow:0 20px 40px rgba(0,0,0,0.15);
}



/* =========================
   IMAGE
========================= */

.restaurant-image{
    width:100%;
    height:240px;

    overflow:hidden;
}

.restaurant-image img{
    width:100%;
    height:100%;

    object-fit:cover;

    transition:0.5s ease;
}

.restaurant-card:hover .restaurant-image img{
    transform:scale(1.1);
}



/* =========================
   CONTENT
========================= */

.restaurant-content{
    padding:25px;
}

.restaurant-content h3{
    font-size:28px;
    font-weight:700;

    color:#222;

    margin-bottom:10px;
}

.line{
    width:70px;
    height:5px;

    background:#ff6b00;

    border-radius:20px;

    margin-bottom:18px;
}

.location{
    color:#777;

    font-size:15px;

    margin-bottom:15px;
}

.description{
    color:#555;

    line-height:1.8;

    margin-bottom:25px;
}



/* =========================
   BUTTON
========================= */

.menu-btn{
    width:100%;

    padding:15px;

    border:none;

    border-radius:50px;

    background:linear-gradient(
        to right,
        #ff6b00,
        #ff3d3d
    );

    color:white;

    font-size:18px;
    font-weight:600;

    cursor:pointer;

    transition:0.4s ease;
}

.menu-btn:hover{
    transform:scale(1.03);

    box-shadow:0 10px 20px rgba(255,107,0,0.4);
}



/* =========================
   EMPTY BOX
========================= */

.empty-box{
    background:white;

    padding:40px;

    border-radius:20px;

    text-align:center;

    box-shadow:0 10px 25px rgba(0,0,0,0.08);
}

.empty-box p{
    color:#777;
    font-size:20px;
}



/* =========================
   RESPONSIVE
========================= */

@media(max-width:992px){

    .hero-content h1{
        font-size:50px;
    }

}

@media(max-width:768px){

    .hero-section{
        height:400px;
    }

    .hero-content h1{
        font-size:38px;
    }

    .hero-content p{
        font-size:18px;
    }

    .hero-buttons{
        flex-direction:column;
        align-items:center;
    }

    .hero-btn{
        width:220px;
    }

    .section-title h2{
        font-size:35px;
    }

}

@media(max-width:480px){

    .hero-content h1{
        font-size:30px;
    }

    .hero-content p{
        font-size:16px;
    }

    .restaurant-grid{
        grid-template-columns:1fr;
    }

}

</style>
</head>
<body class="bg-gray-50">

<?php include __DIR__ . '/includes/header.php'; ?>
<?php include __DIR__ . '/includes/notifications.php'; ?>
<?php include __DIR__ . '/includes/modals.php'; ?>
<?php include __DIR__ . '/includes/cart_sidebar.php'; ?>
<?php include __DIR__ . '/includes/search_modal.php'; ?>
<?php include __DIR__ . '/includes/login_modal.php'; ?>

<!-- =========================
     HERO SECTION
========================= -->

<div class="hero-section">

    <!-- Background Image -->
    <img src="assets/images/hero-restaurants.jpg"
         alt="Restaurants"
         class="hero-bg"
         loading="lazy">

    <!-- Overlay -->
    <div class="hero-overlay"></div>

    <!-- Hero Content -->
    <div class="hero-content">

        <h1>Restaurants Near You</h1>

        <p>
            Discover amazing food from top-rated restaurants
        </p>

        <div class="hero-buttons">

            <a href="restaurants.php" class="hero-btn primary-btn">
                Explore Restaurants
            </a>

            <a href="index.php" class="hero-btn secondary-btn">
                Order Now
            </a>

        </div>

    </div>

</div>



<!-- =========================
     RESTAURANTS SECTION
========================= -->

<div class="restaurant-wrapper">

    <div class="section-title">

        <h2>Top Restaurants</h2>

        <p>
            Choose your favorite restaurant and enjoy delicious food
        </p>

    </div>


    <?php if (empty($restaurants)): ?>

        <div class="empty-box">

            <p>No restaurants available at the moment</p>

        </div>

    <?php else: ?>

        <div class="restaurant-grid">

            <?php foreach ($restaurants as $i => $restaurant): ?>

                <a href="menu.php?restaurant_id=<?php echo htmlspecialchars($restaurant['id']); ?>"
                   class="restaurant-card">

                    <!-- IMAGE -->
                    <div class="restaurant-image">

                        <img src="<?php echo !empty($restaurant['image']) ? htmlspecialchars($restaurant['image']) : 'assets/images/restaurant-placeholder.jpg'; ?>"
                             alt="<?php echo htmlspecialchars($restaurant['name']); ?>">

                    </div>


                    <!-- CONTENT -->
                    <div class="restaurant-content">

                        <h3>
                            <?php echo htmlspecialchars($restaurant['name']); ?>
                        </h3>

                        <div class="line"></div>

                        <p class="location">

                            📍 <?php echo htmlspecialchars($restaurant['location']); ?>

                        </p>


                        <?php if (!empty($restaurant['description'])): ?>

                            <p class="description">

                                <?php echo htmlspecialchars(substr($restaurant['description'], 0, 90)); ?>...

                            </p>

                        <?php endif; ?>


                        <button class="menu-btn">

                            View Menu

                        </button>

                    </div>

                </a>

            <?php endforeach; ?>

        </div>

    <?php endif; ?>

</div>



<script>
  // Optional: Load restaurants dynamically from API
  async function loadRestaurants() {
    try {
      const response = await fetch('/Food%20Delivery/restaurants.php', {
        headers: { 'Accept': 'application/json' }
      });
      const data = await response.json();
      console.log('Restaurants:', data);
    } catch (err) {
      console.error('Error loading restaurants:', err);
    }
  }

  document.addEventListener('DOMContentLoaded', loadRestaurants);
</script>

<?php include __DIR__ . '/includes/footer.php'; ?>
