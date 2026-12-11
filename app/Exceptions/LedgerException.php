<?php

namespace App\Exceptions;

use RuntimeException;

/** A balance change that the rules don't allow. The message is safe to show staff. */
class LedgerException extends RuntimeException {}
