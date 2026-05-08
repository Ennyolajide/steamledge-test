<?php

namespace App\Controllers;

use App\Database;
use App\Middleware\AuthMiddleware;
use App\Response;
use PDO;

class NoteController extends BaseController
{
    private PDO $db;
    private ?int $userId = null;

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    /**
     * Authenticate the request and retrieve the active user ID.
     */
    private function getUserId(): int
    {
        if ($this->userId === null) {
            $this->userId = AuthMiddleware::authenticate();
        }
        return $this->userId;
    }

    /**
     * Retrieve all notes belonging to the authenticated user.
     */
    public function index(): void
    {
        $stmt = $this->db->prepare("SELECT id, title, content FROM notes WHERE user_id = ? ORDER BY id DESC");

        $stmt->execute([$this->getUserId()]);
        $notes = $stmt->fetchAll(PDO::FETCH_ASSOC);

        Response::json(200, ['data' => $notes]);
    }

    /**
     * Create a new note for the authenticated user.
     */
    public function create(): void
    {
        $data = $this->getJsonInput();

        $title = isset($data['title']) ? trim((string) $data['title']) : '';
        $content = isset($data['content']) ? trim((string) $data['content']) : '';

        if ($title === '' || $content === '') {
            Response::json(400, ['error' => 'Title and content are required and cannot be empty']);
        }

        $stmt = $this->db->prepare("INSERT INTO notes (user_id, title, content) VALUES (?, ?, ?)");
        if ($stmt->execute([$this->getUserId(), $title, $content])) {
            $noteId = $this->db->lastInsertId();
            Response::json(201, ['id' => $noteId, 'title' => $title, 'content' => $content]);
        } else {
            Response::json(500, ['error' => 'Failed to create note']);
        }
    }

    /**
     * Update an existing note by ID.
     * 
     * @param int $id The ID of the note to update
     */
    public function update(int $id): void
    {
        // Verify note existence and ownership
        $stmt = $this->db->prepare("SELECT user_id FROM notes WHERE id = ?");
        $stmt->execute([$id]);
        $note = $stmt->fetch();

        if (!$note) {
            Response::json(404, ['error' => 'Note not found']);
        }

        if ((int) $note['user_id'] !== $this->getUserId()) {
            Response::json(403, ['error' => 'Forbidden: You do not own this note']);
        }

        $data = $this->getJsonInput();

        if (empty($data['title']) || empty($data['content'])) {
            Response::json(400, ['error' => 'Title and content are required']);
        }

        $title = trim($data['title']);
        $content = trim($data['content']);

        $stmt = $this->db->prepare("UPDATE notes SET title = ?, content = ? WHERE id = ?");
        if ($stmt->execute([$title, $content, $id])) {
            Response::json(200, [
                'id' => $id,
                'title' => $title,
                'content' => $content
            ]);
        } else {
            Response::json(500, ['error' => 'Failed to update note']);
        }
    }

    /**
     * Delete an existing note by ID.
     * 
     * @param int $id The ID of the note to delete
     */
    public function delete(int $id): void
    {
        $stmt = $this->db->prepare("DELETE FROM notes WHERE id = ? AND user_id = ?");
        $stmt->execute([$id, $this->getUserId()]);

        $stmt->rowCount() > 0 ? Response::json(204, null) : Response::json(404, ['error' => 'Note not found']);
    }


}
