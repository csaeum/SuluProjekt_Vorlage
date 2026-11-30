<?php

declare(strict_types=1);

/*
 * This file is part of SuluProjekt_Vorlage.
 *
 * (c) Christian Säum <Christian.Saeum@Web-SEO-Consulting.eu> - Web-SEO-Consulting.eu
 *
 * This source file is subject to the GNU Affero General Public License v3
 * that is bundled with this source code in the file LICENSE.
 */

namespace App\Controller;

use Psr\Log\LoggerInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\Routing\Attribute\Route;
use Task\Runner\TaskRunnerInterface;
use Task\Scheduler\TaskSchedulerInterface;

/**
 * Führt die geplanten Tasks (Automation-Bundle) über eine URL aus.
 *
 * Ersatz für den Konsolenbefehl `task:run` auf Hostings, deren Cronjobs nur
 * eine URL aufrufen können (z. B. All-Inkl). Die URL ist nur aktiv, wenn die
 * Env-Variable CRON_TOKEN gesetzt ist, und erwartet genau diesen Token.
 */
final readonly class CronController
{
    public function __construct(
        #[Autowire(service: 'task.runner')]
        private TaskRunnerInterface $taskRunner,
        #[Autowire(service: 'task.scheduler')]
        private TaskSchedulerInterface $taskScheduler,
        private LoggerInterface $logger,
        #[Autowire(env: 'default::CRON_TOKEN')]
        private ?string $cronToken,
    ) {
    }

    /**
     * Führt fällige Tasks aus und plant wiederkehrende neu (wie `task:run`).
     *
     * @throws NotFoundHttpException wenn kein Token konfiguriert ist oder der Token nicht passt
     */
    #[Route('/cron/task-run/{token}', name: 'app.cron_task_run', methods: ['GET'])]
    public function taskRun(string $token): Response
    {
        // Disabled without a configured token; a wrong token looks the same (no hint that the URL exists)
        if (null === $this->cronToken || '' === $this->cronToken || !\hash_equals($this->cronToken, $token)) {
            throw new NotFoundHttpException();
        }

        try {
            // Same order as the task:run command of php-task
            $this->taskRunner->runTasks();
            $this->taskScheduler->scheduleTasks();
            $response = new Response("OK\n", Response::HTTP_OK, ['Content-Type' => 'text/plain; charset=UTF-8']);
        } catch (\Throwable $exception) {
            // Log details server-side only; the cron caller just sees the failure status
            $this->logger->error('Cron task run failed: {message}', ['message' => $exception->getMessage(), 'exception' => $exception]);
            $response = new Response("ERROR\n", Response::HTTP_INTERNAL_SERVER_ERROR, ['Content-Type' => 'text/plain; charset=UTF-8']);
        }

        // Never cache: every cron call has to reach PHP (Sulu's HTTP cache would otherwise answer)
        $response->setPrivate();
        $response->headers->addCacheControlDirective('no-store');
        $response->headers->set('X-Robots-Tag', 'noindex');

        return $response;
    }
}
