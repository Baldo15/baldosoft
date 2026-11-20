<?php

declare(strict_types=1);

require __DIR__ . '/app/bootstrap.php';

use Balosoft\Auth;

Auth::logout();

// Reiniciamos la sesión para poder dejar un mensaje flash.
session_start();
flash('error', 'Has cerrado sesión correctamente.');

redirect('login.php');
