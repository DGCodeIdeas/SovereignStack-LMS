<?php

declare(strict_types=1);

namespace SovereignStack\Lms\Controller\Enrollment;

use SovereignStack\Lms\Security\SecurityUserAwareInterface;
use SovereignStack\Lms\Service\Enrollment\Command\CancelEnrollmentCommand;
use SovereignStack\Lms\Service\Enrollment\Command\CompleteEnrollmentCommand;
use SovereignStack\Lms\Service\Enrollment\Command\RecordLessonProgressCommand;
use SovereignStack\Lms\Service\Enrollment\Contract\EnrollmentCourseView;
use SovereignStack\Lms\Service\Enrollment\EnrollmentService;
use SovereignStack\Lms\Service\Enrollment\EnrollmentWorkspaceQuery;
use SovereignStack\Lms\Service\Learning\LearningService;
use SovereignStack\Lms\Support\Exception\ValidationException;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\Routing\Attribute\Route;

final class SpaEnrollmentController extends AbstractController
{
    private const ID_REQUIREMENT = '[0-9a-fA-F]{8}-[0-9a-fA-F]{4}-[0-9a-fA-F]{4}-[0-9a-fA-F]{4}-[0-9a-fA-F]{12}';

    private const MAX_BODY_BYTES = 65536;

    private const JSON_DEPTH = 32;

    public function __construct(
        private readonly EnrollmentService $enrollments,
        private readonly LearningService $learning,
        private readonly EnrollmentWorkspaceQuery $workspaces,
    ) {}

    #[Route(
        '/spa-api/v1/enrollments/{enrollmentId}',
        name: 'spa_enrollment_show',
        methods: ['GET'],
        requirements: ['enrollmentId' => self::ID_REQUIREMENT],
    )]
    public function show(string $enrollmentId): JsonResponse
    {
        return new JsonResponse($this->workspacePayload(
            $this->workspaces->forActorAndEnrollment($this->actorId(), $enrollmentId),
        ));
    }

    #[Route(
        '/spa-api/v1/enrollments/{enrollmentId}/lessons/{lessonId}/progress',
        name: 'spa_lesson_progress',
        methods: ['POST'],
        requirements: [
            'enrollmentId' => self::ID_REQUIREMENT,
            'lessonId' => self::ID_REQUIREMENT,
        ],
    )]
    public function progress(Request $request, string $enrollmentId, string $lessonId): JsonResponse
    {
        $payload = $this->jsonBody($request);
        $status = $payload['status'] ?? null;

        if (!\is_string($status) || '' === $status) {
            throw new ValidationException(['status' => ['A lesson progress status is required.']]);
        }

        $this->learning->recordLessonProgress(new RecordLessonProgressCommand(
            $this->actorId(),
            $enrollmentId,
            $lessonId,
            $status,
        ));

        return $this->mutationResponse($enrollmentId, 'Lesson progress saved.');
    }

    #[Route(
        '/spa-api/v1/enrollments/{enrollmentId}/complete',
        name: 'spa_enrollment_complete',
        methods: ['POST'],
        requirements: ['enrollmentId' => self::ID_REQUIREMENT],
    )]
    public function complete(Request $request, string $enrollmentId): JsonResponse
    {
        $this->jsonBody($request);

        $this->learning->completeEnrollment(new CompleteEnrollmentCommand($this->actorId(), $enrollmentId));

        return $this->mutationResponse($enrollmentId, 'Course completed.');
    }

    #[Route(
        '/spa-api/v1/enrollments/{enrollmentId}/cancel',
        name: 'spa_enrollment_cancel',
        methods: ['POST'],
        requirements: ['enrollmentId' => self::ID_REQUIREMENT],
    )]
    public function cancel(Request $request, string $enrollmentId): JsonResponse
    {
        $this->jsonBody($request);

        $this->enrollments->cancel(new CancelEnrollmentCommand($this->actorId(), $enrollmentId));

        return $this->mutationResponse($enrollmentId, 'Enrollment cancelled.');
    }

    private function actorId(): string
    {
        $user = $this->getUser();

        if (!$user instanceof SecurityUserAwareInterface) {
            throw new AccessDeniedHttpException('An authenticated user is required.');
        }

        return $user->securityUserId();
    }

    private function mutationResponse(string $enrollmentId, string $message): JsonResponse
    {
        $payload = $this->workspacePayload(
            $this->workspaces->forActorAndEnrollment($this->actorId(), $enrollmentId),
        );
        $payload['message'] = $message;

        return new JsonResponse($payload);
    }

    /**
     * @param array{
     *     enrollment: array<string, mixed>,
     *     course: null|EnrollmentCourseView,
     *     modules: list<array<string, mixed>>,
     *     summary: array{totalLessons: int, completedLessons: int}
     * } $workspace
     *
     * @return array{
     *     enrollment: array<string, mixed>,
     *     course: null|array{id: string, versionId: string, title: string},
     *     modules: list<array<string, mixed>>,
     *     summary: array{totalLessons: int, completedLessons: int}
     * }
     */
    private function workspacePayload(array $workspace): array
    {
        $course = $workspace['course'];

        return [
            'enrollment' => $workspace['enrollment'],
            'course' => null === $course ? null : [
                'id' => $course->id,
                'versionId' => $course->versionId,
                'title' => $course->title,
            ],
            'modules' => $workspace['modules'],
            'summary' => $workspace['summary'],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function jsonBody(Request $request): array
    {
        $content = $request->getContent();

        if (\strlen($content) > self::MAX_BODY_BYTES) {
            throw new ValidationException(['body' => ['Request body is too large.']]);
        }

        try {
            $decoded = json_decode($content, true, self::JSON_DEPTH, \JSON_THROW_ON_ERROR);
        } catch (\JsonException) {
            throw new ValidationException(['body' => ['Request body must be valid JSON.']]);
        }

        if (!\is_array($decoded) || ([] !== $decoded && array_is_list($decoded))) {
            throw new ValidationException(['body' => ['Request body must be a JSON object.']]);
        }

        $payload = [];

        foreach ($decoded as $key => $value) {
            if (!\is_string($key)) {
                throw new ValidationException(['body' => ['Request body must be a JSON object.']]);
            }

            $payload[$key] = $value;
        }

        return $payload;
    }
}
