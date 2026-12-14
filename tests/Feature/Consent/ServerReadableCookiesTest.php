<?php

use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('lets the server read the cookies the Meta pixel sets in the browser', function () {
    $this->withUnencryptedCookie('_fbp', 'fb.1.1733749200000.123456789')
        ->get('/read-cookie/_fbp')
        ->assertJsonPath('value', 'fb.1.1733749200000.123456789');
});

it('still decrypts other cookies, so one set in the browser reads as nothing', function () {
    $this->withUnencryptedCookie('_clck', 'abc|2|f1|0|1')
        ->get('/read-cookie/_clck')
        ->assertJsonPath('value', null);
});
