<?php

declare(strict_types=1);

namespace SovereignStack\Lms\Service\Course;

use SovereignStack\Lms\Course\Application\Command\ArchiveCourseCommand;
use SovereignStack\Lms\Course\Application\Command\CreateDraftVersionCommand;
use SovereignStack\Lms\Course\Application\Command\PublishCourseCommand;
use SovereignStack\Lms\Course\Application\Command\RejectReviewCommand;
use SovereignStack\Lms\Course\Application\Command\SubmitForReviewCommand;
use SovereignStack\Lms\Course\Application\Handler\ArchiveCourseHandler;
use SovereignStack\Lms\Course\Application\Handler\CreateDraftVersionHandler;
use SovereignStack\Lms\Course\Application\Handler\PublishCourseHandler;
use SovereignStack\Lms\Course\Application\Handler\RejectReviewHandler;
use SovereignStack\Lms\Course\Application\Handler\SubmitForReviewHandler;
use SovereignStack\Lms\Model\Course\ValueObject\CourseVersionId;

final readonly class CoursePublishingService
{
    public function __construct(
        private SubmitForReviewHandler $submitForReview,
        private RejectReviewHandler $rejectReview,
        private PublishCourseHandler $publishCourse,
        private ArchiveCourseHandler $archiveCourse,
        private CreateDraftVersionHandler $createDraftVersion,
    ) {}

    public function submitForReview(SubmitForReviewCommand $command): void
    {
        ($this->submitForReview)($command);
    }

    public function rejectReview(RejectReviewCommand $command): void
    {
        ($this->rejectReview)($command);
    }

    public function publish(PublishCourseCommand $command): void
    {
        ($this->publishCourse)($command);
    }

    public function archive(ArchiveCourseCommand $command): void
    {
        ($this->archiveCourse)($command);
    }

    public function createDraftVersion(CreateDraftVersionCommand $command): CourseVersionId
    {
        return ($this->createDraftVersion)($command);
    }
}
