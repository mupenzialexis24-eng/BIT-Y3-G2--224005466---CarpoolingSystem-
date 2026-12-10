<?php
namespace App\Controllers;

use App\Models\Trip;
use App\Services\Validator;
use Throwable;

class TripController
{
    private Trip $trips;

    public function __construct() { $this->trips = new Trip(); }

    public function trips(): void
    {
        $query = trim($_GET['q'] ?? '');
        render('trips/index', ['trips' => $this->trips->all($query), 'q' => $query]);
    }

    public function tripForm(): void
    {
        require_login();
        // Keep the edited record ID through both the URL and POST body.
        $id = (int) ($_GET['id'] ?? $_POST['id'] ?? 0);
        $item = $id > 0 ? $this->trips->find($id) : null;
        if ($id > 0 && !$item) {
            http_response_code(404);
            render('error', ['message' => 'Trip not found.']);
            return;
        }
        if ($item && current_user()['role'] !== 'admin' && (int)$item['driver_id'] !== (int)current_user()['user_id']) {
            http_response_code(403);
            render('error', ['message' => 'You cannot edit this trip.']);
            return;
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            verify_csrf();
            $data = $_POST;
            $data['driver_id'] = (int) current_user()['user_id'];
            // HTML datetime-local uses T; MySQL DATETIME uses a space.
            $data['departure_time'] = str_replace('T', ' ', trim($data['departure_time'] ?? ''));
            if ($data['departure_time'] !== '' && strlen($data['departure_time']) === 16) $data['departure_time'] .= ':00';

            $errors = Validator::trip($data);
            if ($errors) {
                $formItem = $data;
                $formItem['trip_id'] = $id;
                $formItem['departure_time'] = str_replace(' ', 'T', substr($formItem['departure_time'], 0, 16));
                render('trips/form', ['item' => $formItem, 'errors' => $errors]);
                return;
            }
            try {
                if ($id > 0) {
                    $this->trips->update($id, $data);
                    flash('success', 'Trip updated successfully.');
                } else {
                    $this->trips->create($data);
                    flash('success', 'Trip published successfully.');
                }
                redirect('trips');
            } catch (Throwable $error) {
                error_log('Trip save failed: ' . $error->getMessage());
                flash('error', 'Trip could not be saved. Please check the details and try again.');
                header('Location: ' . url('trip-form', $id > 0 ? ['id' => $id] : []));
                exit;
            }
        }

        // datetime-local requires YYYY-MM-DDTHH:MM, not MySQL's space format.
        if ($item) $item['departure_time'] = str_replace(' ', 'T', substr((string)$item['departure_time'], 0, 16));
        render('trips/form', ['item' => $item ?? [], 'errors' => []]);
    }

    public function tripDelete(): void
    {
        require_login();
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') { http_response_code(405); exit('POST required'); }
        verify_csrf();
        $id = (int) ($_POST['id'] ?? 0);
        $item = $this->trips->find($id);
        if (!$item || (current_user()['role'] !== 'admin' && (int)$item['driver_id'] !== (int)current_user()['user_id'])) {
            flash('error', 'Trip not found or you are not permitted to delete it.');
            redirect('trips');
        }
        try { $this->trips->delete($id); flash('success', 'Trip deleted.'); }
        catch (Throwable $error) { flash('error', 'This trip cannot be deleted while bookings refer to it.'); }
        redirect('trips');
    }
}
