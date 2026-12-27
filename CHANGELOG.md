# Changelog
All notable changes to this project will be documented in this file.

The format is based on [Keep a Changelog](http://keepachangelog.com/en/1.0.0/)
and this project adheres to [Semantic Versioning](http://semver.org/spec/v2.0.0.html).

## 2.2.0 2026-12-28
### Security
- `BearerVoter` grants `ROLE_API` only when both the token (`BearerTokenInterface`) and its user (`BearerUserInterface`)
  are bearer ones. A bearer user who logs in another way, for example through `http_basic`, no longer gets `ROLE_API`
  from this voter.
- `BearerPassportAuthenticator` no longer puts the token into the token storage before authentication succeeds, so
  a failed login does not leave its token there. A login already in the session is kept.
### Changed
- BC break: the constructor of `BearerPassportAuthenticator` no longer takes a `TokenStorageInterface`, because Symfony
  stores the token itself. Only code that creates or extends this class, or redefines its service, needs a change.

## 2.1.0 2026-12-18
### Added
- Support for Symfony 6.4 and 7.4. On these versions Symfony rejects bearer tokens longer than 4096 characters.
### Changed
- `symfony/security-core` is required directly, so that version 8 is not installed next to Symfony 6.4 or 7.4.
- On Symfony 6 and later the services `paysera_bearer_authentication.listener.bearer_listener` and
  `paysera_bearer_authentication.security_authentication_provider.bearer_provider` are not registered. They implement
  the old security system, which Symfony 6 removed.
### Fixed
- `BearerPassportAuthenticator` and `BearerVoter` no longer trigger the Symfony 5.4 deprecations of
  `setAuthenticated()` and `isAuthenticated()`.

## 2.0.2 2026-11-13
### Security
- Log records no longer carry the bearer token, the `Authorization` header or other header values (cookies included).
  - "bearer authorization approach logged", "authorization approach logged" and "no Authorization header found in request"
    log the header names (`headers`), not the headers with their values.
  - "Authorization header found" no longer logs the header.
  - "authentication failed for token" logs the exception class, not the token.
  - "Bearer authentication failed" logs the exception message only, not the exception's token.
- `BearerUserProvider` and `BearerProvider` exception messages no longer contain the token.

## 2.0.1 2024-06-04
### Added 
- Updated `BearerPassportAuthenticator::onAuthenticationFailure` response message

## 2.0.0 2024-02-08
### Added 
- Added support for Symfony ^5.4
- Dropped support for PHP 5.5 and Symfony 2.x and 3.x
- Renamed Paysera\BearerAuthenticationBundle\DependencyInjection\Security\Factory\BearerFactory to Paysera\BearerAuthenticationBundle\DependencyInjection\Security\Factory\BearerSecurityFactory
- Added Paysera\BearerAuthenticationBundle\DependencyInjection\Security\Factory\BearerAuthenticatorFactory for Symfony 5
- Changed src/Security/Authentication/Token/BearerTokenInterface::getToken(), added return type

## 1.0.2
### Added
- Deprecated \Symfony\Component\DependencyInjection\DefinitionDecorator class removed and 
  used \Symfony\Component\DependencyInjection\ChildDefinition

## 1.0.1
### Added
- added support for Symfony 4.x

## 1.0.0
### Changed
- `\Paysera\BearerAuthenticationBundle\Listener\BearerListener` not does not return 403 response after failing to authenticate user
