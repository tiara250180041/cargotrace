<?php

namespace App\Services;

use RuntimeException;

/** Thrown when a third-party API (geocoding / weather) is unreachable or returns an error. */
class ExternalServiceException extends RuntimeException {}
