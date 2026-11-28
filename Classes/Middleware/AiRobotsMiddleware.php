<?php

declare(strict_types=1);

namespace SaaSCity\AiRobots\Middleware;

use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;
use SaaSCity\AiRobots\Service\AiRobotsRuleset;
use TYPO3\CMS\Core\Configuration\ExtensionConfiguration;
use TYPO3\CMS\Core\Http\Response;
use TYPO3\CMS\Core\Http\Stream;

/**
 * PSR-15 middleware serving or augmenting /robots.txt with AI crawler directives.
 */
final class AiRobotsMiddleware implements MiddlewareInterface
{
    private const EXTENSION_KEY = 'saascity_ai_robots';

    public function __construct(
        private readonly ExtensionConfiguration $extensionConfiguration,
        private readonly AiRobotsRuleset $ruleset = new AiRobotsRuleset()
    ) {
    }

    public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
    {
        $method = strtoupper($request->getMethod());
        if ($method !== 'GET' && $method !== 'HEAD') {
            return $handler->handle($request);
        }

        if ($request->getUri()->getPath() !== '/robots.txt') {
            return $handler->handle($request);
        }

        $config = $this->readExtensionConfig();
        if (!$config['enabled']) {
            return $handler->handle($request);
        }

        $existingBody = '';
        if ($config['appendToExisting']) {
            $downstreamResponse = $handler->handle($request);
            if ($downstreamResponse->getStatusCode() === 200) {
                $existingBody = (string) $downstreamResponse->getBody();
            }
        }

        $content = $existingBody !== ''
            ? $this->ruleset->mergeWithExisting(
                $existingBody,
                $config['preset'],
                $config['disallowPaths'],
                $config['sitemapUrl']
            )
            : "User-agent: *\nAllow: /\n\n" . $this->ruleset->render(
                $config['preset'],
                $config['disallowPaths'],
                $config['sitemapUrl']
            );

        $stream = new Stream('php://temp', 'rw');
        if ($method === 'GET') {
            $stream->write($content);
            $stream->rewind();
        }

        return (new Response($stream, 200))
            ->withHeader('Content-Type', 'text/plain; charset=utf-8')
            ->withHeader('Cache-Control', 'public, max-age=3600')
            ->withHeader('X-Robots-Policy', 'saascity-typo3-ai-robots');
    }

    /**
     * @return array{enabled: bool, preset: string, appendToExisting: bool, disallowPaths: list<string>, sitemapUrl: string}
     */
    private function readExtensionConfig(): array
    {
        $raw = [];
        try {
            $loaded = $this->extensionConfiguration->get(self::EXTENSION_KEY);
            if (is_array($loaded)) {
                $raw = $loaded;
            }
        } catch (\Throwable) {
            $raw = [];
        }

        $disallowRaw = (string) ($raw['disallowPaths'] ?? '/typo3/,/typo3conf/');
        $disallowPaths = array_values(array_filter(
            array_map('trim', explode(',', $disallowRaw)),
            static fn (string $path): bool => $path !== ''
        ));

        return [
            'enabled' => (bool) ($raw['enabled'] ?? true),
            'preset' => (string) ($raw['preset'] ?? AiRobotsRuleset::PRESET_ALLOW_SEARCH_BLOCK_TRAINING),
            'appendToExisting' => (bool) ($raw['appendToExisting'] ?? true),
            'disallowPaths' => $disallowPaths,
            'sitemapUrl' => trim((string) ($raw['sitemapUrl'] ?? '')),
        ];
    }
}
