<?php
declare(strict_types=1);
namespace App\Controllers;

use App\Services\LocalInstaller;
use RuntimeException;

/** First-time setup page that connects BrainLoop to a local MySQL database. */
final class InstallController
{
    public static function show(): void
    {
        // Setup is only allowed from this computer (127.0.0.1 or ::1).
        if (!LocalInstaller::isLocalRequest()) {
            abort_request(403, 'First-time setup is available only from this computer.');
        }
        $errors = [];
        $old = [];
        $status = 200;
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            foreach (['host', 'port', 'name', 'admin_user'] as $key) { $old[$key] = input_text($key); }
            try {
                // The admin password is read without trimming and is not kept in $old,
                // so it is never shown again in the form.
                LocalInstaller::install($old + ['admin_password' => input_password('admin_password')]);
                flash('BrainLoop is ready. Use the sample login below, or create your own account.');
                redirect('/login');
            } catch (RuntimeException $error) {
                // Show the installer's message. Its error code is used as the HTTP status
                // when it is one of the expected codes, otherwise 422 is used.
                $errors['_form'] = $error->getMessage();
                $status = in_array($error->getCode(), [403, 409, 422, 503], true) ? $error->getCode() : 422;
            }
        }
        // 'user' => null tells the layout not to look up a signed-in user.
        render('install', compact('errors', 'old') + ['title' => 'Set up BrainLoop', 'user' => null], $status);
    }
}
