<?php
require 'includes/db.php';

$selectedServiceId = isset($_GET['service_id']) ? (int)$_GET['service_id'] : 0;
$selectedSubserviceId = isset($_GET['subservice_id']) ? (int)$_GET['subservice_id'] : 0;

// Handle delete requests
if (isset($_GET['delete_product']) && isset($_GET['product_id'])) {
    $product_id = (int)$_GET['product_id'];
    try {
        $stmt = $conn->prepare("SELECT image FROM products WHERE id = :id");
        $stmt->execute(['id' => $product_id]);
        $product = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($product['image'] && file_exists($product['image'])) {
            unlink($product['image']);
        }

        $stmt = $conn->prepare("DELETE FROM products WHERE id = :id");
        $stmt->execute(['id' => $product_id]);
        $productSuccess = "Product deleted successfully!";
    } catch (PDOException $e) {
        $productError = "Failed to delete product: " . $e->getMessage();
    }
}

// Handle add/edit product
if (isset($_POST['add_product']) && isset($_POST['subservice_id'])) {
    $subservice_id = (int)$_POST['subservice_id'];
    $name = trim($_POST['name']);
    $description = trim($_POST['description']);
    $price = floatval(str_replace(',', '', trim($_POST['price'])));
    $image = '';

    if (empty($name)) {
        $productError = "Product name is required.";
    } elseif ($price < 0) {
        $productError = "Price cannot be negative.";
    } else {
        if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
            $uploadDir = 'uploads/products/';
            if (!is_dir($uploadDir)) mkdir($uploadDir, 0777, true);
            $imageName = time() . '_' . basename($_FILES['image']['name']);
            $imagePath = $uploadDir . $imageName;
            if (move_uploaded_file($_FILES['image']['tmp_name'], $imagePath)) {
                $image = $imagePath;
            } else {
                $productError = "Failed to upload image.";
            }
        }

        if (empty($productError)) {
            try {
                $stmt = $conn->prepare("INSERT INTO products (subservice_id, name, description, price, image) VALUES (:subservice_id, :name, :description, :price, :image)");
                $stmt->execute(['subservice_id' => $subservice_id, 'name' => $name, 'description' => $description, 'price' => $price, 'image' => $image]);
                $productSuccess = "Product added successfully!";
            } catch (PDOException $e) {
                $productError = "Failed to add product: " . $e->getMessage();
            }
        }
    }
}

if (isset($_POST['update_product']) && isset($_POST['product_id'])) {
    $product_id = (int)$_POST['product_id'];
    $subservice_id = (int)$_POST['subservice_id'];
    $name = trim($_POST['name']);
    $description = trim($_POST['description']);
    $price = floatval(str_replace(',', '', trim($_POST['price'])));
    $existingImage = $_POST['existing_image'];

    if (empty($name)) {
        $productError = "Product name is required.";
    } elseif ($price < 0) {
        $productError = "Price cannot be negative.";
    } else {
        $image = $existingImage;
        if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
            $uploadDir = 'uploads/products/';
            if (!is_dir($uploadDir)) mkdir($uploadDir, 0777, true);
            $imageName = time() . '_' . basename($_FILES['image']['name']);
            $imagePath = $uploadDir . $imageName;
            if (move_uploaded_file($_FILES['image']['tmp_name'], $imagePath)) {
                $image = $imagePath;
                if ($existingImage && file_exists($existingImage)) unlink($existingImage);
            } else {
                $productError = "Failed to upload image.";
            }
        }

        if (!isset($productError)) {
            try {
                $stmt = $conn->prepare("UPDATE products SET subservice_id = :subservice_id, name = :name, description = :description, price = :price, image = :image WHERE id = :id");
                $stmt->execute(['subservice_id' => $subservice_id, 'name' => $name, 'description' => $description, 'price' => $price, 'image' => $image, 'id' => $product_id]);
                $productSuccess = "Product updated successfully!";
            } catch (PDOException $e) {
                $productError = "Failed to update product: " . $e->getMessage();
            }
        }
    }
}

// Fetch product for editing
$editProduct = null;
if (isset($_GET['edit_product']) && isset($_GET['product_id'])) {
    $product_id = (int)$_GET['product_id'];
    try {
        $stmt = $conn->prepare("SELECT p.*, s.service_id FROM products p JOIN subservices s ON p.subservice_id = s.id WHERE p.id = :id");
        $stmt->execute(['id' => $product_id]);
        $editProduct = $stmt->fetch(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        $productError = "Failed to load product for editing: " . $e->getMessage();
    }
}

// Fetch subservices and products
$subservices = [];
if ($selectedServiceId > 0) {
    try {
        $stmt = $conn->prepare("SELECT * FROM subservices WHERE service_id = :service_id");
        $stmt->execute(['service_id' => $selectedServiceId]);
        $subservices = $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        $subservices = [];
    }
}

$products = [];
if ($selectedSubserviceId > 0) {
    try {
        $stmt = $conn->prepare("SELECT * FROM products WHERE subservice_id = :subservice_id");
        $stmt->execute(['subservice_id' => $selectedSubserviceId]);
        $products = $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        $products = [];
    }
}
?>

<h2>Manage Products for Subservice ID: <?php echo $selectedSubserviceId; ?></h2>
<?php if (isset($productSuccess)): ?>
    <div class='alert alert-success'><?php echo htmlspecialchars($productSuccess); ?></div>
<?php endif; ?>
<?php if (isset($productError)): ?>
    <div class='alert alert-danger'><?php echo htmlspecialchars($productError); ?></div>
<?php endif; ?>
<?php if (!$selectedServiceId): ?>
    <p>Please select a service from the sidebar to manage products.</p>
<?php elseif (!$selectedSubserviceId): ?>
    <p>Please select a subservice from the sidebar to manage products.</p>
<?php else: ?>
    <div class="card p-4 mb-4">
        <h4><?php echo $editProduct ? 'Edit Product' : 'Add New Product'; ?></h4>
        <form method="POST" enctype="multipart/form-data">
            <?php if ($editProduct): ?>
                <input type="hidden" name="product_id" value="<?php echo htmlspecialchars($editProduct['id']); ?>">
                <input type="hidden" name="existing_image" value="<?php echo htmlspecialchars($editProduct['image']); ?>">
                <input type="hidden" name="update_product" value="1">
            <?php else: ?>
                <input type="hidden" name="subservice_id" value="<?php echo htmlspecialchars($selectedSubserviceId); ?>">
                <input type="hidden" name="add_product" value="1">
            <?php endif; ?>
            <div class="mb-3">
                <label class="form-label">Subservice</label>
                <select name="subservice_id" class="form-control" required <?php echo $editProduct ? 'onchange="updateUrl(this.value)"' : ''; ?>>
                    <?php foreach ($subservices as $subservice): ?>
                        <option value="<?php echo htmlspecialchars($subservice['id']); ?>" <?php echo ($editProduct && $subservice['id'] == $editProduct['subservice_id']) || (!$editProduct && $subservice['id'] == $selectedSubserviceId) ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($subservice['name']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="mb-3">
                <label class="form-label">Product Name</label>
                <input type="text" name="name" class="form-control" value="<?php echo htmlspecialchars($editProduct ? $editProduct['name'] : ''); ?>" required>
            </div>
            <div class="mb-3">
                <label class="form-label">Description</label>
                <textarea name="description" class="form-control" rows="3"><?php echo htmlspecialchars($editProduct ? $editProduct['description'] : ''); ?></textarea>
            </div>
            <div class="mb-3">
                <label class="form-label">Price (₹)</label>
                <input type="number" name="price" class="form-control" step="0.01" min="0" value="<?php echo htmlspecialchars($editProduct ? $editProduct['price'] : '0.00'); ?>" required>
            </div>
            <div class="mb-3">
                <label class="form-label">Image</label>
                <input type="file" name="image" class="form-control" accept="image/*" <?php echo $editProduct ? '' : 'required'; ?>>
                <?php if ($editProduct && $editProduct['image']): ?>
                    <img src="<?php echo htmlspecialchars($editProduct['image']); ?>" alt="Product Image" class="product-image mt-2">
                <?php endif; ?>
            </div>
            <button type="submit" class="btn <?php echo $editProduct ? 'btn-update-product' : 'btn-add-product'; ?> w-100">
                <?php echo $editProduct ? 'Update Product' : 'Add Product'; ?>
            </button>
        </form>
    </div>
    <h4>Existing Products</h4>
    <?php if (empty($products)): ?>
        <p>No products found for this subservice.</p>
    <?php else: ?>
        <div class="row">
            <?php foreach ($products as $product): ?>
                <div class="col-md-4 mb-3">
                    <div class="card p-3">
                        <h5><?php echo htmlspecialchars($product['name']); ?></h5>
                        <p class="card-text"><strong>Price:</strong> ₹<?php echo number_format($product['price'], 2); ?></p>
                        <p class="card-text product-description"><strong>Description:</strong> <?php echo htmlspecialchars($product['description'] ?? 'No description available'); ?></p>
                        <?php if ($product['image']): ?>
                            <img src="<?php echo htmlspecialchars($product['image']); ?>" alt="<?php echo htmlspecialchars($product['name']); ?>" class="product-image mb-2">
                        <?php else: ?>
                            <p class="card-text">No image available.</p>
                        <?php endif; ?>
                        <p class="card-text"><small>Created: <?php echo htmlspecialchars($product['created_at']); ?></small></p>
                        <div class="mt-2">
                            <a href="admin_panel.php?page=product&service_id=<?php echo htmlspecialchars($selectedServiceId); ?>&subservice_id=<?php echo htmlspecialchars($selectedSubserviceId); ?>&edit_product=1&product_id=<?php echo htmlspecialchars($product['id']); ?>" class="btn btn-edit">Edit</a>
                            <a href="admin_panel.php?page=product&service_id=<?php echo htmlspecialchars($selectedServiceId); ?>&subservice_id=<?php echo htmlspecialchars($selectedSubserviceId); ?>&delete_product=1&product_id=<?php echo htmlspecialchars($product['id']); ?>" class="btn btn-delete" onclick="return confirm('Are you sure you want to delete this product?');">Delete</a>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
<?php endif; ?>