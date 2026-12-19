<?php
declare(strict_types=1);

namespace App\Controllers;

use PDO;
use Throwable;
use RuntimeException;

final class AuthController
{
    private PDO $db;

    private const SESSION_TIMEOUT = 1800; // 30 minutes

    public function __construct(PDO $db)
    {
        $this->db = $db;

        if (session_status() !== PHP_SESSION_ACTIVE) {
            throw new RuntimeException(
                'Application session must be initialized by bootstrap.'
            );
        }

        $this->enforceSessionTimeout();
    }

    /**
     * Automatically expire inactive authenticated sessions.
     */
    private function enforceSessionTimeout(): void
    {
        if (!isset($_SESSION['user_id'])) {
            return;
        }

        $lastActivity = (int) ($_SESSION['last_activity'] ?? 0);

        if (
            $lastActivity === 0 ||
            (time() - $lastActivity) > self::SESSION_TIMEOUT
        ) {
            $_SESSION = [];

            if (ini_get('session.use_cookies')) {
                $params = session_get_cookie_params();

                setcookie(session_name(), '', [
                    'expires' => time() - 42000,
                    'path' => $params['path'],
                    'domain' => $params['domain'],
                    'secure' => $params['secure'],
                    'httponly' => $params['httponly'],
                    'samesite' => $params['samesite'] ?? 'Lax',
                ]);
            }

            session_destroy();

            header('Location: /login?expired=1', true, 303);
            exit;
        }

        $_SESSION['last_activity'] = time();
    }

    /**
     * Generate or retrieve a CSRF token.
     */
    public function csrfToken(): string
    {
        if (empty($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }

        return $_SESSION['csrf_token'];
    }

    /**
     * Validate a submitted CSRF token.
     */
    private function verifyCsrf(): bool
    {
        $token = $_POST['csrf_token'] ?? '';

        return is_string($token)
            && isset($_SESSION['csrf_token'])
            && hash_equals($_SESSION['csrf_token'], $token);
    }

    /**
     * Calculate text length safely.
     */
    private function textLength(string $value): int
    {
        return function_exists('mb_strlen')
            ? mb_strlen($value, 'UTF-8')
            : strlen($value);
    }

    /**
     * Display a view.
     */
    private function render(string $view, array $data = []): void
    {
        $file = dirname(__DIR__) . '/Views/' . $view . '.php';

        if (!is_file($file)) {
            http_response_code(500);
            echo 'The requested page is unavailable.';
            return;
        }

        extract($data, EXTR_SKIP);

        require $file;
    }

    /**
     * Redirect to another page.
     */
    private function redirect(string $path): never
    {
        header('Location: ' . $path, true, 303);
        exit;
    }

    /**
     * Display student registration and process submissions.
     */
    public function register(): void
    {
        if (isset($_SESSION['user_id'])) {
            $this->redirect('/dashboard');
        }

        $errors = [];
        $old = [];

        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
            if (!$this->verifyCsrf()) {
                http_response_code(419);
                $errors[] = 'Your session expired. Please try again.';
            } else {
                $name = trim((string) ($_POST['full_name'] ?? ''));
                $email = strtolower(trim((string) ($_POST['email'] ?? '')));
                $password = (string) ($_POST['password'] ?? '');
                $confirmPassword = (string) ($_POST['confirm_password'] ?? '');
                $institution = trim(
                    (string) ($_POST['institution_name'] ?? '')
                );
                $locationIds = [];
                foreach (['county_id', 'constituency_id', 'ward_id'] as $field) {
                    $value = $_POST[$field] ?? '';
                    $id = $this->parseLocationId($value);
                    if ($value !== '' && $id === null) {
                        $errors[] = 'Select valid location values from the lists.';
                        break;
                    }
                    $locationIds[$field] = $id;
                }
                $old = [
                    'county_id' => $locationIds['county_id'] ?? null,
                    'constituency_id' => $locationIds['constituency_id'] ?? null,
                    'ward_id' => $locationIds['ward_id'] ?? null,
                ];

                if (
                    $name === '' ||
                    $this->textLength($name) > 150
                ) {
                    $errors[] = 'Enter a valid full name.';
                }

                if (
                    !filter_var($email, FILTER_VALIDATE_EMAIL) ||
                    strlen($email) > 190
                ) {
                    $errors[] = 'Enter a valid email address.';
                }

                if (
                    strlen($password) < 12 ||
                    strlen($password) > 72
                ) {
                    $errors[] =
                        'Password must contain between 12 and 72 characters.';
                }

                if ($password !== $confirmPassword) {
                    $errors[] = 'Passwords do not match.';
                }

                if (
                    $institution === '' ||
                    $this->textLength($institution) > 200
                ) {
                    $errors[] = 'Enter your institution name.';
                }

                if (
                    ($locationIds['county_id'] ?? null) === null ||
                    !$this->validLocationSelection(
                        $locationIds['county_id'] ?? null,
                        $locationIds['constituency_id'] ?? null,
                        $locationIds['ward_id'] ?? null
                    )
                ) {
                    $errors[] = 'Select a county and ensure the constituency and ward belong to their selected parent.';
                }

                if (empty($errors)) {
                    try {
                        $this->db->beginTransaction();

                        $check = $this->db->prepare(
                            'SELECT id
                             FROM users
                             WHERE email = :email
                             LIMIT 1'
                        );

                        $check->execute([
                            'email' => $email,
                        ]);

                        if ($check->fetch()) {
                            $this->db->rollBack();

                            $errors[] =
                                'Unable to create this account. Check your details.';
                        } else {
                            $passwordHash = password_hash(
                                $password,
                                PASSWORD_DEFAULT
                            );

                            $statement = $this->db->prepare(
                                'INSERT INTO users
                                (full_name, email, password_hash, role)
                                VALUES (:name, :email, :password_hash, :role)'
                            );

                            $statement->execute([
                                'name' => $name,
                                'email' => $email,
                                'password_hash' => $passwordHash,
                                'role' => 'student',
                            ]);

                            $userId = (int) $this->db->lastInsertId();

                            $profile = $this->db->prepare(
                                'INSERT INTO student_profiles
                                (user_id, institution_name, county_id,
                                 constituency_id, ward_id)
                                VALUES (:user_id, :institution, :county_id,
                                        :constituency_id, :ward_id)'
                            );

                            $profile->execute([
                                'user_id' => $userId,
                                'institution' => $institution,
                                'county_id' => $locationIds['county_id'],
                                'constituency_id' => $locationIds['constituency_id'],
                                'ward_id' => $locationIds['ward_id'],
                            ]);

                            $this->db->commit();

                            $_SESSION['success'] =
                                'Your student account has been created. You can now log in.';

                            $this->redirect('/login');
                        }
                    } catch (Throwable $exception) {
                        if ($this->db->inTransaction()) {
                            $this->db->rollBack();
                        }

                        error_log(
                            'EBursary registration error: ' .
                            $exception->getMessage()
                        );

                        $errors[] =
                            'Registration could not be completed. Please try again.';
                    }
                }
            }
        }

        [$counties, $constituencies, $wards] = $this->loadLocations();
        $this->render('auth/register', [
            'errors' => $errors,
            'csrfToken' => $this->csrfToken(),
            'counties' => $counties,
            'constituencies' => $constituencies,
            'wards' => $wards,
            'old' => $old,
        ]);
    }

    private function loadLocations(): array
    {
        $counties = $this->db->query(
            'SELECT id, name FROM counties ORDER BY name'
        )->fetchAll(PDO::FETCH_ASSOC);
        $constituencies = $this->db->query(
            'SELECT id, county_id, name FROM constituencies ORDER BY name'
        )->fetchAll(PDO::FETCH_ASSOC);
        $wards = $this->db->query(
            'SELECT id, constituency_id, name FROM wards ORDER BY name'
        )->fetchAll(PDO::FETCH_ASSOC);

        return [$counties, $constituencies, $wards];
    }

    private function parseLocationId(mixed $value): ?int
    {
        if ($value === '' || $value === null) {
            return null;
        }
        if (!is_string($value) && !is_int($value)) {
            return null;
        }
        $id = filter_var($value, FILTER_VALIDATE_INT);
        return $id !== false && $id > 0 ? $id : null;
    }

    private function validLocationSelection(
        ?int $countyId,
        ?int $constituencyId,
        ?int $wardId
    ): bool {
        if ($countyId === null || ($wardId !== null && $constituencyId === null)) {
            return false;
        }

        $county = $this->db->prepare('SELECT id FROM counties WHERE id = :id');
        $county->execute(['id' => $countyId]);
        if (!$county->fetchColumn()) {
            return false;
        }
        if ($constituencyId === null) {
            return true;
        }

        $constituency = $this->db->prepare(
            'SELECT id FROM constituencies
             WHERE id = :id AND county_id = :county_id'
        );
        $constituency->execute([
            'id' => $constituencyId,
            'county_id' => $countyId,
        ]);
        if (!$constituency->fetchColumn()) {
            return false;
        }
        if ($wardId === null) {
            return true;
        }

        $ward = $this->db->prepare(
            'SELECT w.id
             FROM wards w
             INNER JOIN constituencies co ON co.id = w.constituency_id
             WHERE w.id = :ward_id
               AND co.id = :constituency_id
               AND co.county_id = :county_id'
        );
        $ward->execute([
            'ward_id' => $wardId,
            'constituency_id' => $constituencyId,
            'county_id' => $countyId,
        ]);

        return (bool) $ward->fetchColumn();
    }

    /**
     * Authenticate an existing account.
     */
    public function login(): void
    {
        if (isset($_SESSION['user_id'])) {
            $this->redirect('/dashboard');
        }

        $errors = [];

        if (isset($_GET['expired'])) {
            $errors[] =
                'Your session expired due to inactivity. Please log in again.';
        }

        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
            if (!$this->verifyCsrf()) {
                http_response_code(419);
                $errors[] = 'Your session expired. Please try again.';
            } else {
                $identity = strtolower(trim((string) (
                    $_POST['identifier'] ?? $_POST['email'] ?? ''
                )));

                $password = (string) ($_POST['password'] ?? '');

                $validIdentity = filter_var(
                    $identity,
                    FILTER_VALIDATE_EMAIL
                ) || preg_match(
                    '/\A[a-z0-9][a-z0-9._-]{2,79}\z/',
                    $identity
                );

                if (
                    !$validIdentity ||
                    $password === '' ||
                    strlen($password) > 72
                ) {
                    $errors[] = 'Invalid email or password.';
                } else {
                    try {
                        $statement = $this->db->prepare(
                            'SELECT id, full_name, email, password_hash,
                                    role, is_active, must_change_password
                            FROM users
                            WHERE (email = :email OR username = :username)
                            AND deleted_at IS NULL
                            LIMIT 1'
                        );

                        $statement->execute([
                            'email' => $identity,
                            'username' => $identity,
                        ]);

                        $user = $statement->fetch(PDO::FETCH_ASSOC);

                        if (
                            !$user ||
                            !password_verify(
                                $password,
                                $user['password_hash']
                            ) ||
                            !(bool) $user['is_active']
                        ) {
                            $errors[] = 'Invalid email or password.';
                        } else {
                            session_regenerate_id(true);

                            $_SESSION['user_id'] = (int) $user['id'];
                            $_SESSION['user_name'] = $user['full_name'];
                            $_SESSION['user_role'] = $user['role'];
                            $_SESSION['last_activity'] = time();

                            $_SESSION['must_change_password'] =
                                (bool) $user['must_change_password'];

                            $_SESSION['csrf_token'] =
                                bin2hex(random_bytes(32));

                            if (
                                password_needs_rehash(
                                    $user['password_hash'],
                                    PASSWORD_DEFAULT
                                )
                            ) {
                                $newHash = password_hash(
                                    $password,
                                    PASSWORD_DEFAULT
                                );

                                $update = $this->db->prepare(
                                    'UPDATE users
                                     SET password_hash = :password_hash
                                     WHERE id = :id
                                       AND deleted_at IS NULL'
                                );

                                $update->execute([
                                    'password_hash' => $newHash,
                                    'id' => $user['id'],
                                ]);
                            }

                            $this->redirect(
                                $_SESSION['must_change_password']
                                    ? '/account/password/change?required=1'
                                    : '/dashboard'
                            );
                        }
                    } catch (Throwable $exception) {
                        error_log(
                            'EBursary login error: ' .
                            $exception->getMessage()
                        );

                        $errors[] =
                            'Login is temporarily unavailable.';
                    }
                }
            }
        }

        $this->render('auth/login', [
            'errors' => $errors,
            'csrfToken' => $this->csrfToken(),
        ]);
    }

    public function profile(): void
    {
        $user = $this->requireActiveUser();
        $errors = [];

        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
            if (!$this->verifyCsrf()) {
                http_response_code(419);
                $errors[] = 'Your session expired. Please try again.';
            } else {
                $name = trim((string) ($_POST['full_name'] ?? ''));

                if ($name === '' || $this->textLength($name) > 150) {
                    $errors[] = 'Enter a valid full name.';
                } else {
                    $statement = $this->db->prepare(
                        'UPDATE users
                         SET full_name = :full_name
                         WHERE id = :id
                           AND deleted_at IS NULL'
                    );

                    $statement->execute([
                        'full_name' => $name,
                        'id' => $user['id'],
                    ]);

                    $_SESSION['user_name'] = $name;
                    $_SESSION['success'] = 'Your profile was updated.';

                    $this->redirect('/account/profile');
                }
            }
        }

        $user['full_name'] = trim(
            (string) ($_POST['full_name'] ?? $user['full_name'])
        );

        $this->render('account/profile', [
            'user' => $user,
            'errors' => $errors,
            'csrfToken' => $this->csrfToken(),
        ]);
    }

    public function changePassword(): void
    {
        $user = $this->requireActiveUser();
        $errors = [];

        $required = (bool) ($user['must_change_password'] ?? false);

        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
            if (!$this->verifyCsrf()) {
                http_response_code(419);
                $errors[] = 'Your session expired. Please try again.';
            } else {
                $currentPassword = (string) (
                    $_POST['current_password'] ?? ''
                );

                $newPassword = (string) (
                    $_POST['new_password'] ?? ''
                );

                $confirmPassword = (string) (
                    $_POST['confirm_password'] ?? ''
                );

                if (
                    !password_verify(
                        $currentPassword,
                        (string) $user['password_hash']
                    )
                ) {
                    $errors[] = 'The current password is incorrect.';
                }

                if (
                    strlen($newPassword) < 12 ||
                    strlen($newPassword) > 72
                ) {
                    $errors[] =
                        'The new password must be between 12 and 72 characters.';
                }

                if ($newPassword !== $confirmPassword) {
                    $errors[] = 'The new passwords do not match.';
                }

                if (
                    $currentPassword !== '' &&
                    hash_equals($currentPassword, $newPassword)
                ) {
                    $errors[] =
                        'Choose a password different from your current password.';
                }

                if ($errors === []) {
                    try {
                        $this->db->beginTransaction();

                        $update = $this->db->prepare(
                            'UPDATE users
                            SET password_hash = :password_hash,
                                must_change_password = 0
                            WHERE id = :id
                            AND deleted_at IS NULL
                            AND is_active = 1'
                        );

                        $update->execute([
                            'password_hash' => password_hash(
                                $newPassword,
                                PASSWORD_DEFAULT
                            ),
                            'id' => $user['id'],
                        ]);

                        if ($update->rowCount() !== 1) {
                            throw new RuntimeException(
                                'The account is no longer active.'
                            );
                        }

                        $audit = $this->db->prepare(
                            "INSERT INTO audit_logs
                                (user_id, action, entity_type, entity_id, ip_address)
                             VALUES
                                (:user_id, 'password_changed', 'user', :entity_id, :ip_address)"
                        );

                        $audit->execute([
                            'user_id' => $user['id'],
                            'entity_id' => $user['id'],
                            'ip_address' => substr(
                                (string) ($_SERVER['REMOTE_ADDR'] ?? ''),
                                0,
                                45
                            ),
                        ]);

                        $this->db->commit();

                        session_regenerate_id(true);

                        unset($_SESSION['must_change_password']);

                        $_SESSION['success'] =
                            'Your password was changed.';

                        $this->redirect('/dashboard');

                    } catch (Throwable $exception) {
                        if ($this->db->inTransaction()) {
                            $this->db->rollBack();
                        }

                        error_log(
                            'EBursary password update error: ' .
                            $exception->getMessage()
                        );

                        http_response_code(500);

                        $errors[] =
                            'Your password could not be changed. Please try again.';
                    }
                }
            }
        }

        $this->render('account/change_password', [
            'user' => $user,
            'errors' => $errors,
            'csrfToken' => $this->csrfToken(),
            'required' => $required,
        ]);
    }

    /**
     * Retrieve the currently authenticated active account.
     */
    private function requireActiveUser(): array
    {
        $userId = (int) ($_SESSION['user_id'] ?? 0);

        if ($userId < 1) {
            $this->redirect('/login');
        }

        $statement = $this->db->prepare(
            'SELECT id, full_name, email, role, password_hash, is_active,
                    must_change_password
             FROM users
             WHERE id = :id
               AND deleted_at IS NULL
             LIMIT 1'
        );

        $statement->execute([
            'id' => $userId,
        ]);

        $user = $statement->fetch(PDO::FETCH_ASSOC);

        if (!$user || !(bool) $user['is_active']) {
            $_SESSION = [];

            if (ini_get('session.use_cookies')) {
                $params = session_get_cookie_params();

                setcookie(session_name(), '', [
                    'expires' => time() - 42000,
                    'path' => $params['path'],
                    'domain' => $params['domain'],
                    'secure' => $params['secure'],
                    'httponly' => $params['httponly'],
                    'samesite' => $params['samesite'] ?? 'Lax',
                ]);
            }

            session_destroy();

            header('Location: /login?account=unavailable', true, 303);
            exit;
        }

        return $user;
    }

    /**
     * End the authenticated session.
     */
    public function logout(): void
    {
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
            http_response_code(405);
            header('Allow: POST');
            return;
        }

        if (!$this->verifyCsrf()) {
            http_response_code(419);
            return;
        }

        $_SESSION = [];

        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();

            setcookie(session_name(), '', [
                'expires' => time() - 42000,
                'path' => $params['path'],
                'domain' => $params['domain'],
                'secure' => $params['secure'],
                'httponly' => $params['httponly'],
                'samesite' => $params['samesite'] ?? 'Lax',
            ]);
        }

        session_destroy();

        $this->redirect('/login');
    }
}
