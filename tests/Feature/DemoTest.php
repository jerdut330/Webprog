<?php

use Illuminate\Support\Facades\Storage;

it('seeds a browsable rotation match and a completed Reuse Chain', function () {
    Storage::fake('public');
    $this->seed();
    $this->seed();

    $this->get('/items?q=canopy&width=30&height=20&thickness=3')
        ->assertOk()
        ->assertSeeText('1 item')
        ->assertSeeText('Clear acrylic canopy sheets')
        ->assertSeeText('Fits when rotated')
        ->assertSee('/storage/demo/items/clear-acrylic-canopy-sheets.jpg');

    $gallery = $this->get('/projects')->assertOk()->assertSeeText('Daylight pavilion');
    preg_match('~href="([^"]*/projects/\d+)"~', $gallery->getContent(), $link);
    expect($link)->toHaveCount(2);

    $this->get($link[1])->assertOk()
        ->assertSeeText('Reuse Chain')
        ->assertSeeText('Plywood model bases')
        ->assertSeeText('Plywood base offcuts')
        ->assertSeeText('Given')
        ->assertSee('/storage/demo/projects/daylight-pavilion.jpg');

    Storage::disk('public')->assertExists([
        'demo/items/clear-acrylic-canopy-sheets.jpg',
        'demo/projects/daylight-pavilion.jpg',
    ]);
});
