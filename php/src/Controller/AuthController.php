<?php

declare(strict_types=1);

namespace App\Controller;

use App\Core\Auth;
use App\Core\Csrf;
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
            '/login'    => $this->login($request),
            '/register' => $this->register($request),
            '/logout'   => $this->logout($request),
            default     => new Response('Nicht gefunden', 404),
        };
    }

    private function login(Request $request): Response
    {
        if ($request->method() === 'POST') {
            if (!Csrf::verify($request->input('_csrf'))) {
                return $this->render('auth/login', ['fehler' => 'Ungültiges Formular-Token.']);
            }
            $email = trim((string) $request->input('email', ''));
            $passwort = (string) $request->input('password', '');
            // Höchstens 20 Versuche je IP und 5 je IP + E-Mail in 15 Minuten.
            $throttle = Throttle::standard();
            $ip = $this->clientIp();
            $kontoSchluessel = "login:$ip:" . mb_strtolower($email);
            if (!$throttle->versuch("login-ip:$ip", 20, 900) || !$throttle->versuch($kontoSchluessel, 5, 900)) {
                return $this->render('auth/login', [
                    'fehler' => 'Zu viele Anmeldeversuche. Bitte in 15 Minuten erneut versuchen.',
                    'email'  => $email,
                ]);
            }

            $user = (new UserRepository())->findByEmail($email);
            if ($user === null) {
                // Gleicher Rechenaufwand wie bei vorhandenem Konto, damit die Antwortzeit nichts verrät.
                password_hash($passwort, PASSWORD_DEFAULT);
            }
            if ($user === null || !password_verify($passwort, (string) $user['password_hash'])) {
                return $this->render('auth/login', [
                    'fehler' => 'E-Mail oder Passwort ist falsch.',
                    'email'  => $email,
                ]);
            }
            $throttle->zuruecksetzen($kontoSchluessel);
            Auth::login(['id' => (int) $user['id'], 'email' => (string) $user['email']]);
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
            $email = trim((string) $request->input('email', ''));
            $passwort = (string) $request->input('password', '');
            $passwort2 = (string) $request->input('password2', '');

            $fehler = [];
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
                    'fehler' => implode(' ', $fehler),
                    'email'  => $email,
                ]);
            }

            if (!Throttle::standard()->versuch('register-ip:' . $this->clientIp(), 5, 3600)) {
                return $this->render('auth/register', [
                    'fehler' => 'Zu viele Registrierungsversuche. Bitte später erneut versuchen.',
                    'email'  => $email,
                ]);
            }

            $repo = new UserRepository();
            if ($repo->findByEmail($email) !== null) {
                return $this->render('auth/register', [
                    'fehler' => 'Die Registrierung ist mit diesen Angaben nicht möglich.',
                    'email'  => $email,
                ]);
            }

            $id = $repo->create($email, password_hash($passwort, PASSWORD_DEFAULT));
            Auth::login(['id' => $id, 'email' => $email]);
            return $this->redirect('/');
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

    private function clientIp(): string
    {
        return (string) ($_SERVER['REMOTE_ADDR'] ?? 'unbekannt');
    }
}