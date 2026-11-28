<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Api\ExternalDataController as BaseController;

/** Web (session auth) alias so the browser's Fetch API can call the same logic. */
class ExternalDataController extends BaseController {}
