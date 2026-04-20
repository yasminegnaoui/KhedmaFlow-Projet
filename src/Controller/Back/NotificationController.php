<?php

namespace App\Controller\Back;

use App\Service\NotificationService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;

#[Route('/admin/notifications')]
class NotificationController extends AbstractController
{
    #[Route('/', name: 'app_notifications_index')]
    public function index(NotificationService $notificationService): Response
    {
        $notifications = $notificationService->getRecentNotifications(20);
        $unreadCount = $notificationService->getUnreadCount();

        return $this->render('back/notification/index.html.twig', [
            'notifications' => $notifications,
            'unread_count' => $unreadCount
        ]);
    }

    #[Route('/unread-count', name: 'app_notifications_unread_count', methods: ['GET'])]
    public function unreadCount(NotificationService $notificationService): JsonResponse
    {
        return $this->json(['count' => $notificationService->getUnreadCount()]);
    }

    #[Route('/mark-read/{id}', name: 'app_notifications_mark_read', methods: ['POST'])]
    public function markAsRead(int $id, NotificationService $notificationService): JsonResponse
    {
        $notificationService->markAsRead($id);
        return $this->json(['success' => true]);
    }

    #[Route('/mark-all-read', name: 'app_notifications_mark_all_read', methods: ['POST'])]
    public function markAllAsRead(NotificationService $notificationService): JsonResponse
    {
        $notificationService->markAllAsRead();
        return $this->json(['success' => true]);
    }
}