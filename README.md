# Componenta HTTP PSR Diactoros

Laminas Diactoros PSR-7 and PSR-17 integration for Componenta HTTP. The package registers Diactoros factories and aliases the standard PSR-17 interfaces to them.

## Installation

```bash
composer require componenta/http-psr componenta/http-psr-diactoros
```

The adapter supports Config 3 and 4 and uses the native Laminas Diactoros 3.8+ factories for PSR-17 1.1 and PSR-7 2.

## Registered Services

`Componenta\Http\Psr7\Diactoros\ConfigProvider` registers invokables for:

- `RequestFactory`
- `ResponseFactory`
- `ServerRequestFactory`
- `StreamFactory`
- `UploadedFileFactory`
- `UriFactory`

It aliases the corresponding PSR-17 interfaces to those classes.

## Boundary

This package only provides concrete PSR factories. Use `componenta/http-psr` for server request creator wiring.
