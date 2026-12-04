<?php

namespace App\Exceptions;

use RuntimeException;

/** Token SSO tidak valid. Pesan hanya untuk log; pengguna selalu mendapat pesan umum. */
class SsoException extends RuntimeException
{
}
