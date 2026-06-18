<?php
// @methods GET, PUT
use Symfony\Component\HttpFoundation\JsonResponse;
return function ($request, array $params) {
    return new JsonResponse(['id' => $params['id'], 'method' => $request->getMethod()]);
};
