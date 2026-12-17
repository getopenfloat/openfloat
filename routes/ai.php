<?php

use App\Mcp\Servers\OpenFloatServer;
use Laravel\Mcp\Facades\Mcp;

Mcp::web('/mcp', OpenFloatServer::class);
