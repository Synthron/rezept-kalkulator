<?php

declare(strict_types=1);

namespace App\Controller;

use App\Core\Auth;
use App\Core\Csrf;
use App\Core\Mailer;
use App\Core\Request;
use App\Core\Response;
use App\Core\Throttle;
use App\Core\Validator;
use App\Repository\UserRepository;

final class AuthController extends Controller
{
    public function handle(Request $request): Response
    {
        return match ($request->path()) {
            '/login'         => $this->login($request),
            '/register'      => $this->register($request),
            '/logout'        => $this->logout($request),
            '/admin'         => $this->admin($request),
            '/admin/approve' => $this->approve($request),
            '/admin/reject'  => $this->reject($request),
            default          => new Response('Nicht gefunden', 404),
        };
    }

    private function login(Request $request): Response
    {
        if ($request->method() === 'POST') {
            if (!Csrf::verify($request->input('_csrf'))) {
                return $this->render('auth/login', ['fehler' => 'Ungültiges Formular-Token.']);
            }
            $login = trim((string) $request->input('login', ''));
            $passwort = (string) $request->input('password', '');

            // Höchstens 20 Versuche je IP und 5 je IP + Kennung in 15 Minuten.
            $throttle = Throttle::standard();
            $ip = $this->clientIp();
            $kontoSchluessel = "login:$ip:" . mb_strtolower($login);
            if (!$throttle->versuch("login-ip:$ip", 20, 900) || !$throttle->versuch($kontoSchluessel, 5, 900)) {
                return $this->render('auth/login', [
                    'fehler' => 'Zu viele Anmeldeversuche. Bitte in 15 Minuten erneut versuchen.',
                    'login'  => $login,
                ]);
            }

            $user = (new UserRepository())->findByLogin($login);
            if ($user === null) {
                // Gleicher Rechenaufwand wie bei vorhandenem Konto, damit die Antwortzeit nichts verrät.
                password_hash($passwort, PASSWORD_DEFAULT);
            }
            if ($user === null || !password_verify($passwort, (string) $user['password_hash'])) {
                return $this->render('auth/login', [
                    'fehler' => 'E-Mail/Benutzername oder Passwort ist falsch.',
                    'login'  => $login,
                ]);
            }

            $status = (string) ($user['status'] ?? 'active');
            if ($status === 'pending') {
                return $this->render('auth/login', [
                    'fehler' => 'Der Account ist noch nicht freigeschaltet. Bitte warten Sie auf die Bestätigung durch den Administrator.',
                    'login'  => $login,
                ]);
            }
            if ($status !== 'active') {
                return $this->render('auth/login', [
                    'fehler' => 'E-Mail/Benutzername oder Passwort ist falsch.',
                    'login'  => $login,
                ]);
            }

            $throttle->zuruecksetzen($kontoSchluessel);
            Auth::login([
                'id'       => (int) $user['id'],
                'email'    => (string) $user['email'],
                'username' => (string) ($user['username'] ?? ''),
                'is_admin' => (bool) ($user['is_admin'] ?? false),
            ]);
            return $this->redirect('/');
        }

        return $this->render('auth/login');
    }

    private function register(Request $request): Response
    {
        if ($request->method() === 'POST') {
            if (!Csrf::verify($request->input('_csrf'))) {
                return $this->render('auth/register', ['fehler' => 'Ungültiges Formular-Token.']);
            }
            $username = trim((string) $request->input('username', ''));
            $email = trim((string) $request->input('email', ''));
            $passwort = (string) $request->input('password', '');
            $passwort2 = (string) $request->input('password2', '');

            $fehler = [];
            if (!Validator::username($username)) {
                $fehler[] = 'Der Benutzername muss 3–30 Zeichen lang sein und darf nur Buchstaben, Zahlen, Unterstrich und Bindestrich enthalten.';
            }
            if (!Validator::email($email)) {
                $fehler[] = 'Bitte eine gültige E-Mail-Adresse eingeben.';
            }
            if (!Validator::password($passwort)) {
                $fehler[] = 'Das Passwort muss mindestens 8 Zeichen lang sein.';
            }
            if ($passwort !== $passwort2) {
                $fehler[] = 'Die Passwörter stimmen nicht überein.';
            }
            if ($fehler !== []) {
                return $this->render('auth/register', [
                    'fehler'   => implode(' ', $fehler),
                    'username' => $username,
                    'email'    => $email,
                ]);
            }

            if (!Throttle::standard()->versuch('register-ip:' . $this->clientIp(), 5, 3600)) {
                return $this->render('auth/register', [
                    'fehler'   => 'Zu viele Registrierungsversuche. Bitte später erneut versuchen.',
                    'username' => $username,
                    'email'    => $email,
                ]);
            }

            $repo = new UserRepository();
            if ($repo->findByEmail($email) !== null || $repo->findByUsername($username) !== null) {
                return $this->render('auth/register', [
                    'fehler'   => 'Die Registrierung ist mit diesen Angaben nicht möglich.',
                    'username' => $username,
                    'email'    => $email,
                ]);
            }

            $repo->create($username, $email, password_hash($passwort, PASSWORD_DEFAULT), 'pending');
            $this->benachrichtigeAdmin($username, $email);

            return $this->render('auth/registrierung_ausstehend', ['email' => $email]);
        }

        return $this->render('auth/register');
    }

    private function logout(Request $request): Response
    {
        if ($request->method() !== 'POST' || !Csrf::verify($request->input('_csrf'))) {
            return $this->redirect('/');
        }
        Auth::logout();
        return $this->redirect('/login');
    }

    private function admin(Request $request): Response
    {
        if (!Auth::isAdmin()) {
            return $this->redirect('/login');
        }
        $pending = (new UserRepository())->listPending();
        return $this->render('admin/pending', ['pending' => $pending]);
    }

    private function approve(Request $request): Response
    {
        if (!Auth::isAdmin()) {
            return $this->redirect('/login');
        }
        if ($request->method() !== 'POST' || !Csrf::verify($request->input('_csrf'))) {
            return $this->redirect('/admin');
        }
        $id = (int) $request->input('id', '0');
        if ($id > 0) {
            (new UserRepository())->setStatus($id, 'active');
        }
        return $this->redirect('/admin');
    }

    private function reject(Request $request): Response
    {
        if (!Auth::isAdmin()) {
            return $this->redirect('/login');
        }
        if ($request->method() !== 'POST' || !Csrf::verify($request->input('_csrf'))) {
            return $this->redirect('/admin');
        }
        $id = (int) $request->input('id', '0');
        if ($id > 0) {
            (new UserRepository())->delete($id);
        }
        return $this->redirect('/admin');
    }

    private function benachrichtigeAdmin(string $username, string $email): void
    {
        $config = require dirname(__DIR__, 2) . '/config/config.php';
        $adminEmail = (string) ($config['app']['admin_email'] ?? '');
        if ($adminEmail === '') {
            error_log('Registrierung: keine Admin-E-Mail konfiguriert.');
            return;
        }

        $betreff = 'Neue Registrierung wartet auf Freischaltung';
        $text = "Es liegt eine neue Registrierung zur Freischaltung vor.\n\n"
            . "Benutzername: {$username}\n"
            . "E-Mail: {$email}\n\n"
            . 'Bitte im Admin-Bereich freischalten oder ablehnen.';

        if (!Mailer::send($adminEmail, $betreff, $text)) {
            error_log("Registrierung: Admin-Mail an {$adminEmail} konnte nicht gesendet werden.");
        }
    }

    private function clientIp(): string
    {
        return (string) ($_SERVER['REMOTE_ADDR'] ?? 'unbekannt');
    }
}
