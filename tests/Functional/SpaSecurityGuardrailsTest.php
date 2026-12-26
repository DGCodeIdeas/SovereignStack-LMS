<?php

declare(strict_types=1);

namespace SovereignStack\Lms\Tests\Functional;

use SovereignStack\Lms\Model\Identity\Entity\User;
use SovereignStack\Lms\Model\Identity\ValueObject\Email;
use SovereignStack\Lms\Model\Identity\ValueObject\UserId;
use SovereignStack\Lms\Repository\Identity\UserRepositoryInterface;
use SovereignStack\Lms\Service\Identity\Contract\PasswordHasherInterface;
use SovereignStack\Lms\Support\Clock\ClockInterface;
use SovereignStack\Lms\Support\Identifier\UuidGeneratorInterface;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Component\DomCrawler\Crawler;
use Symfony\Component\HttpFoundation\Response;

/**
 * @internal
 *
 * @coversNothing
 */
final class SpaSecurityGuardrailsTest extends DatabaseWebTestCase
{
    private const PASSWORD = 'CorrectHorseBatteryStaple1';

    private const PROBE_PATH = '/spa-api/v1/probe';

    protected function setUp(): void
    {
        parent::setUp();

        $this->truncate(
            'user_tokens',
            'organisation_memberships',
            'user_roles',
            'user_profiles',
            'audit_events',
            'users',
            'organisations',
        );
    }

    public function testUnauthenticatedSpaRequestReturnsProblemJsonNotRedirect(): void
    {
        $client = $this->client();
        $client->request('GET', self::PROBE_PATH);

        $response = $client->getResponse();
        self::assertSame(401, $response->getStatusCode());
        self::assertStringStartsWith('application/problem+json', (string) $response->headers->get('Content-Type'));
        self::assertNull($response->headers->get('Location'));
        self::assertSame('/login', $response->headers->get('X-Auth-Redirect'));

        $body = $this->decode($client);
        self::assertSame(401, $body['status'] ?? null);
        self::assertSame('Unauthorized', $body['title'] ?? null);
        self::assertSame('https://sovereignstack.dev/problems/authentication-required', $body['type'] ?? null);
        self::assertSame(self::PROBE_PATH, $body['instance'] ?? null);
        self::assertArrayHasKey('correlation_id', $body);
    }

    public function testRevokedSpaSessionReturnsProblemJsonNotRedirect(): void
    {
        $email = 'revoked-spa@example.com';
        $this->createVerifiedUser($email);

        $client = $this->client();
        $this->login($client, $email);

        $session = $client->getRequest()->getSession();
        $session->set('_security_user_updated_at', '0.000000');
        $session->save();

        $client->request('GET', self::PROBE_PATH);

        $response = $client->getResponse();
        self::assertSame(401, $response->getStatusCode());
        self::assertStringStartsWith('application/problem+json', (string) $response->headers->get('Content-Type'));
        self::assertNull($response->headers->get('Location'));
        self::assertSame('/login', $response->headers->get('X-Auth-Redirect'));

        $body = $this->decode($client);
        self::assertSame('https://sovereignstack.dev/problems/session-revoked', $body['type'] ?? null);
        self::assertSame('user_changed', $body['reason'] ?? null);
        self::assertArrayHasKey('correlation_id', $body);
    }

    public function testValidSpaMutationSucceedsWithNoStoreAndSecurityHeaders(): void
    {
        $email = 'spa-valid@example.com';
        $this->createVerifiedUser($email);

        $client = $this->client();
        $this->login($client, $email);
        $origin = $this->appOrigin();

        $client->request('POST', self::PROBE_PATH, [], [], [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_ORIGIN' => $origin,
            'HTTP_SEC_FETCH_SITE' => 'same-origin',
            'HTTP_X_CSRF_TOKEN' => $this->spaCsrfToken($client),
        ], '{}');

        $response = $client->getResponse();
        self::assertSame(200, $response->getStatusCode());
        self::assertStringContainsString('no-store, private', (string) $response->headers->get('Cache-Control'));
        self::assertSame('Cookie', $response->headers->get('Vary'));
        $this->assertSecurityHeaders($response);

        $body = $this->decode($client);
        self::assertTrue($body['ok'] ?? false);
        self::assertSame('POST', $body['method'] ?? null);
    }

    public function testSpaMutationRejectsPlainTextContentType(): void
    {
        $email = 'spa-plain-text@example.com';
        $this->createVerifiedUser($email);

        $client = $this->client();
        $this->login($client, $email);
        $origin = $this->appOrigin();

        $client->request('POST', self::PROBE_PATH, [], [], [
            'CONTENT_TYPE' => 'text/plain',
            'HTTP_ORIGIN' => $origin,
            'HTTP_SEC_FETCH_SITE' => 'same-origin',
            'HTTP_X_CSRF_TOKEN' => $this->spaCsrfToken($client),
        ], 'not json');

        $response = $client->getResponse();
        self::assertSame(415, $response->getStatusCode());
        self::assertStringStartsWith('application/problem+json', (string) $response->headers->get('Content-Type'));

        $body = $this->decode($client);
        self::assertSame(415, $body['status'] ?? null);
        self::assertSame('Unsupported Media Type', $body['title'] ?? null);
    }

    public function testSpaMutationRejectsMissingSameOriginAssurance(): void
    {
        $email = 'spa-no-origin@example.com';
        $this->createVerifiedUser($email);

        $client = $this->client();
        $this->login($client, $email);

        $client->request('POST', self::PROBE_PATH, [], [], [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_X_CSRF_TOKEN' => $this->spaCsrfToken($client),
        ], '{}');

        $response = $client->getResponse();
        self::assertSame(403, $response->getStatusCode());
        self::assertStringStartsWith('application/problem+json', (string) $response->headers->get('Content-Type'));

        $body = $this->decode($client);
        self::assertSame(403, $body['status'] ?? null);
        self::assertSame('Forbidden', $body['title'] ?? null);
    }

    public function testSpaMutationRejectsCrossSiteRequests(): void
    {
        $email = 'spa-cross-site@example.com';
        $this->createVerifiedUser($email);

        $client = $this->client();
        $this->login($client, $email);

        $client->request('POST', self::PROBE_PATH, [], [], [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_ORIGIN' => 'https://evil.example',
            'HTTP_SEC_FETCH_SITE' => 'cross-site',
            'HTTP_X_CSRF_TOKEN' => $this->spaCsrfToken($client),
        ], '{}');

        self::assertSame(403, $client->getResponse()->getStatusCode());
        self::assertSame('Forbidden', $this->decode($client)['title'] ?? null);
    }

    public function testSpaMutationAcceptsStrictOriginWhenSecFetchSiteIsAbsent(): void
    {
        $email = 'spa-origin-only@example.com';
        $this->createVerifiedUser($email);

        $client = $this->client();
        $this->login($client, $email);

        $client->request('POST', self::PROBE_PATH, [], [], [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_ORIGIN' => $this->appOrigin(),
            'HTTP_X_CSRF_TOKEN' => $this->spaCsrfToken($client),
        ], '{}');

        self::assertSame(200, $client->getResponse()->getStatusCode());
    }

    public function testSpaMutationAcceptsSameOriginFetchHeaderWithoutOrigin(): void
    {
        $email = 'spa-fetch-site-only@example.com';
        $this->createVerifiedUser($email);

        $client = $this->client();
        $this->login($client, $email);

        $client->request('POST', self::PROBE_PATH, [], [], [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_SEC_FETCH_SITE' => 'same-origin',
            'HTTP_X_CSRF_TOKEN' => $this->spaCsrfToken($client),
        ], '{}');

        self::assertSame(200, $client->getResponse()->getStatusCode());
    }

    public function testSpaMutationRejectsBadOriginWithoutSecFetchSite(): void
    {
        $email = 'spa-bad-origin@example.com';
        $this->createVerifiedUser($email);

        $client = $this->client();
        $this->login($client, $email);

        $client->request('POST', self::PROBE_PATH, [], [], [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_ORIGIN' => 'https://evil.example',
            'HTTP_X_CSRF_TOKEN' => $this->spaCsrfToken($client),
        ], '{}');

        self::assertSame(403, $client->getResponse()->getStatusCode());
        self::assertSame('Forbidden', $this->decode($client)['title'] ?? null);
    }

    public function testSpaMutationRejectsMissingCsrfToken(): void
    {
        $email = 'spa-no-csrf@example.com';
        $this->createVerifiedUser($email);

        $client = $this->client();
        $this->login($client, $email);
        $origin = $this->appOrigin();

        $client->request('POST', self::PROBE_PATH, [], [], [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_ORIGIN' => $origin,
            'HTTP_SEC_FETCH_SITE' => 'same-origin',
        ], '{}');

        $response = $client->getResponse();
        self::assertSame(403, $response->getStatusCode());
        self::assertStringStartsWith('application/problem+json', (string) $response->headers->get('Content-Type'));

        $body = $this->decode($client);
        self::assertSame(403, $body['status'] ?? null);
        self::assertSame('Forbidden', $body['title'] ?? null);
    }

    public function testSpaMutationRejectsInvalidCsrfToken(): void
    {
        $email = 'spa-bad-csrf@example.com';
        $this->createVerifiedUser($email);

        $client = $this->client();
        $this->login($client, $email);
        $origin = $this->appOrigin();

        $client->request('POST', self::PROBE_PATH, [], [], [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_ORIGIN' => $origin,
            'HTTP_SEC_FETCH_SITE' => 'same-origin',
            'HTTP_X_CSRF_TOKEN' => 'invalid-token',
        ], '{}');

        self::assertSame(403, $client->getResponse()->getStatusCode());
        self::assertSame('Forbidden', $this->decode($client)['title'] ?? null);
    }

    public function testAuthenticatedHtmlResponsesUseNoStore(): void
    {
        $email = 'spa-html-cache@example.com';
        $this->createVerifiedUser($email);

        $client = $this->client();
        $this->login($client, $email);
        $client->request('GET', '/account');

        $response = $client->getResponse();
        self::assertSame(200, $response->getStatusCode());
        self::assertStringContainsString('no-store, private', (string) $response->headers->get('Cache-Control'));
        self::assertSame('Cookie', $response->headers->get('Vary'));
        $this->assertSecurityHeaders($response);
    }

    public function testTokenBearingRoutesUseNoReferrerPolicy(): void
    {
        $client = $this->client();
        $client->request('GET', '/reset-password');

        $response = $client->getResponse();
        self::assertSame(200, $response->getStatusCode());
        self::assertSame('no-referrer', $response->headers->get('Referrer-Policy'));
        $this->assertSecurityHeaders($response);
    }

    protected function client(): KernelBrowser
    {
        self::ensureKernelShutdown();

        return parent::client();
    }

    private function createVerifiedUser(string $email): void
    {
        $container = self::getContainer();

        $users = $container->get(UserRepositoryInterface::class);
        self::assertInstanceOf(UserRepositoryInterface::class, $users);

        $uuid = $container->get(UuidGeneratorInterface::class);
        self::assertInstanceOf(UuidGeneratorInterface::class, $uuid);

        $clock = $container->get(ClockInterface::class);
        self::assertInstanceOf(ClockInterface::class, $clock);

        $hasher = $container->get(PasswordHasherInterface::class);
        self::assertInstanceOf(PasswordHasherInterface::class, $hasher);

        $now = $clock->now();
        $userId = UserId::fromString($uuid->generate());

        $user = User::register($userId, Email::fromString($email), $hasher->hash(self::PASSWORD), $now);
        $user->verifyEmail($now);
        $users->save($user);
    }

    private function login(KernelBrowser $client, string $email): void
    {
        $crawler = $client->request('GET', '/login');

        $client->request('POST', '/login', [
            'email' => $email,
            'password' => self::PASSWORD,
            '_csrf_token' => $this->csrfTokenFromCrawler($crawler),
        ]);

        self::assertTrue($client->getResponse()->isRedirect());
        $client->followRedirect();

        if (null !== $client->getResponse()->headers->get('Location')) {
            $client->followRedirect();
        }
    }

    private function spaCsrfToken(KernelBrowser $client): string
    {
        $session = $client->getRequest()->getSession();
        $token = bin2hex(random_bytes(16));
        $session->set('_csrf/spa_api', $token);
        $session->save();

        return $token;
    }

    private function appOrigin(): string
    {
        $baseUrl = self::getContainer()->getParameter('app.base_url');
        self::assertIsString($baseUrl);

        $parts = parse_url($baseUrl);
        self::assertIsArray($parts);
        $scheme = $parts['scheme'] ?? null;
        $host = $parts['host'] ?? null;
        self::assertIsString($scheme);
        self::assertIsString($host);

        $origin = strtolower($scheme).'://'.$host;

        if (isset($parts['port'])) {
            $origin .= ':'.$parts['port'];
        }

        return $origin;
    }

    private function csrfTokenFromCrawler(Crawler $crawler): string
    {
        $nodes = $crawler->filter('input[name="_csrf_token"]');
        self::assertGreaterThan(0, $nodes->count(), 'CSRF field "_csrf_token" is missing.');

        $value = $nodes->first()->attr('value');
        self::assertNotNull($value);

        return $value;
    }

    /**
     * @return array<string, mixed>
     */
    private function decode(KernelBrowser $client): array
    {
        $content = $client->getResponse()->getContent();
        self::assertIsString($content);

        $data = json_decode($content, true, 512, \JSON_THROW_ON_ERROR);
        self::assertIsArray($data);

        return $data;
    }

    private function assertSecurityHeaders(Response $response): void
    {
        self::assertStringContainsString("script-src 'self'", (string) $response->headers->get('Content-Security-Policy'));
        self::assertStringContainsString("object-src 'none'", (string) $response->headers->get('Content-Security-Policy'));
        self::assertStringContainsString("frame-ancestors 'none'", (string) $response->headers->get('Content-Security-Policy'));
        self::assertSame('nosniff', $response->headers->get('X-Content-Type-Options'));
        self::assertSame('DENY', $response->headers->get('X-Frame-Options'));
    }
}
