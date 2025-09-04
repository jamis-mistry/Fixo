<?php
session_start();
require 'includes/db.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'customer') {
    header("Location: login.php");
    exit();
}

// Initialize cart in session if not already set
if (!isset($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
}

// Handle adding a product to the cart
if (isset($_GET['add_to_cart']) && isset($_GET['product_id'])) {
    $product_id = (int)$_GET['product_id'];
    try {
        $stmt = $conn->prepare("SELECT id, name, price FROM products WHERE id = :id");
        $stmt->execute(['id' => $product_id]);
        $product = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($product) {
            if (isset($_SESSION['cart'][$product_id])) {
                $_SESSION['cart'][$product_id]['quantity']++;
            } else {
                $_SESSION['cart'][$product_id] = [
                    'name' => $product['name'],
                    'price' => $product['price'],
                    'quantity' => 1
                ];
            }
            // Log the session cart for debugging
            error_log("Cart after adding product $product_id: " . print_r($_SESSION['cart'], true));
            // Return a JSON response for AJAX
            header('Content-Type: application/json');
            echo json_encode(['success' => true, 'message' => 'Product added to cart']);
            exit();
        } else {
            header('Content-Type: application/json');
            echo json_encode(['success' => false, 'message' => 'Product not found']);
            exit();
        }
    } catch (PDOException $e) {
        header('Content-Type: application/json');
        echo json_encode(['success' => false, 'message' => 'Error adding product: ' . $e->getMessage()]);
        exit();
    }
}

// Handle incrementing quantity in the cart (still using page redirect for now)
if (isset($_GET['increment']) && isset($_GET['product_id'])) {
    $product_id = (int)$_GET['product_id'];
    if (isset($_SESSION['cart'][$product_id])) {
        $_SESSION['cart'][$product_id]['quantity']++;
    }
    header("Location: services.php");
    exit();
}

// Handle decrementing quantity in the cart (still using page redirect for now)
if (isset($_GET['decrement']) && isset($_GET['product_id'])) {
    $product_id = (int)$_GET['product_id'];
    if (isset($_SESSION['cart'][$product_id])) {
        $_SESSION['cart'][$product_id]['quantity']--;
        if ($_SESSION['cart'][$product_id]['quantity'] <= 0) {
            unset($_SESSION['cart'][$product_id]);
        }
    }
    header("Location: services.php");
    exit();
}

// Fetch all services
try {
    $servicesStmt = $conn->prepare("SELECT * FROM services");
    $servicesStmt->execute();
    $services = $servicesStmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $services = [];
}

// Fetch subservices and products for the last selected service or initial service
$initialServiceId = $_SESSION['last_service_id'] ?? (!empty($services) ? $services[0]['id'] : null);
$initialSubservicesWithProducts = [];
if ($initialServiceId) {
    try {
        $subservicesStmt = $conn->prepare("SELECT * FROM subservices WHERE service_id = :service_id");
        $subservicesStmt->execute(['service_id' => $initialServiceId]);
        $subservices = $subservicesStmt->fetchAll(PDO::FETCH_ASSOC);

        foreach ($subservices as $subservice) {
            $productsStmt = $conn->prepare("SELECT * FROM products WHERE subservice_id = :subservice_id");
            $productsStmt->execute(['subservice_id' => $subservice['id']]);
            $products = $productsStmt->fetchAll(PDO::FETCH_ASSOC);

            $initialSubservicesWithProducts[] = [
                'subservice' => $subservice,
                'products' => $products
            ];
        }
    } catch (PDOException $e) {
        $initialSubservicesWithProducts = [];
    }
}

// Calculate total price for cart
$totalPrice = 0;
foreach ($_SESSION['cart'] as $item) {
    $totalPrice += $item['price'] * $item['quantity'];
}
?>

<?php require 'includes/header.php'; ?>

<title>FixO - Services</title>

<!-- Font Awesome for Search Icon -->
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

<style>
    body {
        margin: 0;
        padding: 0;
        font-family: 'Poppins', sans-serif;
    }
    .services-container {
        display: flex;
        flex-direction: row;
        min-height: calc(100vh - 80px);
        padding-top: 80px;
        background: #ffffff;
        position: relative;
        overflow-x: hidden;
        gap: 20px;
    }
    .services-container::before {
        content: '';
        position: absolute;
        top: 0;
        left: 0;
        width: 100%;
        height: 100%;
        background: url('https://www.transparenttextures.com/patterns/white-diamond.png');
        opacity: 0.05;
        z-index: -1;
    }
    /* Card Container for Content */
    .card-container {
        background: white;
        border: 1px solid #e9ecef;
        border-radius: 20px;
        box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
        padding: 20px;
    }
    /* Search Bar Styling */
    .search-container {
        margin-bottom: 20px;
        position: relative;
    }
    .search-container .search-input {
        width: 100%;
        padding: 12px 40px 12px 40px;
        border: 1px solid #e0e0e0;
        border-radius: 25px;
        font-size: 1rem;
        background: #fafafa;
        transition: all 0.3s ease;
        box-shadow: 0 2px 8px rgba(0, 0, 0, 0.05);
    }
    .search-container .search-input:focus {
        border-color: #ff6f91;
        background: #ffffff;
        box-shadow: 0 0 8px rgba(255, 111, 145, 0.2);
        outline: none;
    }
    .search-container .search-icon {
        position: absolute;
        left: 15px;
        top: 50%;
        transform: translateY(-50%);
        color: #ff4d94;
        font-size: 1.2rem;
    }
    /* Toast Notification Styling */
    .toast-container {
        position: fixed;
        top: 20px;
        right: 20px;
        z-index: 1055;
    }
    .toast {
        background-color: #ffccd5;
        color: #1a2526;
        border: none;
        border-radius: 10px;
        box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
    }
    .toast-header {
        background-color: #ff6f91;
        color: #ffffff;
        border-bottom: none;
        border-top-left-radius: 10px;
        border-top-right-radius: 10px;
    }
    .toast-body {
        font-size: 0.9rem;
        padding: 15px;
    }
    .toast .btn-close {
        filter: invert(1) grayscale(100%) brightness(200%);
    }
    /* Left 25% - Services Sidebar */
    .services-sidebar {
        width: 25%;
        background: white;
        padding: 20px;
        position: sticky;
        top: 80px;
        height: calc(100vh - 80px);
        overflow-y: auto;
        box-shadow: 0 2px 10px rgba(0, 0, 0, 0.05);
        border-radius: 10px;
    }
    .services-sidebar h4 {
        font-size: 1.5rem;
        font-weight: 600;
        color: #1a2526;
        margin-bottom: 20px;
    }
    .service-item {
        padding: 15px;
        margin-bottom: 10px;
        background: transparent;
        border-radius: 10px;
        cursor: pointer;
        transition: all 0.3s ease;
        font-weight: 500;
        color: #1a2526;
        display: flex;
        align-items: center;
    }
    .service-item:hover {
        background: rgb(217, 45, 77);
        color: #1a2526;
        transform: translateX(5px);
    }
    .service-item.active {
        background: rgb(246, 143, 162);
        color: #1a2526;
        transform: translateX(5px);
    }
    .service-item i {
        margin-right: 10px;
        transition: transform 0.3s ease;
        color: #ffccd5;
    }
    .service-item:hover i,
    .service-item.active i {
        transform: rotate(10deg);
    }
    /* Center 50% - Subservices and Products */
    .services-content {
        width: 50%;
        padding: 20px 40px;
        border: none;
        box-shadow: 0 2px 10px rgba(0, 0, 0, 0.05);
        border-radius: 10px;
        background: white;
    }
    .services-content h2 {
        font-size: 2.5rem;
        font-weight: 700;
        color: #1a2526;
        margin-bottom: 10px;
        position: sticky;
        top: 80px;
        background: white;
        z-index: 1;
        padding: 10px 0;
    }
    .services-content h2::after {
        content: none;
    }
    .services-content .subtitle {
        font-size: 1rem;
        color: #6c757d;
        margin-bottom: 20px;
    }
    .subservice-container {
        margin-bottom: 40px;
    }
    .subservice-container h3 {
        font-size: 1.8rem;
        font-weight: 600;
        color: #1a2526;
        margin-bottom: 15px;
        border-left: none;
        padding-left: 0;
    }
    .products-list {
        display: flex;
        flex-direction: column;
        gap: 15px;
    }
    .product-card {
        background: white;
        border-radius: 15px;
        padding: 15px;
        box-shadow: 0 3px 15px rgba(0, 0, 0, 0.05);
        transition: all 0.3s ease;
        display: flex;
        align-items: center;
        gap: 15px;
    }
    .product-card:hover {
        transform: translateY(-5px);
        box-shadow: 0 8px 25px rgba(0, 0, 0, 0.1);
    }
    .product-card img {
        width: 100px;
        height: 100px;
        object-fit: cover;
        border-radius: 10px;
    }
    .product-details {
        flex: 1;
        display: flex;
        justify-content: space-between;
        align-items: center;
    }
    .product-info {
        flex: 1;
    }
    .product-info h5 {
        font-size: 1.1rem;
        font-weight: 600;
        color: #1a2526;
        margin: 0 0 5px 0;
    }
    .product-info p.description {
        font-size: 0.9rem;
        color: #6c757d;
        margin: 0 0 5px 0;
        line-height: 1.3;
    }
    .product-info p.price {
        font-size: 1rem;
        color: #6c757d;
        margin: 0;
    }
    .product-card .add-btn {
        background: #fa8ea2;
        color: #1a2526;
        border: none;
        padding: 8px 15px;
        border-radius: 20px;
        font-weight: 500;
        transition: all 0.3s ease;
    }
    .product-card .add-btn:hover {
        background: #f57e94;
        color: #1a2526;
        transform: translateY(-2px);
    }
    /* Right 25% - Cart Sidebar */
    .cart-sidebar {
        width: 25%;
        background: white;
        padding: 20px;
        position: sticky;
        top: 80px;
        height: calc(100vh - 80px);
        overflow-y: auto;
        box-shadow: 0 2px 10px rgba(0, 0, 0, 0.05);
        border-radius: 10px;
    }
    .cart-sidebar h4 {
        font-size: 1.5rem;
        font-weight: 600;
        color: #1a2526;
        margin-bottom: 20px;
        display: flex;
        justify-content: space-between;
        align-items: center;
    }
    .cart-sidebar h4 i {
        color: #ffccd5;
    }
    .cart-item {
        display: flex;
        justify-content: space-between;
        align-items: center;
        padding: 10px 0;
        border-bottom: 1px solid #e9ecef;
    }
    .cart-item:last-child {
        border-bottom: none;
    }
    .cart-item img {
        width: 40px;
        height: 40px;
        border-radius: 5px;
        margin-right: 10px;
    }
    .cart-item .item-info {
        flex: 1;
    }
    .cart-item .item-info p {
        margin: 0;
        font-size: 0.9rem;
        color: #1a2526;
    }
    .cart-item .item-info p.price {
        font-weight: 600;
    }
    .quantity-controls {
        display: flex;
        align-items: center;
    }
    .quantity-controls a {
        text-decoration: none;
        padding: 5px 10px;
        background: #e9ecef;
        color: #1a2526;
        border-radius: 5px;
        margin: 0 5px;
    }
    .quantity-controls a:hover {
        background: #d3d6da;
    }
    .cart-item .delete-btn {
        color: #ffccd5;
        cursor: pointer;
    }
    .cart-footer {
        margin-top: 15px;
    }
    .cart-footer .price-details {
        display: flex;
        justify-content: space-between;
        margin-bottom: 10px;
    }
    .cart-footer .price-details p {
        margin: 5px 0;
        font-size: 0.9rem;
        color: #1a2526;
    }
    .cart-footer .price-details p.total {
        font-weight: 700;
        font-size: 1.2rem;
    }
    .btn-checkout {
        background: #fa8ea2;
        color: white;
        border: none;
        padding: 10px 20px;
        border-radius: 25px;
        font-weight: 500;
        transition: background 0.3s ease, transform 0.2s ease;
        text-decoration: none;
        display: block;
        text-align: center;
        margin-bottom: 10px;
    }
    .btn-checkout:hover {
        background: #f57e94;
        transform: translateY(-2px);
    }
    .btn-checkout:disabled {
        background: #ccc;
        cursor: not-allowed;
        transform: none;
    }
    .view-cart {
        display: block;
        text-align: center;
        color: #1a2526;
        text-decoration: none;
        font-size: 0.9rem;
    }
    .view-cart i {
        margin-right: 5px;
    }
    /* Responsive Design */
    @media (max-width: 768px) {
        .services-container {
            flex-direction: row;
            padding-top: 60px;
            overflow-x: auto;
            min-width: 900px;
            gap: 10px;
        }
        .services-sidebar,
        .services-content,
        .cart-sidebar {
            flex: 1;
            min-width: 250px;
            position: relative;
            height: auto;
        }
        .services-sidebar {
            padding-bottom: 0;
        }
        .services-content {
            padding: 20px;
        }
        .services-content h2 {
            position: relative;
            top: 0;
            background: none;
        }
        .cart-sidebar {
            padding-top: 0;
        }
        .subservice-container h3 {
            font-size: 1.5rem;
        }
        .product-card {
            flex-direction: column;
            align-items: flex-start;
        }
        .product-card img {
            width: 100%;
            height: 150px;
        }
        .product-details {
            flex-direction: column;
            align-items: flex-start;
            width: 100%;
        }
        .product-info h5,
        .product-info p.description,
        .product-info p.price {
            margin-bottom: 5px;
        }
        .product-card .add-btn {
            align-self: flex-end;
        }
        .cart-item {
            flex-direction: column;
            align-items: flex-start;
        }
        .quantity-controls {
            margin-top: 5px;
        }
        .toast-container {
            top: 10px;
            right: 10px;
            width: 90%;
            margin: 0 auto;
        }
    }
</style>

<!-- Toast Container -->
<div class="toast-container">
    <div class="toast" role="alert" aria-live="assertive" aria-atomic="true" data-bs-autohide="true" data-bs-delay="3000">
        <div class="toast-header">
            <strong class="me-auto">Cart Update</strong>
            <button type="button" class="btn-close" data-bs-dismiss="toast" aria-label="Close"></button>
        </div>
        <div class="toast-body">
            Product added to cart successfully!
        </div>
    </div>
</div>

<div class="services-container">
    <!-- Left 25% - Services Sidebar -->
    <div class="services-sidebar">
        <div class="card-container">
            <!-- Search Bar -->
            <div class="search-container">
                <i class="fas fa-search search-icon"></i>
                <input type="text" id="search-input" class="search-input" placeholder="Search services, subservices, or products...">
            </div>
            <h4>Services</h4>
            <div id="services-list">
                <?php foreach ($services as $service): ?>
                    <div class="service-item <?php echo $service['id'] == ($initialServiceId ?? 0) ? 'active' : ''; ?>" 
                         data-service-id="<?php echo htmlspecialchars($service['id']); ?>">
                        <i class="<?php echo htmlspecialchars($service['icon'] ?? 'fas fa-tools'); ?>"></i> 
                        <?php echo htmlspecialchars($service['name']); ?>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>

    <!-- Center 50% - Subservices and Products -->
    <div class="services-content">
        <h2 id="service-title">
            <?php echo $initialServiceId ? htmlspecialchars(array_column($services, null, 'id')[$initialServiceId]['name'] ?? 'Service Details') : 'Service Details'; ?>
        </h2>
        <div id="subservices-products">
            <?php if ($initialServiceId): ?>
                <?php if (empty($initialSubservicesWithProducts)): ?>
                    <p>No subservices available for this service.</p>
                <?php else: ?>
                    <?php foreach ($initialSubservicesWithProducts as $subserviceData): ?>
                        <div class="subservice-container">
                            <h3><?php echo htmlspecialchars($subserviceData['subservice']['name']); ?></h3>
                            <?php if (empty($subserviceData['products'])): ?>
                                <p>No products available for this subservice.</p>
                            <?php else: ?>
                                <div class="products-list">
                                    <?php foreach ($subserviceData['products'] as $product): ?>
                                        <div class="product-card">
                                            <?php if ($product['image']): ?>
                                                <img src="<?php echo htmlspecialchars($product['image']); ?>" alt="<?php echo htmlspecialchars($product['name']); ?>">
                                            <?php else: ?>
                                                <div style="width: 100px; height: 100px; background: #e9ecef; border-radius: 10px;"></div>
                                            <?php endif; ?>
                                            <div class="product-details">
                                                <div class="product-info">
                                                    <h5><?php echo htmlspecialchars($product['name']); ?></h5>
                                                    <p class="description"><?php echo htmlspecialchars($product['description'] ?? 'No description available'); ?></p>
                                                    <p class="price">Price: ₹<?php echo number_format($product['price'], 2); ?></p>
                                                </div>
                                                <button class="add-btn" data-product-id="<?php echo htmlspecialchars($product['id']); ?>" data-product-name="<?php echo htmlspecialchars($product['name']); ?>">Add</button>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            <?php endif; ?>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            <?php else: ?>
                <p>Please select a service from the left to view its subservices and products.</p>
            <?php endif; ?>
        </div>
    </div>

    <!-- Right 25% - Cart Sidebar -->
    <div class="cart-sidebar">
        <div class="card-container" id="cart-content">
            <h4>Cart</h4>
            <?php if (empty($_SESSION['cart'])): ?>
                <p>Your cart is empty.</p>
                <div class="cart-footer">
                    <div class="total-price">
                        Total: ₹0.00
                    </div>
                    <a href="cart.php" class="btn-checkout" disabled>View Checkout</a>
                </div>
            <?php else: ?>
                <?php foreach ($_SESSION['cart'] as $product_id => $item): ?>
                    <div class="cart-item">
                        <div>
                            <strong><?php echo htmlspecialchars($item['name']); ?></strong>
                            <div class="quantity-controls">
                                <a href="services.php?decrement=1&product_id=<?php echo htmlspecialchars($product_id); ?>">-</a>
                                <span><?php echo htmlspecialchars($item['quantity']); ?></span>
                                <a href="services.php?increment=1&product_id=<?php echo htmlspecialchars($product_id); ?>">+</a>
                            </div>
                        </div>
                        <div>
                            ₹<?php echo number_format($item['price'] * $item['quantity'], 2); ?>
                        </div>
                    </div>
                <?php endforeach; ?>
                <div class="cart-footer">
                    <div class="total-price">
                        Total: ₹<?php echo number_format($totalPrice, 2); ?>
                    </div>
                    <a href="cart.php" class="btn-checkout">View Checkout</a>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
    document.addEventListener('DOMContentLoaded', () => {
        const serviceItems = document.querySelectorAll('.service-item');
        const serviceTitle = document.getElementById('service-title');
        const subservicesProducts = document.getElementById('subservices-products');
        const searchInput = document.getElementById('search-input');
        const servicesList = document.getElementById('services-list');
        const cartContent = document.getElementById('cart-content');
        const toastEl = document.querySelector('.toast');
        const toastBody = toastEl.querySelector('.toast-body');
        const toast = new bootstrap.Toast(toastEl);

        // Function to fetch subservices and products for a given service
        function fetchSubservicesAndProducts(serviceId) {
            fetch(`get_subservices_products.php?service_id=${serviceId}&t=${new Date().getTime()}`)
                .then(response => {
                    if (!response.ok) {
                        throw new Error(`HTTP error! Status: ${response.status}`);
                    }
                    return response.json();
                })
                .then(data => {
                    if (data.error) {
                        serviceTitle.textContent = 'Service Details';
                        subservicesProducts.innerHTML = `<p>${data.error}</p>`;
                        return;
                    }

                    // Update the service title
                    serviceTitle.textContent = data.service_name;

                    // Build the subservices and products HTML
                    if (!data.subservices || data.subservices.length === 0) {
                        subservicesProducts.innerHTML = '<p>No subservices available for this service.</p>';
                    } else {
                        let html = '';
                        data.subservices.forEach(subservice => {
                            html += `
                                <div class="subservice-container">
                                    <h3>${subservice.name}</h3>
                            `;
                            if (!subservice.products || subservice.products.length === 0) {
                                html += '<p>No products available for this subservice.</p>';
                            } else {
                                html += '<div class="products-list">';
                                subservice.products.forEach(product => {
                                    html += `
                                        <div class="product-card">
                                            ${product.image ? `<img src="${product.image}" alt="${product.name}">` : '<div style="width: 100px; height: 100px; background: #e9ecef; border-radius: 10px;"></div>'}
                                            <div class="product-details">
                                                <div class="product-info">
                                                    <h5>${product.name}</h5>
                                                    <p class="description">${product.description || 'No description available'}</p>
                                                    <p class="price">Price: ₹${parseFloat(product.price).toFixed(2)}</p>
                                                </div>
                                                <button class="add-btn" data-product-id="${product.id}" data-product-name="${product.name}">Add</button>
                                            </div>
                                        </div>
                                    `;
                                });
                                html += '</div>';
                            }
                            html += '</div>';
                        });
                        subservicesProducts.innerHTML = html;

                        // Reattach event listeners to add buttons
                        attachAddToCartListeners();
                    }
                })
                .catch(error => {
                    console.error('Error fetching subservices and products:', error);
                    subservicesProducts.innerHTML = '<p>Error loading subservices and products: ' + error.message + '</p>';
                });
        }

        // Function to update the cart sidebar
        function updateCartSidebar() {
            fetch('get_cart.php?t=' + new Date().getTime())
                .then(response => {
                    if (!response.ok) {
                        throw new Error(`HTTP error! Status: ${response.status}`);
                    }
                    return response.json();
                })
                .then(data => {
                    console.log('Cart data fetched:', data); // Debug log
                    if (data.error) {
                        cartContent.innerHTML = '<h4>Cart</h4><p>Error loading cart.</p>';
                        return;
                    }

                    let html = '<h4>Cart</h4>';
                    if (!data.cart || Object.keys(data.cart).length === 0) {
                        html += `
                            <p>Your cart is empty.</p>
                            <div class="cart-footer">
                                <div class="total-price">
                                    Total: ₹0.00
                                </div>
                                <a href="cart.php" class="btn-checkout" disabled>View Checkout</a>
                            </div>
                        `;
                    } else {
                        for (const productId in data.cart) {
                            const item = data.cart[productId];
                            html += `
                                <div class="cart-item">
                                    <div>
                                        <strong>${item.name}</strong>
                                        <div class="quantity-controls">
                                            <a href="services.php?decrement=1&product_id=${productId}">-</a>
                                            <span>${item.quantity}</span>
                                            <a href="services.php?increment=1&product_id=${productId}">+</a>
                                        </div>
                                    </div>
                                    <div>
                                        ₹${(item.price * item.quantity).toFixed(2)}
                                    </div>
                                </div>
                            `;
                        }
                        html += `
                            <div class="cart-footer">
                                <div class="total-price">
                                    Total: ₹${data.totalPrice.toFixed(2)}
                                </div>
                                <a href="cart.php" class="btn-checkout">View Checkout</a>
                            </div>
                        `;
                    }
                    cartContent.innerHTML = html;
                })
                .catch(error => {
                    console.error('Error updating cart:', error);
                    cartContent.innerHTML = '<h4>Cart</h4><p>Error loading cart: ' + error.message + '</p>';
                });
        }

        // Function to attach event listeners to add-to-cart buttons
        function attachAddToCartListeners() {
            const addButtons = document.querySelectorAll('.add-btn');
            addButtons.forEach(button => {
                button.addEventListener('click', (e) => {
                    e.preventDefault();
                    const productId = button.getAttribute('data-product-id');
                    const productName = button.getAttribute('data-product-name');

                    console.log(`Adding product ${productId} (${productName}) to cart`); // Debug log

                    // Add product to cart via AJAX
                    fetch(`services.php?add_to_cart=1&product_id=${productId}&t=${new Date().getTime()}`, { method: 'GET' })
                        .then(response => {
                            if (!response.ok) {
                                throw new Error(`HTTP error! Status: ${response.status}`);
                            }
                            return response.json();
                        })
                        .then(data => {
                            console.log('Add to cart response:', data); // Debug log
                            if (data.success) {
                                // Show toast notification
                                toastBody.textContent = `${productName} added to cart successfully!`;
                                toast.show();

                                // Update cart sidebar
                                updateCartSidebar();
                            } else {
                                toastBody.textContent = data.message || 'Error adding product to cart.';
                                toast.show();
                            }
                        })
                        .catch(error => {
                            console.error('Error adding to cart:', error);
                            toastBody.textContent = 'Error adding product to cart: ' + error.message;
                            toast.show();
                        });
                });
            });
        }

        // Service item click handler
        serviceItems.forEach(item => {
            item.addEventListener('click', () => {
                const serviceId = item.getAttribute('data-service-id');
                console.log('Clicked service ID:', serviceId);

                // Update active state
                serviceItems.forEach(i => i.classList.remove('active'));
                item.classList.add('active');

                // Store the last selected service ID in session
                fetch(`set_last_service.php?service_id=${serviceId}`, { method: 'POST' })
                    .catch(error => console.error('Error setting last service:', error));

                // Fetch subservices and products
                fetchSubservicesAndProducts(serviceId);
            });
        });

        // Search functionality
        searchInput.addEventListener('input', () => {
            const query = searchInput.value.trim().toLowerCase();

            // Fetch all services, subservices, and products to filter
            fetch(`get_all_services_subservices_products.php?t=${new Date().getTime()}`)
                .then(response => response.json())
                .then(data => {
                    if (data.error) {
                        servicesList.innerHTML = '<p>Error loading services.</p>';
                        subservicesProducts.innerHTML = '<p>Please select a service to view its subservices and products.</p>';
                        return;
                    }

                    // Filter services
                    const filteredServices = data.services.filter(service => 
                        service.name.toLowerCase().includes(query)
                    );

                    // Update services list
                    if (filteredServices.length === 0) {
                        servicesList.innerHTML = '<p>No services found.</p>';
                        subservicesProducts.innerHTML = '<p>Please select a service to view its subservices and products.</p>';
                        serviceTitle.textContent = 'Service Details';
                    } else {
                        let servicesHtml = '';
                        filteredServices.forEach(service => {
                            const isActive = service.id == (filteredServices[0].id && !query ? filteredServices[0].id : service.id);
                            servicesHtml += `
                                <div class="service-item ${isActive ? 'active' : ''}" data-service-id="${service.id}">
                                    <i class="${service.icon || 'fas fa-tools'}"></i> 
                                    ${service.name}
                                </div>
                            `;
                        });
                        servicesList.innerHTML = servicesHtml;

                        // Reattach event listeners to new service items
                        const newServiceItems = servicesList.querySelectorAll('.service-item');
                        newServiceItems.forEach(item => {
                            item.addEventListener('click', () => {
                                const serviceId = item.getAttribute('data-service-id');
                                newServiceItems.forEach(i => i.classList.remove('active'));
                                item.classList.add('active');
                                fetch(`set_last_service.php?service_id=${serviceId}`, { method: 'POST' })
                                    .catch(error => console.error('Error setting last service:', error));
                                fetchSubservicesAndProducts(serviceId);
                            });
                        });

                        // Filter subservices and products for the first matching service
                        const firstService = filteredServices[0];
                        if (firstService) {
                            serviceTitle.textContent = firstService.name;
                            let subservicesHtml = '';
                            const filteredSubservices = firstService.subservices.filter(subservice => 
                                subservice.name.toLowerCase().includes(query) ||
                                subservice.products.some(product => product.name.toLowerCase().includes(query))
                            );

                            if (filteredSubservices.length === 0) {
                                subservicesProducts.innerHTML = '<p>No matching subservices or products found.</p>';
                            } else {
                                filteredSubservices.forEach(subservice => {
                                    subservicesHtml += `
                                        <div class="subservice-container">
                                            <h3>${subservice.name}</h3>
                                    `;
                                    const filteredProducts = subservice.products.filter(product => 
                                        product.name.toLowerCase().includes(query)
                                    );
                                    if (filteredProducts.length === 0 && !subservice.name.toLowerCase().includes(query)) {
                                        subservicesHtml += '<p>No matching products found.</p>';
                                    } else {
                                        subservicesHtml += '<div class="products-list">';
                                        const productsToShow = query ? filteredProducts : subservice.products;
                                        productsToShow.forEach(product => {
                                            subservicesHtml += `
                                                <div class="product-card">
                                                    ${product.image ? `<img src="${product.image}" alt="${product.name}">` : '<div style="width: 100px; height: 100px; background: #e9ecef; border-radius: 10px;"></div>'}
                                                    <div class="product-details">
                                                        <div class="product-info">
                                                            <h5>${product.name}</h5>
                                                            <p class="description">${product.description || 'No description available'}</p>
                                                            <p class="price">Price: ₹${parseFloat(product.price).toFixed(2)}</p>
                                                        </div>
                                                        <button class="add-btn" data-product-id="${product.id}" data-product-name="${product.name}">Add</button>
                                                    </div>
                                                </div>
                                            `;
                                        });
                                        subservicesHtml += '</div>';
                                    }
                                    subservicesHtml += '</div>';
                                });
                                subservicesProducts.innerHTML = subservicesHtml;

                                // Reattach event listeners to add buttons
                                attachAddToCartListeners();
                            }
                        } else {
                            subservicesProducts.innerHTML = '<p>Please select a service to view its subservices and products.</p>';
                        }
                    }
                })
                .catch(error => {
                    console.error('Error fetching data for search:', error);
                    servicesList.innerHTML = '<p>Error loading services.</p>';
                    subservicesProducts.innerHTML = '<p>Error loading subservices and products.</p>';
                });
        });

        // Set the active service based on the last selected service ID
        const lastServiceId = '<?php echo $_SESSION['last_service_id'] ?? 0; ?>';
        if (lastServiceId && serviceItems.length > 0) {
            const activeItem = Array.from(serviceItems).find(item => item.getAttribute('data-service-id') == lastServiceId);
            if (activeItem) {
                activeItem.click();
            } else {
                serviceItems[0].click();
            }
        } else if (serviceItems.length > 0) {
            serviceItems[0].click();
        }

        // Attach event listeners to add buttons on initial load
        attachAddToCartListeners();

        // Initial cart update
        updateCartSidebar();
    });
</script>

<?php require 'includes/footer.php'; ?>
</body>
</html>