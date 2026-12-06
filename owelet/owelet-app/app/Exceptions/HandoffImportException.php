<?php

namespace App\Exceptions;

use RuntimeException;

/** A handoff ZIP was rejected or could not be imported. The message is written for the owner and never contains secrets. */
class HandoffImportException extends RuntimeException
{
}
