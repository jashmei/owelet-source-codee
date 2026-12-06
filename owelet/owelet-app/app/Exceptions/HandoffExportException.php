<?php

namespace App\Exceptions;

use RuntimeException;

/** The handoff ZIP could not be built or stored. The message is safe to show or log (never contains secrets). */
class HandoffExportException extends RuntimeException
{
}
