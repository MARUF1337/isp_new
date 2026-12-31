<?php

namespace App\Services\Olt;

use RuntimeException;

/** Thrown when the OLT Telnet CLI cannot be reached or logged in. */
class OltConnectionException extends RuntimeException
{
}
