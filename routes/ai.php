<?php

use App\Mcp\Servers\BeemonServer;
use Laravel\Mcp\Facades\Mcp;

// MCP server pro AI klienty. Autentizace osobním tokenem (Bearer), token je vázaný na včelařství.
Mcp::web('/mcp', BeemonServer::class)->middleware(['auth:sanctum', 'token.tenant', 'throttle:60,1']);
