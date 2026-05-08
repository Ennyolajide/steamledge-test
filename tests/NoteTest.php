<?php

namespace Tests;

use PHPUnit\Framework\TestCase;

class NoteTest extends ApiTestCase
{
    private static string $token = '';
    private static int $noteId = 0;

    public static function setUpBeforeClass(): void
    {
        // This runs once before all tests in NoteTest.
        // We will assume 'testuser' from AuthTest exists. If tests run in random order, we must ensure user exists.
        // Let's create a specific user for NoteTest to be safe.
    }

    public function testSetupUserAndGetToken()
    {
        // Register noteuser
        $this->request('POST', 'api/auth/register', [
            'username' => 'noteuser',
            'password' => 'secret123'
        ]);

        // Login        
        $res = $this->request('POST', 'api/auth/login', [
            'username' => 'noteuser',
            'password' => 'secret123'
        ]);

        $this->assertEquals(200, $res['status']);
        self::$token = $res['body']['token'];
        $this->assertNotEmpty(self::$token);
    }

    /**
     * @depends testSetupUserAndGetToken
     */
    public function testGetNotesEmpty()
    {
        $res = $this->request('GET', 'api/notes', [], self::$token);
        $this->assertEquals(200, $res['status']);
        $this->assertArrayHasKey('data', $res['body']);
        $this->assertEmpty($res['body']['data']);
    }

    /**
     * @depends testSetupUserAndGetToken
     */
    public function testCreateNote()
    {
        $res = $this->request('POST', 'api/notes', [
            'title' => 'My First Note',
            'content' => 'This is the content'
        ], self::$token);

        $this->assertEquals(201, $res['status']);
        $this->assertArrayHasKey('id', $res['body']);
        $this->assertEquals('My First Note', $res['body']['title']);

        self::$noteId = (int) $res['body']['id'];
    }

    /**
     * @depends testCreateNote
     */
    public function testGetNotesContainsCreated()
    {
        $res = $this->request('GET', 'api/notes', [], self::$token);
        $this->assertEquals(200, $res['status']);
        $this->assertArrayHasKey('data', $res['body']);
        $this->assertCount(1, $res['body']['data']);
        $this->assertEquals(self::$noteId, $res['body']['data'][0]['id']);
    }

    /**
     * @depends testSetupUserAndGetToken
     */
    public function testCreateNoteValidation()
    {
        $res = $this->request('POST', 'api/notes', [
            'title' => ''
        ], self::$token);

        $this->assertEquals(400, $res['status']);
    }

    public function testUnauthorizedAccess()
    {
        $res = $this->request('GET', 'api/notes'); // No token
        $this->assertEquals(401, $res['status']);
    }

    /**
     * @depends testCreateNote
     */
    public function testUpdateNote()
    {
        $res = $this->request('PUT', 'api/notes/' . self::$noteId, [
            'title' => 'Updated Title',
            'content' => 'Updated content'
        ], self::$token);

        $this->assertEquals(200, $res['status']);
        $this->assertEquals('Updated Title', $res['body']['title']);
        $this->assertEquals('Updated content', $res['body']['content']);
    }

    /**
     * @depends testCreateNote
     */
    public function testDeleteNote()
    {
        $res = $this->request('DELETE', 'api/notes/' . self::$noteId, [], self::$token);
        $this->assertEquals(204, $res['status']); // 204 No Content has no body
    }

    /**
     * @depends testDeleteNote
     */
    public function testDeleteNonExistentNote()
    {
        $res = $this->request('DELETE', 'api/notes/' . self::$noteId, [], self::$token);
        $this->assertEquals(404, $res['status']);
    }
}
