<?php

error_reporting(E_ALL);
ini_set('display_errors', 1);
ini_set('log_errors', 1);
ini_set('error_log', __DIR__ . '/../../logs/php_errors.log');


require_once __DIR__ . '/../model/individualModel.php';
require_once __DIR__ . '/../model/institutionalModel.php';
require_once __DIR__ . '/../model/otpModel.php';
require_once __DIR__ . '/../model/oldCertificateModel.php';
require_once __DIR__ . '/../model/adminModel.php';
require_once __DIR__ . '/../model/userModel.php';
require_once __DIR__ . '/../model/priceModel.php';
require_once __DIR__ . '/../model/settingsModel.php';
require_once __DIR__ . '/../cron/certificate_notifications.php';

class ApiController
{

    public function handle()
    {
        header('Content-Type: application/json');

        try {
            $method = $_SERVER['REQUEST_METHOD'];

            if ($method === 'POST' && isset($_POST['_method'])) {
                $override = strtoupper(trim($_POST['_method']));
                if (in_array($override, ['PUT', 'PATCH', 'DELETE'], true)) {
                    $method = $override;
                }
            }
            $resource = $_GET['resource'] ?? '';
            $id = $_GET['id'] ?? null;

            switch ($resource) {
                case 'individual':
                    $this->handleIndividual($method, $id);
                    break;
                case 'institutional':
                    $this->handleInstitutional($method, $id);
                    break;
                case 'recent':
                    $this->handleRecent($method);
                    break;
                case 'oldcertificate':
                    $this->handleOldCertificate($method, $id);
                    break;
                case 'admin':
                    $this->handleAdmin($method, $id);
                    break;
                case 'adminlogin':
                    $this->handleAdminLogin();
                    break;
                case 'otp':
                    $this->handleOtp($method);
                    break;
                case 'renew':
                    $this->handleRenew($method, $id);
                    break;
                case 'expiring':
                    $this->handleExpiring($method);
                    break;
                case 'price':
                    $this->handlePrice($method, $id);
                    break;
                    
                case 'settings':
                    $this->handleSettings($method, $id);
                    break;
                    
                case 'getOldCertificate':
                    if (!isset($_SESSION['user_logged_in'])) {
                        $this->jsonResponse(['success' => false, 'message' => 'Authentication required.'], 401);
                        break;
                    }
                    
                    $id = $_GET['id'] ?? null;
                    if (!$id) {
                        $this->jsonResponse(['success' => false, 'message' => 'Certificate ID is required.'], 400);
                        break;
                    }
                    
                    $certModel = new OldCertificateModel();
                    $cert = $certModel->getById($id);
                    
                    if (!$cert) {
                        $this->jsonResponse(['success' => false, 'message' => 'Certificate not found.'], 404);
                        break;
                    }
                    
                    if ($cert['email'] !== $_SESSION['user_email']) {
                        $this->jsonResponse(['success' => false, 'message' => 'Unauthorized access.'], 403);
                        break;
                    }
                    
                    $this->jsonResponse(['success' => true, 'data' => $cert]);
                    break;

            case 'dashboardData':
                $this->checkAdminPermission('view');
                $individualModel = new IndividualModel();
                $institutionalModel = new InstitutionalModel();
                $oldCertificateModel = new OldCertificateModel();

                $data = [
                    'individuals' => $individualModel->getAll(),
                    'institutionals' => $institutionalModel->getAll(),
                    'old_certificates' => $oldCertificateModel->getAll()
                ];
                $this->jsonResponse(['success' => true, 'data' => $data]);
                break;

                default:
                    $this->jsonResponse(['status' => 'error', 'message' => 'Invalid resource'], 400);
                    break;
            }
        } catch (Exception $e) {
            http_response_code(400);
            echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
        }
    }

    private function checkAdminPermission(string $action): void
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        if (!isset($_SESSION['admin_id'])) {
            throw new Exception('Unauthorized');
        }

        $adminModel = new AdminModel();
        if (!$adminModel->canPerformAction($_SESSION['admin_id'], $action)) {
            throw new Exception('Insufficient permissions');
        }
    }

    private function jsonResponse(array $data): void
    {
        header('Content-Type: application/json');
        echo json_encode($data);
    }


    private function handleIndividual($method, $id)
    {
        $model = new IndividualModel();


        $model->clearExpiredLocks();

        switch ($method) {
            case 'POST':
                $data = $this->processIndividualData($_POST, $_FILES);


                if (isset($_SESSION['user_email'])) {
                    $userModel = new UserModel();
                    $user = $userModel->getUserByEmail($_SESSION['user_email']);
                    if ($user) {
                        $data['user_id'] = $user['id'];
                    }
                }




                $newId = $model->create($data);

                $createdRecord = $model->getById($newId);
                if ($createdRecord) {
                    $this->sendAdminNotificationMail($createdRecord, 'individual');
                }

                echo json_encode([
                    'status' => 'success',
                    'message' => 'Individual application created',
                    'data' => ['id' => $newId]
                ]);
                break;


            case 'GET':
                if ($id) {
                    $adminId = isset($_SESSION['admin_id']) ? $_SESSION['admin_id'] : 'not set';


                    $record = $model->getById($id);
                    if ($record) {

                        if (isset($_GET['op']) && $_GET['op'] === 'update') {
                            $sessionId = session_id();
                            $lockResult = $model->acquireEditLock($id, $sessionId);
                            if (!$lockResult['canEdit']) {
                                echo json_encode(['status' => 'error', 'message' => $lockResult['reason']]);
                                return;
                            }
                        }
                        echo json_encode([
                            'status' => 'success',
                            'data' => $record
                        ]);
                    } else {
                        echo json_encode([
                            'status' => 'error',
                            'message' => 'Record not found'
                        ]);
                    }
                } else {

                    if (isset($_SESSION['admin_id'])) {
                        $results = $model->getAll();
                    } else if (isset($_SESSION['user_email'])) {
                        $userModel = new UserModel();
                        $user = $userModel->getUserByEmail($_SESSION['user_email']);
                        $userId = $user ? $user['id'] : null;
                        $results = $model->getByUserIdOrEmail($userId, $_SESSION['user_email']);
                    } else {
                        $results = [];
                    }

                    echo json_encode([
                        'status' => 'success',
                        'data' => $results
                    ]);
                }
                break;

            case 'PUT':
            case 'PATCH':
                if (!$id) {
                    http_response_code(400);
                    echo json_encode(['status' => 'error', 'message' => 'ID required for update']);
                    return;
                }

                $post = $_POST;


                $currentRecord = $model->getById($id);


                if (isset($post['paymentStatus'])) {
                    $updateData = [
                        'payment_status' => $post['paymentStatus']
                    ];

                    if (isset($post['paymentReference'])) {
                        $updateData['payment_reference'] = $post['paymentReference'];
                    }

                    if (isset($post['paymentAt'])) {
                        $updateData['payment_at'] = $post['paymentAt'];
                    }

                    $result = $model->update($id, $updateData);

                    if ($result) {

                        if ($post['paymentStatus'] === 'paid' && $currentRecord && $currentRecord['payment_status'] !== 'paid') {
                            $updatedRecord = $model->getById($id);
                            $this->sendPaymentConfirmationMail($updatedRecord['email'], $updatedRecord, 'individual');
                        }

                        echo json_encode(['status' => 'success', 'message' => 'Payment updated successfully']);
                    } else {
                        echo json_encode(['status' => 'error', 'message' => 'Failed to update payment']);
                    }
                    return;
                }


                if (isset($post['certificateStatus'])) {
                    $updateData = ['certificate_status' => $post['certificateStatus']];
                    $result = $model->update($id, $updateData);

                    if ($result) {
                        $updatedRecord = $model->getById($id);


                        if ($post['certificateStatus'] === 'complete' && $currentRecord['certificate_status'] !== 'complete') {
                            $this->sendCertificateCompleteMail($updatedRecord['email'], $updatedRecord, 'individual');
                        } elseif ($post['certificateStatus'] === 'generating' && $currentRecord['certificate_status'] !== 'generating') {
                            $this->sendCertificateGeneratingMail($updatedRecord['email'], $updatedRecord, 'individual');
                        } elseif ($post['certificateStatus'] === 'approved' && $currentRecord['certificate_status'] !== 'approved') {
                            $this->sendCertificateApprovedMail($updatedRecord['email'], $updatedRecord, 'individual');
                        }

                        echo json_encode(['status' => 'success', 'message' => 'Certificate status updated']);
                    } else {
                        echo json_encode(['status' => 'error', 'message' => 'Failed to update status']);
                    }
                    return;
                }


                if (isset($_SESSION['admin_id'])) {
                    $this->checkAdminPermission('edit');
                } elseif (!isset($_SESSION['user_email'])) {
                    throw new Exception('Authentication required');
                }

                if (!empty($_POST)) {
                    $data = $this->processIndividualData($_POST, $_FILES);
                } else {

                    parse_str(file_get_contents("php://input"), $putData);
                    $data = $this->processIndividualData($putData, []);
                }


                $isRenew = isset($_POST['isRenew']) || isset($_GET['action']) && $_GET['action'] === 'renew';
                $isRenewFromOld = isset($_POST['oldCertificateId']) || isset($_GET['renew_from_old']);

                if ($isRenew || $isRenewFromOld) {

                    $currentRecord = null;
                    $currentRenewCount = 0;

                    if ($id) {
                        $currentRecord = $model->getById($id);
                        $currentRenewCount = isset($currentRecord['is_renew']) ? (int) $currentRecord['is_renew'] : 0;
                    }


                    $data['is_renew'] = '1';
                    $data['payment_status'] = 'pending';
                    $data['certificate_status'] = 'pending';
                    $data['payment_reference'] = null;
                    $data['payment_at'] = null;


                    if ($isRenewFromOld && isset($_POST['oldCertificateId'])) {
                        $data['renewed_from_old_certificate'] = $_POST['oldCertificateId'];
                        error_log("✓ Individual certificate renewal from old certificate ID: {$_POST['oldCertificateId']}");
                    }


                    if ($isRenew && $id && $currentRenewCount == 0) {
                        $data['_delete_old_certificate'] = true;
                        $data['_old_certificate_id'] = $id;
                        error_log("✓ Individual certificate ID {$id} marked for renewal - old certificate will be deleted after new creation");
                    } elseif ($isRenew && $id) {
                        error_log("✓ Individual certificate ID {$id} marked for renewal (renewal #{$currentRenewCount})");
                    }
                }


                if (isset($_SESSION['user_email'])) {
                    $userModel = new UserModel();
                    $user = $userModel->getUserByEmail($_SESSION['user_email']);
                    if ($user) {
                        $data['user_id'] = $user['id'];
                    }
                }


                $deleteOldCert = $data['_delete_old_certificate'] ?? false;
                $oldCertId = $data['_old_certificate_id'] ?? null;
                unset($data['_delete_old_certificate'], $data['_old_certificate_id']);

                $model->update($id, $data);


                if ($deleteOldCert && $oldCertId) {
                    try {
                        $deleteResult = $model->delete($oldCertId);
                        if ($deleteResult) {
                            error_log("✓ Successfully deleted old certificate ID {$oldCertId} after renewal");
                        } else {
                            error_log("⚠ Failed to delete old certificate ID {$oldCertId}");
                        }
                    } catch (Exception $e) {
                        error_log("✗ Error deleting old certificate ID {$oldCertId}: " . $e->getMessage());
                    }
                }


                try {
                    $updated = $model->getById($id);
                    if ($updated && isset($updated['certificate_status']) && $updated['certificate_status'] === 'complete') {
                        $toEmail = $updated['email'] ?? null;
                        if ($toEmail) {
                            $sent = $this->sendCertificateCompleteMail($toEmail, $updated, 'individual');
                            if (!$sent) {
                                error_log("Failed to send certificate completion email to $toEmail");
                            }
                        }
                    }
                } catch (Exception $e) {
                    error_log('Error sending completion email: ' . $e->getMessage());
                }

                echo json_encode([
                    'status' => 'success',
                    'message' => 'Updated successfully'
                ]);
                break;

            case 'DELETE':
                $this->checkAdminPermission('delete');
                $model->delete($id);
                echo json_encode([
                    'status' => 'success',
                    'message' => 'Deleted successfully'
                ]);
                break;
        }
    }


    private function handleInstitutional($method, $id)
    {
        $model = new InstitutionalModel();


        $model->clearExpiredLocks();

        switch ($method) {
            case 'POST':
                $data = $this->processInstitutionalData($_POST, $_FILES);


                if (isset($_SESSION['user_email'])) {
                    $userModel = new UserModel();
                    $user = $userModel->getUserByEmail($_SESSION['user_email']);
                    if ($user) {
                        $data['user_id'] = $user['id'];
                    }
                }



                $newId = $model->create($data);

                $createdRecord = $model->getById($newId);
                if ($createdRecord) {
                    $this->sendAdminNotificationMail($createdRecord, 'institutional');
                }

                echo json_encode([
                    'status' => 'success',
                    'message' => 'Institutional application created',
                    'data' => ['id' => $newId]
                ]);
                break;

            case 'GET':
                if ($id) {
                    $result = $model->getById($id);
                    echo json_encode([
                        'status' => 'success',
                        'data' => $result
                    ]);
                } else {
                    if (isset($_SESSION['admin_id'])) {
                        $results = $model->getAll();
                    } else if (isset($_SESSION['user_email'])) {
                        $userModel = new UserModel();
                        $user = $userModel->getUserByEmail($_SESSION['user_email']);
                        $userId = $user ? $user['id'] : null;
                        $results = $model->getByUserIdOrEmail($userId, $_SESSION['user_email']);
                    } else {
                        $results = [];
                    }

                    echo json_encode([
                        'status' => 'success',
                        'data' => $results
                    ]);
                }
                break;

            case 'PUT':
            case 'PATCH':
                if (!$id) {
                    http_response_code(400);
                    echo json_encode(['status' => 'error', 'message' => 'ID required for update']);
                    return;
                }

                $post = $_POST;


                $currentRecord = $model->getById($id);


                if (isset($post['paymentStatus'])) {
                    $updateData = [
                        'payment_status' => $post['paymentStatus']
                    ];

                    if (isset($post['paymentReference'])) {
                        $updateData['payment_reference'] = $post['paymentReference'];
                    }

                    if (isset($post['paymentAt'])) {
                        $updateData['payment_at'] = $post['paymentAt'];
                    }

                    $result = $model->update($id, $updateData);

                    if ($result) {

                        if ($post['paymentStatus'] === 'paid' && $currentRecord && $currentRecord['payment_status'] !== 'paid') {
                            $updatedRecord = $model->getById($id);
                            $this->sendPaymentConfirmationMail($updatedRecord['email'], $updatedRecord, 'institutional');
                        }

                        echo json_encode(['status' => 'success', 'message' => 'Payment updated successfully']);
                    } else {
                        echo json_encode(['status' => 'error', 'message' => 'Failed to update payment']);
                    }
                    return;
                }


                if (isset($post['certificateStatus'])) {
                    $updateData = ['certificate_status' => $post['certificateStatus']];
                    $result = $model->update($id, $updateData);

                    if ($result) {
                        $updatedRecord = $model->getById($id);


                        if ($post['certificateStatus'] === 'complete' && $currentRecord['certificate_status'] !== 'complete') {
                            $this->sendCertificateCompleteMail($updatedRecord['email'], $updatedRecord, 'institutional');
                        } elseif ($post['certificateStatus'] === 'generating' && $currentRecord['certificate_status'] !== 'generating') {
                            $this->sendCertificateGeneratingMail($updatedRecord['email'], $updatedRecord, 'institutional');
                        } elseif ($post['certificateStatus'] === 'approved' && $currentRecord['certificate_status'] !== 'approved') {
                            $this->sendCertificateApprovedMail($updatedRecord['email'], $updatedRecord, 'institutional');
                        }

                        echo json_encode(['status' => 'success', 'message' => 'Certificate status updated']);
                    } else {
                        echo json_encode(['status' => 'error', 'message' => 'Failed to update status']);
                    }
                    return;
                }


                if (isset($_SESSION['admin_id'])) {
                    $this->checkAdminPermission('edit');
                } elseif (!isset($_SESSION['user_email'])) {
                    throw new Exception('Authentication required');
                }

                if (!empty($_POST)) {
                    $data = $this->processInstitutionalData($_POST, $_FILES);
                } else {

                    parse_str(file_get_contents("php://input"), $putData);
                    $data = $this->processInstitutionalData($putData, []);
                }


                $isRenew = isset($_POST['isRenew']) || isset($_GET['action']) && $_GET['action'] === 'renew';
                $isRenewFromOld = isset($_POST['oldCertificateId']) || isset($_GET['renew_from_old']);

                if ($isRenew || $isRenewFromOld) {

                    $currentRecord = null;
                    $currentRenewCount = 0;

                    if ($id) {
                        $currentRecord = $model->getById($id);
                        $currentRenewCount = isset($currentRecord['is_renew']) ? (int) $currentRecord['is_renew'] : 0;
                    }


                    $data['is_renew'] = '1';
                    $data['payment_status'] = 'pending';
                    $data['certificate_status'] = 'pending';
                    $data['payment_reference'] = null;
                    $data['payment_at'] = null;


                    if ($isRenewFromOld && isset($_POST['oldCertificateId'])) {
                        $data['renewed_from_old_certificate'] = $_POST['oldCertificateId'];
                        error_log("✓ Institutional certificate renewal from old certificate ID: {$_POST['oldCertificateId']}");
                    }


                    if ($isRenew && $id && $currentRenewCount == 0) {
                        $data['_delete_old_certificate'] = true;
                        $data['_old_certificate_id'] = $id;
                        error_log("✓ Institutional certificate ID {$id} marked for renewal - old certificate will be deleted after new creation");
                    } elseif ($isRenew && $id) {
                        error_log("✓ Institutional certificate ID {$id} marked for renewal (renewal #{$currentRenewCount})");
                    }
                }

                if (isset($_SESSION['user_email'])) {
                    $userModel = new UserModel();
                    $user = $userModel->getUserByEmail($_SESSION['user_email']);
                    if ($user) {
                        $data['user_id'] = $user['id'];
                    }
                }


                $deleteOldCert = $data['_delete_old_certificate'] ?? false;
                $oldCertId = $data['_old_certificate_id'] ?? null;
                unset($data['_delete_old_certificate'], $data['_old_certificate_id']);


                $beforeUpdate = $model->getById($id);

                $model->update($id, $data);


                if ($deleteOldCert && $oldCertId) {
                    try {
                        $deleteResult = $model->delete($oldCertId);
                        if ($deleteResult) {
                            error_log("✓ Successfully deleted old institutional certificate ID {$oldCertId} after renewal");
                        } else {
                            error_log("⚠ Failed to delete old institutional certificate ID {$oldCertId}");
                        }
                    } catch (Exception $e) {
                        error_log("✗ Error deleting old institutional certificate ID {$oldCertId}: " . $e->getMessage());
                    }
                }


                try {
                    $updated = $model->getById($id);
                    if ($updated) {
                        $notificationService = new CertificateNotificationService();


                        if (
                            isset($beforeUpdate['payment_status']) && isset($updated['payment_status']) &&
                            $beforeUpdate['payment_status'] !== $updated['payment_status'] &&
                            $updated['payment_status'] === 'paid'
                        ) {
                            $notificationService->sendPaymentCompleteNotification($updated, 'institutional');
                        }


                        if (
                            isset($beforeUpdate['certificate_status']) && isset($updated['certificate_status']) &&
                            $beforeUpdate['certificate_status'] !== $updated['certificate_status']
                        ) {
                            $notificationService->sendCertificateStatusChangeNotification($updated, $beforeUpdate['certificate_status'], $updated['certificate_status'], 'institutional');
                        }


                        if (isset($updated['certificate_status']) && $updated['certificate_status'] === 'complete') {

                            $toEmail = $updated['applicant_email'] ?? ($updated['email'] ?? null);
                            if ($toEmail) {
                                $sent = $this->sendCertificateCompleteMail($toEmail, $updated, 'institutional');
                                if (!$sent) {
                                    error_log("Failed to send institutional certificate completion email to $toEmail");
                                }
                            }
                        }
                    }
                } catch (Exception $e) {
                    error_log('Error sending institutional notification emails: ' . $e->getMessage());
                }

                echo json_encode([
                    'status' => 'success',
                    'message' => 'Updated successfully'
                ]);
                break;

            case 'DELETE':
                $this->checkAdminPermission('delete');
                $model->delete($id);
                echo json_encode([
                    'status' => 'success',
                    'message' => 'Deleted successfully'
                ]);
                break;
        }
    }

    private function handleRecent($method)
    {
        if ($method !== 'GET') {
            throw new Exception('Invalid request method. Only GET method is supported for fetching recent applications.');
        }

        try {
            $individualModel = new IndividualModel();
            $institutionalModel = new InstitutionalModel();

            $individuals = $individualModel->getRecentPending(10);
            $institutionals = $institutionalModel->getRecentPending(10);

            $combined = [];

            foreach ($individuals as $ind) {
                $combined[] = [
                    'id' => $ind['id'],
                    'source' => 'individual',
                    'date' => $ind['created_at'] ?? date('Y-m-d'),
                    'company' => trim(($ind['first_name'] ?? '') . ' ' . ($ind['middle_name'] ?? '') . ' ' . ($ind['last_name'] ?? '')),
                    'type' => 'Individual',
                    'certificate_type' => isset($ind['certificate_class']) ? 'Class ' . $ind['certificate_class'] : 'N/A',
                    'contact' => $ind['email'] ?? $ind['phone_number'] ?? 'N/A',
                    'duration' => 'N/A'
                ];
            }

            foreach ($institutionals as $inst) {
                $combined[] = [
                    'id' => $inst['id'],
                    'source' => 'institutional',
                    'date' => $inst['created_at'] ?? date('Y-m-d'),
                    'company' => $inst['organization'] ?? 'N/A',
                    'type' => 'Institutional',
                    'certificate_type' => isset($inst['certificate_class']) ? 'Class ' . $inst['certificate_class'] : 'N/A',
                    'contact' => $inst['email'] ?? $inst['phone_number'] ?? 'N/A',
                    'duration' => $this->formatDuration($inst['validity'] ?? null)
                ];
            }

            usort($combined, function ($a, $b) {
                return strtotime($b['date']) - strtotime($a['date']);
            });

            $message = count($combined) > 0
                ? 'Recent applications loaded successfully.'
                : 'No recent applications found. All applications have been processed.';

            echo json_encode([
                'status' => 'success',
                'data' => $combined,
                'message' => $message,
                'count' => count($combined)
            ]);

        } catch (Exception $e) {
            throw new Exception('Failed to load recent applications. ' . $e->getMessage());
        }
    }

    private function formatDuration($validity)
    {
        if (!$validity)
            return 'N/A';

        switch (strtoupper($validity)) {
            case 'YEAR1':
                return '1 Year';
            case 'YEAR2':
                return '2 Years';
            default:
                return $validity;
        }
    }

    private function processInstitutionalData($post, $files)
    {

        $fieldMap = [
            'organization' => 'organization',
            'orgType' => 'org_type',
            'orgTypeOther' => 'org_type_other',
            'phoneNumber' => 'phone_number',
            'email' => 'email',
            'website' => 'website',
            'postBox' => 'post_box',
            'panVatNo' => 'pan_vat_no',
            'taxClearance' => 'tax_clearance',
            'province' => 'province',
            'district' => 'district',
            'vdcMunicipality' => 'vdc_municipality',
            'city' => 'city',
            'wardNo' => 'ward_no',
            'issuingOffice' => 'issuing_office',
            'issuingDate' => 'issuing_date',
            'certificateClass' => 'certificate_class',
            'types' => 'types',
            'validity' => 'validity',
'certificateStatus' => 'certificate_status',
'paymentStatus' => 'payment_status',
            'applicantName' => 'applicant_name',
            'applicantEmail' => 'applicant_email',
            'applicantPhone' => 'applicant_phone',
            'designation' => 'designation',
            'company' => 'company'
        ];

        $data = [];
        foreach ($fieldMap as $formField => $dbField) {
            if (isset($post[$formField]) && $post[$formField] !== '') {
                $data[$dbField] = $post[$formField];
            }
        }


        if (isset($files['attachments'])) {
            error_log("Processing institutional attachments...");
            error_log("FILES structure: " . print_r($files['attachments'], true));

            $attachments = [];
            $uploadDir = __DIR__ . '/../../static/uploads/institutional/';


            if (!is_dir($uploadDir)) {
                mkdir($uploadDir, 0775, true);
            }


            if (!is_writable($uploadDir)) {
                throw new Exception("Upload directory is not writable: $uploadDir");
            }


            if (isset($files['attachments']['name']['file']) && is_array($files['attachments']['name']['file'])) {
                foreach ($files['attachments']['name']['file'] as $index => $fileName) {
                    if (!empty($fileName) && $files['attachments']['error']['file'][$index] === UPLOAD_ERR_OK) {
                        $tmpName = $files['attachments']['tmp_name']['file'][$index];
                        $description = $files['attachments']['name']['description'][$index] ?? 'Document';


                        $ext = pathinfo($fileName, PATHINFO_EXTENSION);
                        $baseName = pathinfo($fileName, PATHINFO_FILENAME);
                        $uniqueName = $baseName . '_' . time() . '_' . $index . '.' . $ext;
                        $targetPath = $uploadDir . $uniqueName;

                        if (move_uploaded_file($tmpName, $targetPath)) {

                            $attachments[] = [
                                'file' => '/static/uploads/institutional/' . $uniqueName,
                                'description' => $description,
                                'original_name' => $fileName,
                                'uploaded_at' => date('Y-m-d H:i:s')
                            ];
                            error_log("✓ Uploaded institutional file: /static/uploads/institutional/$uniqueName");
                        } else {
                            error_log("✗ Failed to move uploaded file: $fileName");
                        }
                    }
                }
            } else {

                error_log("Found 1 attachment files (old format)");
                if (isset($files['attachments']['name']['file']) && !empty($files['attachments']['name']['file'])) {
                    $fileName = $files['attachments']['name']['file'];
                    $tmpName = $files['attachments']['tmp_name']['file'];
                    $description = $files['attachments']['name']['description'] ?? 'Document';

                    if ($files['attachments']['error']['file'] === UPLOAD_ERR_OK) {
                        $ext = pathinfo($fileName, PATHINFO_EXTENSION);
                        $baseName = pathinfo($fileName, PATHINFO_FILENAME);
                        $uniqueName = $baseName . '_' . time() . '.' . $ext;
                        $targetPath = $uploadDir . $uniqueName;

                        if (move_uploaded_file($tmpName, $targetPath)) {

                            $attachments[] = [
                                'file' => '/static/uploads/institutional/' . $uniqueName,
                                'description' => $description,
                                'original_name' => $fileName,
                                'uploaded_at' => date('Y-m-d H:i:s')
                            ];
                            error_log("✓ Uploaded institutional file: /static/uploads/institutional/$uniqueName");
                        }
                    }
                }
            }

            if (!empty($attachments)) {
                $data['attachments_json'] = json_encode($attachments);
                error_log("✓ Stored institutional attachments JSON: " . $data['attachments_json']);
            } else {
                error_log("⚠ No attachments were successfully uploaded");
            }
        } else {
            error_log("✗ No 'attachments' key found in FILES array");
            error_log("Available FILES keys: " . implode(', ', array_keys($files)));
        }

        return $data;
    }

    private function processIndividualData($post, $files)
    {

        error_log("=== RECEIVED POST DATA ===");
        error_log("All POST keys: " . implode(', ', array_keys($post)));
        error_log("Secondary Province: " . ($post['secondaryProvince'] ?? 'NOT SET'));
        error_log("Secondary District: " . ($post['secondaryDistrict'] ?? 'NOT SET'));
        error_log("Secondary City: " . ($post['secondaryCity'] ?? 'NOT SET'));
        error_log("=========================");


        $fieldMap = [
            'firstName' => 'first_name',
            'middleName' => 'middle_name',
            'lastName' => 'last_name',
            'email' => 'email',
            'phonenumber' => 'phone_number',
            'alternatePhoneNumber' => 'alternate_phone_number',
            'dobAD' => 'dob_ad',
            'dobBS' => 'dob_bs',
'sex' => 'gender',
            'citizenshipType' => 'citizenship_type',
            'citizenshipPassportNo' => 'citizenship_passport_no',
            'issuingOffice' => 'issuing_office',
            'dateOfIssue' => 'date_of_issue',
            'durationOfValidity' => 'duration_of_validity',

            'permanentProvince' => 'perm_province',
            'permanentDistrict' => 'perm_district',
            'permanentVdcMunicipality' => 'perm_vdc_municipality',
            'permanentCity' => 'perm_city',
            'permanentWardNo' => 'perm_ward_no',
            'permanentPostBoxNo' => 'perm_post_box_no',
            'permanentContactNumber' => 'perm_contact_number',

            'secondaryProvince' => 'sec_province',
            'secondaryDistrict' => 'sec_district',
            'secondaryVdcMunicipality' => 'sec_vdc_municipality',
            'secondaryCity' => 'sec_city',
            'secondaryWardNo' => 'sec_ward_no',
            'secondaryPostBoxNo' => 'sec_post_box_no',
            'secondaryContactNumber' => 'sec_contact_number',

            'certificateClass' => 'certificate_class',
'types' => 'certificate_types',
'validity' => 'certificate_validity',
            'maxTxnThreshold' => 'max_txn_threshold',
            'applicantName' => 'applicant_name',

            'certificateStatus' => 'certificate_status',
            'paymentStatus' => 'payment_status',
        ];

        $data = [];
        foreach ($fieldMap as $formField => $dbField) {
            if (isset($post[$formField]) && $post[$formField] !== '') {
                $data[$dbField] = $post[$formField];
            }
        }


        if (isset($data['citizenship_type']) && $data['citizenship_type'] !== 'passport') {
            $data['date_of_issue'] = null;
            $data['duration_of_validity'] = null;
        }


        if (isset($files['attachments'])) {
            error_log("Processing individual attachments...");
            error_log("FILES structure: " . print_r($files['attachments'], true));

            $attachments = [];
            $uploadDir = __DIR__ . '/../../static/uploads/individual/';

            if (!is_dir($uploadDir)) {
                mkdir($uploadDir, 0775, true);
            }

            if (!is_writable($uploadDir)) {
                throw new Exception("Upload directory is not writable: $uploadDir");
            }

            if (isset($files['attachments']['name']['file']) && is_array($files['attachments']['name']['file'])) {
                foreach ($files['attachments']['name']['file'] as $index => $fileName) {
                    if (!empty($fileName) && $files['attachments']['error']['file'][$index] === UPLOAD_ERR_OK) {
                        $tmpName = $files['attachments']['tmp_name']['file'][$index];
                        $description = $files['attachments']['name']['description'][$index] ?? 'Document';

                        $ext = pathinfo($fileName, PATHINFO_EXTENSION);
                        $baseName = pathinfo($fileName, PATHINFO_FILENAME);
                        $uniqueName = $baseName . '_' . time() . '_' . $index . '.' . $ext;
                        $targetPath = $uploadDir . $uniqueName;

                        if (move_uploaded_file($tmpName, $targetPath)) {

                            $attachments[] = [
                                'file' => '/static/uploads/individual/' . $uniqueName,
                                'description' => $description,
                                'original_name' => $fileName,
                                'uploaded_at' => date('Y-m-d H:i:s')
                            ];
                            error_log("✓ Uploaded individual file: /static/uploads/individual/$uniqueName");
                        }
                    }
                }
            }

            if (!empty($attachments)) {
                $data['attachments_json'] = json_encode($attachments);
                error_log("✓ Stored individual attachments JSON: " . $data['attachments_json']);
            }
        }

        $data['duration_of_validity'] = $data['duration_of_validity'] ?? null;
        return $data;
    }


    private function processAttachments($attachmentData, $type)
    {
        $attachments = [];
        $uploadDir = __DIR__ . '/../../static/uploads/' . $type . '/';


        if (!is_dir($uploadDir)) {
            if (!mkdir($uploadDir, 0775, true)) {
                throw new Exception("Failed to create upload directory: $uploadDir");
            }
        }


        if (isset($attachmentData['attachments']) && is_array($attachmentData['attachments'])) {
            foreach ($attachmentData['attachments'] as $attachment) {
                if ($attachment['error'] === UPLOAD_ERR_OK) {

                    try {
                        $filename = $this->handleFileUpload($attachment, $uploadDir);

                        $attachments[] = [
'file' => $filename,
                            'original_name' => $attachment['name'],
                            'description' => $attachment['description'] ?? 'Document',
                            'uploaded_at' => date('Y-m-d H:i:s')
                        ];
                        error_log("✓ Uploaded attachment via processAttachments: $filename");
                    } catch (Exception $e) {
                        error_log("File upload error: " . $e->getMessage());
                    }
                }
            }
        }

        return $attachments;
    }


    private function handleFileUpload($file, $uploadDir)
    {
        $allowedTypes = ['image/jpeg', 'image/png', 'image/gif', 'application/pdf'];
$maxSize = 5 * 1024 * 1024;


        if (!isset($file['tmp_name']) || !is_uploaded_file($file['tmp_name'])) {
            throw new Exception('Invalid file upload');
        }

        if (!in_array($file['type'], $allowedTypes)) {
            throw new Exception('Invalid file type: ' . $file['type']);
        }

        if ($file['size'] > $maxSize) {
            throw new Exception('File size exceeds 5MB limit');
        }


        $extension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        $filename = 'att_' . uniqid() . '_' . time() . '.' . $extension;
        $fullPath = $uploadDir . $filename;


        if (!move_uploaded_file($file['tmp_name'], $fullPath)) {
            throw new Exception('Failed to move uploaded file');
        }


        chmod($fullPath, 0644);



        $relativePath = str_replace(__DIR__ . '/../../', '/', $uploadDir) . $filename;

        error_log("File uploaded - Full path: {$relativePath}, Filename: {$filename}");

        return $relativePath;
    }


    private function handleOtp($method)
    {
        $model = new OtpModel();
        $userModel = new UserModel();

        if ($method === 'POST') {
            $raw = file_get_contents('php://input');
            $payload = json_decode($raw, true);
            $email = strtolower(trim($payload['email'] ?? ''));
            $type = strtolower(trim($payload['type'] ?? 'individual'));

            if (empty($email))
                throw new Exception('Email required');
            if (!filter_var($email, FILTER_VALIDATE_EMAIL))
                throw new Exception('Invalid email format');


            try {
                $userId = $userModel->createOrUpdateUser($email, $type);
                error_log("User created/updated during OTP request: email=$email, type=$type, userId=$userId");
            } catch (Exception $e) {
                error_log("Failed to create/update user: " . $e->getMessage());
                throw new Exception('Failed to create user account');
            }

            $otpPlain = str_pad((string) random_int(100000, 999999), 6, '0', STR_PAD_LEFT);
            $model->upsertOtp($email, $otpPlain, $type, 10);

            $sent = $this->sendOtpMail($email, $otpPlain, 10, $type);
            if (!$sent)
                error_log("Warning: Failed to send OTP email to $email");

            echo json_encode([
                'status' => 'success',
                'message' => 'OTP sent to your email'
            ]);
            return;
        }

        if ($method === 'PUT') {
            $raw = file_get_contents('php://input');
            $payload = json_decode($raw, true);
            $email = strtolower(trim($payload['email'] ?? ''));
            $otpCode = trim($payload['otp'] ?? '');
            $type = strtolower(trim($payload['type'] ?? 'individual'));

            if (empty($email) || empty($otpCode)) {
                throw new Exception('Email and OTP required');
            }

            $valid = $model->verifyAndConsume($email, $otpCode, $type);
            if (!$valid) {
                throw new Exception('Invalid or expired OTP');
            }


            try {
                $userId = $userModel->createOrUpdateUser($email, $type);
                $userModel->updateLastLogin($userId);
                error_log("User verified and logged in: email=$email, type=$type, userId=$userId");
            } catch (Exception $e) {
                error_log("Failed to update user on verification: " . $e->getMessage());
                throw new Exception('Login failed after verification');
            }


            if (session_status() === PHP_SESSION_NONE) {
                session_start();
            }

            $_SESSION['user_logged_in'] = true;
            $_SESSION['user_email'] = $email;
            $_SESSION['user_type'] = $type;
            $_SESSION['user_id'] = $userId;


            $redirect = $this->getUserRedirect($email, $type);

            echo json_encode([
                'status' => 'success',
                'message' => 'Login successful',
                'redirect' => $redirect,
                'user' => [
                    'email' => $email,
                    'type' => $type,
                    'id' => $userId
                ]
            ]);
            return;
        }

        throw new Exception('Invalid request method. Only POST (send OTP) and PUT (verify OTP) are supported.');
    }

    private function getUserRedirect(string $email, string $type): string
    {
        try {

            if ($type === 'renew') {
                return '/renew';
            }
            else if ($type === 'individual') {
                $model = new IndividualModel();
                $applications = $model->getAll();
                $userApps = array_filter($applications, function ($app) use ($email) {
                    return strtolower($app['email'] ?? '') === $email;
                });

                if (!empty($userApps)) {

                    return '/';
                }
            } else {
                $model = new InstitutionalModel();
                $applications = $model->getAll();
                $userApps = array_filter($applications, function ($app) use ($email) {
                    return strtolower($app['email'] ?? '') === $email;
                });

                if (!empty($userApps)) {
                    return '/';
                }
            }


            return $type === 'institutional' ? '/institutional' : '/individual';

        } catch (Exception $e) {
            error_log("Error determining redirect: " . $e->getMessage());

            return $type === 'institutional' ? '/institutional' : '/individual';
        }
    }


    private function sendOtpMail(string $to, string $otp, int $ttl, string $rawType = 'individual'): bool
    {
        $cfgFile = __DIR__ . '/../config/mail.php';
        $cfg = file_exists($cfgFile) ? require $cfgFile : ['driver' => 'log'];
        $driver = $cfg['driver'] ?? 'log';

        $label = ($rawType === 'institutional') ? 'Institutional' : 'Individual';
        $subject = "Your {$label} Login OTP - Digital Signature";

        $html = "
        <html>
        <body style='font-family: Arial, sans-serif; max-width: 600px; margin: 0 auto; padding: 20px;'>
            <div style='background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); padding: 30px; border-radius: 10px; color: white; text-align: center;'>
                <h2 style='margin: 0;'>🔐 Digital Signature Login</h2>
                <p style='margin: 10px 0 0 0; opacity: 0.9;'>Type: {$label}</p>
            </div>
            <div style='padding: 30px; background: #f8f9fa; margin-top: 20px; border-radius: 10px;'>
                <p style='font-size: 16px; color: #333;'>Your OTP code is:</p>
                <div style='background: white; padding: 20px; text-align: center; border-radius: 8px; margin: 20px 0;'>
                    <span style='font-size: 32px; font-weight: bold; color: #367588; letter-spacing: 5px;'>{$otp}</span>
                </div>
                <p style='color: #666; font-size: 14px;'>⏱ This code will expire in <strong>{$ttl} minutes</strong></p>
                <p style='color: #999; font-size: 12px; margin-top: 20px;'>If you didn't request this code, please ignore this email.</p>
            </div>
        </body>
        </html>";


        if ($driver === 'log') {
            $logFile = __DIR__ . '/../mail.log';
            $logMsg = sprintf(
                "[%s] To: %s | Type: %s | OTP: %s (expires in %d min)\n",
                date('Y-m-d H:i:s'),
                $to,
                $rawType,
                $otp,
                $ttl
            );
            file_put_contents($logFile, $logMsg, FILE_APPEND);
            error_log("📧 [DEV MODE] OTP Email logged to {$logFile}");
            return true;
        }

        if ($driver === 'smtp') {
            return $this->sendSMTP($to, $subject, $html, $cfg['smtp'], $cfg['from']);
        }

        return false;
    }


    private function sendPaymentConfirmationMail(string $to, array $record, string $rawType = 'individual'): bool
    {
        $cfgFile = __DIR__ . '/../config/mail.php';
        $cfg = file_exists($cfgFile) ? require $cfgFile : ['driver' => 'log'];
        $driver = $cfg['driver'] ?? 'log';

        $label = ($rawType === 'institutional') ? 'Institutional' : 'Individual';
        $subject = "Payment Confirmed - {$label} Digital Signature";

        $name = $record['applicant_name'] ?? ($record['first_name'] ?? 'Applicant');
        $certificateClass = $record['certificate_class'] ?? 'N/A';
        $types = $record['types'] ?? ($record['types_of_certificate'] ?? 'Digital Signature');

        $html = "
        <html>
        <body style='font-family: Arial, sans-serif; max-width: 600px; margin: 0 auto; padding: 20px;'>
            <div style='background: linear-gradient(135deg, #28a745 0%, #20c997 100%); padding: 30px; border-radius: 10px; color: white; text-align: center;'>
                <h2 style='margin: 0;'>💰 Payment Confirmed</h2>
                <p style='margin: 10px 0 0 0; opacity: 0.9;'>Type: {$label}</p>
            </div>
            <div style='padding: 30px; background: #f8f9fa; margin-top: 20px; border-radius: 10px;'>
                <p style='font-size: 16px; color: #333;'>Dear {$name},</p>
                <p style='font-size: 15px; color: #333;'>Your payment has been <strong>confirmed</strong> and your digital signature application is now being processed.</p>
                <ul style='font-size: 14px; color: #555; line-height: 1.6;'>
                    <li><strong>Certificate Class:</strong> {$certificateClass}</li>
                    <li><strong>Type:</strong> {$types}</li>
                    <li><strong>Payment Status:</strong> CONFIRMED</li>
                </ul>
                <p style='font-size: 14px; color: #555; margin-top: 15px;'>You will receive further updates as your digital signature is processed.</p>
                <p style='color: #999; font-size: 12px; margin-top: 20px;'>This is an automated message. Please do not reply directly to this email.</p>
            </div>
        </body>
        </html>";


        if ($driver === 'log') {
            $logFile = __DIR__ . '/../mail.log';
            $logMsg = sprintf(
                "[%s] PAYMENT-CONFIRMED To: %s | Type: %s | Class: %s | Status: PAID\n",
                date('Y-m-d H:i:s'),
                $to,
                $rawType,
                $certificateClass
            );
            file_put_contents($logFile, $logMsg, FILE_APPEND);
            error_log("📧 [DEV MODE] Payment confirmation email logged to {$logFile}");
            return true;
        }

        if ($driver === 'smtp') {
            return $this->sendSMTP($to, $subject, $html, $cfg['smtp'], $cfg['from']);
        }

        return false;
    }


    private function sendCertificateGeneratingMail(string $to, array $record, string $rawType = 'individual'): bool
    {
        $cfgFile = __DIR__ . '/../config/mail.php';
        $cfg = file_exists($cfgFile) ? require $cfgFile : ['driver' => 'log'];
        $driver = $cfg['driver'] ?? 'log';

        $label = ($rawType === 'institutional') ? 'Institutional' : 'Individual';
        $subject = "Digital Signature Generation Started - {$label}";

        $name = $record['applicant_name'] ?? ($record['first_name'] ?? 'Applicant');
        $certificateClass = $record['certificate_class'] ?? 'N/A';
        $types = $record['types'] ?? ($record['types_of_certificate'] ?? 'Digital Signature');

        $html = "
        <html>
        <body style='font-family: Arial, sans-serif; max-width: 600px; margin: 0 auto; padding: 20px;'>
            <div style='background: linear-gradient(135deg, #ffc107 0%, #fd7e14 100%); padding: 30px; border-radius: 10px; color: white; text-align: center;'>
                <h2 style='margin: 0;'>⚙️ Digital Signature Generation Started</h2>
                <p style='margin: 10px 0 0 0; opacity: 0.9;'>Type: {$label}</p>
            </div>
            <div style='padding: 30px; background: #f8f9fa; margin-top: 20px; border-radius: 10px;'>
                <p style='font-size: 16px; color: #333;'>Dear {$name},</p>
                <p style='font-size: 15px; color: #333;'>Your digital signature is now being <strong>generated</strong>.</p>
                <ul style='font-size: 14px; color: #555; line-height: 1.6;'>
                    <li><strong>Certificate Class:</strong> {$certificateClass}</li>
                    <li><strong>Type:</strong> {$types}</li>
                    <li><strong>Status:</strong> GENERATING</li>
                </ul>
                <p style='font-size: 14px; color: #555; margin-top: 15px;'>Please allow some time for the digital signature to be processed and approved.</p>
                <p style='color: #999; font-size: 12px; margin-top: 20px;'>This is an automated message. Please do not reply directly to this email.</p>
            </div>
        </body>
        </html>";


        if ($driver === 'log') {
            $logFile = __DIR__ . '/../mail.log';
            $logMsg = sprintf(
                "[%s] CERT-GENERATING To: %s | Type: %s | Class: %s | Status: GENERATING\n",
                date('Y-m-d H:i:s'),
                $to,
                $rawType,
                $certificateClass
            );
            file_put_contents($logFile, $logMsg, FILE_APPEND);
            error_log("📧 [DEV MODE] Certificate generating email logged to {$logFile}");
            return true;
        }

        if ($driver === 'smtp') {
            return $this->sendSMTP($to, $subject, $html, $cfg['smtp'], $cfg['from']);
        }

        return false;

    }


    private function sendCertificateApprovedMail(string $to, array $record, string $rawType = 'individual'): bool
    {
        $cfgFile = __DIR__ . '/../config/mail.php';
        $cfg = file_exists($cfgFile) ? require $cfgFile : ['driver' => 'log'];
        $driver = $cfg['driver'] ?? 'log';

        $label = ($rawType === 'institutional') ? 'Institutional' : 'Individual';
        $subject = "Certificate Approved - {$label} Digital Signature";

        $name = $record['applicant_name'] ?? ($record['first_name'] ?? 'Applicant');
        $certificateClass = $record['certificate_class'] ?? 'N/A';
        $types = $record['types'] ?? ($record['types_of_certificate'] ?? 'Certificate');

        $html = "
        <html>
        <body style='font-family: Arial, sans-serif; max-width: 600px; margin: 0 auto; padding: 20px;'>
            <div style='background: linear-gradient(135deg, #17a2b8 0%, #6f42c1 100%); padding: 30px; border-radius: 10px; color: white; text-align: center;'>
                <h2 style='margin: 0;'>✅ Certificate Approved</h2>
                <p style='margin: 10px 0 0 0; opacity: 0.9;'>Type: {$label}</p>
            </div>
            <div style='padding: 30px; background: #f8f9fa; margin-top: 20px; border-radius: 10px;'>
                <p style='font-size: 16px; color: #333;'>Dear {$name},</p>
                <p style='font-size: 15px; color: #333;'>Your certificate has been <strong>approved</strong> and is ready for completion.</p>
                <ul style='font-size: 14px; color: #555; line-height: 1.6;'>
                    <li><strong>Certificate Class:</strong> {$certificateClass}</li>
                    <li><strong>Type:</strong> {$types}</li>
                    <li><strong>Status:</strong> APPROVED</li>
                </ul>
                <p style='font-size: 14px; color: #555; margin-top: 15px;'>Your certificate will be marked as complete shortly.</p>
                <p style='color: #999; font-size: 12px; margin-top: 20px;'>This is an automated message. Please do not reply directly to this email.</p>
            </div>
        </body>
        </html>";

        if ($driver === 'log') {
            $logFile = __DIR__ . '/../mail.log';
            $logMsg = sprintf(
                "[%s] CERT-APPROVED To: %s | Type: %s | Class: %s | Status: APPROVED\n",
                date('Y-m-d H:i:s'),
                $to,
                $rawType,
                $certificateClass
            );
            file_put_contents($logFile, $logMsg, FILE_APPEND);
            error_log("📧 [DEV MODE] Certificate approved email logged to {$logFile}");
            return true;
        }

        if ($driver === 'smtp') {
            return $this->sendSMTP($to, $subject, $html, $cfg['smtp'], $cfg['from']);
        }

        return false;
    }

    private function sendCertificateCompleteMail(string $to, array $record, string $rawType = 'individual'): bool
    {
        $cfgFile = __DIR__ . '/../config/mail.php';
        $cfg = file_exists($cfgFile) ? require $cfgFile : ['driver' => 'log'];
        $driver = $cfg['driver'] ?? 'log';

        $label = ($rawType === 'institutional') ? 'Institutional' : 'Individual';
        $subject = "Your {$label} Digital Signature is Complete";

        $name = $record['applicant_name'] ?? ($record['first_name'] ?? 'Applicant');
        $certificateClass = $record['certificate_class'] ?? 'N/A';
        $types = $record['types'] ?? ($record['types_of_certificate'] ?? 'Digital Signature');

        $html = "
        <html>
        <body style='font-family: Arial, sans-serif; max-width: 600px; margin: 0 auto; padding: 20px;'>
            <div style='background: linear-gradient(135deg, #38b2ac 0%, #3182ce 100%); padding: 30px; border-radius: 10px; color: white; text-align: center;'>
                <h2 style='margin: 0;'>✅ Digital Signature Complete</h2>
                <p style='margin: 10px 0 0 0; opacity: 0.9;'>Type: {$label}</p>
            </div>
            <div style='padding: 30px; background: #f8f9fa; margin-top: 20px; border-radius: 10px;'>
                <p style='font-size: 16px; color: #333;'>Dear {$name},</p>
                <p style='font-size: 15px; color: #333;'>Your digital signature request has been <strong>completed</strong>.</p>
                <ul style='font-size: 14px; color: #555; line-height: 1.6;'>
                    <li><strong>Certificate Class:</strong> {$certificateClass}</li>
                    <li><strong>Type:</strong> {$types}</li>
                    <li><strong>Status:</strong> COMPLETE</li>
                </ul>
                <p style='font-size: 14px; color: #555; margin-top: 15px;'>You may now proceed as instructed to obtain or use your digital signature.</p>
                <p style='color: #999; font-size: 12px; margin-top: 20px;'>This is an automated message. Please do not reply directly to this email.</p>
            </div>
        </body>
        </html>";

        if ($driver === 'log') {
            $logFile = __DIR__ . '/../mail.log';
            $logMsg = sprintf(
                "[%s] CERT-COMPLETE To: %s | Type: %s | Class: %s | Status: COMPLETE\n",
                date('Y-m-d H:i:s'),
                $to,
                $rawType,
                $certificateClass
            );
            file_put_contents($logFile, $logMsg, FILE_APPEND);
            error_log("📧 [DEV MODE] Certificate completion email logged to {$logFile}");
            return true;
        }

        if ($driver === 'smtp') {
            return $this->sendSMTP($to, $subject, $html, $cfg['smtp'], $cfg['from']);
        }

        return false;
    }
    private function sendAdminNotificationMail(array $record, string $type): bool
    {
        $cfgFile = __DIR__ . '/../config/mail.php';
        $cfg = file_exists($cfgFile) ? require $cfgFile : ['driver' => 'log'];
        $driver = $cfg['driver'] ?? 'log';

        $adminEmail = 'maharjansamyak@gmail.com';
        $label = ($type === 'institutional') ? 'Institutional' : 'Individual';

        $applicantName = $record['applicant_name'] ?? '';
        if (empty($applicantName) && $type === 'individual') {
            $applicantName = trim(($record['first_name'] ?? '') . ' ' . ($record['middle_name'] ?? '') . ' ' . ($record['last_name'] ?? ''));
        } elseif (empty($applicantName) && $type === 'institutional') {
            $applicantName = $record['organization'] ?? 'N/A';
        }

        $organization = ($type === 'institutional') ? ($record['organization'] ?? 'N/A') : 'N/A';

        $email = ($type === 'institutional') ? ($record['applicant_email'] ?? $record['email'] ?? 'N/A') : ($record['email'] ?? 'N/A');

        $phone = ($type === 'institutional') ? ($record['applicant_phone'] ?? $record['phone_number'] ?? 'N/A') : ($record['phone_number'] ?? 'N/A');

        $certificateStatus = $record['certificate_status'] ?? 'pending';

        $certificateClass = $record['certificate_class'] ?? 'N/A';

        $validity = ($type === 'institutional') ? ($record['validity'] ?? 'N/A') : ($record['certificate_validity'] ?? 'N/A');

        $validityFormatted = 'N/A';
        if ($validity !== 'N/A') {
            if ($validity === 'YEAR1') {
                $validityFormatted = '1 Year';
            } elseif ($validity === 'YEAR2') {
                $validityFormatted = '2 Years';
            } elseif ($validity === 'YEAR3') {
                $validityFormatted = '3 Years';
            } else {
                $validityFormatted = $validity;
            }
        }

        $recordId = $record['id'] ?? 0;

        $baseUrl = $this->getBaseUrl();
        $adminLink = $baseUrl . '/' . $type . '?action=view&id=' . $recordId;

        $subject = "New {$label} Certificate Application - ID: {$recordId}";

        $html = "
        <html>
        <body style='font-family: Arial, sans-serif; max-width: 700px; margin: 0 auto; padding: 20px;'>
            <div style='background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); padding: 30px; border-radius: 10px; color: white; text-align: center;'>
                <h2 style='margin: 0;'>📋 New {$label} Application</h2>
                <p style='margin: 10px 0 0 0; opacity: 0.9;'>Application ID: {$recordId}</p>
            </div>
            <div style='padding: 30px; background: #f8f9fa; margin-top: 20px; border-radius: 10px;'>
                <h3 style='color: #333; margin-top: 0;'>Application Details</h3>
                <table style='width: 100%; border-collapse: collapse; font-size: 14px; color: #555;'>
                    <tr>
                        <td style='padding: 8px 0; border-bottom: 1px solid #ddd; font-weight: bold; width: 40%;'>Applicant Name:</td>
                        <td style='padding: 8px 0; border-bottom: 1px solid #ddd;'>{$applicantName}</td>
                    </tr>
                    <tr>
                        <td style='padding: 8px 0; border-bottom: 1px solid #ddd; font-weight: bold;'>Organization:</td>
                        <td style='padding: 8px 0; border-bottom: 1px solid #ddd;'>{$organization}</td>
                    </tr>
                    <tr>
                        <td style='padding: 8px 0; border-bottom: 1px solid #ddd; font-weight: bold;'>Email:</td>
                        <td style='padding: 8px 0; border-bottom: 1px solid #ddd;'>{$email}</td>
                    </tr>
                    <tr>
                        <td style='padding: 8px 0; border-bottom: 1px solid #ddd; font-weight: bold;'>Phone:</td>
                        <td style='padding: 8px 0; border-bottom: 1px solid #ddd;'>{$phone}</td>
                    </tr>
                    <tr>
                        <td style='padding: 8px 0; border-bottom: 1px solid #ddd; font-weight: bold;'>Certificate Status:</td>
                        <td style='padding: 8px 0; border-bottom: 1px solid #ddd;'><span style='color: #ffc107; padding: 2px 8px; border-radius: 4px;'>{$certificateStatus}</span></td>
                    </tr>
                    <tr>
                        <td style='padding: 8px 0; border-bottom: 1px solid #ddd; font-weight: bold;'>Certificate Class:</td>
                        <td style='padding: 8px 0; border-bottom: 1px solid #ddd;'>{$certificateClass}</td>
                    </tr>
                    <tr>
                        <td style='padding: 8px 0; border-bottom: 1px solid #ddd; font-weight: bold;'>Certificate Validity:</td>
                        <td style='padding: 8px 0; border-bottom: 1px solid #ddd;'>{$validityFormatted}</td>
                    </tr>
                </table>
                <div style='margin-top: 25px; text-align: center;'>
                    <a href='{$adminLink}' style='background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; padding: 12px 30px; text-decoration: none; border-radius: 5px; font-weight: bold; display: inline-block;'>View Application</a>
                </div>
                <p style='color: #999; font-size: 12px; margin-top: 20px; text-align: center;'>This is an automated notification. Please do not reply directly to this email.</p>
            </div>
        </body>
        </html>";

        if ($driver === 'log') {
            $logFile = __DIR__ . '/../mail.log';
            $logMsg = sprintf(
                "[%s] ADMIN-NOTIFICATION To: %s | Type: %s | ID: %d | Applicant: %s | Email: %s\n",
                date('Y-m-d H:i:s'),
                $adminEmail,
                $type,
                $recordId,
                $applicantName,
                $email
            );
            file_put_contents($logFile, $logMsg, FILE_APPEND);
            error_log("📧 [DEV MODE] Admin notification email logged to {$logFile}");
            return true;
        }

        if ($driver === 'smtp') {
            $result = $this->sendSMTP($adminEmail, $subject, wordwrap($html, 70, "\r\n", true), $cfg['smtp'], $cfg['from']);
            if ($result) {
                error_log("✓ Admin notification email sent for {$type} application ID: {$recordId}");
            }
            return $result;
        }

        return false;
    }

    private function getBaseUrl(): string
    {
        $protocol = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? 'https' : 'http';
        $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
        $basePath = '/nccform';
        return $protocol . '://' . $host . $basePath;
    }

    private function sendSMTP(string $to, string $subject, string $body, array $smtpConfig, array $from): bool
    {
        $host = $smtpConfig['host'];
        $port = $smtpConfig['port'];
        $user = $smtpConfig['username'];
        $pass = $smtpConfig['password'];
        $encryption = $smtpConfig['encryption'] ?? 'ssl';

        $errno = 0;
        $errstr = '';
        $timeout = 30;

        if ($encryption === 'ssl') {
            $socket = @fsockopen("ssl://{$host}", $port, $errno, $errstr, $timeout);
        } elseif ($encryption === 'tls') {
            $socket = @fsockopen($host, $port, $errno, $errstr, $timeout);
        } else {
            $socket = @fsockopen($host, $port, $errno, $errstr, $timeout);
        }

        if (!$socket) {
            error_log("❌ SMTP Connection failed: {$errstr} ({$errno})");
            return false;
        }

        stream_set_timeout($socket, $timeout);


        $response = fgets($socket, 515);
        error_log("SMTP << " . trim($response));

        if (substr($response, 0, 3) != '220') {
            fclose($socket);
            error_log("❌ SMTP Error: Invalid greeting");
            return false;
        }


        $this->smtpCommand($socket, "EHLO {$host}\r\n", '250');


        if ($encryption === 'tls') {
            $this->smtpCommand($socket, "STARTTLS\r\n", '220');

            if (!stream_socket_enable_crypto($socket, true, STREAM_CRYPTO_METHOD_TLS_CLIENT)) {
                fclose($socket);
                error_log("❌ SMTP Error: Failed to enable TLS");
                return false;
            }


            $this->smtpCommand($socket, "EHLO {$host}\r\n", '250');
        }


        $this->smtpCommand($socket, "AUTH LOGIN\r\n", '334');
        $this->smtpCommand($socket, base64_encode($user) . "\r\n", '334');
        $this->smtpCommand($socket, base64_encode($pass) . "\r\n", '235');


        $this->smtpCommand($socket, "MAIL FROM: <{$from['email']}>\r\n", '250');


        $this->smtpCommand($socket, "RCPT TO: <{$to}>\r\n", '250');


        $this->smtpCommand($socket, "DATA\r\n", '354');


        $emailData = "From: {$from['name']} <{$from['email']}>\r\n";
        $emailData .= "To: <{$to}>\r\n";
        $emailData .= "Subject: {$subject}\r\n";
        $emailData .= "MIME-Version: 1.0\r\n";
        $emailData .= "Content-Type: text/html; charset=UTF-8\r\n";
        $emailData .= "\r\n";
        $emailData .= $body;
        $emailData .= "\r\n.\r\n";

        $this->smtpCommand($socket, $emailData, '250');


        fputs($socket, "QUIT\r\n");
        fclose($socket);

        error_log("✅ SMTP Email sent successfully to {$to}");
        return true;
    }

    private function smtpCommand($socket, string $command, string $expectedCode): bool
    {
        fputs($socket, $command);
        error_log("SMTP >> " . trim($command));

        $response = '';
        while ($str = fgets($socket, 515)) {
            $response .= $str;
            error_log("SMTP << " . trim($str));


            if (substr($str, 3, 1) === ' ') {
                break;
            }
        }

        if (substr($response, 0, 3) != $expectedCode) {
            error_log("❌ SMTP Error: Expected {$expectedCode}, got: " . trim($response));
            return false;
        }

        return true;
    }

    private function handleOldCertificate($method, $id)
    {
        $model = new OldCertificateModel();

        switch ($method) {
            case 'POST':
                $this->checkAdminPermission('manage_old_certificates');
                $data = $this->processOldCertificateData($_POST, $_FILES);

                if (isset($_SESSION['admin_name'])) {
                    $data['created_by'] = $_SESSION['admin_name'];
                }

                $newId = $model->create($data);


                if (!empty($data['email']) && !empty($data['certificate_type'])) {
                    try {
                        $userModel = new UserModel();
                        $userId = $userModel->createOrUpdateUser($data['email'], $data['certificate_type']);
                        error_log("✓ OLD CERT USER REGISTERED: email={$data['email']}, userId=$userId, type={$data['certificate_type']}");
                    } catch (Exception $e) {
                        error_log("✗ OLD CERT USER REGISTRATION FAILED: " . $e->getMessage());
                    }
                }

                echo json_encode([
                    'status' => 'success',
                    'message' => 'Old certificate added successfully',
                    'data' => ['id' => $newId]
                ]);
                break;

            case 'GET':
                if ($id) {
                    $result = $model->getById($id);


                    if (!isset($_SESSION['admin_id']) && isset($_SESSION['user_email'])) {
                        if (!$result || strtolower($result['email']) !== strtolower($_SESSION['user_email'])) {
                            http_response_code(403);
                            echo json_encode(['status' => 'error', 'message' => 'Access denied']);
                            return;
                        }
                    }

                    echo json_encode([
                        'status' => 'success',
                        'data' => $result
                    ]);
                } else {

                    if (isset($_SESSION['admin_id'])) {
                        $results = $model->getAll();
                    } else if (isset($_SESSION['user_email'])) {

                        $results = $model->getByEmail($_SESSION['user_email']);
                    } else {
                        $results = [];
                    }

                    echo json_encode([
                        'status' => 'success',
                        'data' => $results
                    ]);
                }
                break;

            case 'PUT':
                $this->checkAdminPermission('manage_old_certificates');
                if (!$id) {
                    throw new Exception('ID required for update');
                }

                $data = $this->processOldCertificateData($_POST, $_FILES);
                $model->update($id, $data);

                echo json_encode([
                    'status' => 'success',
                    'message' => 'Updated successfully'
                ]);
                break;

            case 'DELETE':
                $this->checkAdminPermission('manage_old_certificates');
                if (!$id) {
                    throw new Exception('ID required for delete');
                }

                $model->delete($id);

                echo json_encode([
                    'status' => 'success',
                    'message' => 'Deleted successfully'
                ]);
                break;
        }
    }

    private function handleAdmin($method, $id)
    {

        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        if (!isset($_SESSION['admin_id'])) {
            http_response_code(401);
            throw new Exception('Unauthorized access');
        }

        $model = new AdminModel();

        switch ($method) {
            case 'GET':
                if ($id) {

                    if ($id === 'current') {
                        $result = $model->getById($_SESSION['admin_id']);
                        if (!$result) {
                            throw new Exception('Admin not found');
                        }

                        unset($result['password']);
                        echo json_encode(['status' => 'success', 'data' => $result]);
                    } else {

                        $result = $model->getById((int) $id);
                        if (!$result) {
                            throw new Exception('Admin not found');
                        }

                        unset($result['password']);
                        echo json_encode(['status' => 'success', 'data' => $result]);
                    }
                } else {
                    $result = $model->getAll();

                    $result = array_map(function ($admin) {
                        unset($admin['password']);
                        return $admin;
                    }, $result);
                    echo json_encode(['status' => 'success', 'data' => $result]);
                }
                break;

            case 'POST':
                $data = $this->processAdminData($_POST);
                $newId = $model->create($data);
                echo json_encode(['status' => 'success', 'message' => 'Administrator added', 'id' => $newId]);
                break;

            case 'PUT':
                if (!$id) {
                    throw new Exception('ID required for update');
                }
                $data = $this->processAdminData($_POST, true);
                $model->update((int) $id, $data);
                echo json_encode(['status' => 'success', 'message' => 'Administrator updated']);
                break;

            case 'DELETE':
                if (!$id) {
                    throw new Exception('ID required for delete');
                }
                $model->delete((int) $id);
                echo json_encode(['status' => 'success', 'message' => 'Administrator deleted']);
                break;

            default:
                throw new Exception('Method not allowed');
        }
    }

    private function processAdminData($post, $isUpdate = false)
    {
        $data = [
            'name' => $post['name'] ?? '',
            'email' => $post['email'] ?? '',
            'role' => $post['role'] ?? 'admin',
            'permissions' => $post['permissions'] ?? null,
            'is_active' => isset($post['is_active']) ? (int) $post['is_active'] : 1,
        ];


        if (empty($data['name']) || empty($data['email'])) {
            throw new Exception('Name and email are required');
        }


        if (!filter_var($data['email'], FILTER_VALIDATE_EMAIL)) {
            throw new Exception('Invalid email format');
        }


        if (isset($post['password']) && !empty($post['password'])) {
            if (strlen($post['password']) < 8) {
                throw new Exception('Password must be at least 8 characters');
            }
            $data['password'] = password_hash($post['password'], PASSWORD_BCRYPT);
        } elseif (!$isUpdate) {
            throw new Exception('Password is required for new administrators');
        }


        if (!$isUpdate) {

            if (session_status() === PHP_SESSION_NONE) {
                session_start();
            }
            $data['created_by'] = $_SESSION['admin_id'] ?? null;
        }

        return $data;
    }

    private function handleAdminLogin()
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            throw new Exception('Invalid request method. Please use POST method for login.');
        }

        $email = strtolower(trim($_POST['email'] ?? ''));
        $password = $_POST['password'] ?? '';

        if (empty($email)) {
            throw new Exception('Email address is required. Please enter your admin email.');
        }

        if (empty($password)) {
            throw new Exception('Password is required. Please enter your password.');
        }

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new Exception('Invalid email format. Please enter a valid email address.');
        }

        $model = new AdminModel();
        $admin = $model->verifyPassword($email, $password);

        if (!$admin) {
            throw new Exception('Invalid credentials. The email or password you entered is incorrect. Please try again.');
        }

        if ($admin['is_active'] != 1) {
            throw new Exception('Account deactivated. Your administrator account has been deactivated. Please contact the super administrator.');
        }

        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }


        $_SESSION['admin_id'] = $admin['id'];
        $_SESSION['admin_name'] = $admin['name'];
        $_SESSION['admin_email'] = $admin['email'];
        $_SESSION['admin_role'] = $admin['role'];


        if (!empty($admin['permissions'])) {
            $_SESSION['admin_permissions'] = json_decode($admin['permissions'], true);
        } else {
            $_SESSION['admin_permissions'] = [];
        }

        $model->updateLastLogin($admin['id']);

        $roleLabel = str_replace('_', ' ', ucwords($admin['role']));

        echo json_encode([
            'status' => 'success',
            'message' => "Welcome back, {$admin['name']}! You are logged in as {$roleLabel}.",
            'redirect' => '/dashboard',
            'admin' => [
                'id' => $admin['id'],
                'name' => $admin['name'],
                'email' => $admin['email'],
                'role' => $admin['role']
            ]
        ]);
    }

    private function processOldCertificateData($post, $files)
    {

        $fieldMap = [
            'email' => 'email',
            'certificateType' => 'certificate_type',
            'certificateClass' => 'certificate_class',
            'expiryDate' => 'expiry_date',
            'notes' => 'notes',
            'company' => 'company',
        ];

        $data = [];
        foreach ($fieldMap as $formField => $dbField) {
            if (isset($post[$formField]) && trim($post[$formField]) !== '') {
                $data[$dbField] = trim($post[$formField]);
            }
        }


        if (isset($files['documents'])) {
            error_log("Processing old certificate documents...");
            error_log("FILES structure: " . print_r($files['documents'], true));
            error_log("POST data: " . print_r($post, true));

            $documents = [];
            $uploadDir = __DIR__ . '/../../static/uploads/old_certificates/';


            if (!is_dir($uploadDir)) {
                $old = umask(0);
                @mkdir($uploadDir, 0775, true);
                umask($old);
            }

            if (!is_writable($uploadDir)) {
                throw new Exception("Upload directory is not writable: $uploadDir");
            }


            if (isset($files['documents']['name']['file']) && is_array($files['documents']['name']['file'])) {
                foreach ($files['documents']['name']['file'] as $index => $filename) {

                    $fileData = [
                        'name' => $files['documents']['name']['file'][$index],
                        'type' => $files['documents']['type']['file'][$index],
                        'tmp_name' => $files['documents']['tmp_name']['file'][$index],
                        'error' => $files['documents']['error']['file'][$index],
                        'size' => $files['documents']['size']['file'][$index]
                    ];


                    if (empty($filename) || $fileData['error'] !== UPLOAD_ERR_OK) {
                        continue;
                    }


                    $description = $post['documents']['description'][$index] ?? 'Document';

                    try {
                        $uploadedPath = $this->handleFileUpload($fileData, $uploadDir);

                        $documents[] = [
                            'file' => $uploadedPath,
                            'description' => $description,
                            'original_name' => $filename,
                            'uploaded_at' => date('Y-m-d H:i:s')
                        ];
                        error_log("✓ Uploaded old certificate document: $uploadedPath");
                    } catch (Exception $e) {
                        error_log("Document upload failed: " . $e->getMessage());
                    }
                }
            }

            if (!empty($documents)) {
                $data['documents_json'] = json_encode($documents);
                error_log("✓ Stored old certificate documents JSON: " . $data['documents_json']);
            } else {
                error_log("⚠ No documents were successfully uploaded");
            }
        } else {
            error_log("✗ No 'documents' key found in FILES array");
            error_log("Available FILES keys: " . implode(', ', array_keys($files)));
        }

        return $data;
    }

    private function handleRenew($method, $id)
    {

        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        if (!isset($_SESSION['user_email'])) {
            http_response_code(401);
            echo json_encode(['status' => 'error', 'message' => 'Authentication required']);
            return;
        }

        $userEmail = $_SESSION['user_email'];

        switch ($method) {
            case 'GET':

                $individualModel = new IndividualModel();
                $institutionalModel = new InstitutionalModel();

                $individualExpiring = $individualModel->getExpiringCertificates($userEmail);
                $institutionalExpiring = $institutionalModel->getExpiringCertificates($userEmail);


                $allExpiring = [];

                foreach ($individualExpiring as $cert) {
                    $allExpiring[] = [
                        'id' => $cert['id'],
                        'type' => 'individual',
                        'name' => $cert['applicant_name'] ?? trim(($cert['first_name'] ?? '') . ' ' . ($cert['middle_name'] ?? '') . ' ' . ($cert['last_name'] ?? '')),
                        'email' => $cert['email'],
                        'certificate_class' => $cert['certificate_class'],
                        'certificate_types' => $cert['certificate_types'],
                        'certificate_validity' => $cert['certificate_validity'],
                        'expiry_date' => $cert['expiry_date'],
                        'certificate_status' => $cert['certificate_status'],
                        'created_at' => $cert['created_at']
                    ];
                }

                foreach ($institutionalExpiring as $cert) {
                    $allExpiring[] = [
                        'id' => $cert['id'],
                        'type' => 'institutional',
                        'name' => $cert['organization'],
                        'email' => $cert['email'],
                        'certificate_class' => $cert['certificate_class'],
                        'certificate_types' => $cert['types'],
                        'certificate_validity' => $cert['validity'],
                        'expiry_date' => $cert['expiry_date'],
                        'certificate_status' => $cert['certificate_status'],
                        'created_at' => $cert['created_at']
                    ];
                }


                usort($allExpiring, function ($a, $b) {
                    return strtotime($a['expiry_date'] ?? '9999-12-31') - strtotime($b['expiry_date'] ?? '9999-12-31');
                });

                echo json_encode([
                    'status' => 'success',
                    'data' => $allExpiring,
                    'message' => count($allExpiring) > 0 ? 'Expiring certificates found' : 'No expiring certificates found'
                ]);
                break;

            case 'POST':
            case 'PUT':

                if (!$id) {
                    http_response_code(400);
                    echo json_encode(['status' => 'error', 'message' => 'Certificate ID required']);
                    return;
                }

                $raw = file_get_contents('php://input');
                $payload = json_decode($raw, true);
                $certificateType = $payload['type'] ?? '';

                if (!in_array($certificateType, ['individual', 'institutional'])) {
                    http_response_code(400);
                    echo json_encode(['status' => 'error', 'message' => 'Invalid certificate type']);
                    return;
                }

                try {
                    if ($certificateType === 'individual') {
                        $model = new IndividualModel();
                        $result = $model->renewCertificate($id, $userEmail);
                    } else {
                        $model = new InstitutionalModel();
                        $result = $model->renewCertificate($id, $userEmail);
                    }

                    if ($result) {
                        echo json_encode([
                            'status' => 'success',
                            'message' => 'Certificate renewed successfully. Payment and certificate status reset to pending.'
                        ]);
                    } else {
                        echo json_encode([
                            'status' => 'error',
                            'message' => 'Failed to renew certificate'
                        ]);
                    }
                } catch (Exception $e) {
                    http_response_code(400);
                    echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
                }
                break;

            default:
                throw new Exception('Invalid request method for renewal');
        }
    }

    private function handleExpiring($method)
    {

        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        if (!isset($_SESSION['user_email'])) {
            http_response_code(401);
            echo json_encode(['status' => 'error', 'message' => 'Authentication required']);
            return;
        }

        if ($method !== 'GET') {
            throw new Exception('Invalid request method. Only GET method is supported for fetching expiring certificates.');
        }

        $userEmail = $_SESSION['user_email'];

        try {

            $individualModel = new IndividualModel();
            $institutionalModel = new InstitutionalModel();

            $individualExpiring = $individualModel->getExpiringCertificates($userEmail);
            $institutionalExpiring = $institutionalModel->getExpiringCertificates($userEmail);


            $allExpiring = [];

            foreach ($individualExpiring as $cert) {
                $daysUntilExpiry = $this->calculateDaysUntilExpiry($cert['expiry_date']);
                $status = $this->getExpiryStatus($cert['expiry_date']);

                $allExpiring[] = [
                    'id' => $cert['id'],
                    'type' => 'individual',
                    'name' => $cert['applicant_name'] ?? trim(($cert['first_name'] ?? '') . ' ' . ($cert['middle_name'] ?? '') . ' ' . ($cert['last_name'] ?? '')),
                    'email' => $cert['email'],
                    'certificate_class' => $cert['certificate_class'],
                    'certificate_types' => $cert['certificate_types'],
                    'certificate_validity' => $cert['certificate_validity'],
                    'expiry_date' => $cert['expiry_date'],
                    'days_until_expiry' => $daysUntilExpiry,
                    'expiry_status' => $status,
                    'certificate_status' => $cert['certificate_status'],
                    'created_at' => $cert['created_at']
                ];
            }

            foreach ($institutionalExpiring as $cert) {
                $daysUntilExpiry = $this->calculateDaysUntilExpiry($cert['expiry_date']);
                $status = $this->getExpiryStatus($cert['expiry_date']);

                $allExpiring[] = [
                    'id' => $cert['id'],
                    'type' => 'institutional',
                    'name' => $cert['organization'],
                    'email' => $cert['email'],
                    'certificate_class' => $cert['certificate_class'],
                    'certificate_types' => $cert['types'],
                    'certificate_validity' => $cert['validity'],
                    'expiry_date' => $cert['expiry_date'],
                    'days_until_expiry' => $daysUntilExpiry,
                    'expiry_status' => $status,
                    'certificate_status' => $cert['certificate_status'],
                    'created_at' => $cert['created_at']
                ];
            }


            usort($allExpiring, function ($a, $b) {
                $statusOrder = ['expired' => 0, 'critical' => 1, 'warning' => 2, 'normal' => 3];
                $aOrder = $statusOrder[$a['expiry_status']] ?? 4;
                $bOrder = $statusOrder[$b['expiry_status']] ?? 4;

                if ($aOrder !== $bOrder) {
                    return $aOrder - $bOrder;
                }

                return ($a['days_until_expiry'] ?? 9999) - ($b['days_until_expiry'] ?? 9999);
            });

            echo json_encode([
                'status' => 'success',
                'data' => $allExpiring,
                'message' => count($allExpiring) > 0 ? 'Expiring certificates found' : 'No expiring certificates found',
                'count' => count($allExpiring)
            ]);
        } catch (Exception $e) {
            error_log('Error fetching expiring certificates: ' . $e->getMessage());
            throw new Exception('Failed to fetch expiring certificates: ' . $e->getMessage());
        }
    }

    private function calculateDaysUntilExpiry($expiryDate)
    {
        if (!$expiryDate)
            return null;

        $today = new DateTime();
        $expiry = new DateTime($expiryDate);
        $diff = $today->diff($expiry);

        return $expiry < $today ? -$diff->days : $diff->days;
    }

    private function getExpiryStatus($expiryDate)
    {
        $days = $this->calculateDaysUntilExpiry($expiryDate);

        if ($days === null)
            return 'no_expiry';
        if ($days < 0)
            return 'expired';
        if ($days <= 7)
            return 'critical';
        if ($days <= 30)
            return 'warning';
        return 'normal';
    }

    private function handlePrice($method, $id)
    {
        $model = new PriceModel();

        $rawData = file_get_contents('php://input');
        $jsonData = !empty($rawData) ? json_decode($rawData, true) : [];
        $postData = !empty($jsonData) ? $jsonData : ($_POST ?? []);

        switch ($method) {
            case 'POST':
                $this->checkAdminPermission('manage_prices');
                $data = $this->processPriceData($postData);

                if (isset($_SESSION['admin_id'])) {
                    $data['created_by'] = $_SESSION['admin_id'];
                }

                $newId = $model->create($data);

                echo json_encode([
                    'status' => 'success',
                    'message' => 'Price added successfully',
                    'data' => ['id' => $newId]
                ]);
                break;

            case 'GET':
                if ($id) {
                    $result = $model->getById((int) $id);
                    
                    if (!$result) {
                        throw new Exception('Price not found');
                    }

                    echo json_encode([
                        'status' => 'success',
                        'data' => $result
                    ]);
                } else {
                    $filters = [];
                    
                    if (isset($_GET['display'])) {
                        $filters['display'] = (int)$_GET['display'];
                    }
                    if (!empty($_GET['class'])) {
                        $filters['class'] = $_GET['class'];
                    }
                    if (!empty($_GET['type'])) {
                        $filters['type'] = $_GET['type'];
                    }
                    if (!empty($_GET['validity'])) {
                        $filters['validity'] = $_GET['validity'];
                    }
                    if (!empty($_GET['company'])) {
                        $filters['company'] = $_GET['company'];
                    }
                    if (!empty($_GET['min_price'])) {
                        $filters['min_price'] = (float)$_GET['min_price'];
                    }
                    if (!empty($_GET['max_price'])) {
                        $filters['max_price'] = (float)$_GET['max_price'];
                    }

                    $filters['display'] = 1;

                    if (empty($filters)) {
                        $results = $model->getAllVisible();
                    } else {
                        $results = $model->getByFilters($filters);
                    }

                    $uniqueValues = $model->getUniqueValues();

                    echo json_encode([
                        'status' => 'success',
                        'data' => $results,
                        'filters' => $uniqueValues
                    ]);
                }
                break;

            case 'PUT':
                $this->checkAdminPermission('manage_prices');
                if (!$id) {
                    throw new Exception('ID required for update');
                }

                $data = $this->processPriceData($postData);
                
                if (isset($_SESSION['admin_id'])) {
                    $data['updated_by'] = $_SESSION['admin_id'];
                }

                $model->update((int) $id, $data);

                echo json_encode([
                    'status' => 'success',
                    'message' => 'Price updated successfully'
                ]);
                break;

            case 'DELETE':
                $this->checkAdminPermission('manage_prices');
                if (!$id) {
                    throw new Exception('ID required for delete');
                }

                $model->softDelete((int) $id);

                echo json_encode([
                    'status' => 'success',
                    'message' => 'Price deleted successfully'
                ]);
                break;

            default:
                throw new Exception('Invalid request method');
        }
    }

    private function processPriceData($post)
    {
        $data = [];

        if (isset($post['class']) && $post['class'] !== null && $post['class'] !== '') {
            $data['class'] = trim($post['class']);
        }
        if (isset($post['type']) && $post['type'] !== null && $post['type'] !== '') {
            $data['type'] = trim($post['type']);
        }
        if (isset($post['validity']) && $post['validity'] !== null && $post['validity'] !== '') {
            $data['validity'] = trim($post['validity']);
        }
        if (array_key_exists('company', $post)) {
            $companyValue = $post['company'];
            if ($companyValue === null || $companyValue === '' || $companyValue === 'null') {
                $data['company'] = null;
            } else {
                $data['company'] = trim($companyValue);
            }
        }
        if (isset($post['price']) && $post['price'] !== null && $post['price'] !== '') {
            $data['price'] = (float) trim($post['price']);
        }
        if (isset($post['qr_code'])) {
            $data['qr_code'] = trim($post['qr_code']);
        }
        if (isset($post['display'])) {
            $data['display'] = (int) $post['display'];
        }

        if (empty($data['class'])) {
            throw new Exception('Certificate class is required');
        }
        if (empty($data['type'])) {
            throw new Exception('Certificate type is required');
        }
        if (empty($data['validity'])) {
            throw new Exception('Validity is required');
        }
        if (!isset($data['price']) || $data['price'] < 0) {
            throw new Exception('Valid price is required');
        }

        return $data;
    }

    private function handleSettings($method, $id)
    {
        $model = new SettingsModel();

        $rawData = file_get_contents('php://input');
        $jsonData = !empty($rawData) ? json_decode($rawData, true) : [];
        $postData = !empty($jsonData) ? $jsonData : ($_POST ?? []);

        switch ($method) {
            case 'POST':
                $this->checkAdminPermission('manage_settings');
                
                $key = $postData['key'] ?? '';
                $value = $postData['value'] ?? '';
                
                if (empty($key)) {
                    throw new Exception('Setting key is required');
                }
                
                $model->set($key, $value);

                echo json_encode([
                    'status' => 'success',
                    'message' => 'Setting saved successfully'
                ]);
                break;

            case 'GET':
                if ($id) {
                    $value = $model->get($id);
                    
                    echo json_encode([
                        'status' => 'success',
                        'data' => [
                            'key' => $id,
                            'value' => $value
                        ]
                    ]);
                } else {
                    $allSettings = $model->getAll();
                    
                    $settings = [];
                    foreach ($allSettings as $setting) {
                        $settings[$setting['key']] = $setting['value'];
                    }
                    
                    echo json_encode([
                        'status' => 'success',
                        'data' => $settings
                    ]);
                }
                break;

            case 'DELETE':
                $this->checkAdminPermission('manage_settings');
                
                if (!$id) {
                    throw new Exception('Setting key is required');
                }
                
                $model->delete($id);

                echo json_encode([
                    'status' => 'success',
                    'message' => 'Setting deleted successfully'
                ]);
                break;

            default:
                throw new Exception('Invalid request method');
        }
    }
}
?>