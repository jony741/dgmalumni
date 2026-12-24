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

    public function test_photo_frame_page_is_public_and_never_sends_the_photo(): void
    {
        $response = $this->get('/golden-jubilee/photo-frame')
            ->assertOk()
            ->assertSee('সবার মাঝে')
            ->assertSee(asset('assets/images/frames/golden-jubilee-frame.png'), false)
            ->assertSee(asset('assets/js/photo-frame.js'), false)
            ->assertSee('data-filename="darogarhat-golden-jubilee-profile.png"', false)
            ->assertSee('https://www.facebook.com/sharer/sharer.php?u='.urlencode(route('photo-frame')), false)
            ->assertSee('https://wa.me/?text=', false);

        // The photo is handled in the browser only: there is no form that could upload it.
        $response->assertDontSee('<form', false);
        $this->post('/golden-jubilee/photo-frame')->assertMethodNotAllowed();
    }

    public function test_photo_frame_artwork_is_a_1080_square_png_with_a_see_through_centre(): void
    {
        $frame = imagecreatefrompng(public_path('assets/images/frames/golden-jubilee-frame.png'));

        $this->assertSame([1080, 1080], [imagesx($frame), imagesy($frame)]);
        $this->assertSame(127, imagecolorat($frame, 540, 450) >> 24 & 0x7F, 'the centre must be fully transparent');
    }

    public function test_photo_frame_files_load_only_on_that_page(): void
    {
        $this->get('/')->assertSee(route('photo-frame'), false)->assertDontSee('assets/js/photo-frame.js', false);
        $this->get('/register')->assertDontSee('photo-frame.css', false);
    }

    public function test_old_static_urls_redirect(): void
    {
        $this->get('/index.html')->assertRedirect('/');
        $this->get('/register.html')->assertRedirect('/register');
    }
}
