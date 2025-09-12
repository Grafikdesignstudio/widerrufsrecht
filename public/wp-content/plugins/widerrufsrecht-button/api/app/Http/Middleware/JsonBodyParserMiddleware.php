<?php

declare(strict_types=1);

namespace Widerrufsrecht\Api\Http\Middleware;

use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;
use Slim\Exception\HttpBadRequestException;

class JsonBodyParserMiddleware implements MiddlewareInterface
{
    public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
    {
        $contentType = $request->getHeaderLine('Content-Type');

        if (false !== strpos($contentType, 'application/json')) {
            $contents = (string) $request->getBody();

            if (!empty($contents)) {
                $parsed = json_decode($contents, true);

                if (JSON_ERROR_NONE !== json_last_error()) {
                    throw new HttpBadRequestException(
                        $request,
                        sprintf('Malformed JSON body: %s', json_last_error_msg())
                    );
                }

                $request = $request->withParsedBody($parsed);
            }
        }

        return $handler->handle($request);
    }
}
