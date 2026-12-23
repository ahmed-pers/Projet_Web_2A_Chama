<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../models/VehicleModel.php';

class VehicleController
{
    private VehicleModel $vehicles;
    private const TYPES = ['Car', 'SUV', 'Van', 'Motorcycle', 'Scooter', 'Bicycle'];

    public function __construct()
    {
        $this->vehicles = new VehicleModel(Database::getConnexion());
    }

    public function frontOffice(): void
    {
        $notice = '';
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
            $this->requireCsrf();
            $action = (string) ($_POST['action'] ?? '');
            $userId = (int) ($_SESSION['user_id'] ?? 0);
            if ($userId < 1) {
                header('Location: ../FixMyCity/index.php?action=auth');
                exit;
            }
            $rentalId = filter_input(INPUT_POST, 'rental_id', FILTER_VALIDATE_INT) ?: 0;
            if ($action === 'rent') {
                $vehicleId = filter_input(INPUT_POST, 'vehicle_id', FILTER_VALIDATE_INT) ?: 0;
                $days = filter_input(INPUT_POST, 'days', FILTER_VALIDATE_INT) ?: 0;
                if ($days < 1 || $days > 30 || $vehicleId < 1) {
                    $this->redirectFront('invalid_rental');
                }
                try {
                    $rentalId = $this->vehicles->rent($vehicleId, $userId, $days);
                    header('Location: transport.php?action=payment&rental_id=' . $rentalId);
                    exit;
                } catch (RuntimeException $e) {
                    $this->redirectFront('unavailable');
                }
            }
            if ($action === 'pay_demo') {
                $name = trim((string) ($_POST['payer_name'] ?? ''));
                $phoneRaw = trim((string) ($_POST['payer_phone'] ?? ''));
                $rentalId = filter_input(INPUT_POST, 'rental_id', FILTER_VALIDATE_INT) ?: 0;
                $paymentRental = $rentalId > 0 ? $this->vehicles->pendingRental($rentalId, $userId) : null;
                if (!$paymentRental) {
                    $this->redirectFront('payment_missing');
                }
                $paymentAmount = (float) $paymentRental['price_per_day'] * (int) $paymentRental['rental_days'];
                $phone = self::normalizeD17Phone($phoneRaw);
                $paymentError = '';
                if ($name === '' || mb_strlen($name) > 100) {
                    $paymentError = 'Enter the payer name (100 characters maximum).';
                } elseif ($phone === null) {
                    $paymentError = 'Enter a valid D17 wallet number: 8 Tunisian mobile digits starting with 2 (optionally with +216), e.g. 20 000 000.';
                }
                if ($paymentError !== '') {
                    http_response_code(422);
                    $payerName = $name;
                    $payerPhone = $phoneRaw;
                    require __DIR__ . '/../views/frontoffice/payment.php';
                    return;
                }
                $reference = $this->vehicles->completeDemoPayment($rentalId, $userId, $name, $phone);
                if ($reference === null) {
                    $this->redirectFront('payment_missing');
                }
                header('Location: transport.php?action=receipt&rental_id=' . $rentalId);
                exit;
            }
            if ($action === 'cancel_payment' && $rentalId > 0) {
                $this->redirectFront($this->vehicles->cancelPendingRental($rentalId, $userId) ? 'payment_cancelled' : 'payment_missing');
            }
            if ($action === 'return' && $rentalId > 0) {
                $this->redirectFront($this->vehicles->returnRental($rentalId, $userId) ? 'returned' : 'rental_missing');
            }
            http_response_code(400);
            exit('Invalid rental action.');
        }
        $action = (string) ($_GET['action'] ?? '');
        $userId = (int) ($_SESSION['user_id'] ?? 0);
        if ($action === 'payment') {
            if ($userId < 1) { header('Location: ../FixMyCity/index.php?action=auth'); exit; }
            $rentalId = filter_input(INPUT_GET, 'rental_id', FILTER_VALIDATE_INT) ?: 0;
            $paymentRental = $rentalId > 0 ? $this->vehicles->pendingRental($rentalId, $userId) : null;
            if (!$paymentRental) { $this->redirectFront('payment_missing'); }
            $paymentAmount = (float) $paymentRental['price_per_day'] * (int) $paymentRental['rental_days'];
            $paymentError = (($_GET['notice'] ?? '') === 'payment_invalid') ? 'Enter a name and a valid D17 wallet number (8 Tunisian mobile digits starting with 2).' : '';
            $payerName = (string) $paymentRental['username'];
            $payerPhone = '';
            require __DIR__ . '/../views/frontoffice/payment.php';
            return;
        }
        if ($action === 'receipt') {
            $rentalId = filter_input(INPUT_GET, 'rental_id', FILTER_VALIDATE_INT) ?: 0;
            $receipt = $rentalId > 0 ? $this->vehicles->rentalReceipt($rentalId, (($_SESSION['role'] ?? '') === 'admin') ? null : $userId) : null;
            if (!$receipt) { http_response_code(404); exit('Receipt not found.'); }
            require __DIR__ . '/../views/frontoffice/receipt.php';
            return;
        }
        $vehicles = $this->vehicles->all(true);
        $shops = $this->vehicles->shops();
        $mapStores = $this->mapStores($vehicles, $shops);
        $rentals = $userId > 0 ? $this->vehicles->activeRentals($userId) : [];
        $notices = [
            'returned' => ['success', 'Vehicle marked as returned.'],
            'unavailable' => ['error', 'That vehicle is no longer available. Please choose another.'],
            'invalid_rental' => ['error', 'Choose a rental period from 1 to 30 days.'],
            'rental_missing' => ['error', 'That active rental could not be found.'],
            'payment_missing' => ['error', 'This payment session expired or could not be found. Choose the vehicle again.'],
            'payment_cancelled' => ['success', 'Checkout cancelled. The vehicle is available again.'],
        ];
        $notice = $notices[(string) ($_GET['notice'] ?? '')] ?? null;
        require __DIR__ . '/../views/frontoffice/vehicles.php';
    }

    public function backOffice(): void
    {
        if (empty($_SESSION['user_id'])) {
            header('Location: ../FixMyCity/index.php?action=auth');
            exit;
        }
        if (($_SESSION['role'] ?? '') !== 'admin') {
            http_response_code(403);
            exit('Access denied.');
        }
        $errors = [];
        $editing = null;
        $notice = '';

        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
            $this->requireCsrf();
            if (($_POST['action'] ?? '') === 'return_rental') {
                $rentalId = filter_input(INPUT_POST, 'rental_id', FILTER_VALIDATE_INT) ?: 0;
                $this->redirect($rentalId > 0 && $this->vehicles->returnRental($rentalId) ? 'returned' : 'rental_missing');
            }
            if (($_POST['action'] ?? '') === 'cancel_pending') {
                $rentalId = filter_input(INPUT_POST, 'rental_id', FILTER_VALIDATE_INT) ?: 0;
                $this->redirect($rentalId > 0 && $this->vehicles->cancelPendingRental($rentalId) ? 'payment_cancelled' : 'rental_missing');
            }
            $id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT) ?: 0;
            if (($_POST['action'] ?? '') === 'delete') {
                if ($id > 0 && $this->vehicles->hasActiveRental($id)) $this->redirect('active_rental');
                if ($id > 0) $this->vehicles->delete($id);
                $this->redirect('deleted');
            }

            [$editing, $errors] = $this->validate($_POST);
            $hasActiveRental = $id > 0 && $this->vehicles->hasActiveRental($id);
            if ($hasActiveRental && ($editing['status'] ?? '') !== 'rented') {
                $errors[] = 'Return the active rental before changing this vehicle availability.';
            } elseif (($editing['status'] ?? '') === 'rented' && !$hasActiveRental) {
                $errors[] = 'A vehicle can only be marked rented through a renter booking so it has a return timer.';
            }
            if (!$errors) {
                if ($id > 0) {
                    $this->vehicles->update($id, $editing);
                    $this->redirect('updated');
                }
                $this->vehicles->create($editing);
                $this->redirect('created');
            }
            $editing['id'] = $id;
        } elseif (isset($_GET['edit'])) {
            $editing = $this->vehicles->find((int) $_GET['edit']);
        }

        $vehicles = $this->vehicles->all();
        $rentals = $this->vehicles->activeRentals();
        $pendingRentals = $this->vehicles->pendingRentals();
        $activeRentalByVehicle = [];
        foreach ($rentals as $rental) $activeRentalByVehicle[(int) $rental['vehicle_id']] = $rental;
        $notices = [
            'created' => ['success', 'Vehicle added.'], 'updated' => ['success', 'Vehicle updated.'], 'deleted' => ['success', 'Vehicle deleted.'],
            'active_rental' => ['error', 'Close the current rental or payment request before deleting this vehicle.'],
            'returned' => ['success', 'Rental closed and vehicle is available again.'], 'rental_missing' => ['error', 'That active rental could not be found.'],
            'payment_cancelled' => ['success', 'Pending payment cancelled and vehicle released.'],
        ];
        $notice = $notices[(string) ($_GET['notice'] ?? '')] ?? null;
        $form = $editing ?: ['id' => 0, 'name' => '', 'type' => '', 'location' => '', 'details' => '', 'price_per_day' => '', 'status' => 'available', 'latitude' => null, 'longitude' => null];
        $types = self::TYPES;
        require __DIR__ . '/../views/backoffice/vehicles.php';
    }

    public static function escape($value): string
    {
        return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
    }

    /** Validates a Tunisian D17 wallet number server-side and returns its 8-digit local form. */
    private static function normalizeD17Phone(string $raw): ?string
    {
        $clean = preg_replace('/[\s.\-]/', '', trim($raw)) ?? '';
        if (!preg_match('/^\+?[0-9]+$/', $clean)) {
            return null;
        }
        if (preg_match('/^(?:\+?216|00216)?(2[0-9]{7})$/', $clean, $matches)) {
            return $matches[1];
        }
        return null;
    }

    public static function csrfToken(): string
    {
        if (empty($_SESSION['transport_csrf'])) $_SESSION['transport_csrf'] = bin2hex(random_bytes(32));
        return $_SESSION['transport_csrf'];
    }

    private function requireCsrf(): void
    {
        $token = (string) ($_POST['csrf_token'] ?? '');
        if (empty($_SESSION['transport_csrf']) || !hash_equals($_SESSION['transport_csrf'], $token)) {
            http_response_code(403);
            exit('Invalid security token. Please go back and try again.');
        }
    }

    private function validate(array $input): array
    {
        $vehicle = [
            'name' => trim((string) ($input['name'] ?? '')),
            'type' => trim((string) ($input['type'] ?? '')),
            'location' => trim((string) ($input['location'] ?? '')),
            'details' => trim((string) ($input['details'] ?? '')),
            'price' => trim((string) ($input['price'] ?? '')),
            'status' => (string) ($input['status'] ?? 'available'),
            'latitude' => trim((string) ($input['latitude'] ?? '')),
            'longitude' => trim((string) ($input['longitude'] ?? '')),
        ];
        $errors = [];
        if ($vehicle['name'] === '' || mb_strlen($vehicle['name']) > 100) $errors[] = 'Enter a vehicle name (100 characters maximum).';
        if (!in_array($vehicle['type'], self::TYPES, true)) $errors[] = 'Choose a valid vehicle type.';
        if ($vehicle['location'] === '' || mb_strlen($vehicle['location']) > 100) $errors[] = 'Enter a location (100 characters maximum).';
        if (mb_strlen($vehicle['details']) > 255) $errors[] = 'Details must be 255 characters or fewer.';
        if (!is_numeric($vehicle['price']) || (float) $vehicle['price'] <= 0) $errors[] = 'Enter a price greater than zero.';
        if (!in_array($vehicle['status'], ['available', 'rented', 'maintenance'], true)) $errors[] = 'Choose a valid status.';
        $hasLatitude = $vehicle['latitude'] !== '';
        $hasLongitude = $vehicle['longitude'] !== '';
        if ($hasLatitude !== $hasLongitude) $errors[] = 'Enter both map coordinates, or leave both blank.';
        if ($hasLatitude && $hasLongitude) {
            if (!is_numeric($vehicle['latitude']) || (float) $vehicle['latitude'] < -90 || (float) $vehicle['latitude'] > 90) $errors[] = 'Latitude must be between -90 and 90.';
            if (!is_numeric($vehicle['longitude']) || (float) $vehicle['longitude'] < -180 || (float) $vehicle['longitude'] > 180) $errors[] = 'Longitude must be between -180 and 180.';
        }
        $vehicle['latitude'] = $hasLatitude && is_numeric($vehicle['latitude']) ? (float) $vehicle['latitude'] : null;
        $vehicle['longitude'] = $hasLongitude && is_numeric($vehicle['longitude']) ? (float) $vehicle['longitude'] : null;
        return [$vehicle, $errors];
    }

    private function mapStores(array $vehicles, array $shops = []): array
    {
        $cities = [
            'tunis centre' => [36.8008, 10.1800], 'tunis' => [36.8065, 10.1815],
            'la marsa' => [36.8782, 10.3247], 'sousse' => [35.8256, 10.6369],
            'sfax' => [34.7406, 10.7603], 'monastir' => [35.7643, 10.8113],
            'bizerte' => [37.2744, 9.8739], 'nabeul' => [36.4513, 10.7357],
            'hammamet' => [36.4000, 10.6167], 'kairouan' => [35.6781, 10.0963],
            'gabes' => [33.8815, 10.0982], 'mahdia' => [35.5047, 11.0622],
            'ariana' => [36.8625, 10.1956], 'ben arous' => [36.7531, 10.2189],
        ];
        $stores = [];
        foreach ($shops as $shop) {
            $name = trim((string) $shop['name']);
            $key = mb_strtolower($name);
            $stores[$key] = [
                'name' => $name,
                'city' => (string) ($shop['city'] ?? ''),
                'address' => (string) ($shop['address'] ?? ''),
                'phone' => (string) ($shop['phone'] ?? ''),
                'hours' => (string) ($shop['hours'] ?? ''),
                'available' => 0,
                'lat' => is_numeric($shop['latitude'] ?? null) ? (float) $shop['latitude'] : null,
                'lng' => is_numeric($shop['longitude'] ?? null) ? (float) $shop['longitude'] : null,
                'precision' => 'Exact store coordinates',
            ];
        }
        foreach ($vehicles as $vehicle) {
            $storeName = trim((string) $vehicle['location']);
            $key = mb_strtolower($storeName);
            $exact = is_numeric($vehicle['latitude'] ?? null) && is_numeric($vehicle['longitude'] ?? null);
            $coords = $exact ? [(float) $vehicle['latitude'], (float) $vehicle['longitude']] : null;
            if (!$coords) {
                foreach ($cities as $city => $cityCoords) {
                    if ($key === $city || str_contains($key, $city)) { $coords = $cityCoords; break; }
                }
            }
            if (!isset($stores[$key])) {
                $stores[$key] = ['name' => $storeName, 'city' => '', 'address' => '', 'phone' => '', 'hours' => '', 'available' => 0, 'lat' => $coords[0] ?? null, 'lng' => $coords[1] ?? null, 'precision' => $exact ? 'Exact store coordinates' : 'Approximate city-center location'];
            } elseif ($exact && $stores[$key]['precision'] !== 'Exact store coordinates') {
                $stores[$key]['lat'] = $coords[0]; $stores[$key]['lng'] = $coords[1]; $stores[$key]['precision'] = 'Exact store coordinates';
            }
            $stores[$key]['available']++;
        }
        return array_values($stores);
    }

    private function redirect(string $notice): void
    {
        header('Location: transport.php?notice=' . rawurlencode($notice));
        exit;
    }

    private function redirectFront(string $notice): void
    {
        header('Location: transport.php?notice=' . rawurlencode($notice) . '#my-rentals');
        exit;
    }
}
