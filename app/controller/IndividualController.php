<?php
require_once __DIR__ . '/../model/individualmodel.php';

class IndividualController {
    private $model;
    private $serverViewBasePath;
    private $clientBasePath;

    public function __construct() {
        $this->model = new IndividualModel();
        $this->serverViewBasePath = __DIR__ . '/../views/individual/';
        $this->clientBasePath = __DIR__ . '/../../view/client/';
    }


    private function render(string $view, array $vars = [], bool $client = false): void {
        if (!empty($vars)) extract($vars, EXTR_SKIP);
        $base = $client ? $this->clientBasePath : $this->serverViewBasePath;
        include $base . $view;
    }

    public function index() {
        try {
            $individuals = $this->model->getAll();
            $this->render('index.php', compact('individuals'));
        } catch(Exception $e) { echo "Error: " . $e->getMessage(); }
    }

    public function create() {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') { $this->store(); return; }
        $this->render('create.php');
    }

    public function store() {
        try {
            $data = [
                'first_name' => $_POST['first_name'] ?? '',
                'middle_name' => $_POST['middle_name'] ?? '',
                'last_name' => $_POST['last_name'] ?? '',
                'district' => $_POST['district'] ?? '',
                'city' => $_POST['city'] ?? '',
                'contact_number' => $_POST['contact_number'] ?? '',
                'perm_district' => $_POST['perm_district'] ?? '',
                'perm_city' => $_POST['perm_city'] ?? '',
                'perm_contact_number' => $_POST['perm_contact_number'] ?? '',
                'post_box_no' => $_POST['post_box_no'] ?? '',
                'alternate_email' => $_POST['alternate_email'] ?? '',
                'citizenship_type' => $_POST['citizenship_type'] ?? 'citizenship',
                'date_of_issue' => $_POST['date_of_issue'] ?? null,
                'duration_of_validity' => $_POST['duration_of_validity'] ?? '',
                'gender' => $_POST['gender'] ?? 'male',
                'course_primary' => isset($_POST['course_primary']) ? 1 : 0,
                'course_telephone_no' => $_POST['course_telephone_no'] ?? '',
                'digital_signature_class1' => isset($_POST['digital_signature_class1']) ? 1 : 0,
                'digital_signature_class2' => isset($_POST['digital_signature_class2']) ? 1 : 0,
                'digital_signature_class3' => isset($_POST['digital_signature_class3']) ? 1 : 0,
                'encryption' => isset($_POST['encryption']) ? 1 : 0,
                'encryption_2years' => isset($_POST['encryption_2years']) ? 1 : 0,
                'purpose_detail' => $_POST['purpose_detail'] ?? '',
                'fees_detail' => $_POST['fees_detail'] ?? '',
                'photo_path' => '',
                'signature_path' => '',
                'citizenship_copy_path' => '',
                'display' => 1,
                'payment_status' => 'pending',
            ];

            if ($this->model->create($data)) {
                header('Location: /nccform/controllers/IndividualController.php?action=index');
                exit();
            } else {
                echo "Error creating individual entry.";
            }
        } catch(Exception $e) { echo "Error: " . $e->getMessage(); }
    }

    public function show($id) {
        try {
            $individual = $this->model->getById($id);
            $this->render('show.php', compact('individual'));
        } catch(Exception $e) { echo "Error: " . $e->getMessage(); }
    }

    public function edit($id) {
        try {
            $individual = $this->model->getById($id);
            $this->render('edit.php', compact('individual'));
        } catch(Exception $e) { echo "Error: " . $e->getMessage(); }
    }

    public function update($id) {
        try {
            $data = [
                'first_name' => $_POST['first_name'] ?? '',
                'middle_name' => $_POST['middle_name'] ?? '',
                'last_name' => $_POST['last_name'] ?? '',
                'district' => $_POST['district'] ?? '',
                'city' => $_POST['city'] ?? '',
                'contact_number' => $_POST['contact_number'] ?? '',
                'perm_district' => $_POST['perm_district'] ?? '',
                'perm_city' => $_POST['perm_city'] ?? '',
                'perm_contact_number' => $_POST['perm_contact_number'] ?? '',
                'post_box_no' => $_POST['post_box_no'] ?? '',
                'alternate_email' => $_POST['alternate_email'] ?? '',
                'citizenship_type' => $_POST['citizenship_type'] ?? 'citizenship',
                'date_of_issue' => $_POST['date_of_issue'] ?? null,
                'duration_of_validity' => $_POST['duration_of_validity'] ?? '',
                'gender' => $_POST['gender'] ?? 'male',
                'course_primary' => isset($_POST['course_primary']) ? 1 : 0,
                'course_telephone_no' => $_POST['course_telephone_no'] ?? '',
                'digital_signature_class1' => isset($_POST['digital_signature_class1']) ? 1 : 0,
                'digital_signature_class2' => isset($_POST['digital_signature_class2']) ? 1 : 0,
                'digital_signature_class3' => isset($_POST['digital_signature_class3']) ? 1 : 0,
                'encryption' => isset($_POST['encryption']) ? 1 : 0,
                'encryption_2years' => isset($_POST['encryption_2years']) ? 1 : 0,
                'purpose_detail' => $_POST['purpose_detail'] ?? '',
                'fees_detail' => $_POST['fees_detail'] ?? '',
                'display' => $_POST['display'] ?? 1,
                'payment_status' => $_POST['payment_status'] ?? 'pending',
                'payment_reference' => $_POST['payment_reference'] ?? null,
                'payment_at' => $_POST['payment_at'] ?? null,
            ];

            if ($this->model->update($id, $data)) {
                header('Location: /nccform/controllers/IndividualController.php?action=show&id=' . $id);
                exit();
            } else {
                echo "Error updating individual entry.";
            }
        } catch(Exception $e) { echo "Error: " . $e->getMessage(); }
    }

    public function delete($id) {
        try {
            if ($this->model->delete($id)) {
                header('Location: /nccform/controllers/IndividualController.php?action=index');
                exit();
            } else {
                echo "Error deleting individual entry.";
            }
        } catch(Exception $e) { echo "Error: " . $e->getMessage(); }
    }
}


if (isset($_GET['action'])) {
    $controller = new IndividualController();
    $action = $_GET['action'];
    switch($action) {
        case 'index': $controller->index(); break;
        case 'create': $controller->create(); break;
        case 'store': $controller->store(); break;
        case 'show': $controller->show($_GET['id'] ?? 0); break;
        case 'edit': $controller->edit($_GET['id'] ?? 0); break;
        case 'update': $controller->update($_GET['id'] ?? 0); break;
        case 'delete': $controller->delete($_GET['id'] ?? 0); break;
        default: $controller->index();
    }
} else {
    (new IndividualController())->index();
}
?>