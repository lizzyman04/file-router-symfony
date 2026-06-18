<?php
// @methods GET
use Symfony\Component\HttpFoundation\JsonResponse;
return fn ($request, array $params) => new JsonResponse(['path' => $params['path']]);
