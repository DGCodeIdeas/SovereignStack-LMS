<?php

declare(strict_types=1);

namespace SovereignStack\Lms\Service\Enrollment;

use SovereignStack\Lms\Service\Enrollment\Contract\EnrollmentCourseView;
use SovereignStack\Lms\Service\Enrollment\Contract\EnrollmentCourseViewProviderInterface;
use SovereignStack\Lms\Service\Enrollment\Query\GetEnrollmentQuery;

final readonly class EnrollmentWorkspaceQuery
{
    public function __construct(
        private EnrollmentService $enrollments,
        private EnrollmentCourseViewProviderInterface $content,
    ) {}

    /**
     * @return array{
     *     enrollment: array{
     *         id: string,
     *         organisationId: string,
     *         learnerUserId: string,
     *         courseId: string,
     *         courseVersionId: string,
     *         status: string,
     *         enrolledAt: string,
     *         completedAt: null|string,
     *         cancelledAt: null|string,
     *         lessonProgress: list<array{
     *             lessonId: string,
     *             status: string,
     *             startedAt: null|string,
     *             completedAt: null|string,
     *             updatedAt: string
     *         }>,
     *         moduleProgress: list<array{
     *             courseModuleId: string,
     *             status: string,
     *             startedAt: null|string,
     *             completedAt: null|string,
     *             updatedAt: string
     *         }>,
     *         completion: null|array{id: string, completedAt: string}
     *     },
     *     course: null|EnrollmentCourseView,
     *     modules: list<array{
     *         id: string,
     *         title: string,
     *         isRequired: bool,
     *         status: string,
     *         lessons: list<array{id: string, title: string, contentHtml: string, status: string}>
     *     }>,
     *     summary: array{totalLessons: int, completedLessons: int}
     * }
     */
    public function forActorAndEnrollment(string $actorUserId, string $enrollmentId): array
    {
        $enrollment = $this->enrollments->getEnrollment(new GetEnrollmentQuery($actorUserId, $enrollmentId));

        $lessons = [];
        foreach ($enrollment['lessonProgress'] as $progress) {
            $lessons[$progress['lessonId']] = $progress;
        }

        $modulesProgress = [];
        foreach ($enrollment['moduleProgress'] as $progress) {
            $modulesProgress[$progress['courseModuleId']] = $progress;
        }

        $course = $this->content->forVersion($enrollment['courseId'], $enrollment['courseVersionId']);
        $modules = $this->progressRows($course, $modulesProgress, $lessons);

        $totalLessons = 0;
        $completedLessons = 0;

        foreach ($modules as $module) {
            foreach ($module['lessons'] as $lesson) {
                ++$totalLessons;

                if ('completed' === $lesson['status']) {
                    ++$completedLessons;
                }
            }
        }

        return [
            'enrollment' => $enrollment,
            'course' => $course,
            'modules' => $modules,
            'summary' => [
                'totalLessons' => $totalLessons,
                'completedLessons' => $completedLessons,
            ],
        ];
    }

    /**
     * @param array<string, array{courseModuleId: string, status: string, startedAt: null|string, completedAt: null|string, updatedAt: string}> $modulesProgress
     * @param array<string, array{lessonId: string, status: string, startedAt: null|string, completedAt: null|string, updatedAt: string}>       $lessons
     *
     * @return list<array{
     *     id: string,
     *     title: string,
     *     isRequired: bool,
     *     status: string,
     *     lessons: list<array{id: string, title: string, contentHtml: string, status: string}>
     * }>
     */
    private function progressRows(?EnrollmentCourseView $course, array $modulesProgress, array $lessons): array
    {
        if (null === $course) {
            return [];
        }

        $rows = [];

        foreach ($course->modules as $module) {
            $moduleRow = $modulesProgress[$module['id']] ?? null;
            $lessonRows = [];

            foreach ($module['lessons'] as $lesson) {
                $lessonRow = $lessons[$lesson['id']] ?? null;

                $lessonRows[] = [
                    'id' => $lesson['id'],
                    'title' => $lesson['title'],
                    'contentHtml' => $lesson['contentHtml'],
                    'status' => $lessonRow['status'] ?? 'not_started',
                ];
            }

            $rows[] = [
                'id' => $module['id'],
                'title' => $module['title'],
                'isRequired' => $module['isRequired'],
                'status' => $moduleRow['status'] ?? 'not_started',
                'lessons' => $lessonRows,
            ];
        }

        return $rows;
    }
}
