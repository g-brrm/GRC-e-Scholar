<?php

test('login page does not inject blaze csrf sync script', function () {
    $response = $this->get(route('login'));

    $response
        ->assertOk()
        ->assertDontSee('/blaze/csrf-token', false)
        ->assertSee('name="csrf-token"', false);
});
