<?php
declare(strict_types=1);

use App\Core\Router;
use App\Controllers\AuthController;
use App\Controllers\DashboardController;
use App\Database\Connection;
use App\Controllers\ApplicationController;
use App\Controllers\ProgrammeController;
use App\Controllers\StudentApplicationController;
use App\Controllers\StudentProfileController;
use App\Controllers\ReviewController;
use App\Controllers\AdministratorController;
use App\Controllers\SystemAdminController;
use App\Controllers\NotificationController;
use App\Controllers\MessageController;
use App\Controllers\StudentCaseController;

try {
    require dirname(__DIR__) . '/app/bootstrap.php';

    $config = $GLOBALS['app_config'];

    /*
    |--------------------------------------------------------------------------
    | Authentication controller
    |--------------------------------------------------------------------------
    */

    $auth = null;

    $dispatchAuth = static function (string $action) use (&$auth, $config): void {
        if ($auth === null) {
            $auth = new AuthController(
                Connection::getInstance($config['database'])
            );
        }

        $auth->{$action}();
    };

    /*
    |--------------------------------------------------------------------------
    | Dashboard controller
    |--------------------------------------------------------------------------
    */

    $dashboard = null;

    $dispatchDashboard = static function () use (&$dashboard, $config): void {
        if ($dashboard === null) {
            $dashboard = new DashboardController(
                Connection::getInstance($config['database'])
            );
        }

        $dashboard->index();
    };

    /*
    |--------------------------------------------------------------------------
    | Router initialization
    |--------------------------------------------------------------------------
    */

    $router = new Router();

    /*
    |--------------------------------------------------------------------------
    | Main entry point
    |--------------------------------------------------------------------------
    */

    $router->get('/', static function (): void {
        if (!empty($_SESSION['user_id'])) {
            header('Location: /dashboard');
            exit;
        }

        header('Location: /login');
        exit;
    });

    /*
    |--------------------------------------------------------------------------
    | Registration and authentication routes
    |--------------------------------------------------------------------------
    */

    $router->get('/register', static function () use ($dispatchAuth): void {
        $dispatchAuth('register');
    });

    $router->post('/register', static function () use ($dispatchAuth): void {
        $dispatchAuth('register');
    });

    $router->get('/login', static function () use ($dispatchAuth): void {
        $dispatchAuth('login');
    });

    $router->post('/login', static function () use ($dispatchAuth): void {
        $dispatchAuth('login');
    });

    $router->get('/account/profile', static function () use ($dispatchAuth): void {
        $dispatchAuth('profile');
    });

    $router->post('/account/profile', static function () use ($dispatchAuth): void {
        $dispatchAuth('profile');
    });

    $router->get('/account/password/change', static function () use ($dispatchAuth): void {
        $dispatchAuth('changePassword');
    });

    $router->post('/account/password/change', static function () use ($dispatchAuth): void {
        $dispatchAuth('changePassword');
    });

    $router->get('/settings', static function (): void {
        header('Location: /account/password/change', true, 303);
        exit;
    });

    /*
    |--------------------------------------------------------------------------
    | Dashboard route
    |--------------------------------------------------------------------------
    */

    $router->get('/dashboard', static function () use ($dispatchDashboard): void {
        $dispatchDashboard();
    });

    /*
    |--------------------------------------------------------------------------
    | Application controller
    |--------------------------------------------------------------------------
    */

    $applications = null;

    $dispatchApplications = static function () use (&$applications, $config): void {
        if ($applications === null) {
            $applications = new ApplicationController(
                Connection::getInstance($config['database'])
            );
        }

        $applications->index();
    };

    $router->get('/applications', static function () use ($dispatchApplications): void {
        $dispatchApplications();
    });

    /*
    |--------------------------------------------------------------------------
    | Programme controller
    |--------------------------------------------------------------------------
    */

    $programmes = null;

    $dispatchProgrammes = static function (string $action) use (&$programmes, $config): void {
        if ($programmes === null) {
            $programmes = new ProgrammeController(
                Connection::getInstance($config['database'])
            );
        }

        $programmes->{$action}();
    };

    $router->get('/programmes', static function () use ($dispatchProgrammes): void {
        $dispatchProgrammes('index');
    });

    $router->get('/eligibility', static function () use ($dispatchProgrammes): void {
        $dispatchProgrammes('eligibility');
    });

    $router->get('/deadlines', static function () use ($dispatchProgrammes): void {
        $dispatchProgrammes('deadlines');
    });

    $router->get('/programmes/details', static function () use ($dispatchProgrammes): void {
        $dispatchProgrammes('details');
    });

    /*
    |--------------------------------------------------------------------------
    | Student application controller
    |--------------------------------------------------------------------------
    */

    $studentApplications = null;

    $dispatchStudentApplications = static function (string $action) use (
        &$studentApplications,
        $config
    ): void {
        if ($studentApplications === null) {
            $studentApplications = new StudentApplicationController(
                Connection::getInstance($config['database'])
            );
        }

        $studentApplications->{$action}();
    };

    $router->get('/applications/new', static function () use ($dispatchStudentApplications): void {
        $dispatchStudentApplications('newForm');
    });

    $router->get('/applications/draft', static function () use ($dispatchStudentApplications): void {
    $dispatchStudentApplications('editDraft');
    });

    $router->post('/applications/draft', static function () use ($dispatchStudentApplications): void {
    $dispatchStudentApplications('saveDraft');
    });

    $router->post('/applications', static function () use ($dispatchStudentApplications): void {
        $dispatchStudentApplications('submit');
    });

    $router->post('/applications/resubmit', static function () use ($dispatchStudentApplications): void {
        $dispatchStudentApplications('submitCorrection');
    });

    $router->get('/applications/show', static function () use ($dispatchStudentApplications): void {
        $dispatchStudentApplications('show');
    });

    $router->get('/applications/document', static function () use ($dispatchStudentApplications): void {
        $dispatchStudentApplications('downloadDocument');
    });

    /*
    |--------------------------------------------------------------------------
    | Student profile controller
    |--------------------------------------------------------------------------
    */

    $studentProfile = null;

    $dispatchStudentProfile = static function (string $action) use (
        &$studentProfile,
        $config
    ): void {
        if ($studentProfile === null) {
            $studentProfile = new StudentProfileController(
                Connection::getInstance($config['database'])
            );
        }

        $studentProfile->{$action}();
    };

    $router->get('/profile', static function () use ($dispatchStudentProfile): void {
        $dispatchStudentProfile('edit');
    });

    $router->post('/profile', static function () use ($dispatchStudentProfile): void {
        $dispatchStudentProfile('update');
    });

    /*
    |--------------------------------------------------------------------------
    | Reviewer controller
    |--------------------------------------------------------------------------
    */

    $review = null;

    $dispatchReview = static function (string $action) use (&$review, $config): void {
        if ($review === null) {
            $review = new ReviewController(
                Connection::getInstance($config['database'])
            );
        }

        $review->{$action}();
    };

    $router->get('/review/assigned', static function () use ($dispatchReview): void {
        $dispatchReview('assigned');
    });

    $router->get('/review/pending', static function () use ($dispatchReview): void {
        $dispatchReview('pending');
    });

    $router->get('/review/in-progress', static function () use ($dispatchReview): void {
        $dispatchReview('inProgress');
    });

    $router->get('/review/completed', static function () use ($dispatchReview): void {
        $dispatchReview('completed');
    });

    $router->get('/review/history', static function () use ($dispatchReview): void {
        $dispatchReview('history');
    });

    $router->get('/review/show', static function () use ($dispatchReview): void {
        $dispatchReview('show');
    });

    $router->post('/review/submit', static function () use ($dispatchReview): void {
        $dispatchReview('submit');
    });

    $router->get('/review/document', static function () use ($dispatchReview): void {
        $dispatchReview('downloadDocument');
    });

    /*
    |--------------------------------------------------------------------------
    | Administrator controller
    |--------------------------------------------------------------------------
    */

    $administrator = null;

    $dispatchAdministrator = static function (string $action) use (
        &$administrator,
        $config
    ): void {
        if ($administrator === null) {
            $administrator = new AdministratorController(
                Connection::getInstance($config['database'])
            );
        }

        $administrator->{$action}();
    };

    $router->get('/admin/applications', static function () use ($dispatchAdministrator): void {
        $dispatchAdministrator('applications');
    });

    $router->get('/admin/programmes', static function () use ($dispatchAdministrator): void {
        $dispatchAdministrator('programmes');
    });

    $router->post('/admin/programmes/save', static function () use ($dispatchAdministrator): void {
        $dispatchAdministrator('saveProgramme');
    });

    $router->post('/admin/programmes/period/save', static function () use ($dispatchAdministrator): void {
        $dispatchAdministrator('savePeriod');
    });

    $router->post('/admin/programmes/requirements/save', static function () use ($dispatchAdministrator): void {
        $dispatchAdministrator('saveDocumentRequirement');
    });

    $router->post('/admin/applications/decision', static function () use ($dispatchAdministrator): void {
        $dispatchAdministrator('decideApplication');
    });

    $router->get('/admin/reviewers', static function () use ($dispatchAdministrator): void {
        $dispatchAdministrator('reviewers');
    });

    $router->post('/admin/reviewers/assign', static function () use ($dispatchAdministrator): void {
        $dispatchAdministrator('saveReviewerAssignment');
    });

    $router->get('/admin/allocations', static function () use ($dispatchAdministrator): void {
        $dispatchAdministrator('allocations');
    });

    $router->post('/admin/allocations/record', static function () use ($dispatchAdministrator): void {
        $dispatchAdministrator('recordAllocation');
    });

    $router->get('/admin/reports', static function () use ($dispatchAdministrator): void {
        $dispatchAdministrator('reports');
    });

    /*
    |--------------------------------------------------------------------------
    | System Administrator controller
    |--------------------------------------------------------------------------
    */

    $systemAdmin = null;

    $dispatchSystemAdmin = static function (string $action) use (
        &$systemAdmin,
        $config
    ): void {
        if ($systemAdmin === null) {
            $systemAdmin = new SystemAdminController(
                Connection::getInstance($config['database'])
            );
        }

        $systemAdmin->{$action}();
    };

    $router->get('/system/users', static function () use ($dispatchSystemAdmin): void {
        $dispatchSystemAdmin('users');
    });

    $router->get('/system/users/view', static function () use ($dispatchSystemAdmin): void {
        $dispatchSystemAdmin('userDetails');
    });

    $router->post('/system/users/create', static function () use ($dispatchSystemAdmin): void {
        $dispatchSystemAdmin('createUser');
    });

    $router->post('/system/users/update', static function () use ($dispatchSystemAdmin): void {
        $dispatchSystemAdmin('updateUser');
    });

    $router->post('/system/users/reset-password', static function () use ($dispatchSystemAdmin): void {
        $dispatchSystemAdmin('resetPassword');
    });

    // Account deletion is handled by SystemAdminController.
    $router->post('/system/users/delete', static function () use ($dispatchSystemAdmin): void {
        $dispatchSystemAdmin('deleteUser');
    });

    $router->get('/system/roles', static function (): void {
        header('Location: /system/users?roles=1', true, 303);
        exit;
    });

    $router->get('/system/application-oversight', static function () use ($dispatchSystemAdmin): void {
        $dispatchSystemAdmin('applicationOversight');
    });

    $router->get('/system/audit-logs', static function () use ($dispatchSystemAdmin): void {
        $dispatchSystemAdmin('auditLogs');
    });

    $router->get('/system/settings', static function () use ($dispatchSystemAdmin): void {
        $dispatchSystemAdmin('settings');
    });

    $router->post('/system/settings/update', static function () use ($dispatchSystemAdmin): void {
        $dispatchSystemAdmin('updateSetting');
    });

    $router->post('/system/settings/add', static function () use ($dispatchSystemAdmin): void {
        $dispatchSystemAdmin('createSetting');
    });

    $router->get('/system/announcements', static function () use ($dispatchSystemAdmin): void {
        $dispatchSystemAdmin('announcements');
    });

    $router->post('/system/announcements/create', static function () use ($dispatchSystemAdmin): void {
        $dispatchSystemAdmin('createAnnouncement');
    });

    $router->get('/system/security', static function () use ($dispatchSystemAdmin): void {
        $dispatchSystemAdmin('security');
    });

    /*
    |--------------------------------------------------------------------------
    | Logout
    |--------------------------------------------------------------------------
    */

    $router->post('/logout', static function () use ($dispatchAuth): void {
        $dispatchAuth('logout');
    });

    /*
    |--------------------------------------------------------------------------
    | Notifications controller
    |--------------------------------------------------------------------------
    */

    $notifications = null;

    $dispatchNotifications = static function (string $action) use (
        &$notifications,
        $config
    ): void {
        if ($notifications === null) {
            $notifications = new NotificationController(
                Connection::getInstance($config['database'])
            );
        }

        $notifications->{$action}();
    };

    $router->get('/notifications', static function () use ($dispatchNotifications): void {
        $dispatchNotifications('index');
    });

    $router->post('/notifications/read', static function () use ($dispatchNotifications): void {
        $dispatchNotifications('markRead');
    });

    /*
    |--------------------------------------------------------------------------
    | Private messaging
    |--------------------------------------------------------------------------
    */

    $messages = null;

    $dispatchMessages = static function (string $action) use (
        &$messages,
        $config
    ): void {
        if ($messages === null) {
            $messages = new MessageController(
                Connection::getInstance($config['database'])
            );
        }

        $messages->{$action}();
    };

    $router->get('/messages', static function () use ($dispatchMessages): void {
        $dispatchMessages('index');
    });

    $router->post('/messages/start', static function () use ($dispatchMessages): void {
        $dispatchMessages('start');
    });

    $router->get('/messages/show', static function () use ($dispatchMessages): void {
        $dispatchMessages('show');
    });

    $router->post('/messages/send', static function () use ($dispatchMessages): void {
        $dispatchMessages('send');
    });

    $router->post('/messages/close', static function () use ($dispatchMessages): void {
        $dispatchMessages('closeSupportConversation');
    });

    $router->get('/messages/attachment', static function () use ($dispatchMessages): void {
        $dispatchMessages('downloadAttachment');
    });

    /*
    |--------------------------------------------------------------------------
    | Student complaints, appeals and staff case queue
    |--------------------------------------------------------------------------
    */

    $studentCases = null;

    $dispatchStudentCases = static function (string $action) use (
        &$studentCases,
        $config
    ): void {
        if ($studentCases === null) {
            $studentCases = new StudentCaseController(
                Connection::getInstance($config['database'])
            );
        }

        $studentCases->{$action}();
    };

    $router->get('/cases', static function () use ($dispatchStudentCases): void {
        $dispatchStudentCases('index');
    });

    $router->post('/cases/create', static function () use ($dispatchStudentCases): void {
        $dispatchStudentCases('create');
    });

    $router->get('/admin/cases', static function () use ($dispatchStudentCases): void {
        $dispatchStudentCases('queue');
    });

    $router->get('/system/cases', static function () use ($dispatchStudentCases): void {
        $dispatchStudentCases('queue');
    });

    $router->post('/admin/cases/update', static function () use ($dispatchStudentCases): void {
        $dispatchStudentCases('update');
    });

    $router->post('/system/cases/update', static function () use ($dispatchStudentCases): void {
        $dispatchStudentCases('update');
    });

    /*
    |--------------------------------------------------------------------------
    | Mandatory password change enforcement
    |--------------------------------------------------------------------------
    */

    $requestPath = parse_url(
        $_SERVER['REQUEST_URI'] ?? '/',
        PHP_URL_PATH
    );

    if (
        !empty($_SESSION['must_change_password']) &&
        !in_array($requestPath, [
            '/account/password/change',
            '/logout'
        ], true)
    ) {
        header('Location: /account/password/change?required=1', true, 303);
        exit;
    }

    /*
    |--------------------------------------------------------------------------
    | Dispatch request
    |--------------------------------------------------------------------------
    */

    $router->dispatch(
        $_SERVER['REQUEST_METHOD'] ?? 'GET',
        $_SERVER['REQUEST_URI'] ?? '/'
    );

} catch (Throwable $exception) {
    error_log((string) $exception);

    http_response_code(500);

    $config = $GLOBALS['app_config'] ?? [];

    if (($config['debug'] ?? false) === true) {
        echo '<h1>Application error</h1><pre>' .
            htmlspecialchars(
                $exception->getMessage(),
                ENT_QUOTES | ENT_SUBSTITUTE,
                'UTF-8'
            ) .
            '</pre>';
    } else {
        echo '<h1>Something went wrong</h1>';
        echo '<p>Please try again later.</p>';
    }
}
