<?php

/** @var \Symfony\Component\HttpFoundation\Response $response */
$response = require dirname(__DIR__).'/shaowei/index.php';
$response->send();
