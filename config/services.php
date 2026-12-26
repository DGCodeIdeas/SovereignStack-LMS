<?php

declare(strict_types=1);

use SovereignStack\Lms\Support\Config\AppConfig;

$parameters = AppConfig::load(__DIR__.'/app.toml');

return [
    'parameters' => $parameters,
    'services' => [
        '_defaults' => [
            'autowire' => true,
            'autoconfigure' => true,
        ],
        'SovereignStack\Lms\Controller\\' => [
            'resource' => '../Controller/',
        ],
        'SovereignStack\Lms\Command\\' => [
            'resource' => '../Command/',
        ],
        'SovereignStack\Lms\Repository\\' => [
            'resource' => '../Repository/',
        ],
        'SovereignStack\Lms\Security\\' => [
            'resource' => '../Security/',
        ],
        'SovereignStack\Lms\Security\SpaMutationGuardSubscriber' => [
            'arguments' => [
                '$appBaseUrl' => '%app.base_url%',
            ],
        ],
        'SovereignStack\Lms\Service\\' => [
            'resource' => '../Service/',
        ],
        'SovereignStack\Lms\Support\\' => [
            'resource' => '../Support/',
            'exclude' => [
                '../Support/Config/',
                '../Support/Exception/',
                '../Support/Messenger/Message/',
                '../Support/Audit/AuditLoggerInterface.php',
                '../Support/Clock/ClockInterface.php',
                '../Support/Database/TransactionManagerInterface.php',
                '../Support/Identifier/TokenGeneratorInterface.php',
                '../Support/Identifier/UuidGeneratorInterface.php',
                '../Support/Mail/AccountMailerInterface.php',
                '../Support/Outbox/OutboxWriterInterface.php',
                '../Support/Storage/FileStorageInterface.php',
            ],
        ],
        'SovereignStack\Lms\Support\Identifier\UuidGeneratorInterface' => [
            'alias' => 'SovereignStack\Lms\Support\Identifier\SymfonyUidUuidGenerator',
        ],
        'SovereignStack\Lms\Support\Clock\ClockInterface' => [
            'alias' => 'SovereignStack\Lms\Support\Clock\SystemClock',
        ],
        'SovereignStack\Lms\Support\Database\TransactionManagerInterface' => [
            'alias' => 'SovereignStack\Lms\Support\Database\DbalTransactionManager',
            'public' => true,
        ],
        'SovereignStack\Lms\Support\Storage\FileStorageInterface' => [
            'alias' => 'SovereignStack\Lms\Support\Storage\LocalFileStorage',
            'public' => true,
        ],
        'SovereignStack\Lms\Support\Storage\LocalFileStorage' => [
            'arguments' => [
                '$rootDirectory' => '%app.file_storage_root%',
                '$maxBytes' => '%app.file_storage_max_bytes%',
            ],
        ],
        'SovereignStack\Lms\Repository\Identity\UserRepositoryInterface' => [
            'alias' => 'SovereignStack\Lms\Repository\Identity\DBALUserRepository',
        ],
        'SovereignStack\Lms\Repository\Identity\UserProfileRepositoryInterface' => [
            'alias' => 'SovereignStack\Lms\Repository\Identity\DBALUserProfileRepository',
        ],
        'SovereignStack\Lms\Repository\Identity\UserTokenRepositoryInterface' => [
            'alias' => 'SovereignStack\Lms\Repository\Identity\DBALUserTokenRepository',
        ],
        'SovereignStack\Lms\Repository\Identity\RoleRepositoryInterface' => [
            'alias' => 'SovereignStack\Lms\Repository\Identity\DBALRoleRepository',
        ],
        'SovereignStack\Lms\Service\Identity\Contract\UserSearchInterface' => [
            'alias' => 'SovereignStack\Lms\Service\Identity\UserSearch',
        ],
        'SovereignStack\Lms\Repository\Course\CourseRepositoryInterface' => [
            'alias' => 'SovereignStack\Lms\Repository\Course\DBALCourseRepository',
        ],
        'SovereignStack\Lms\Repository\Course\CourseVersionRepositoryInterface' => [
            'alias' => 'SovereignStack\Lms\Repository\Course\DBALCourseVersionRepository',
        ],
        'SovereignStack\Lms\Repository\Course\CourseModuleRepositoryInterface' => [
            'alias' => 'SovereignStack\Lms\Repository\Course\DBALCourseModuleRepository',
        ],
        'SovereignStack\Lms\Repository\Course\LessonRepositoryInterface' => [
            'alias' => 'SovereignStack\Lms\Repository\Course\DBALLessonRepository',
        ],
        'SovereignStack\Lms\Repository\Course\LessonContentRepositoryInterface' => [
            'alias' => 'SovereignStack\Lms\Repository\Course\DBALLessonContentRepository',
        ],
        'SovereignStack\Lms\Repository\Course\CourseCategoryRepositoryInterface' => [
            'alias' => 'SovereignStack\Lms\Repository\Course\DBALCourseCategoryRepository',
        ],
        'SovereignStack\Lms\Repository\Course\CourseInstructorRepositoryInterface' => [
            'alias' => 'SovereignStack\Lms\Repository\Course\DBALCourseInstructorRepository',
        ],
        'SovereignStack\Lms\Repository\Enrollment\EnrollmentRepositoryInterface' => [
            'alias' => 'SovereignStack\Lms\Repository\Enrollment\DBALEnrollmentRepository',
        ],
        'SovereignStack\Lms\Repository\Enrollment\CourseCompletionRepositoryInterface' => [
            'alias' => 'SovereignStack\Lms\Repository\Enrollment\DBALCourseCompletionRepository',
        ],
        'SovereignStack\Lms\Service\Enrollment\Contract\EnrollmentCourseContentInterface' => [
            'alias' => 'SovereignStack\Lms\Service\Enrollment\Contract\CourseContentAdapter',
        ],
        'SovereignStack\Lms\Service\Enrollment\Contract\EnrollmentCourseViewProviderInterface' => [
            'alias' => 'SovereignStack\Lms\Service\Enrollment\Contract\EnrollmentCourseViewProvider',
        ],
        'SovereignStack\Lms\Repository\Learning\LessonProgressRepositoryInterface' => [
            'alias' => 'SovereignStack\Lms\Repository\Learning\DBALLessonProgressRepository',
        ],
        'SovereignStack\Lms\Repository\Learning\ModuleProgressRepositoryInterface' => [
            'alias' => 'SovereignStack\Lms\Repository\Learning\DBALModuleProgressRepository',
        ],
        'SovereignStack\Lms\Service\Learning\Contract\RequiredModulesInterface' => [
            'alias' => 'SovereignStack\Lms\Service\Learning\Contract\RequiredModulesAdapter',
        ],
        'SovereignStack\Lms\Service\Learning\Contract\ProgressInterface' => [
            'alias' => 'SovereignStack\Lms\Service\Learning\Progress',
        ],
        'SovereignStack\Lms\Service\Learning\Contract\LessonProgressRecorderInterface' => [
            'alias' => 'SovereignStack\Lms\Service\Learning\LessonProgressRecorder',
        ],
        'SovereignStack\Lms\Service\Learning\Contract\LearningProgressInterface' => [
            'alias' => 'SovereignStack\Lms\Service\Learning\LearningProgress',
        ],
        'SovereignStack\Lms\Service\Course\Contract\HtmlSanitizerInterface' => [
            'alias' => 'SovereignStack\Lms\Service\Course\SymfonyHtmlSanitizer',
        ],
        'SovereignStack\Lms\Service\Course\Contract\CourseContentProviderInterface' => [
            'alias' => 'SovereignStack\Lms\Service\Course\CourseContentProvider',
        ],
        'SovereignStack\Lms\Service\Course\Contract\LearnerCourseCatalogInterface' => [
            'alias' => 'SovereignStack\Lms\Service\Course\LearnerCourseCatalog',
        ],
        'SovereignStack\Lms\Service\Organisation\Contract\MembershipCheckerInterface' => [
            'alias' => 'SovereignStack\Lms\Service\Organisation\MembershipChecker',
        ],
        'SovereignStack\Lms\Support\Outbox\OutboxWriterInterface' => [
            'alias' => 'SovereignStack\Lms\Support\Outbox\DbalOutboxWriter',
        ],
        'SovereignStack\Lms\Service\Course\SymfonyHtmlSanitizer' => [
            'arguments' => [
                '$forceHttps' => '%app.html_sanitizer_force_https%',
            ],
        ],
        'SovereignStack\Lms\Service\Organisation\Contract\UserOrganisationsInterface' => [
            'alias' => 'SovereignStack\Lms\Service\Organisation\UserOrganisationsAdapter',
        ],
        'SovereignStack\Lms\Repository\Organisation\OrganisationRepositoryInterface' => [
            'alias' => 'SovereignStack\Lms\Repository\Organisation\DBALOrganisationRepository',
        ],
        'SovereignStack\Lms\Repository\Organisation\MembershipRepositoryInterface' => [
            'alias' => 'SovereignStack\Lms\Repository\Organisation\DBALMembershipRepository',
        ],
        'SovereignStack\Lms\Support\Audit\AuditLoggerInterface' => [
            'alias' => 'SovereignStack\Lms\Support\Audit\DbalAuditLogger',
        ],
        'SovereignStack\Lms\Support\Mail\AccountMailerInterface' => [
            'alias' => 'SovereignStack\Lms\Support\Mail\SymfonyAccountMailer',
        ],
        'SovereignStack\Lms\Support\Identifier\TokenGeneratorInterface' => [
            'alias' => 'SovereignStack\Lms\Support\Identifier\RandomTokenGenerator',
        ],
        'SovereignStack\Lms\Support\Mail\SymfonyAccountMailer' => [
            'arguments' => [
                '$baseUrl' => '%app.base_url%',
                '$mailFrom' => '%app.mail_from%',
            ],
        ],
        'SovereignStack\Lms\Service\Identity\Contract\PasswordHasherInterface' => [
            'alias' => 'SovereignStack\Lms\Security\Identity\SymfonyPasswordHasher',
        ],
        'SovereignStack\Lms\Service\Identity\Contract\PermissionCheckerInterface' => [
            'alias' => 'SovereignStack\Lms\Security\PermissionChecker',
        ],
        'SovereignStack\Lms\Support\Correlation\CorrelationIdProcessor' => [
            'autoconfigure' => false,
            'tags' => [
                ['name' => 'monolog.processor'],
            ],
        ],
    ],
];
