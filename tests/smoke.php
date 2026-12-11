<?php
declare(strict_types=1);

require dirname(__DIR__) . '/app/bootstrap.php';

if (!is_array($config) || $config['max_active_loans'] < 1) {
    throw new RuntimeException('Configuration smoke check failed.');
}

if (e('<script>alert(1)</script>') !== '&lt;script&gt;alert(1)&lt;/script&gt;') {
    throw new RuntimeException('Escaping smoke check failed.');
}

// Every class referenced by the front controller must be loadable.
$classes = [
    'App\\Middleware\\AuthorizationMiddleware',
    'App\\Services\\AuthService',
    'App\\Controllers\\AuditController',
    'App\\Services\\AuditService',
    'App\\Repositories\\AuditRepository',
    'App\\Controllers\\AuthorController',
    'App\\Repositories\\AuthorRepository',
    'App\\Services\\AuthorService',
    'App\\Controllers\\AuthController',
    'App\\Controllers\\BookManagementController',
    'App\\Repositories\\BookManagementRepository',
    'App\\Services\\BookManagementService',
    'App\\Repositories\\BookRepository',
    'App\\Controllers\\CatalogController',
    'App\\Services\\CatalogService',
    'App\\Controllers\\CategoryController',
    'App\\Repositories\\CategoryRepository',
    'App\\Services\\CategoryService',
    'App\\Controllers\\CopyController',
    'App\\Repositories\\CopyRepository',
    'App\\Services\\CopyService',
    'App\\Controllers\\DashboardController',
    'App\\Repositories\\DashboardRepository',
    'App\\Services\\DashboardService',
    'App\\Controllers\\LoanController',
    'App\\Repositories\\LoanRepository',
    'App\\Services\\LoanService',
    'App\\Controllers\\MemberController',
    'App\\Services\\MemberService',
    'App\\Controllers\\ProfileController',
    'App\\Services\\ProfileService',
    'App\\Controllers\\ReservationController',
    'App\\Repositories\\ReservationRepository',
    'App\\Services\\ReservationService',
    'App\\Services\\UploadService',
    'App\\Repositories\\UserRepository',
    'App\\Support\\Paginator',
];
foreach ($classes as $class) {
    if (!class_exists($class)) {
        throw new RuntimeException("Missing class: {$class}");
    }
}

// Every view required by controllers and routes must exist.
$views = [
    'audit/index.php',
    'auth/form.php',
    'auth/forgot.php',
    'auth/reset.php',
    'authors/index.php',
    'books/index.php',
    'catalog/index.php',
    'catalog/detail.php',
    'categories/index.php',
    'copies/index.php',
    'dashboard/index.php',
    'errors/404.php',
    'errors/403.php',
    'legal/privacy.php',
    'legal/terms.php',
    'legal/contact.php',
    'legal/accessibility.php',
    'loans/librarian.php',
    'loans/member.php',
    'members/index.php',
    'partials/layout-top.php',
    'partials/layout-bottom.php',
    'profile/edit.php',
    'reservations/librarian.php',
    'reservations/member.php',
];
foreach ($views as $view) {
    if (!is_file(dirname(__DIR__) . '/app/views/' . $view)) {
        throw new RuntimeException("Missing view: {$view}");
    }
}

// The route table must exist and cover every application path.
$routes = require dirname(__DIR__) . '/app/routes.php';
if (!is_array($routes)) {
    throw new RuntimeException('Route table did not return an array.');
}
$paths = [
    '/', '/book', '/login', '/register', '/forgot-password', '/reset-password', '/logout', '/dashboard', '/profile',
    '/loans', '/reservations',
    '/manage/categories', '/manage/authors', '/manage/members', '/manage/books',
    '/manage/copies', '/manage/returns', '/manage/reservations',
    '/admin/audit',
    '/privacy-policy', '/terms', '/contact', '/accessibility',
];
foreach ($paths as $path) {
    if (!isset($routes[$path]) || !is_callable($routes[$path])) {
        throw new RuntimeException("Missing route handler: {$path}");
    }
}

echo "Foundation smoke checks passed.\n";
