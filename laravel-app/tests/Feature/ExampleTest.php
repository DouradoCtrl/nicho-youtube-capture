<?php

it('returns a successful response on the dashboard', function (): void {
    $response = $this->get(route('dashboard'));

    $response->assertOk();
});
