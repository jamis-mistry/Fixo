<?php
// Start output buffering to prevent header errors
ob_start();

// Check if session is not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
} else {
    error_log("Session already active before admin_assign_provider.php at " . __FILE__ . " line " . __LINE__);
}

require 'includes/db.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: login.php");
    ob_end_flush();
    exit();
}

// Handle provider assignment
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['select_provider'])) {
    $booking_id = isset($_POST['booking_id']) ? (int)$_POST['booking_id'] : 0;
    $service_id = isset($_POST['service_id']) ? (int)$_POST['service_id'] : 0;
    $provider_id = isset($_POST['provider_id']) ? (int)$_POST['provider_id'] : 0;

    if ($booking_id && $service_id && $provider_id) {
        try {
            // Fetch booking details to get day and time slot
            $stmt = $conn->prepare("SELECT day, time_slot FROM bookings WHERE id = :booking_id");
            $stmt->execute(['booking_id' => $booking_id]);
            $booking = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$booking) {
                throw new Exception("Booking not found.");
            }

            $booking_day = strtolower($booking['day']);
            $booking_time = $booking['time_slot'];
            $time_parts = explode(' - ', $booking_time);
            $booking_start = isset($time_parts[0]) ? trim($time_parts[0]) : $booking_time;
            $booking_end = isset($time_parts[1]) ? trim($time_parts[1]) : $booking_start;

            // Normalize time formats (remove seconds if present)
            $booking_start = date('H:i', strtotime($booking_start));
            $booking_end = date('H:i', strtotime($booking_end));

            // Check if the provider offers the service
            $stmt = $conn->prepare("
                SELECT COUNT(*) FROM provider_services 
                WHERE provider_id = :provider_id AND service_id = :service_id
            ");
            $stmt->execute(['provider_id' => $provider_id, 'service_id' => $service_id]);
            if ($stmt->fetchColumn() == 0) {
                throw new Exception("Selected provider does not offer this service.");
            }

            // Check provider availability
            $stmt = $conn->prepare("
                SELECT COUNT(*) FROM provider_availability 
                WHERE provider_id = :provider_id 
                AND LOWER(day_of_week) = :day_of_week 
                AND start_time <= :start_time 
                AND end_time >= :end_time
            ");
            $stmt->execute([
                'provider_id' => $provider_id,
                'day_of_week' => $booking_day,
                'start_time' => $booking_start,
                'end_time' => $booking_end
            ]);
            if ($stmt->fetchColumn() == 0) {
                throw new Exception("Selected provider is not available at the requested time.");
            }

            // Insert or update the provider assignment for this service in the booking
            $stmt = $conn->prepare("
                INSERT INTO booking_service_assignments (booking_id, service_id, provider_id)
                VALUES (:booking_id, :service_id, :provider_id)
                ON DUPLICATE KEY UPDATE provider_id = :provider_id
            ");
            $stmt->execute([
                'booking_id' => $booking_id,
                'service_id' => $service_id,
                'provider_id' => $provider_id
            ]);

            // Check if all services in the booking have a provider assigned
            $stmt = $conn->prepare("SELECT service_ids FROM bookings WHERE id = :booking_id");
            $stmt->execute(['booking_id' => $booking_id]);
            $booking = $stmt->fetch(PDO::FETCH_ASSOC);
            $service_ids = json_decode($booking['service_ids'], true);

            $stmt = $conn->prepare("
                SELECT COUNT(*) as assigned_count
                FROM booking_service_assignments
                WHERE booking_id = :booking_id
            ");
            $stmt->execute(['booking_id' => $booking_id]);
            $assigned_count = $stmt->fetch(PDO::FETCH_ASSOC)['assigned_count'];

            if ($assigned_count >= count($service_ids)) {
                // All services have a provider assigned, update booking status to 'pending'
                $stmt = $conn->prepare("UPDATE bookings SET status = 'pending' WHERE id = :booking_id");
                $stmt->execute(['booking_id' => $booking_id]);
            }

            $message = "Provider assigned successfully! Booking is now pending for provider action.";
            header("Location: http://localhost/fixo/admin_panel.php?page=assign_provider");
            ob_end_flush();
            exit();
        } catch (Exception $e) {
            $message = "Error assigning provider: " . $e->getMessage();
        }
    } else {
        $message = "Invalid booking, service, or provider.";
    }
}

// Fetch all services
$services = [];
try {
    $stmt = $conn->prepare("SELECT id, name FROM services ORDER BY name ASC");
    $stmt->execute();
    $services = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $message = "Error fetching services: " . $e->getMessage();
}

// Fetch bookings with customer details, including product_ids, day, and time_slot
$bookings = [];
try {
    $stmt = $conn->prepare("
        SELECT b.id, b.service_ids, b.product_ids, b.total_price, b.status, b.day, b.time_slot,
               u.name AS customer_name, u.phone, u.address
        FROM bookings b
        LEFT JOIN users u ON b.customer_id = u.id
        WHERE b.status = 'pending'
        ORDER BY b.created_at DESC
    ");
    $stmt->execute();
    $bookings = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $message = "Error fetching bookings: " . $e->getMessage();
}

// Fetch existing provider assignments
$assignments = [];
try {
    $stmt = $conn->prepare("
        SELECT bsa.booking_id, bsa.service_id, bsa.provider_id, u.name AS provider_name
        FROM booking_service_assignments bsa
        LEFT JOIN users u ON bsa.provider_id = u.id
    ");
    $stmt->execute();
    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        $assignments[$row['booking_id'] . '-' . $row['service_id']] = [
            'provider_id' => $row['provider_id'],
            'provider_name' => $row['provider_name']
        ];
    }
} catch (PDOException $e) {
    $message = "Error fetching assignments: " . $e->getMessage();
}

// Fetch product names for each booking
$bookingProducts = [];
foreach ($bookings as $booking) {
    $bookingId = $booking['id'];
    $productIds = json_decode($booking['product_ids'], true);

    $bookingProducts[$bookingId] = [];
    if (is_array($productIds) && !empty($productIds)) {
        try {
            $placeholders = implode(',', array_fill(0, count($productIds), '?'));
            $stmt = $conn->prepare("
                SELECT p.id, p.name, p.subservice_id, s.service_id
                FROM products p
                LEFT JOIN subservices s ON p.subservice_id = s.id
                WHERE p.id IN ($placeholders)
            ");
            $stmt->execute($productIds);
            $products = $stmt->fetchAll(PDO::FETCH_ASSOC);

            foreach ($products as $product) {
                $bookingProducts[$bookingId][] = [
                    'name' => $product['name'],
                    'service_id' => $product['service_id']
                ];
            }
        } catch (PDOException $e) {
            $message = "Error fetching products for booking ID $bookingId: " . $e->getMessage();
        }
    }
}

// Calculate price breakdown per service for each booking
$bookingServicePrices = [];
foreach ($bookings as $booking) {
    $bookingId = $booking['id'];
    $serviceIds = json_decode($booking['service_ids'], true);
    $productIds = json_decode($booking['product_ids'], true);

    $bookingServicePrices[$bookingId] = [];

    if (is_array($serviceIds) && !empty($serviceIds) && is_array($productIds) && !empty($productIds)) {
        try {
            $placeholders = implode(',', array_fill(0, count($productIds), '?'));
            $stmt = $conn->prepare("
                SELECT p.id, p.price, p.subservice_id, s.service_id
                FROM products p
                LEFT JOIN subservices s ON p.subservice_id = s.id
                WHERE p.id IN ($placeholders)
            ");
            $stmt->execute($productIds);
            $products = $stmt->fetchAll(PDO::FETCH_ASSOC);

            $servicePrices = array_fill_keys($serviceIds, 0);
            foreach ($products as $product) {
                $serviceId = $product['service_id'];
                if (in_array($serviceId, $serviceIds)) {
                    $servicePrices[$serviceId] += $product['price'];
                }
            }

            $totalProductPrice = array_sum($servicePrices);
            $bookingTotalPrice = $booking['total_price'];

            if ($totalProductPrice > 0) {
                foreach ($servicePrices as $serviceId => $price) {
                    $proportion = $price / $totalProductPrice;
                    $adjustedPrice = $bookingTotalPrice * $proportion;
                    $bookingServicePrices[$bookingId][$serviceId] = round($adjustedPrice, 2);
                }
            } else {
                $numServices = count($serviceIds);
                $splitPrice = $bookingTotalPrice / $numServices;
                foreach ($serviceIds as $serviceId) {
                    $bookingServicePrices[$bookingId][$serviceId] = round($splitPrice, 2);
                }
            }
        } catch (PDOException $e) {
            $message = "Error calculating service prices for booking ID $bookingId: " . $e->getMessage();
            $numServices = count($serviceIds);
            $splitPrice = $booking['total_price'] / $numServices;
            foreach ($serviceIds as $serviceId) {
                $bookingServicePrices[$bookingId][$serviceId] = round($splitPrice, 2);
            }
        }
    } else {
        if (is_array($serviceIds) && !empty($serviceIds)) {
            $numServices = count($serviceIds);
            $splitPrice = $booking['total_price'] / $numServices;
            foreach ($serviceIds as $serviceId) {
                $bookingServicePrices[$bookingId][$serviceId] = round($splitPrice, 2);
            }
        }
    }
}

// Fetch provider availability
$providerAvailability = [];
try {
    $stmt = $conn->prepare("SELECT provider_id, day_of_week, start_time, end_time FROM provider_availability");
    $stmt->execute();
    $providerAvailability = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $message = "Error fetching provider availability: " . $e->getMessage();
}

// Organize bookings by service, splitting multi-service bookings into separate entries
$bookingsByService = [];
foreach ($services as $service) {
    $serviceId = $service['id'];
    $bookingsByService[$serviceId] = [
        'service_name' => $service['name'],
        'bookings' => []
    ];
}

foreach ($bookings as $booking) {
    $bookingId = $booking['id'];
    $serviceIds = json_decode($booking['service_ids'], true);

    if (is_array($serviceIds) && !empty($serviceIds)) {
        foreach ($serviceIds as $serviceId) {
            if (isset($bookingsByService[$serviceId])) {
                // Filter products for this specific service
                $relevantProducts = array_filter($bookingProducts[$bookingId], function($product) use ($serviceId) {
                    return $product['service_id'] == $serviceId;
                });

                $productNames = array_map(function($product) {
                    return $product['name'];
                }, $relevantProducts);

                $bookingEntry = [
                    'id' => $booking['id'],
                    'customer_name' => $booking['customer_name'],
                    'phone' => $booking['phone'],
                    'address' => $booking['address'],
                    'total_price' => $bookingServicePrices[$bookingId][$serviceId] ?? 0,
                    'status' => $booking['status'],
                    'service_id' => $serviceId,
                    'day' => $booking['day'],
                    'time_slot' => $booking['time_slot'],
                    'products' => $productNames // Add product names to the booking entry
                ];
                $bookingsByService[$serviceId]['bookings'][] = $bookingEntry;
            }
        }
    }
}
?>

<div class="card">
    <div class="card-header">Pending Bookings by Service</div>
    <div class="card-body">
        <?php if (isset($message)): ?>
            <div class="alert <?php echo strpos($message, 'success') !== false ? 'alert-success' : 'alert-danger'; ?>">
                <?php echo htmlspecialchars($message); ?>
            </div>
        <?php endif; ?>

        <?php if (empty($bookings)): ?>
            <p>No pending bookings found.</p>
        <?php else: ?>
            <?php foreach ($bookingsByService as $serviceId => $serviceData): ?>
                <?php if (!empty($serviceData['bookings'])): ?>
                    <div class="service-section mb-4">
                        <h4 class="service-title"><?php echo htmlspecialchars($serviceData['service_name']); ?></h4>
                        <table class="table table-striped">
                            <thead>
                                <tr>
                                    <th>Customer Name</th>
                                    <th>Phone</th>
                                    <th>Address</th>
                                    <th>Products</th>
                                    <th>Total Amount</th>
                                    <th>Assigned Provider</th>
                                    <th>Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($serviceData['bookings'] as $booking): ?>
                                    <?php
                                    $assignmentKey = $booking['id'] . '-' . $booking['service_id'];
                                    $assignedProvider = $assignments[$assignmentKey] ?? null;
                                    ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($booking['customer_name'] ?? 'Unknown'); ?></td>
                                        <td><?php echo htmlspecialchars($booking['phone'] ?? 'Not provided'); ?></td>
                                        <td><?php echo htmlspecialchars($booking['address'] ?? 'Not provided'); ?></td>
                                        <td>
                                            <?php
                                            if (!empty($booking['products'])) {
                                                echo htmlspecialchars(implode(', ', $booking['products']));
                                            } else {
                                                echo 'No products specified';
                                            }
                                            ?>
                                        </td>
                                        <td>₹<?php echo number_format($booking['total_price'] ?? 0, 2); ?></td>
                                        <td><?php echo htmlspecialchars($assignedProvider['provider_name'] ?? 'Not assigned'); ?></td>
                                        <td>
                                            <?php if (!$assignedProvider): ?>
                                                <button class="btn btn-primary select-btn" 
                                                        data-booking-id="<?php echo htmlspecialchars($booking['id']); ?>" 
                                                        data-service-id="<?php echo htmlspecialchars($booking['service_id']); ?>"
                                                        data-booking-day="<?php echo htmlspecialchars($booking['day'] ?? ''); ?>"
                                                        data-booking-time="<?php echo htmlspecialchars($booking['time_slot'] ?? ''); ?>">
                                                    Select
                                                </button>
                                            <?php else: ?>
                                                <button class="btn btn-secondary" disabled>Assigned</button>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
</div>

<!-- Modal for Provider Selection -->
<div class="modal" id="providerModal" style="display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0, 0, 0, 0.5); z-index: 1000; align-items: center; justify-content: center;">
    <div class="modal-content" style="background: #fff; padding: 20px; width: 500px; max-width: 90%; border-radius: 10px; box-shadow: 0 5px 15px rgba(0, 0, 0, 0.3);">
        <h3>Select a Provider</h3>
        <form method="POST" id="providerForm">
            <input type="hidden" name="booking_id" id="modalBookingId">
            <input type="hidden" name="service_id" id="modalServiceId">
            <div class="mb-3">
                <label for="modalProviderId" class="form-label">Available Providers</label>
                <select name="provider_id" id="modalProviderId" class="form-select" required>
                    <option value="">Select a Provider</option>
                </select>
            </div>
            <div id="providerAvailability" class="mb-3"></div>
            <button type="submit" name="select_provider" class="btn btn-primary">Assign Provider</button>
            <button type="button" class="btn btn-secondary" onclick="closeModal()">Close</button>
        </form>
    </div>
</div>

<style>
    .card {
        border: none;
        border-radius: 15px;
        box-shadow: 0 5px 20px rgba(0, 0, 0, 0.05);
        margin-bottom: 20px;
        background: #ffffff;
    }
    .card-header {
        background: #f8f9fa;
        border-bottom: 1px solid #e9ecef;
        padding: 10px 15px;
        font-weight: 600;
        color: #1a2526;
    }
    .card-body {
        padding: 15px;
    }
    .service-section {
        margin-bottom: 2rem;
    }
    .service-title {
        font-size: 1.5rem;
        color: #e83e8c;
        margin-bottom: 1rem;
        border-bottom: 2px solid #ff6f91;
        padding-bottom: 0.5rem;
    }
    .table {
        width: 100%;
        margin-bottom: 1rem;
        color: #212529;
    }
    .table th,
    .table td {
        padding: 0.75rem;
        vertical-align: top;
        border-top: 1px solid #dee2e6;
    }
    .table thead th {
        vertical-align: bottom;
        border-bottom: 2px solid #dee2e6;
        background-color: #f8f9fa;
    }
    .table-striped tbody tr:nth-of-type(odd) {
        background-color: rgba(0, 0, 0, 0.05);
    }
    .btn-primary {
        background: linear-gradient(90deg, #e83e8c, #ff6f91);
        color: white;
        border: none;
        padding: 10px 20px;
        border-radius: 25px;
        transition: background 0.3s ease, transform 0.2s ease;
    }
    .btn-primary:hover {
        background: linear-gradient(90deg, #ff6f91, #e83e8c);
        transform: translateY(-2px);
    }
    .btn-secondary {
        background: #6c757d;
        color: white;
        border: none;
        padding: 10px 20px;
        border-radius: 25px;
    }
    .provider-unavailable {
        color: #dc3545;
        font-weight: 500;
    }
</style>

<script>
    document.addEventListener('DOMContentLoaded', () => {
        const selectButtons = document.querySelectorAll('.select-btn');
        const modal = document.getElementById('providerModal');
        const modalProviderSelect = document.getElementById('modalProviderId');
        const modalBookingId = document.getElementById('modalBookingId');
        const modalServiceId = document.getElementById('modalServiceId');
        const providerAvailabilityDiv = document.getElementById('providerAvailability');

        // Provider availability data from PHP
        const providerAvailability = <?php echo json_encode($providerAvailability); ?>;
        console.log('Provider Availability:', providerAvailability);

        selectButtons.forEach(button => {
            button.addEventListener('click', () => {
                const bookingId = button.getAttribute('data-booking-id');
                const serviceId = button.getAttribute('data-service-id');
                const bookingDay = button.getAttribute('data-booking-day');
                const bookingTime = button.getAttribute('data-booking-time');

                console.log('Booking Details:', {
                    bookingId: bookingId,
                    serviceId: serviceId,
                    bookingDay: bookingDay,
                    bookingTime: bookingTime
                });

                // Parse booking time
                let bookingStart, bookingEnd;
                if (bookingTime && bookingTime.includes('-')) {
                    [bookingStart, bookingEnd] = bookingTime.split(' - ').map(time => {
                        // Normalize time format to HH:MM
                        return dateFormat(time.trim());
                    });
                } else {
                    bookingStart = bookingTime ? dateFormat(bookingTime.trim()) : '';
                    bookingEnd = bookingStart;
                }

                console.log('Parsed Booking Time:', { bookingStart, bookingEnd });

                // Fetch providers for this service and filter by availability
                fetchProviders(serviceId, bookingDay, bookingStart, bookingEnd).then(providers => {
                    console.log('Filtered Providers:', providers);

                    // Populate the modal with providers
                    modalProviderSelect.innerHTML = '<option value="">Select a Provider</option>';
                    if (providers.length === 0) {
                        modalProviderSelect.innerHTML += '<option value="" disabled>No available providers</option>';
                        providerAvailabilityDiv.innerHTML = '<p class="provider-unavailable">No providers are available for this service at the selected time.</p>';
                    } else {
                        providers.forEach(provider => {
                            const option = document.createElement('option');
                            option.value = provider.provider_id;
                            option.textContent = provider.provider_name;
                            modalProviderSelect.appendChild(option);
                        });

                        // Update availability when a provider is selected
                        modalProviderSelect.addEventListener('change', () => {
                            const selectedProviderId = modalProviderSelect.value;
                            providerAvailabilityDiv.innerHTML = '';

                            if (selectedProviderId) {
                                const providerAvail = providerAvailability.filter(avail => 
                                    avail.provider_id == selectedProviderId
                                );
                                const matchingAvailability = providerAvail.filter(avail => 
                                    avail.day_of_week.toLowerCase() === (bookingDay || '').toLowerCase() && 
                                    (!bookingStart || avail.start_time <= bookingStart) && 
                                    (!bookingEnd || avail.end_time >= bookingEnd)
                                );

                                if (matchingAvailability.length > 0) {
                                    providerAvailabilityDiv.innerHTML = `
                                        <p><strong>Availability:</strong></p>
                                        <ul>
                                            <li>${bookingDay}: ${bookingTime} (Available within ${matchingAvailability[0].start_time} - ${matchingAvailability[0].end_time})</li>
                                        </ul>
                                    `;
                                } else {
                                    providerAvailabilityDiv.innerHTML = `
                                        <p><strong>Provider Availability:</strong></p>
                                        <ul>
                                            ${providerAvail.map(avail => `<li>${avail.day_of_week}: ${avail.start_time} - ${avail.end_time}</li>`).join('')}
                                        </ul>
                                    `;
                                }
                            } else {
                                providerAvailabilityDiv.innerHTML = '<p>Select a provider to see availability.</p>';
                            }
                        }, { once: true }); // Ensure the event listener is added only once per modal open
                    }

                    // Set the booking ID and service ID in the form
                    modalBookingId.value = bookingId;
                    modalServiceId.value = serviceId;

                    // Show the modal
                    modal.style.display = 'flex';
                }).catch(error => {
                    console.error('Error fetching providers:', error);
                    alert('Error fetching providers: ' + error);
                });
            });
        });

        window.closeModal = function() {
            modal.style.display = 'none';
            providerAvailabilityDiv.innerHTML = '';
            modalProviderSelect.value = '';
        };

        // Function to normalize time format to HH:MM
        function dateFormat(time) {
            if (!time) return '';
            // If time includes seconds (HH:MM:SS), strip them
            if (time.includes(':')) {
                const parts = time.split(':');
                if (parts.length === 3) {
                    return `${parts[0]}:${parts[1]}`; // Return HH:MM
                }
            }
            return time; // Already in HH:MM format
        }

        // Function to fetch providers for a given service and filter by availability
        function fetchProviders(serviceId, bookingDay, bookingStart, bookingEnd) {
            return new Promise((resolve, reject) => {
                try {
                    const allProviders = <?php
                        $allProviders = [];
                        foreach ($services as $service) {
                            $stmt = $conn->prepare("
                                SELECT DISTINCT ps.provider_id, u.name AS provider_name
                                FROM provider_services ps
                                JOIN users u ON ps.provider_id = u.id
                                WHERE ps.service_id = :service_id
                            ");
                            $stmt->execute(['service_id' => $service['id']]);
                            $allProviders[$service['id']] = $stmt->fetchAll(PDO::FETCH_ASSOC);
                        }
                        echo json_encode($allProviders);
                    ?>;
                    let providers = allProviders[serviceId] || [];

                    console.log('Providers for Service ID ' + serviceId + ':', providers);

                    // Normalize provider availability times
                    providerAvailability.forEach(avail => {
                        avail.start_time = dateFormat(avail.start_time);
                        avail.end_time = dateFormat(avail.end_time);
                    });

                    // Filter providers by availability
                    const availableProviders = providers.filter(provider => {
                        const providerAvail = providerAvailability.filter(avail => 
                            avail.provider_id == provider.provider_id
                        );
                        const matchingAvail = providerAvail.some(avail => {
                            const dayMatch = avail.day_of_week.toLowerCase() === (bookingDay || '').toLowerCase();
                            const startMatch = !bookingStart || avail.start_time <= bookingStart;
                            const endMatch = !bookingEnd || avail.end_time >= bookingEnd;
                            console.log('Checking Provider ' + provider.provider_id + ':', {
                                dayMatch: dayMatch,
                                startMatch: startMatch,
                                endMatch: endMatch,
                                providerDay: avail.day_of_week,
                                providerStart: avail.start_time,
                                providerEnd: avail.end_time,
                                bookingDay: bookingDay,
                                bookingStart: bookingStart,
                                bookingEnd: bookingEnd
                            });
                            return dayMatch && startMatch && endMatch;
                        });
                        return matchingAvail;
                    });

                    resolve(availableProviders);
                } catch (error) {
                    reject(error);
                }
            });
        }
    });
</script>

<?php
ob_end_flush();
?>