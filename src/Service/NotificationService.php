<?php

namespace App\Service;

use Doctrine\ORM\EntityManagerInterface;

class NotificationService
{
    private $entityManager;

    public function __construct(EntityManagerInterface $entityManager)
    {
        $this->entityManager = $entityManager;
    }

    public function createNotification(
        string $type,
        string $title,
        string $message,
        int $entityId,
        ?string $content = null,
        ?string $authorName = null
    ): void {
        $conn = $this->entityManager->getConnection();
        
        $sql = "INSERT INTO notification (type, title, message, content, entity_id, author_name, is_read, status, created_at) 
                VALUES (:type, :title, :message, :content, :entity_id, :author_name, 0, 'unread', NOW())";
        
        $conn->executeStatement($sql, [
            'type' => $type,
            'title' => $title,
            'message' => $message,
            'content' => $content,
            'entity_id' => $entityId,
            'author_name' => $authorName
        ]);
    }

    public function getUnreadCount(): int
    {
        $conn = $this->entityManager->getConnection();
        $result = $conn->fetchOne("SELECT COUNT(*) FROM notification WHERE status = 'unread'");
        return (int) $result;
    }

    public function getRecentNotifications(int $limit = 20): array
    {
        $conn = $this->entityManager->getConnection();
        $sql = "SELECT * FROM notification ORDER BY created_at DESC LIMIT " . (int)$limit;
        return $conn->fetchAllAssociative($sql);
    }

    public function markAsRead(int $id): void
    {
        $conn = $this->entityManager->getConnection();
        $conn->executeStatement(
            "UPDATE notification SET status = 'read', is_read = 1 WHERE id = :id",
            ['id' => $id]
        );
    }

    public function markAllAsRead(): void
    {
        $conn = $this->entityManager->getConnection();
        $conn->executeStatement("UPDATE notification SET status = 'read', is_read = 1 WHERE status = 'unread'");
    }
}