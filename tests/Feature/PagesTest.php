<?php

namespace Tests\Feature;

use Tests\TestCase;

class PagesTest extends TestCase
{
    public function test_home_page_renders_the_site(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('সুবর্ণজয়ন্তী')
            ->assertSee(asset('assets/css/style.css'), false)
            ->assertSee(asset('assets/images/real/founder.png'), false)
            ->assertSee('আলহাজ্ব এম. এ. কাশেম')
            ->assertSee(route('register'), false);
    }

    public function test_register_page_renders_the_form(): void
    {
        $this->get('/register')
            ->assertOk()
            ->assertSee('id="regForm"', false)
            ->assertSee('name="_token"', false)
            ->assertSee(route('register.store'), false);
    }

    public function test_old_static_urls_redirect(): void
    {
        $this->get('/index.html')->assertRedirect('/');
        $this->get('/register.html')->assertRedirect('/register');
    }
}
