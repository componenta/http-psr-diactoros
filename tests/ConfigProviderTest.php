<?php

declare(strict_types=1);

namespace Componenta\Http\Psr7\Diactoros\Tests;

use Componenta\Config\ConfigFactory;
use Componenta\Config\Environment;
use Componenta\DI\ContainerFactory;
use Componenta\Http\Psr7\Diactoros\ConfigProvider;
use Laminas\Diactoros\RequestFactory;
use Laminas\Diactoros\ResponseFactory;
use Laminas\Diactoros\ServerRequestFactory;
use Laminas\Diactoros\StreamFactory;
use Laminas\Diactoros\UploadedFileFactory;
use Laminas\Diactoros\UriFactory;
use PHPUnit\Framework\TestCase;
use Psr\Container\ContainerInterface;
use Psr\Http\Message\RequestFactoryInterface;
use Psr\Http\Message\ResponseFactoryInterface;
use Psr\Http\Message\ServerRequestFactoryInterface;
use Psr\Http\Message\StreamFactoryInterface;
use Psr\Http\Message\UploadedFileFactoryInterface;
use Psr\Http\Message\UriFactoryInterface;

final class ConfigProviderTest extends TestCase
{
    public function testCreatesEveryPsr17ServiceThroughConfigurationAndDi(): void
    {
        $container = $this->container();

        foreach ([
            RequestFactoryInterface::class => RequestFactory::class,
            ResponseFactoryInterface::class => ResponseFactory::class,
            ServerRequestFactoryInterface::class => ServerRequestFactory::class,
            StreamFactoryInterface::class => StreamFactory::class,
            UploadedFileFactoryInterface::class => UploadedFileFactory::class,
            UriFactoryInterface::class => UriFactory::class,
        ] as $interface => $factory) {
            self::assertInstanceOf($factory, $container->get($interface));
        }

        self::assertSame('POST', $container->get(RequestFactoryInterface::class)->createRequest('POST', '/orders')->getMethod());
        self::assertSame(202, $container->get(ResponseFactoryInterface::class)->createResponse(202)->getStatusCode());
        self::assertSame('PUT', $container->get(ServerRequestFactoryInterface::class)->createServerRequest('PUT', '/orders')->getMethod());
        $stream = $container->get(StreamFactoryInterface::class)->createStream('abc');
        self::assertSame('abc', (string) $stream);
        $upload = $container->get(UploadedFileFactoryInterface::class)->createUploadedFile($stream, 3, UPLOAD_ERR_OK, 'sample.txt');
        self::assertSame('sample.txt', $upload->getClientFilename());
        self::assertSame('abc', (string) $upload->getStream());
        self::assertSame('/orders', $container->get(UriFactoryInterface::class)->createUri('/orders')->getPath());
    }

    public function testDecoratingAResponsePreservesItsBorrowedBodyAndCursor(): void
    {
        $container = $this->container();
        $stream = $container->get(StreamFactoryInterface::class)->createStream('accepted');
        $stream->seek(2);
        $response = $container->get(ResponseFactoryInterface::class)->createResponse(202, 'Queued')->withBody($stream);

        $decorated = $response->withHeader('X-Request-Id', 'example');

        self::assertNotSame($response, $decorated);
        self::assertFalse($response->hasHeader('X-Request-Id'));
        self::assertSame('example', $decorated->getHeaderLine('X-Request-Id'));
        self::assertSame(202, $decorated->getStatusCode());
        self::assertSame('Queued', $decorated->getReasonPhrase());
        self::assertSame($stream, $decorated->getBody());
        self::assertSame(2, $stream->tell());
        self::assertSame('cepted', $stream->getContents());
    }

    private function container(): ContainerInterface
    {
        $composition = (new ConfigFactory())->create(new Environment([]), new ConfigProvider());
        return (new ContainerFactory())->create($composition->config, $composition->dependencies);
    }
}
