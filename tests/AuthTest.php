<?php

namespace Tests;

use PHPUnit\Framework\TestCase;

class AuthTest extends ApiTestCase
{

    public function testRegisterValidUser()
    {
        $res = $this->request('POST', 'api/auth/register', [
            'username' => 'testuser',
            'password' => 'secret123'
        ]);

        $this->assertEquals(201, $res['status']);
        $this->assertEquals('User registered successfully', $res['body']['message']);
    }

    public function testRegisterDuplicateUser()
    {
        // testuser already registered in the first test
        $res = $this->request('POST', 'api/auth/register', [
            'username' => 'testuser',
            'password' => 'secret123'
        ]);

        $this->assertEquals(409, $res['status']);
        $this->assertEquals('Username already exists', $res['body']['error']);
    }

    public function testLoginValidUser()
    {
        $res = $this->request('POST', 'api/auth/login', [
            'username' => 'testuser',
            'password' => 'secret123'
        ]);

        $this->assertEquals(200, $res['status']);
        $this->assertArrayHasKey('token', $res['body']);
    }

    public function testLoginInvalidPassword()
    {
        $res = $this->request('POST', 'api/auth/login', [
            'username' => 'testuser',
            'password' => 'wrongpass'
        ]);

        $this->assertEquals(401, $res['status']);
        $this->assertEquals('Invalid username or password', $res['body']['error']);
    }

    public function testValidationErrors()
    {
        $res = $this->request('POST', 'api/auth/register', [
            'username' => '',
            'password' => ''
        ]);

        $this->assertEquals(400, $res['status']);
    }
}
