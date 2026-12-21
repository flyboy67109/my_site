<?php

namespace App\Tests;

use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

class DefaultControllerTest extends WebTestCase
{
    public function testSomething()
    {
        $client = static::createClient();
        $client->request('GET', '/');

        $client->submitForm('form_submit',[
            'form[name]'    =>  "test name",
            'form[email]'   =>  "test@test.com",
            'form[message]' =>  "test message"
        ]);

        $client->getRequest()->request->set(
            'g-recaptcha-response',
            'test_recaptcha_token'
        );

        $this->assertResponseIsSuccessful();
        $this->assertSelectorTextContains('h1', 'My Gallery');
    }
}
