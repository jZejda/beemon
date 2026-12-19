<?php

namespace App\Support;

use RuntimeException;

/** Stanoviště nebo úl se nepodařilo jednoznačně určit; zpráva je určená uživateli (nebo AI). */
class ResolutionException extends RuntimeException {}
