<?php

/**
 * Medical System REST API
 * Entry point — handles routing and CORS.
 */

// ── CORS headers ──────────────────────────────────────────────────────────────
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, PATCH, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');
header('Content-Type: application/json; charset=UTF-8');

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'OPTIONS') {
    http_response_code(200);
    exit();
}

// ── Autoload controllers & config ─────────────────────────────────────────────
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/config/response.php';
require_once __DIR__ . '/controllers/PatientsController.php';
require_once __DIR__ . '/controllers/DrugsController.php';
require_once __DIR__ . '/controllers/OpdController.php';
require_once __DIR__ . '/controllers/SuppliersController.php';
require_once __DIR__ . '/controllers/NotificationsController.php';
require_once __DIR__ . '/controllers/UserController.php';
require_once __DIR__ . '/controllers/OpdDrugTransController.php';
require_once __DIR__ . '/controllers/ReasonController.php';
require_once __DIR__ . '/controllers/ShiftTypeController.php';
require_once __DIR__ . '/controllers/SymtomGroupController.php';
require_once __DIR__ . '/controllers/CaseAdjustController.php';
require_once __DIR__ . '/controllers/StockInController.php';
require_once __DIR__ . '/controllers/DepartmentController.php';
require_once __DIR__ . '/controllers/DrugTypeController.php';
require_once __DIR__ . '/controllers/ReportController.php';
require_once __DIR__ . '/controllers/CompanyController.php';


// ── Parse request ─────────────────────────────────────────────────────────────
$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
$uri    = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);

// Strip base path if API lives in a sub-directory e.g. /medical-api
$basePath = '/medical-api';
if (strncmp($uri, $basePath, strlen($basePath)) === 0) {
    $uri = substr($uri, strlen($basePath));
}

$uri = rtrim($uri, '/') ?: '/';

// ── Route table ───────────────────────────────────────────────────────────────
// Pattern => [controller class, action without ID, action with ID]
// ── Special routes (non-CRUD) ─────────────────────────────────────────────────
if ($uri === '/users/login' && $method === 'POST') {
    (new UserController())->login();
    exit();
}

if ($uri === '/company/list' && $method === 'GET') {
    (new CompanyController())->companyList();
    exit();
}

if ($uri === '/users/by-username' && $method === 'GET') {
    (new UserController())->showByUsername();
    exit();
}

if (preg_match('#^/users/(\d+)/photo$#', $uri, $m) && $method === 'POST') {
    (new UserController())->uploadPhoto((int)$m[1]);
    exit();
}

if (preg_match('#^/uploads/(.+)$#', $uri, $m)) {
    $file = __DIR__ . '/uploads/' . $m[1];
    if (is_file($file)) {
        header('Content-Type: ' . mime_content_type($file));
        readfile($file);
    } else {
        http_response_code(404);
        echo json_encode(['success' => false, 'message' => 'File not found']);
    }
    exit();
}

if (preg_match('#^/users/(\d+)/profile$#', $uri, $m) && $method === 'PUT') {
    (new UserController())->updateProfile((int)$m[1]);
    exit();
}

if (preg_match('#^/opd/(\d+)/document$#', $uri, $m)) {
    if ($method === 'POST')   { (new OpdController())->uploadDocument((int)$m[1]); exit(); }
    if ($method === 'DELETE') { (new OpdController())->deleteDocument((int)$m[1]); exit(); }
}

if ($uri === '/patients/search' && $method === 'GET') {
    (new PatientsController())->search();
    exit();
}

if ($uri === '/reasons/search' && $method === 'GET') {
    (new ReasonController())->search();
    exit();
}

if ($uri === '/shift-types/search' && $method === 'GET') {
    (new ShiftTypeController())->search();
    exit();
}

if ($uri === '/symtom-groups/search' && $method === 'GET') {
    (new SymtomGroupController())->search();
    exit();
}

if ($uri === '/case-adjusts/search' && $method === 'GET') {
    (new CaseAdjustController())->search();
    exit();
}

if ($uri === '/suppliers/search' && $method === 'GET') {
    (new SuppliersController())->search();
    exit();
}

if ($uri === '/stock-in/lots' && $method === 'GET') {
    (new StockInController())->lotsByDrugCode();
    exit();
}

if ($uri === '/drugs/search' && $method === 'GET') {
    (new DrugsController())->search();
    exit();
}

if ($uri === '/drugs/expire-day' && $method === 'GET') {
    (new DrugsController())->getExpireDay();
    exit();
}

if ($uri === '/drugs/price' && $method === 'GET') {
    (new DrugsController())->getPriceByCode();
    exit();
}

if ($uri === '/departments/search' && $method === 'GET') {
    (new DepartmentController())->search();
    exit();
}

if ($uri === '/drug-types/search' && $method === 'GET') {
    (new DrugTypeController())->search();
    exit();
}

if ($uri === '/drug-types/by-code' && $method === 'GET') {
    (new DrugTypeController())->getByCode();
    exit();
}

if ($uri === '/reports/drug-expense' && $method === 'GET') {
    (new ReportController())->drugExpense();
    exit();
}

if ($uri === '/reports/opd' && $method === 'GET') {
    (new ReportController())->opd();
    exit();
}

if ($uri === '/reports/stock-in' && $method === 'GET') {
    (new ReportController())->stockIn();
    exit();
}

if ($uri === '/reports/notifications' && $method === 'GET') {
    (new ReportController())->notifications();
    exit();
}

if ($uri === '/reports/opd-crosstab' && $method === 'GET') {
    (new ReportController())->opdCrosstab();
    exit();
}

if ($uri === '/reports/department' && $method === 'GET') {
    (new ReportController())->reportDepartment();
    exit();
}

if ($uri === '/reports/department-crosstab' && $method === 'GET') {
    (new ReportController())->departmentCrosstab();
    exit();
}

if (preg_match('#^/company/(\d+)/status$#', $uri, $m)) {
    if ($method !== 'GET') Response::error("Method $method not allowed", 405);
    (new CompanyController())->setStatus((int)$m[1]);
    exit();
}

if (preg_match('#^/company/(\d+)/logo$#', $uri, $m) && $method === 'POST') {
    (new CompanyController())->uploadPhoto((int)$m[1]);
    exit();
}

$routes = [
    '#^/users(/(\d+))?$#'         => ['UserController',         'index', 'show', 'update', 'destroy'],
    '#^/patients(/(\d+))?$#'      => ['PatientsController',     'index', 'show', 'update', 'destroy'],
    '#^/drugs(/(\d+))?$#'         => ['DrugsController',         'index', 'show', 'update', 'destroy'],
    '#^/opd(/(\d+))?$#'           => ['OpdController',           'index', 'show', 'update', 'destroy'],
    '#^/suppliers(/(\d+))?$#'     => ['SuppliersController',     'index', 'show', 'update', 'destroy'],
    '#^/notifications(/(\d+))?$#'    => ['NotificationsController',    'index', 'show', null,     'delete'  ],
    '#^/opd-drug-trans(/(\d+))?$#'   => ['OpdDrugTransController',     'index', 'show', 'update', 'destroy'],
    '#^/reasons(/(\d+))?$#'           => ['ReasonController',           'index', 'show', 'update', 'destroy'],
    '#^/shift-types(/(\d+))?$#'      => ['ShiftTypeController',        'index', 'show', 'update', 'destroy'],
    '#^/symtom-groups(/(\d+))?$#'   => ['SymtomGroupController',      'index', 'show', 'update', 'destroy'],
    '#^/case-adjusts(/(\d+))?$#'   => ['CaseAdjustController',        'index', 'show', 'update', 'destroy'],
    '#^/stock-in(/(\d+))?$#'       => ['StockInController',            'index', 'show', 'update', 'destroy'],
    '#^/departments(/(\d+))?$#'    => ['DepartmentController',         'index', 'show', 'update', 'destroy'],
    '#^/drug-types(/(\d+))?$#'     => ['DrugTypeController',            'index', 'show', 'update', 'destroy'],
    '#^/company(/(\d+))?$#'        => ['CompanyController',              'index', 'show', 'update', null],
];

foreach ($routes as $pattern => [$class, $listAction, $showAction, $updateAction, $deleteAction]) {
    if (!preg_match($pattern, $uri, $matches)) continue;

    $controller = new $class();
    $id         = isset($matches[2]) && $matches[2] !== '' ? (int)$matches[2] : null;

    if ($id === null) {
        // Collection route
        switch ($method) {
            case 'GET':  $controller->$listAction(); break;
            case 'POST': $controller->store(); break;
            default:     Response::error("Method $method not allowed", 405);
        }
    } else {
        // Item route
        switch ($method) {
            case 'GET':
                $controller->$showAction($id);
                break;
            case 'PUT':
                $updateAction
                    ? $controller->$updateAction($id)
                    : Response::error("Method $method not allowed", 405);
                break;
            case 'DELETE':
                $deleteAction
                    ? $controller->$deleteAction($id)
                    : Response::error("Method $method not allowed", 405);
                break;
            default:
                Response::error("Method $method not allowed", 405);
        }
    }
    exit();
}

Response::error('Route not found', 404);
