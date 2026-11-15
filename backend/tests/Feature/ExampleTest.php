<?php

namespace Tests\Feature;

use Tests\TestCase;

class ExampleTest extends TestCase
{
    /**
     * Test root redirects to login and login page renders the new design correctly.
     *
     * @return void
     */
    public function testLoginPageLoadsSuccessfully()
    {
        $response = $this->get('/');
        $response->assertRedirect('/login');

        $loginResponse = $this->get('/login');
        $loginResponse->assertStatus(200);
        $loginResponse->assertSee('INSPIRED ACADEMY');
        $loginResponse->assertSee('School Management Portal');
        $loginResponse->assertSee('Sign In to Portal');
        $loginResponse->assertSee('LUMORA');
        $loginResponse->assertSee('Zero Cross-Tenant Leakage');
    }
    /**
     * Test invalid login credentials redirect back with validation error.
     *
     * @return void
     */
    public function testInvalidLoginCredentialsShowError()
    {
        $response = $this->from('/login')->post('/login', [
            'identity' => 'nonexistent_user',
            'password' => 'wrong_password',
        ]);

        $response->assertRedirect('/login');
        $response->assertSessionHasErrors();
    }

    /**
     * Test public privacy policy and terms of use load successfully.
     *
     * @return void
     */
    public function testPublicPolicyPagesLoadSuccessfully()
    {
        $res1 = $this->get('/privacy-policy');
        $res1->assertStatus(200);

        $res2 = $this->get('/terms-of-use');
        $res2->assertStatus(200);
    }
}
