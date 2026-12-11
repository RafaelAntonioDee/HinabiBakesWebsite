<?php

/**
 * Vercel serverless entrypoint: forwards all requests to the public front controller.
 */
define('APP_VERCEL', true);

chdir(dirname(__DIR__) . '/public');

require dirname(__DIR__) . '/public/index.php';
